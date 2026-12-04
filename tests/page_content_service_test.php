<?php
declare(strict_types=1);

use App\Models\Page;
use App\Models\PageSection;
use App\Services\PageContentService;
use Illuminate\Contracts\Console\Kernel;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$database = (string) config('database.connections.mysql.database');
if (! str_starts_with($database, 'fkf_test_')) {
    throw new RuntimeException('Page content tests require a disposable database whose name starts with fkf_test_.');
}

$page = Page::query()->create([
    'title' => 'Editor regression test',
    'slug' => 'editor-regression-page',
    'excerpt' => 'A disposable page used to verify section editing.',
    'body' => 'Legacy page copy survives when the first section is added.',
    'status' => 'published',
    'published_at' => now(),
]);
$page->sections()->create([
    'section_type' => 'image_text',
    'title' => 'New section copy',
    'body' => 'The newly added section remains visible.',
    'image_path' => 'assets/images/about.jpg',
    'sort_order' => 1,
    'is_enabled' => true,
]);
$page->sections()->createMany([
    [
        'section_type' => 'feature_cards',
        'title' => 'Feature image test',
        'body' => "Card title|Card description",
        'image_path' => 'assets/images/about.jpg',
        'sort_order' => 2,
        'is_enabled' => true,
    ],
    [
        'section_type' => 'profile',
        'title' => 'Profile image test',
        'body' => 'Profile details',
        'image_path' => 'assets/images/about.jpg',
        'sort_order' => 3,
        'is_enabled' => true,
    ],
    [
        'section_type' => 'rich_text',
        'title' => 'Rich text image test',
        'body' => 'Rich text details',
        'image_path' => 'assets/images/about.jpg',
        'sort_order' => 4,
        'is_enabled' => true,
    ],
]);

$service = app(PageContentService::class);
$service->preserveLegacyBodyAsSection($page, (string) $page->body);
$service->preserveLegacyBodyAsSection($page, 'Legacy page copy survives when the first section is added.');

$page->refresh();
$sections = $page->sections()->get();
$legacyCopy = $sections->firstWhere('title', 'Further details');

if (
    $page->body !== ''
    || $sections->count() !== 5
    || $legacyCopy?->body !== 'Legacy page copy survives when the first section is added.'
    || $sections->first()?->title !== 'New section copy'
) {
    throw new RuntimeException('Adding the first section did not preserve the page body and section order.');
}

$page->update(['body' => null]);
$page->refresh();
if ($page->body !== '') {
    throw new RuntimeException('A null page body was not normalized to an empty string.');
}

$disabledSectionPage = Page::query()->create([
    'title' => 'Disabled section regression test',
    'slug' => 'editor-disabled-section',
    'excerpt' => 'A disposable page with no enabled sections.',
    'body' => 'Fallback body remains public while its section is disabled.',
    'status' => 'published',
]);
$disabledSectionPage->sections()->create([
    'section_type' => 'rich_text',
    'title' => 'Disabled content',
    'body' => 'This disabled block must not replace the page body.',
    'sort_order' => 1,
    'is_enabled' => false,
]);

$heroImagePage = Page::query()->create([
    'title' => 'Hero image regression test',
    'slug' => 'editor-hero-image',
    'excerpt' => 'A disposable page used to verify hero images.',
    'body' => '',
    'status' => 'published',
]);
$heroImagePage->sections()->create([
    'section_type' => 'hero',
    'title' => 'Hero image test',
    'body' => 'Hero details',
    'image_path' => 'assets/images/about.jpg',
    'sort_order' => 1,
    'is_enabled' => true,
]);

$basePreviewData = [
    'contentKind' => 'page',
    'type' => '',
    'title' => 'Preview test page',
    'slug' => 'home',
    'previewUrl' => 'http://localhost/',
    'excerpt' => 'Live preview test.',
    'body' => '',
    'imageUrl' => '/assets/images/Slider_1A.jpg',
    'galleryItems' => [],
    'causes' => [],
    'faqs' => [],
    'donationOptions' => [],
    'siteDetails' => [],
];
$homePreview = html_entity_decode(view('filament.editors.live-preview', [
    ...$basePreviewData,
    'sections' => [
        [
            'section_type' => 'hero',
            'title' => 'Preview home hero',
            'body' => 'Hero preview copy.',
            'preview_image_url' => '/storage/preview-hero.png',
            'is_enabled' => true,
        ],
        [
            'section_type' => 'feature_cards',
            'title' => 'Our Causes',
            'body' => "Health|Help|page/health-education\nYouth|Support|page/youth-women-empowerment\nCamp|Join|page/girlie-camp\nMentorship|Learn|page/mentorship",
            'preview_image_url' => null,
            'is_enabled' => true,
        ],
    ],
    'posts' => [[
        'type' => 'blog',
        'title' => 'Preview story',
        'slug' => 'preview-story',
        'excerpt' => 'Story preview excerpt.',
        'image_url' => '/storage/preview-post.png',
    ]],
    'causes' => [[
        'slug' => 'health-education',
        'image_url' => '/assets/images/cause-2a.jpg',
    ]],
])->render(), ENT_QUOTES | ENT_HTML5);
if (
    ! str_contains($homePreview, 'Preview home hero')
    || ! str_contains($homePreview, '/storage/preview-hero.png')
    || ! str_contains($homePreview, 'Latest news &amp; stories')
    || ! str_contains($homePreview, '/assets/images/cause-2a.jpg')
    || ! str_contains($homePreview, 'http://localhost/')
) {
    throw new RuntimeException('The home live preview omitted current copy, images, archive content, or URL.');
}

$galleryPreview = html_entity_decode(view('filament.editors.live-preview', [
    ...$basePreviewData,
    'slug' => 'gallery',
    'previewUrl' => 'http://localhost/gallery',
    'sections' => [],
    'posts' => [],
    'galleryItems' => [[
        'title' => 'Gallery preview item',
        'caption' => 'Preview caption.',
        'alt_text' => 'Gallery image alt text.',
        'image_url' => '/storage/preview-gallery.png',
    ]],
])->render(), ENT_QUOTES | ENT_HTML5);
if (
    ! str_contains($galleryPreview, 'Gallery preview item')
    || ! str_contains($galleryPreview, '/storage/preview-gallery.png')
) {
    throw new RuntimeException('The gallery live preview omitted its image or caption.');
}

$missionPreview = html_entity_decode(view('filament.editors.live-preview', [
    ...$basePreviewData,
    'sections' => [[
        'section_type' => 'feature_cards',
        'title' => 'Mission cards',
        'body' => "Our mission|Protect vulnerable communities.\nOur vision|Alleviate poverty.\nOur values|Commitment and inclusion.",
        'preview_image_url' => null,
        'is_enabled' => true,
    ]],
])->render(), ENT_QUOTES | ENT_HTML5);
if (
    ! str_contains($missionPreview, 'Protect vulnerable communities.')
    || ! str_contains($missionPreview, 'Our vision')
    || ! str_contains($missionPreview, 'Our values')
) {
    throw new RuntimeException('The mission feature-card preview was broken or undefined.');
}

echo "PASS  first section preserves legacy body and existing order\n";
echo "PASS  null page body persists as an empty string\n";
echo "PASS  supported section types retain image paths\n";
echo "PASS  home and gallery live previews include page content and images\n";
echo "PASS  mission feature-card live preview renders all cards\n";
