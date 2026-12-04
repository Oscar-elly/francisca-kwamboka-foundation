@extends('layouts.site')
@section('title', $page->title ?? 'Donate')
@section('description', $page->excerpt)
@section('content')
@php
    use App\Support\ContentRenderer;
    use Illuminate\Support\Facades\Storage;

    $hero = $sections->firstWhere('section_type', 'hero');
    $mediaUrl = static function (?string $path): ?string {
        if (blank($path)) {
            return null;
        }

        return str_starts_with($path, 'assets/') ? asset($path) : Storage::url($path);
    };
    $siteLink = static function (?string $path): ?string {
        if (blank($path)) {
            return null;
        }

        return preg_match('~^[a-z][a-z0-9+.-]*:~i', $path)
            ? $path
            : '/' . ltrim($path, '/');
    };
@endphp
@if ($hero)
    @php($heroImage = $mediaUrl($hero->image_path ?: $page->image_path))
    <section class="hero {{ $heroImage ? '' : 'hero-copy-only' }}">
        <div class="hero-copy">
            @if ($hero->eyebrow)<p class="eyebrow">{{ $hero->eyebrow }}</p>@endif
            <h1>{{ $hero->title ?: $page->title }}</h1>
            @if ($hero->body)<p class="lead">{{ $hero->body }}</p>@endif
            <div class="hero-actions">
                @if ($hero->link_label && $hero->link_url)
                    <a class="button button-light" href="{{ $siteLink($hero->link_url) }}">{{ $hero->link_label }}</a>
                @endif
                <a class="button button-ghost" href="/donate">Donate</a>
            </div>
        </div>
        @if ($heroImage)<div class="hero-image"><img src="{{ $heroImage }}" alt=""></div>@endif
    </section>
@else
    @php($pageImage = $mediaUrl($page->image_path))
    @if ($sections->isEmpty() && $pageImage && $page->excerpt)
        <section class="programme-hero">
            <div class="programme-hero-media"><img src="{{ $pageImage }}" alt=""></div>
            <div class="programme-hero-copy">
                <p class="eyebrow">Ways to give</p>
                <h1>{{ $page->title ?? 'Donate' }}</h1>
                <p>{{ $page->excerpt }}</p>
            </div>
        </section>
    @else
        <section class="page-hero">
            <p class="eyebrow">Ways to give</p>
            <h1>{{ $page->title ?? 'Donate' }}</h1>
            @if ($page->excerpt)<p>{{ $page->excerpt }}</p>@endif
        </section>
    @endif
@endif
@foreach ($sections as $section)
    @continue($section->section_type === 'hero')
    @php($sectionImage = $mediaUrl($section->image_path))
    @if ($section->section_type === 'image_text')
        <section class="intro-section {{ $sectionImage ? '' : 'intro-text-only' }}">
            <div class="section-copy">
                @if ($section->eyebrow)<p class="eyebrow">{{ $section->eyebrow }}</p>@endif
                @if ($section->title)<h2>{{ $section->title }}</h2>@endif
                @if ($section->body)<div class="prose">{!! ContentRenderer::renderText($section->body) !!}</div>@endif
                @if ($section->link_label && $section->link_url)
                    <a class="text-link" href="{{ $siteLink($section->link_url) }}">{{ $section->link_label }} <span>→</span></a>
                @endif
            </div>
            @if ($sectionImage)<img class="intro-image" src="{{ $sectionImage }}" alt="{{ $section->title }}">@endif
        </section>
    @elseif ($section->section_type === 'feature_cards')
        <section class="editorial-section page-content">
            <div class="section-heading">
                @if ($section->eyebrow)<p class="eyebrow">{{ $section->eyebrow }}</p>@endif
                @if ($section->title)<h2>{{ $section->title }}</h2>@endif
            </div>
            @if ($sectionImage)<img class="section-feature-image" src="{{ $sectionImage }}" alt="{{ $section->title }}">@endif
            <div class="editorial-list">
                @foreach (preg_split('/\R/u', (string) $section->body) ?: [] as $index => $line)
                    @php($parts = array_map('trim', explode('|', $line, 3)))
                    @if (($parts[0] ?? '') !== '')
                        <article class="editorial-item">
                            <span class="editorial-number">{{ sprintf('%02d', $index + 1) }}</span>
                            <div class="editorial-item-copy">
                                <h3>{{ $parts[0] }}</h3>
                                @if (! empty($parts[1]))<p>{{ $parts[1] }}</p>@endif
                            </div>
                        </article>
                    @endif
                @endforeach
            </div>
        </section>
    @elseif ($section->section_type === 'call_to_action')
        <section class="donate-banner">
            <div>
                @if ($section->eyebrow)<p class="eyebrow">{{ $section->eyebrow }}</p>@endif
                <h2>{{ $section->title }}</h2>
                @if ($section->body)<p>{{ $section->body }}</p>@endif
            </div>
            @if ($section->link_label && $section->link_url)
                <a class="button button-light" href="{{ $siteLink($section->link_url) }}">{{ $section->link_label }}</a>
            @endif
        </section>
    @elseif ($section->section_type === 'profile')
        <section class="page-content board-section">
            <div class="board-list">
                <article class="board-card">
                    @if ($sectionImage)<img class="board-portrait" src="{{ $sectionImage }}" alt="Portrait of {{ $section->title }}">@endif
                    <div class="board-card-body">
                        @if ($section->eyebrow)<p class="board-role">{{ $section->eyebrow }}</p>@endif
                        <h2>{{ $section->title }}</h2>
                        @if ($section->body)<p>{{ $section->body }}</p>@endif
                    </div>
                </article>
            </div>
        </section>
    @else
        <section class="prose page-content section-story">
            @if ($section->eyebrow)<p class="eyebrow">{{ $section->eyebrow }}</p>@endif
            @if ($section->title)<h2>{{ $section->title }}</h2>@endif
            @if ($sectionImage)<img class="section-story-image" src="{{ $sectionImage }}" alt="{{ $section->title }}">@endif
            {!! ContentRenderer::renderText($section->body ?? '') !!}
        </section>
    @endif
@endforeach
@if ($options->isNotEmpty())
<section class="page-content">
    <div class="section-heading"><p class="eyebrow">Ways to give</p><h2>Choose an option</h2></div>
    <div class="editorial-list">
    @foreach ($options as $option)
        <article class="editorial-item">
            <span class="editorial-number">{{ sprintf('%02d', $loop->iteration) }}</span>
            <div class="editorial-item-copy">
                <h3>{{ $option->title }}</h3>
                <p>{{ $option->description }}</p>
                @if ($option->suggested_amount)
                    <a class="text-link" href="/contact?subject={{ urlencode('Donate: '.$option->title) }}">Support for {{ number_format($option->suggested_amount, 0) }} {{ $option->currency }} <span>&rarr;</span></a>
                @else
                    <a class="text-link" href="/contact?subject={{ urlencode('Donate: '.$option->title) }}">Ask how to give <span>&rarr;</span></a>
                @endif
            </div>
        </article>
    @endforeach
    </div>
</section>
@endif
<section class="contact-layout">
    @if (request('pledged'))
        <div class="alert alert-success">Thank you. Your pledge has been recorded. The Foundation will follow up about payment arrangements.</div>
    @endif
    <form class="contact-form" method="post" action="/donate/pledge">
        @csrf
        <h2>Record a giving pledge</h2>
        <label>Your name (optional)<input name="donor_name" maxlength="150" value="{{ old('donor_name') }}"></label>
        <label>Email (optional)<input name="donor_email" type="email" maxlength="190" value="{{ old('donor_email') }}"></label>
        <label>Amount (KES)<input name="amount" type="number" min="1" step="0.01" required value="{{ old('amount') }}"></label>
        <label>Giving option
            <select name="donation_option_id">
                <option value="">General support</option>
                @foreach ($options as $option)
                    <option value="{{ $option->id }}" @selected(old('donation_option_id') == $option->id)>{{ $option->title }}</option>
                @endforeach
            </select>
        </label>
        <input type="hidden" name="currency" value="KES">
        <button class="button button-primary" type="submit">Record pledge</button>
    </form>
</section>
<section class="donate-banner"><div><h2>Contact the Foundation</h2><p>We will guide you through the available giving options.</p></div><a class="button button-light" href="/contact">Get in touch</a></section>
@endsection
