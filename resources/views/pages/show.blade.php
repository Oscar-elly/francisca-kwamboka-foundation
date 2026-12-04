@extends('layouts.site')
@section('title', $page->title)
@section('description', $page->excerpt)
@section('content')
@php

    $mediaUrl = static function (?string $path): ?string {
        if (blank($path)) return null;
        return str_starts_with($path, 'assets/') || str_starts_with($path, 'uploads/')
            ? asset($path)
            : \Illuminate\Support\Facades\Storage::url($path);
    };
    $siteLink = static function (?string $path): ?string {
        if (blank($path)) return null;
        return preg_match('~^(https?://|mailto:|tel:)~i', $path)
            ? $path
            : '/' . ltrim($path, '/');
    };
    $hero = $sections->firstWhere('section_type', 'hero');
@endphp

@if ($hero)
    <section class="hero">
        <div class="hero-copy">
            @if ($hero->eyebrow)<p class="eyebrow">{{ $hero->eyebrow }}</p>@endif
            <h1>{{ $hero->title ?: $page->title }}</h1>
            @if ($hero->body)<p class="lead">{{ $hero->body }}</p>@elseif($page->excerpt)<p class="lead">{{ $page->excerpt }}</p>@endif
            @if ($hero->link_label && $hero->link_url)
                <div class="hero-actions"><a class="button button-primary" href="{{ $siteLink($hero->link_url) }}">{{ $hero->link_label }}</a></div>
            @endif
        </div>
        @if ($hero->image_path)
            <div class="hero-image"><img src="{{ $mediaUrl($hero->image_path) }}" alt="{{ $hero->title }}"></div>
        @elseif ($page->image_path)
            <div class="hero-image"><img src="{{ $mediaUrl($page->image_path) }}" alt="{{ $page->title }}"></div>
        @endif
    </section>
@else
    <section class="page-hero">
        <p class="eyebrow">Francisca Kwamboka Foundation</p>
        <h1>{{ $page->title }}</h1>
        @if ($page->excerpt)<p>{{ $page->excerpt }}</p>@endif
    </section>
@endif

{{-- The original page body is independent of added sections and must remain visible. --}}
@if (filled($page->body))
    <section class="page-content section-story">
        <div class="prose">{!! \App\Support\ContentRenderer::renderText($page->body) !!}</div>
    </section>
@endif

@foreach ($sections as $section)
    @continue($section->section_type === 'hero')
    @php
        $sectionImage = $mediaUrl($section->image_path);
        $sectionTitle = trim((string) $section->title);
        $sectionBody = (string) ($section->body ?? '');
    @endphp

    @if ($section->section_type === 'call_to_action')
        <section class="donate-banner">
            <div>
                @if ($section->eyebrow)<p class="eyebrow">{{ $section->eyebrow }}</p>@endif
                <h2>{{ $sectionTitle }}</h2>
                @if ($sectionBody)<p>{{ $sectionBody }}</p>@endif
            </div>
            @if ($section->link_label && $section->link_url)
                <a class="button button-light" href="{{ $siteLink($section->link_url) }}">{{ $section->link_label }}</a>
            @endif
        </section>
    @elseif ($section->section_type === 'feature_cards')
        <section class="editorial-section page-content">
            <div class="section-heading">
                @if ($section->eyebrow)<p class="eyebrow">{{ $section->eyebrow }}</p>@endif
                @if ($sectionTitle)<h2>{{ $sectionTitle }}</h2>@endif
            </div>
            @if ($sectionImage)<img class="section-feature-image" src="{{ $sectionImage }}" alt="{{ $sectionTitle }}">@endif
            <div class="editorial-list">
                @foreach (preg_split('/\R/u', $sectionBody) ?: [] as $index => $line)
                    @php($parts = array_map('trim', explode('|', $line, 3)))
                    @if (($parts[0] ?? '') !== '')
                        <article class="editorial-item">
                            <span class="editorial-number">{{ sprintf('%02d', $index + 1) }}</span>
                            <div class="editorial-item-copy">
                                <h3>{{ $parts[0] }}</h3>
                                @if (!empty($parts[1]))<p>{{ $parts[1] }}</p>@endif
                                @if (!empty($parts[2]))<a class="text-link" href="{{ $siteLink($parts[2]) }}">Learn more <span>→</span></a>@endif
                            </div>
                        </article>
                    @endif
                @endforeach
            </div>
        </section>
    @elseif ($section->section_type === 'profile')
        <section class="page-content board-section">
            <article class="board-card">
                @if ($sectionImage)<img class="board-portrait" src="{{ $sectionImage }}" alt="Portrait of {{ $sectionTitle }}">@endif
                <div class="board-card-body">
                    @if ($section->eyebrow)<p class="board-role">{{ $section->eyebrow }}</p>@endif
                    <h2>{{ $sectionTitle }}</h2>
                    @if ($sectionBody)<div class="prose">{!! \\App\\Support\\ContentRenderer::renderText($sectionBody) !!}</div>@endif
                </div>
            </article>
        </section>
    @else
        <section class="page-content section-story {{ $sectionImage ? 'section-story-with-image' : '' }}">
            @if ($section->eyebrow)<p class="eyebrow">{{ $section->eyebrow }}</p>@endif
            @if ($sectionTitle)<h2>{{ $sectionTitle }}</h2>@endif
            @if ($sectionImage)<img class="intro-image" src="{{ $sectionImage }}" alt="{{ $sectionTitle }}">@endif
            @if ($sectionBody)<div class="prose">{!! \\App\\Support\\ContentRenderer::renderText($sectionBody) !!}</div>@endif
            @if ($section->link_label && $section->link_url)
                <a class="text-link" href="{{ $siteLink($section->link_url) }}">{{ $section->link_label }} <span>→</span></a>
            @endif
        </section>
    @endif
@endforeach
@endsection
