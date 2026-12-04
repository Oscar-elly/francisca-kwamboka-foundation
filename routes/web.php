<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\{Donation, DonationOption, Page, PageSection, Post, SiteSetting};

Route::get('/preview/page/{slug}', function (string $slug) {
    $page = Page::where('slug', $slug)->firstOrFail();
    $sections = PageSection::where('page_id', $page->id)->where('is_enabled', true)->orderBy('sort_order')->get();
    $settings = SiteSetting::pluck('setting_value', 'setting_key')->toArray();

    return response()
        ->view('pages.show', compact('page', 'sections', 'settings'))
        ->header('X-Robots-Tag', 'noindex, nofollow');
})->middleware('signed')->name('pages.preview');

Route::get('/preview/post/{type}/{slug}', function (string $type, string $slug) {
    abort_unless(in_array($type, ['news', 'blog', 'article'], true), 404);
    $post = Post::where('type', $type)->where('slug', $slug)->firstOrFail();
    $settings = SiteSetting::pluck('setting_value', 'setting_key')->toArray();

    return response()
        ->view('pages.post', compact('post', 'settings'))
        ->header('X-Robots-Tag', 'noindex, nofollow');
})->middleware('signed')->name('posts.preview');

Route::get('/donate', function () {
    $page = Page::where('slug', 'donate')->where('status', 'published')->first();
    $sections = $page
        ? PageSection::where('page_id', $page->id)->where('is_enabled', true)->orderBy('sort_order')->get()
        : collect();
    $options = DonationOption::where('is_published', true)->orderBy('sort_order')->get();
    $settings = SiteSetting::pluck('setting_value', 'setting_key')->toArray();

    return view('pages.donate', compact('page', 'sections', 'options', 'settings'));
});

Route::post('/donate/pledge', function (Request $request) {
    $validated = $request->validate([
        'donor_name' => ['nullable', 'string', 'max:150'],
        'donor_email' => ['nullable', 'email', 'max:190'],
        'amount' => ['required', 'numeric', 'min:1', 'max:9999999999.99'],
        'currency' => ['nullable', 'string', 'max:10'],
        'donation_option_id' => ['nullable', 'integer', 'exists:donation_options,id'],
    ]);

    Donation::create([
        ...$validated,
        'status' => 'pledged',
        'currency' => $validated['currency'] ?? 'KES',
    ]);

    return redirect('/donate?pledged=1');
});
