<?php

use App\\Models\\Donation;
use App\\Models\\DonationOption;
use App\\Models\\Faq;
use App\\Models\\GalleryItem;
use App\\Models\\Inquiry;
use App\\Models\\Page;
use App\\Models\\Post;
use App\\Models\\SiteSetting;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\Route;

$settings = static fn (): array => SiteSetting::query()->pluck('setting_value', 'setting_key')->all();

$publishedPage = static function (string $slug) use ($settings) {
    $page = Page::query()->where('slug', $slug)->where('status', 'published')->firstOrFail();
    $sections = $page->sections()->where('is_enabled', true)->orderBy('sort_order')->orderBy('id')->get();

    return response()->view('pages.show', [
        'page' => $page,
        'sections' => $sections,
        'settings' => $settings(),
    ]);
};

Route::get('/', fn () => $publishedPage('home'))->name('home');

Route::get('/preview/page/{slug}', function (string $slug) use ($settings) {
    $page = Page::query()->where('slug', $slug)->firstOrFail();
    $sections = $page->sections()->where('is_enabled', true)->orderBy('sort_order')->orderBy('id')->get();

    return response()
        ->view('pages.show', compact('page', 'sections') + ['settings' => $settings()])
        ->header('X-Robots-Tag', 'noindex, nofollow');
})->middleware('signed')->name('pages.preview');

Route::get('/preview/post/{type}/{slug}', function (string $type, string $slug) use ($settings) {
    abort_unless(in_array($type, ['news', 'blog', 'article'], true), 404);
    $post = Post::query()->where('type', $type)->where('slug', $slug)->firstOrFail();

    return response()
        ->view('pages.post', ['post' => $post, 'settings' => $settings()])
        ->header('X-Robots-Tag', 'noindex, nofollow');
})->middleware('signed')->name('posts.preview');

Route::get('/causes', function () use ($publishedPage, $settings) {
    $page = Page::query()->where('slug', 'our-causes')->where('status', 'published')->first();
    $causes = Page::query()->where('status', 'published')
        ->whereIn('slug', ['health-education', 'youth-women-empowerment', 'girlie-camp', 'sexual-gender-based-violence', 'mentorship', 'scholarships'])
        ->orderBy('title')->get();

    return view('pages.causes', ['page' => $page, 'causes' => $causes, 'settings' => $settings()]);
})->name('causes');

Route::get('/news', function () use ($settings) {
    $page = Page::query()->where('slug', 'events-news')->where('status', 'published')->first();
    $posts = Post::query()->where('type', 'news')->where('status', 'published')
        ->orderByDesc('published_at')->orderByDesc('id')->get();

    return view('pages.posts', ['page' => $page, 'type' => 'news', 'posts' => $posts, 'settings' => $settings()]);
})->name('news');

Route::get('/blog', function () use ($settings) {
    $page = Page::query()->where('slug', 'blog')->where('status', 'published')->first();
    $posts = Post::query()->where('type', 'blog')->where('status', 'published')
        ->orderByDesc('published_at')->orderByDesc('id')->get();

    return view('pages.posts', ['page' => $page, 'type' => 'blog', 'posts' => $posts, 'settings' => $settings()]);
})->name('blog');

Route::get('/articles', function () use ($settings) {
    $page = Page::query()->where('slug', 'articles')->where('status', 'published')->first();
    $posts = Post::query()->where('type', 'article')->where('status', 'published')
        ->orderByDesc('published_at')->orderByDesc('id')->get();

    return view('pages.posts', ['page' => $page, 'type' => 'article', 'posts' => $posts, 'settings' => $settings()]);
})->name('articles');

Route::get('/{type}/{slug}', function (string $type, string $slug) use ($settings) {
    abort_unless(in_array($type, ['news', 'blog', 'article'], true), 404);
    $post = Post::query()->where('type', $type)->where('slug', $slug)
        ->where('status', 'published')->firstOrFail();

    return view('pages.post', ['post' => $post, 'settings' => $settings()]);
})->whereIn('type', ['news', 'blog', 'article'])->name('posts.show');

Route::get('/gallery', function () use ($settings) {
    $page = Page::query()->where('slug', 'gallery')->where('status', 'published')->first();
    $items = GalleryItem::query()->where('is_published', true)
        ->orderBy('sort_order')->orderByDesc('id')->get();

    return view('pages.gallery', ['page' => $page, 'items' => $items, 'settings' => $settings()]);
})->name('gallery');

Route::get('/faqs', function () use ($settings) {
    $faqs = Faq::query()->where('is_published', true)->orderBy('sort_order')->orderBy('id')->get();

    return view('pages.faqs', ['faqs' => $faqs, 'settings' => $settings()]);
})->name('faqs');

Route::get('/contact', function () use ($settings) {
    $page = Page::query()->where('slug', 'contacts')->where('status', 'published')->first();

    return view('pages.contact', ['page' => $page, 'settings' => $settings()]);
})->name('contact');

Route::post('/contact', function (Request $request) {
    $validated = $request->validate([
        'name' => ['required', 'string', 'max:150'],
        'email' => ['required', 'email', 'max:190'],
        'phone' => ['nullable', 'string', 'max:50'],
        'subject' => ['required', 'string', 'max:190'],
        'message' => ['required', 'string', 'max:5000'],
    ]);
    Inquiry::query()->create($validated);

    return redirect()->route('contact', ['sent' => 1])->with('status', 'Message received.');
})->middleware('throttle:5,1')->name('contact.submit');

Route::get('/donate', function () use ($settings) {
    $page = Page::query()->where('slug', 'donate')->where('status', 'published')->first();
    $sections = $page
        ? $page->sections()->where('is_enabled', true)->orderBy('sort_order')->orderBy('id')->get()
        : collect();
    $options = DonationOption::query()->where('is_published', true)->orderBy('sort_order')->get();

    return view('pages.donate', ['page' => $page, 'sections' => $sections, 'options' => $options, 'settings' => $settings()]);
})->name('donate');

Route::post('/donate/pledge', function (Request $request) {
    $validated = $request->validate([
        'donor_name' => ['nullable', 'string', 'max:150'],
        'donor_email' => ['nullable', 'email', 'max:190'],
        'amount' => ['required', 'numeric', 'min:1', 'max:9999999999.99'],
        'currency' => ['nullable', 'string', 'max:10'],
        'donation_option_id' => ['nullable', 'integer', 'exists:donation_options,id'],
    ]);

    Donation::query()->create([
        ...$validated,
        'status' => 'pledged',
        'currency' => $validated['currency'] ?? 'KES',
    ]);

    return redirect()->route('donate', ['pledged' => 1]);
})->middleware('throttle:5,1')->name('donate.pledge');

Route::get('/page/{slug}', fn (string $slug) => $publishedPage($slug))->name('pages.show');

Route::get('/robots.txt', function () {
    $origin = rtrim(config('app.url'), '/');

    return response("User-agent: *\nAllow: /\nSitemap: {$origin}/sitemap.xml\n", 200, [
        'Content-Type' => 'text/plain; charset=UTF-8',
    ]);
});

Route::get('/sitemap.xml', function () {
    $pages = Page::query()->where('status', 'published')->get(['slug', 'updated_at']);
    $posts = Post::query()->where('status', 'published')->get(['type', 'slug', 'updated_at']);
    $urls = collect([['loc' => url('/'), 'lastmod' => now()]])
        ->merge($pages->map(fn (Page $page) => [
            'loc' => url($page->slug === 'home' ? '/' : match ($page->slug) {
                'our-causes' => '/causes',
                'events-news' => '/news',
                'gallery' => '/gallery',
                'contacts' => '/contact',
                'donate' => '/donate',
                default => '/page/'.$page->slug,
            }),
            'lastmod' => $page->updated_at,
        ]))
        ->merge($posts->map(fn (Post $post) => [
            'loc' => url('/'.$post->type.'/'.$post->slug),
            'lastmod' => $post->updated_at,
        ]));

    return response()->view('sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml; charset=UTF-8');
});
