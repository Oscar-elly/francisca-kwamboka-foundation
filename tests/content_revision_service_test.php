<?php
declare(strict_types=1);

use App\Models\Page;
use App\Models\PageSection;
use App\Models\Post;
use App\Services\ContentRevisionService;
use Illuminate\Contracts\Console\Kernel;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$database = (string) config('database.connections.mysql.database');
if (! str_starts_with($database, 'fkf_test_')) {
    throw new RuntimeException('Revision service tests require a disposable database whose name starts with fkf_test_.');
}

$revisions = app(ContentRevisionService::class);
$page = Page::query()->where('slug', 'home')->firstOrFail();
$baselinePage = $page->revisions()->where('reason', 'baseline')->oldest('id')->firstOrFail();
$originalSectionTitle = $baselinePage->snapshot['sections'][0]['title'] ?? null;
if (! is_string($originalSectionTitle)) {
    throw new RuntimeException('The baseline page snapshot has no first section title.');
}

$section = $page->sections()->firstOrFail();
if (! $section instanceof PageSection) {
    throw new RuntimeException('The page revision test could not load a section.');
}
$section->update(['title' => 'Revision restore test']);
$page->update(['title' => 'Revision restore test']);
$revisions->capture($page, 'saved');
$restoredPage = $revisions->restore($baselinePage);

if (
    $restoredPage->title !== $baselinePage->snapshot['record']['title']
    || $restoredPage->sections()->firstOrFail()->title !== $originalSectionTitle
    || $restoredPage->revisions()->firstOrFail()->reason !== 'restored'
) {
    throw new RuntimeException('Page revision restore did not restore the page and its sections.');
}

$post = Post::query()->create([
    'type' => 'article',
    'title' => 'Revision restore test',
    'slug' => 'revision-restore-' . bin2hex(random_bytes(5)),
    'body' => 'Original post body.',
    'status' => 'draft',
]);
$revisions->capture($post, 'created');
$baselinePost = $post->revisions()->firstOrFail();
$post->update(['title' => 'Changed title', 'body' => 'Changed post body.']);
$revisions->capture($post, 'saved');
$restoredPost = $revisions->restore($baselinePost);

if (
    $restoredPost->title !== 'Revision restore test'
    || $restoredPost->body !== 'Original post body.'
    || $restoredPost->revisions()->firstOrFail()->reason !== 'restored'
) {
    throw new RuntimeException('Post revision restore did not restore the earlier content.');
}

$post->revisions()->delete();
$post->delete();
