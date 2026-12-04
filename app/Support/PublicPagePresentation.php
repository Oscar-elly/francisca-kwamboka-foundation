<?php

namespace App\Support;

final class PublicPagePresentation
{
    private const PUBLIC_PATHS = [
        'home' => '/',
        'our-causes' => '/causes',
        'events-news' => '/news',
        'gallery' => '/gallery',
        'contacts' => '/contact',
        'donate' => '/donate',
    ];

    private const PAGE_IMAGE_FALLBACKS = [
        'health-education' => 'assets/images/cause-2a.jpg',
        'youth-women-empowerment' => 'assets/images/about.jpg',
        'girlie-camp' => 'assets/images/camp1.jpg',
        'sexual-gender-based-violence' => 'assets/images/cause-1a.jpg',
        'mentorship' => 'assets/images/cause-5.jpg',
        'scholarships' => 'assets/images/cause-6a.jpg',
    ];

    private const HERO_IMAGE_FALLBACKS = [
        'home' => 'assets/images/Slider_1A.jpg',
        'youth-women-empowerment' => 'assets/images/slide-sliders-2.jpg',
    ];

    public static function pathForSlug(string $slug): string
    {
        return self::PUBLIC_PATHS[$slug] ?? '/page/' . rawurlencode($slug);
    }

    public static function pageImageForSlug(string $slug, ?string $imagePath = null): ?string
    {
        $imagePath = trim((string) $imagePath);

        return $imagePath !== '' ? $imagePath : (self::PAGE_IMAGE_FALLBACKS[$slug] ?? null);
    }

    public static function heroImageForSlug(string $slug, ?string $imagePath = null): ?string
    {
        $imagePath = trim((string) $imagePath);
        if ($imagePath !== '') {
            return $imagePath;
        }

        return self::HERO_IMAGE_FALLBACKS[$slug]
            ?? self::PAGE_IMAGE_FALLBACKS[$slug]
            ?? null;
    }
}
