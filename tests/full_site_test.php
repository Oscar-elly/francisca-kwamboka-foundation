<?php
declare(strict_types=1);

/**
 * Full HTTP smoke and regression suite for the public site and CMS.
 *
 * It creates a uniquely named disposable database, seeds it, starts PHP's
 * built-in server, exercises public and authenticated routes, and removes the
 * database when finished. It never connects to or mutates the configured site
 * database.
 *
 * Run: php tests/full_site_test.php
 * Keep the disposable database after a failure: set FKF_TEST_KEEP_DB=1
 */

final class HttpClient
{
    private array $cookies = [];

    public function __construct(private readonly string $origin)
    {
    }

    /** @return array{status:int, headers:list<string>, body:string} */
    public function request(string $method, string $path, array $form = []): array
    {
        $headers = ['Accept: text/html,application/xhtml+xml'];
        if ($this->cookies !== []) {
            $headers[] = 'Cookie: ' . implode('; ', array_map(
                static fn(string $name, string $value): string => $name . '=' . $value,
                array_keys($this->cookies),
                $this->cookies
            ));
        }
        $options = [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'ignore_errors' => true,
            'follow_location' => 0,
            'max_redirects' => 0,
            'timeout' => 30,
        ];
        if ($form !== []) {
            $options['header'] .= "\r\nContent-Type: application/x-www-form-urlencoded";
            $options['content'] = http_build_query($form, '', '&', PHP_QUERY_RFC3986);
        }
        $body = file_get_contents($this->origin . $path, false, stream_context_create(['http' => $options]));
        $responseHeaders = $http_response_header ?? [];
        foreach ($responseHeaders as $header) {
            if (preg_match('/^Set-Cookie:\s*([^=;]+)=([^;]*)/i', $header, $match)) {
                $this->cookies[$match[1]] = $match[2];
            }
        }
        preg_match('/\s(\d{3})\s/', $responseHeaders[0] ?? '', $statusMatch);
        return ['status' => (int) ($statusMatch[1] ?? 0), 'headers' => $responseHeaders, 'body' => $body === false ? '' : $body];
    }

    public function csrf(string $path): string
    {
        $response = $this->request('GET', $path);
        if ($response['status'] !== 200 || !preg_match('/name="csrf" value="([a-f0-9]{64})"/', $response['body'], $match)) {
            throw new RuntimeException('Could not obtain a CSRF token from ' . $path);
        }
        return $match[1];
    }
}

function assertion(bool $condition, string $description): void
{
    global $failures, $passes;
    if ($condition) {
        $passes++;
        echo "PASS  {$description}\n";
        return;
    }
    $failures[] = $description;
    echo "FAIL  {$description}\n";
}

function header_value(array $headers, string $name): ?string
{
    foreach ($headers as $header) {
        if (str_starts_with(strtolower($header), strtolower($name) . ':')) {
            return trim(substr($header, strlen($name) + 1));
        }
    }
    return null;
}

function run_php(string $script, array $environment): void
{
    $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script);
    $pipes = [];
    $process = proc_open($command, [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, dirname(__DIR__), $environment);
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start ' . $script);
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($process) !== 0) {
        throw new RuntimeException(basename($script) . " failed:\n" . $stdout . $stderr);
    }
}

function start_server(int $port, array $environment): array
{
    $root = dirname(__DIR__);
    $command = escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:' . $port . ' -t ' . escapeshellarg($root . '/public') . ' ' . escapeshellarg($root . '/public/router.php');
    $logPath = tempnam(sys_get_temp_dir(), 'fkf-server-');
    if ($logPath === false) {
        throw new RuntimeException('Could not create a temporary PHP server log.');
    }
    $pipes = [];
    $process = proc_open($command, [['pipe', 'r'], ['file', $logPath, 'a'], ['file', $logPath, 'a']], $pipes, $root, $environment);
    if (!is_resource($process)) {
        unlink($logPath);
        throw new RuntimeException('Could not start the PHP test server.');
    }
    fclose($pipes[0]);
    for ($attempt = 0; $attempt < 20; $attempt++) {
        usleep(100000);
        $probe = @file_get_contents('http://127.0.0.1:' . $port . '/');
        if ($probe !== false) {
            return [$process, $pipes, $logPath];
        }
    }
    proc_terminate($process);
    $log = (string) file_get_contents($logPath);
    unlink($logPath);
    throw new RuntimeException('The PHP test server did not become available.' . ($log === '' ? '' : "\n" . $log));
}

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
$config = require $root . '/config.php';
$db = $config['db'];
$testDb = 'fkf_test_' . bin2hex(random_bytes(5));
$port = random_int(18000, 23999);
$origin = 'http://127.0.0.1:' . $port;
$environment = array_merge(is_array(getenv()) ? getenv() : $_ENV, [
    'DB_CONNECTION' => 'mysql',
    'DB_HOST' => (string) $db['host'],
    'DB_PORT' => (string) ($db['port'] ?? 3306),
    'DB_DATABASE' => $testDb,
    'DB_USERNAME' => (string) $db['user'],
    'DB_PASSWORD' => (string) $db['password'],
    'DB_CHARSET' => (string) ($db['charset'] ?? 'utf8mb4'),
    'FKF_DB_HOST' => (string) $db['host'],
    'FKF_DB_NAME' => $testDb,
    'FKF_DB_USER' => (string) $db['user'],
    'FKF_DB_PASSWORD' => (string) $db['password'],
    'FKF_PUBLIC_URL' => $origin,
]);
$fails = [];
$warnings = [];
$passes = 0;
$failures = [];
$server = null;
$pdo = null;
$testAssetPath = null;

try {
    $adminPdo = new PDO(
        sprintf('mysql:host=%s;charset=%s', $db['host'], $db['charset']),
        $db['user'],
        $db['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $adminPdo->exec('CREATE DATABASE `' . $testDb . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo = new PDO(
        sprintf('mysql:host=%s;dbname=%s;charset=%s', $db['host'], $testDb, $db['charset']),
        $db['user'],
        $db['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    run_php($root . '/scripts/migrate.php', $environment);
    assertion((int) $pdo->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn() === 9, 'fresh database applies all versioned migrations');
    assertion((int) $pdo->query("SELECT COUNT(*) FROM page_sections")->fetchColumn() > 0, 'initial migration seeds editable starter sections');
    $baselineContentCount = (int) $pdo->query('SELECT (SELECT COUNT(*) FROM pages) + (SELECT COUNT(*) FROM posts)')->fetchColumn();
    assertion((int) $pdo->query('SELECT COUNT(*) FROM content_revisions')->fetchColumn() === $baselineContentCount, 'migration records a restorable baseline for every page and post');
    assertion((int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'sessions'")->fetchColumn() === 1, 'Laravel database sessions table is available');
    $homeExcerpt = (string) $pdo->query("SELECT excerpt FROM pages WHERE slug = 'home'")->fetchColumn();
    assertion($homeExcerpt !== '' && !str_contains($homeExcerpt, 'xxxx'), 'home SEO excerpt does not contain filler text');
    assertion(
        (int) $pdo->query("SELECT COUNT(*) FROM page_sections WHERE page_id = (SELECT id FROM pages WHERE slug = 'home') AND section_type = 'feature_cards' AND title = 'Our Causes'")->fetchColumn() === 1,
        'home causes section uses a concise heading',
    );
    run_php($root . '/scripts/migrate.php', $environment);
    assertion((int) $pdo->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn() === 9, 'repeated migration run skips applied migrations');
    run_php($root . '/tests/content_revision_service_test.php', $environment);
    assertion(true, 'page and post revision restore includes page sections');
    run_php($root . '/tests/page_content_service_test.php', $environment);
    assertion(true, 'page content editing preserves body copy and normalizes null bodies');
    $donatePageId = (int) $pdo->query("SELECT id FROM pages WHERE slug = 'donate'")->fetchColumn();
    $insertDonationImageSection = $pdo->prepare(
        'INSERT INTO page_sections (page_id, section_type, title, body, image_path, sort_order, is_enabled)
         VALUES (?, ?, ?, ?, ?, ?, 1)',
    );
    $insertDonationImageSection->execute([
        $donatePageId,
        'rich_text',
        'Donation image test',
        'Donation sections can display images.',
        'assets/images/about.jpg',
        1000,
    ]);
    $insertTestAdmin = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
    $insertTestAdmin->execute([
        'Browser Test Administrator',
        'browser-test@example.invalid',
        password_hash('FunctionalTestPassword!2026', PASSWORD_DEFAULT),
        'admin',
    ]);

    $testAssetName = 'fkf-router-test-' . bin2hex(random_bytes(5)) . '.txt';
    $testAssetPath = $root . '/storage/app/public/' . $testAssetName;
    if (file_put_contents($testAssetPath, 'storage routing works') === false) {
        throw new RuntimeException('Could not create the temporary storage routing fixture.');
    }

    $server = start_server($port, $environment);
    $visitor = new HttpClient($origin);
    $storageAsset = $visitor->request('GET', '/storage/' . $testAssetName);
    assertion(
        $storageAsset['status'] === 200 && $storageAsset['body'] === 'storage routing works',
        'public storage symlink serves uploaded files without exposing private storage',
    );

    foreach (['/', '/causes', '/news', '/blog', '/articles', '/gallery', '/contact', '/donate', '/page/our-journey', '/page/youth-women-empowerment', '/page/sexual-gender-based-violence'] as $path) {
        $response = $visitor->request('GET', $path);
        assertion($response['status'] === 200, 'public route ' . $path . ' returns 200');
    }

    $publishedSlugs = $pdo->query("SELECT slug FROM pages WHERE status = 'published' ORDER BY slug")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($publishedSlugs as $publishedSlug) {
        $publicPath = \App\Support\PublicPagePresentation::pathForSlug((string) $publishedSlug);
        $response = $visitor->request('GET', $publicPath);
        assertion(
            $response['status'] === 200,
            'published editor page ' . $publishedSlug . ' resolves at ' . $publicPath,
        );
    }

    $sectionPage = $visitor->request('GET', '/page/editor-regression-page');
    assertion(
        $sectionPage['status'] === 200
            && str_contains($sectionPage['body'], 'The newly added section remains visible.')
            && str_contains($sectionPage['body'], 'Legacy page copy survives when the first section is added.')
            && substr_count($sectionPage['body'], 'src="/assets/images/about.jpg"') === 4,
        'public page preserves legacy copy and renders feature, profile, and rich-text images',
    );
    $heroImagePage = $visitor->request('GET', '/page/editor-hero-image');
    assertion(
        $heroImagePage['status'] === 200 && str_contains($heroImagePage['body'], 'src="/assets/images/about.jpg"'),
        'public page renders a section hero image',
    );
    $disabledSectionPage = $visitor->request('GET', '/page/editor-disabled-section');
    assertion(
        $disabledSectionPage['status'] === 200
            && str_contains($disabledSectionPage['body'], 'Fallback body remains public while its section is disabled.')
            && ! str_contains($disabledSectionPage['body'], 'This disabled block must not replace the page body.'),
        'disabled sections leave the page fallback body visible',
    );

    $home = $visitor->request('GET', '/');
    $homeAlias = $visitor->request('GET', '/page/home');
    assertion($homeAlias['status'] === 301 && header_value($homeAlias['headers'], 'Location') === '/', 'legacy page/home URL redirects to the canonical homepage');
    $hasConciseCausesHeading = preg_match('/<h2 class="programmes-title">Our Causes<\\/h2>/i', $home['body']) === 1;
    assertion(
        $hasConciseCausesHeading,
        'homepage presents a concise causes heading',
    );
    assertion(!str_contains($home['body'], 'Every cause is connected to our mission'), 'homepage omits the redundant causes tagline');
    foreach (['health-education', 'youth-women-empowerment', 'girlie-camp', 'sexual-gender-based-violence', 'mentorship', 'scholarships'] as $causeSlug) {
        assertion(str_contains($home['body'], '/page/' . $causeSlug), 'homepage navigation includes cause ' . $causeSlug);
    }
    $donatePage = $visitor->request('GET', '/donate');
    assertion(
        str_contains($donatePage['body'], '<summary>Our Causes</summary>')
            && str_contains($donatePage['body'], 'assets/images/about.jpg')
            && str_contains($donatePage['body'], 'Donation sections can display images.'),
        'donate sections render images and Laravel pages use the shared Our Causes menu',
    );
    foreach (['health-education', 'youth-women-empowerment', 'girlie-camp', 'sexual-gender-based-violence', 'mentorship', 'scholarships'] as $causeSlug) {
        assertion(
            str_contains($donatePage['body'], 'href="/page/' . $causeSlug . '"'),
            'Our Causes dropdown includes ' . $causeSlug,
        );
    }
    $healthPage = $visitor->request('GET', '/page/health-education');
    assertion(str_contains($healthPage['body'], '<h2>Approach</h2>'), 'health page preserves the Approach heading');
    foreach ([
        'Conduct screening and prevention camps',
        'Distribution of health promotion, awareness, and educational material.',
        'Training of Community Health Volunteers (CHVs)in order to aid the many people targeted in the communities',
        'Camps will be done in conjunction with local physicians and trained CHVs',
        'People at risk for further development will be identified and guided to seek basic care at local health centers.',
    ] as $approachBullet) {
        assertion(str_contains($healthPage['body'], $approachBullet), 'health page preserves Approach detail: ' . substr($approachBullet, 0, 55));
    }
    preg_match_all('/(?:href|src)="(\/[^"#?]*)"/', $home['body'], $resourceMatches);
    $resources = array_values(array_unique(array_filter($resourceMatches[1] ?? [], static fn(string $url): bool => !str_starts_with($url, '/uploads/'))));
    foreach (array_slice($resources, 0, 30) as $resource) {
        $response = $visitor->request('GET', $resource);
        assertion($response['status'] === 200, 'home page resource ' . $resource . ' is reachable');
    }

    $robots = $visitor->request('GET', '/robots.txt');
    assertion($robots['status'] === 200 && str_contains($robots['body'], 'Disallow: /admin/'), 'robots.txt blocks admin crawling');
    assertion(str_contains($robots['body'], 'Sitemap: ' . $origin . '/sitemap.xml'), 'robots.txt advertises the canonical sitemap');
    $sitemap = $visitor->request('GET', '/sitemap.xml');
    assertion($sitemap['status'] === 200 && str_contains((string) header_value($sitemap['headers'], 'Content-Type'), 'application/xml'), 'sitemap is served as XML');
    assertion(str_contains($sitemap['body'], '<loc>' . $origin . '/contact</loc>'), 'sitemap includes public routes');
    assertion(str_contains($home['body'], '<link rel="canonical" href="' . $origin . '/">'), 'home page emits a canonical URL');
    assertion(str_contains($home['body'], 'application/ld+json') && str_contains($home['body'], 'https://schema.org'), 'home page emits JSON-LD');
    assertion(str_contains($home['body'], 'property="og:title"') && str_contains($home['body'], 'name="twitter:card"'), 'home page emits social metadata');

    $contactNoCsrf = $visitor->request('POST', '/contact', ['name' => 'Test', 'email' => 'test@example.invalid', 'subject' => 'Test', 'message' => 'Test']);
    assertion($contactNoCsrf['status'] === 419, 'contact form rejects a request without CSRF protection');
    $contact = $visitor->request('POST', '/contact', [
        'csrf' => $visitor->csrf('/contact'),
        'name' => 'Functional Test',
        'email' => 'functional@example.invalid',
        'phone' => '+254700000000',
        'subject' => 'Functional test inquiry',
        'message' => 'This disposable inquiry verifies the contact flow.',
    ]);
    assertion($contact['status'] === 303 && header_value($contact['headers'], 'Location') === '/contact?sent=1', 'contact form accepts valid input and redirects');
    $inquiryId = (int) $pdo->query("SELECT id FROM inquiries WHERE subject = 'Functional test inquiry'")->fetchColumn();
    assertion($inquiryId > 0, 'contact submission is stored');

    $guestAdmin = $visitor->request('GET', '/admin');
    assertion(
        in_array($guestAdmin['status'], [302, 303], true)
            && str_contains((string) header_value($guestAdmin['headers'], 'Location'), '/admin/login'),
        'admin dashboard requires authentication',
    );
    $adminLoginPage = $visitor->request('GET', '/admin/login');
    assertion(
        $adminLoginPage['status'] === 200 && str_contains(strtolower($adminLoginPage['body']), 'sign in'),
        'Filament admin login page is available',
    );

    foreach (['Content-Security-Policy', 'X-Frame-Options', 'X-Content-Type-Options', 'Referrer-Policy', 'Permissions-Policy'] as $securityHeader) {
        if (header_value($home['headers'], $securityHeader) === null) {
            $warnings[] = 'Missing ' . $securityHeader . ' response header.';
        }
    }
    if (!str_contains((string) file_get_contents($root . '/public/index.php'), 'login_attempt')) {
        $warnings[] = 'No login rate limiting or lockout mechanism was found.';
    }
} catch (Throwable $error) {
    $failures[] = 'Suite setup or execution: ' . $error->getMessage();
    echo 'FAIL  ' . end($failures) . "\n";
} finally {
    if (is_array($server)) {
        proc_terminate($server[0]);
        foreach ([$server[1][1] ?? null, $server[1][2] ?? null] as $pipe) {
            if (is_resource($pipe)) {
                fclose($pipe);
            }
        }
        proc_close($server[0]);
        $serverLog = (string) file_get_contents($server[2]);
        if ($failures !== [] && $serverLog !== '') {
            echo "\nPHP server log:\n{$serverLog}";
        }
        unlink($server[2]);
    }
    if (is_string($testAssetPath) && is_file($testAssetPath) && ! unlink($testAssetPath)) {
        $failures[] = 'Could not remove the temporary public-storage test fixture.';
    }
    if (getenv('FKF_TEST_KEEP_DB') !== '1') {
        try {
            $pdo = null;
            $cleanup = new PDO(sprintf('mysql:host=%s;charset=%s', $db['host'], $db['charset']), $db['user'], $db['password']);
            $cleanup->exec('DROP DATABASE IF EXISTS `' . $testDb . '`');
        } catch (Throwable $cleanupError) {
            $failures[] = 'Disposable test database cleanup failed: ' . $cleanupError->getMessage();
        }
    } else {
        echo "Kept disposable test database: {$testDb}\n";
    }
}

echo "\n{$passes} passed, " . count($failures) . " failed\n";
if ($warnings !== []) {
    echo "\nSecurity and SEO warnings:\n";
    foreach ($warnings as $warning) {
        echo "- {$warning}\n";
    }
}
if ($failures !== []) {
    exit(1);
}
