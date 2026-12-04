@php
    use App\Support\ContentRenderer;

    $activeSections = array_values(array_filter(
        $sections ?? [],
        static fn (mixed $section): bool => is_array($section) && (bool) ($section['is_enabled'] ?? true),
    ));
    $hero = collect($activeSections)->firstWhere('section_type', 'hero');
    $homeContentSections = array_values(array_filter(
        $activeSections,
        static fn (array $section): bool => ($section['section_type'] ?? '') !== 'call_to_action',
    ));
    $homeCtaSections = array_values(array_filter(
        $activeSections,
        static fn (array $section): bool => ($section['section_type'] ?? '') === 'call_to_action',
    ));
    $pageHasSections = $activeSections !== [];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="/assets/site.css">
    <style>
        body { margin: 0; }
        .preview-ribbon { padding: 8px 18px; background: #e8f1fb; color: #17416f; font: 700 12px/1.4 Arial, sans-serif; letter-spacing: .04em; }
        .preview-empty-image { display: grid; min-height: 240px; place-items: center; padding: 24px; background: #edf3fa; color: #52657c; text-align: center; }
        .preview-body { min-height: 180px; }
        .section-feature-image, .section-story-image { display: block; width: min(100%, 1050px); max-height: 440px; margin: 0 auto 34px; border-radius: 38px 12px 34px 14px; object-fit: cover; }
        @media (max-width: 1120px) {
            .preview-document .nav-toggle { display: none; }
            .preview-document .main-nav { position: static; display: flex; max-height: none; flex-wrap: wrap; overflow: visible; padding: 8px 0; background: transparent; box-shadow: none; align-items: center; flex-direction: row; gap: 8px 16px; }
        }
    </style>
</head>
<body class="site-shell preview-document">
    <div class="preview-ribbon">UNSAVED PREVIEW</div>
    @include('partials.site-header')

    <main>
        @if ($contentKind === 'post')
            <article class="article-page">
                <p class="eyebrow">{{ ucfirst($type ?: 'article') }}</p>
                <h1>{{ $title ?: 'Story title' }}</h1>
                @if ($excerpt !== '')
                    <p class="lead">{{ $excerpt }}</p>
                @endif
                @if ($imageUrl)
                    <img class="article-cover" src="{{ $imageUrl }}" alt="">
                @endif
                <p class="article-date">Publication date appears when the story is published.</p>
                <div class="prose preview-body">{!! ContentRenderer::renderText($body) !!}</div>
            </article>
        @elseif ($slug === 'faqs')
            <section class="page-hero faq-page-hero">
                <p class="eyebrow">Good questions are welcome</p>
                <h1>{{ $title ?: 'Frequently asked questions' }}</h1>
                <p>{{ $excerpt ?: 'Find out more about our work, the communities we serve, and how you can help.' }}</p>
            </section>
            <section class="faq-page-content">
                @forelse ($faqs as $faq)
                    @if ($loop->first) <div class="faq-list"> @endif
                    <details class="faq-item" @if ($loop->first) open @endif>
                        <summary><span class="faq-question-number">{{ sprintf('%02d', $loop->iteration) }}</span><span>{{ $faq['question'] }}</span></summary>
                        <div class="faq-answer"><p>{!! nl2br(e($faq['answer']), false) !!}</p></div>
                    </details>
                    @if ($loop->last) </div> @endif
                @empty
                    <div class="faq-empty"><h2>We are here to help</h2><p>Our team can answer questions about our programmes, volunteering, and ways to support children and families.</p><span class="button button-primary">Ask us a question</span></div>
                @endforelse
                <aside class="faq-contact-note"><div><h2>Still curious?</h2><p>We would be happy to talk with you.</p></div><span class="button button-light">Contact us</span></aside>
            </section>
        @elseif ($slug === 'home' && $pageHasSections)
            @foreach ($homeContentSections as $section)
                @php
                    $sectionTitle = trim((string) ($section['title'] ?? ''));
                    $sectionBody = trim((string) ($section['body'] ?? ''));
                    $sectionEyebrow = trim((string) ($section['eyebrow'] ?? ''));
                    $sectionImage = $section['preview_image_url'] ?? null;
                    $linkLabel = trim((string) ($section['link_label'] ?? ''));
                    $linkUrl = trim((string) ($section['link_url'] ?? ''));
                @endphp

                @if (($section['section_type'] ?? '') === 'hero')
                    <section class="hero home-hero">
                        <div class="home-hero-copy">
                            <h1>{{ $sectionTitle ?: 'Home page title' }}</h1>
                            @if ($sectionBody !== '')
                                <p class="lead">{{ $sectionBody }}</p>
                            @endif
                            <div class="hero-actions">
                                <span class="button button-primary home-donate-button">Help a child thrive</span>
                                @if ($linkLabel !== '')
                                    <span class="home-text-link">{{ $linkLabel }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="home-hero-art">
                            <div class="home-photo-shape">
                                @if ($sectionImage ?: $imageUrl)
                                    <img src="{{ $sectionImage ?: $imageUrl }}" alt="">
                                @else
                                    <div class="preview-empty-image">Choose a hero image to preview it here.</div>
                                @endif
                            </div>
                        </div>
                    </section>
                @elseif (($section['section_type'] ?? '') === 'image_text')
                    <section class="intro-section home-intro {{ $sectionImage ? '' : 'intro-text-only' }}">
                        <div class="section-copy">
                            @if ($sectionEyebrow !== '') <p class="eyebrow">{{ $sectionEyebrow }}</p> @endif
                            @if ($sectionTitle !== '') <h2>{{ $sectionTitle }}</h2> @endif
                            @if ($sectionBody !== '')
                                <div class="prose">{!! ContentRenderer::renderText($sectionBody) !!}</div>
                            @endif
                            @if ($linkLabel !== '') <span class="text-link">{{ $linkLabel }} <span>→</span></span> @endif
                        </div>
                        @if ($sectionImage) <img class="intro-image" src="{{ $sectionImage }}" alt="{{ $sectionTitle }}"> @endif
                    </section>
                @elseif (($section['section_type'] ?? '') === 'feature_cards')
                    @php
                        $items = [];
                        foreach (preg_split('/\R/u', $sectionBody) ?: [] as $line) {
                            $parts = array_map('trim', explode('|', $line, 3));
                            if (($parts[0] ?? '') !== '') {
                                $items[] = ['title' => $parts[0], 'body' => $parts[1] ?? '', 'url' => $parts[2] ?? ''];
                            }
                        }
                        $missionIndex = 0;
                        foreach ($items as $index => $item) {
                            if (stripos($item['title'], 'mission') !== false) {
                                $missionIndex = $index;
                                break;
                            }
                        }
                        $isCauseCards = count($items) > 3;
                        if ($isCauseCards) {
                            foreach ($items as &$item) {
                                $causeSlug = preg_match('~^page/([a-z0-9-]+)$~', $item['url'], $match) ? $match[1] : '';
                                $cause = collect($causes)->firstWhere('slug', $causeSlug);
                                $item['image_url'] = $cause['image_url'] ?? null;
                            }
                            unset($item);
                        }
                    @endphp
                    @if ($isCauseCards)
                        <section class="home-programmes">
                            <h2 class="programmes-title">{{ $sectionTitle ?: 'Our Causes' }}</h2>
                            @if ($sectionImage) <img class="section-feature-image" src="{{ $sectionImage }}" alt="{{ $sectionTitle }}"> @endif
                            @php
                                $causeCards = array_slice($items, 0, 3);
                            @endphp
                            <div class="cause-collage">
                                @if (isset($causeCards[0]))
                                    <a class="cause-collage-main" href="/{{ ltrim($causeCards[0]['url'], '/') }}">
                                        @if ($causeCards[0]['image_url']) <img src="{{ $causeCards[0]['image_url'] }}" alt=""> @endif
                                        <span class="cause-collage-title">{{ $causeCards[0]['title'] }}</span>
                                        <span class="cause-collage-arrow" aria-hidden="true">↗</span>
                                    </a>
                                @endif
                                @if (count($causeCards) > 1)
                                    <div class="cause-collage-side">
                                        @foreach (array_slice($causeCards, 1) as $index => $item)
                                            <a class="cause-collage-small cause-collage-small-{{ $index + 1 }}" href="/{{ ltrim($item['url'], '/') }}">
                                                @if ($item['image_url']) <img src="{{ $item['image_url'] }}" alt=""> @endif
                                                <span class="cause-collage-title">{{ $item['title'] }}</span>
                                                <span class="cause-collage-arrow" aria-hidden="true">↗</span>
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            <a class="text-link programmes-more-link" href="/causes">Explore all causes <span>→</span></a>
                        </section>
                    @else
                        <section class="home-purpose">
                            @if ($sectionImage) <img class="section-feature-image" src="{{ $sectionImage }}" alt="{{ $sectionTitle }}"> @endif
                            <div class="purpose-heading"><h2>Our mission</h2></div>
                            <div class="purpose-layout">
                                @if (isset($items[$missionIndex]))
                                    <article class="purpose-mission">
                                        <span class="purpose-quote" aria-hidden="true">“</span>
                                        <p class="purpose-mission-copy">{{ $items[$missionIndex]['body'] }}</p>
                                    </article>
                                @endif
                                <div class="purpose-principles">
                                    @foreach ($items as $index => $item)
                                        @if ($index !== $missionIndex)
                                            <article class="purpose-principle">
                                                <h3>{{ $item['title'] }}</h3>
                                                @if ($item['body'] !== '') <p>{{ $item['body'] }}</p> @endif
                                            </article>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        </section>
                    @endif
                @elseif (($section['section_type'] ?? '') === 'call_to_action')
                    <section class="donate-banner">
                        <div>
                            @if ($sectionEyebrow !== '') <p class="eyebrow">{{ $sectionEyebrow }}</p> @endif
                            <h2>{{ $sectionTitle }}</h2>
                            @if ($sectionBody !== '') <p>{{ $sectionBody }}</p> @endif
                        </div>
                        @if ($linkLabel !== '') <span class="button button-light">{{ $linkLabel }}</span> @endif
                    </section>
                @else
                    <section class="prose page-content section-story">
                        @if ($sectionEyebrow !== '') <p class="eyebrow">{{ $sectionEyebrow }}</p> @endif
                        @if ($sectionTitle !== '') <h2>{{ $sectionTitle }}</h2> @endif
                        @if ($sectionImage) <img class="section-story-image" src="{{ $sectionImage }}" alt="{{ $sectionTitle }}"> @endif
                        {!! ContentRenderer::renderText($sectionBody) !!}
                    </section>
                @endif
            @endforeach
            @if ($posts !== [])
                <section class="news-section">
                    <div class="section-heading"><p class="eyebrow">Updates</p><h2>Latest news &amp; stories</h2></div>
                    <div class="editorial-list">
                        @foreach ($posts as $post)
                            <article class="editorial-item editorial-item-with-image">
                                @if ($post['image_url']) <img src="{{ $post['image_url'] }}" alt=""> @endif
                                <div class="editorial-item-copy">
                                    <p class="eyebrow">{{ ucfirst($post['type']) }}</p>
                                    <h3>{{ $post['title'] }}</h3>
                                    @if ($post['excerpt']) <p>{{ $post['excerpt'] }}</p> @endif
                                    <span class="text-link">Read more <span>→</span></span>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
            @foreach ($homeCtaSections as $section)
                <section class="donate-banner home-donate-banner">
                    <div>
                        @if ($section['eyebrow'] ?? '') <p class="eyebrow">{{ $section['eyebrow'] }}</p> @endif
                        <h2>{{ $section['title'] }}</h2>
                        @if ($section['body'] ?? '') <p>{{ $section['body'] }}</p> @endif
                    </div>
                    @if ($section['link_label'] ?? '') <span class="button button-light">{{ $section['link_label'] }}</span> @endif
                </section>
            @endforeach
        @else
            @if ($hero)
                @php
                    $heroImage = ($hero['preview_image_url'] ?? null) ?: $imageUrl;
                    $heroTitle = trim((string) ($hero['title'] ?? '')) ?: $title;
                    $heroBody = trim((string) ($hero['body'] ?? ''));
                @endphp
                <section class="hero {{ $heroImage ? '' : 'hero-copy-only' }}">
                    <div class="hero-copy">
                        @if (! empty($hero['eyebrow'])) <p class="eyebrow">{{ $hero['eyebrow'] }}</p> @endif
                        <h1>{{ $heroTitle ?: 'Page title' }}</h1>
                        @if ($heroBody !== '') <p class="lead">{{ $heroBody }}</p> @endif
                        <span class="button button-ghost">Donate</span>
                    </div>
                    @if ($heroImage) <div class="hero-image"><img src="{{ $heroImage }}" alt=""></div> @endif
                </section>
            @elseif (! $pageHasSections && $imageUrl && $excerpt !== '')
                <section class="programme-hero">
                    <div class="programme-hero-media"><img src="{{ $imageUrl }}" alt=""></div>
                    <div class="programme-hero-copy">
                        @if ($slug === 'events-news') <p class="eyebrow">Stories &amp; updates</p> @endif
                        @if ($slug === 'gallery') <p class="eyebrow">Our community</p> @endif
                        @if ($slug === 'contacts') <p class="eyebrow">Get involved</p> @endif
                        <h1>{{ $title ?: 'Page title' }}</h1>
                        <p>{{ $excerpt }}</p>
                    </div>
                </section>
            @else
                <section class="page-hero story-page-hero">
                    @if ($slug === 'events-news') <p class="eyebrow">Stories &amp; updates</p> @endif
                    @if ($slug === 'gallery') <p class="eyebrow">Our community</p> @endif
                    @if ($slug === 'contacts') <p class="eyebrow">Get involved</p> @endif
                    @if ($slug === 'donate') <p class="eyebrow">Ways to give</p> @endif
                    <h1>{{ $title ?: 'Page title' }}</h1>
                    @if ($excerpt !== '') <p>{{ $excerpt }}</p> @endif
                </section>
            @endif

            @if ($pageHasSections)
                @foreach ($activeSections as $section)
                    @php
                        $sectionTitle = trim((string) ($section['title'] ?? ''));
                        $sectionBody = trim((string) ($section['body'] ?? ''));
                        $sectionEyebrow = trim((string) ($section['eyebrow'] ?? ''));
                        $sectionImage = $section['preview_image_url'] ?? null;
                        $linkLabel = trim((string) ($section['link_label'] ?? ''));
                    @endphp
                    @if (($section['section_type'] ?? '') === 'hero')
                        @continue
                    @elseif (($section['section_type'] ?? '') === 'image_text')
                        <section class="intro-section {{ $sectionImage ? '' : 'intro-text-only' }}">
                            <div class="section-copy">
                                @if ($sectionEyebrow !== '') <p class="eyebrow">{{ $sectionEyebrow }}</p> @endif
                                @if ($sectionTitle !== '') <h2>{{ $sectionTitle }}</h2> @endif
                                <div class="prose">{!! ContentRenderer::renderText($sectionBody) !!}</div>
                                @if ($linkLabel !== '') <span class="text-link">{{ $linkLabel }} <span>→</span></span> @endif
                            </div>
                            @if ($sectionImage) <img class="intro-image" src="{{ $sectionImage }}" alt="{{ $sectionTitle }}"> @endif
                        </section>
                    @elseif (($section['section_type'] ?? '') === 'feature_cards')
                        <section class="editorial-section page-content">
                            <div class="section-heading">
                                @if ($sectionEyebrow !== '') <p class="eyebrow">{{ $sectionEyebrow }}</p> @endif
                                @if ($sectionTitle !== '') <h2>{{ $sectionTitle }}</h2> @endif
                            </div>
                            @if ($sectionImage) <img class="section-feature-image" src="{{ $sectionImage }}" alt="{{ $sectionTitle }}"> @endif
                            <div class="editorial-list">
                                @foreach (preg_split('/\R/u', $sectionBody) ?: [] as $index => $line)
                                    @php
                                        $parts = array_map('trim', explode('|', $line, 3));
                                    @endphp
                                    @if (($parts[0] ?? '') !== '')
                                        <article class="editorial-item">
                                            <span class="editorial-number">{{ sprintf('%02d', $index + 1) }}</span>
                                            <div class="editorial-item-copy">
                                                <h3>{{ $parts[0] }}</h3>
                                                @if (! empty($parts[1])) <p>{{ $parts[1] }}</p> @endif
                                            </div>
                                        </article>
                                    @endif
                                @endforeach
                            </div>
                        </section>
                    @elseif (($section['section_type'] ?? '') === 'call_to_action')
                        <section class="donate-banner">
                            <div>
                                @if ($sectionEyebrow !== '') <p class="eyebrow">{{ $sectionEyebrow }}</p> @endif
                                <h2>{{ $sectionTitle }}</h2>
                                @if ($sectionBody !== '') <p>{{ $sectionBody }}</p> @endif
                            </div>
                            @if ($linkLabel !== '') <span class="button button-light">{{ $linkLabel }}</span> @endif
                        </section>
                    @elseif (($section['section_type'] ?? '') === 'profile')
                        <section class="page-content board-section">
                            <div class="board-list">
                                <article class="board-card">
                                    @if ($sectionImage) <img class="board-portrait" src="{{ $sectionImage }}" alt=""> @endif
                                    <div class="board-card-body">
                                        @if ($sectionEyebrow !== '') <p class="board-role">{{ $sectionEyebrow }}</p> @endif
                                        <h2>{{ $sectionTitle }}</h2>
                                        @if ($sectionBody !== '') <p>{{ $sectionBody }}</p> @endif
                                    </div>
                                </article>
                            </div>
                        </section>
                    @elseif (($section['section_type'] ?? '') === 'donation_options')
                        <section class="page-content donation-section">
                            <div class="section-heading">
                                @if ($sectionEyebrow !== '') <p class="eyebrow">{{ $sectionEyebrow }}</p> @endif
                                <h2>{{ $sectionTitle }}</h2>
                            </div>
                            <div class="prose">{!! ContentRenderer::renderText($sectionBody) !!}</div>
                            <p class="donation-note">The Foundation is currently unable to provide tax-deductible receipts.</p>
                        </section>
                    @else
                        <section class="prose page-content section-story">
                            @if ($sectionEyebrow !== '') <p class="eyebrow">{{ $sectionEyebrow }}</p> @endif
                            @if ($sectionTitle !== '') <h2>{{ $sectionTitle }}</h2> @endif
                            @if ($sectionImage) <img class="section-story-image" src="{{ $sectionImage }}" alt="{{ $sectionTitle }}"> @endif
                            {!! ContentRenderer::renderText($sectionBody) !!}
                        </section>
                    @endif
                @endforeach
            @elseif ($body !== '')
                <section class="{{ $imageUrl && $excerpt !== '' ? 'programme-story' : 'story-page-content' }}">
                    <div class="prose preview-body">{!! ContentRenderer::renderText($body) !!}</div>
                </section>
            @endif

            @if ($slug === 'gallery')
                <section class="page-content">
                    @forelse ($galleryItems as $item)
                        @if ($loop->first) <div class="gallery-grid"> @endif
                        <figure>
                            @if ($item['image_url']) <img src="{{ $item['image_url'] }}" alt="{{ $item['alt_text'] }}"> @endif
                            <figcaption>
                                <strong>{{ $item['title'] }}</strong>
                                @if ($item['caption']) <span>{{ $item['caption'] }}</span> @endif
                            </figcaption>
                        </figure>
                        @if ($loop->last) </div> @endif
                    @empty
                        <div class="empty-state"><h2>Gallery coming soon</h2><p>Foundation photos will be added here.</p></div>
                    @endforelse
                </section>
            @elseif ($slug === 'events-news')
                <section class="page-content">
                    @forelse ($posts as $post)
                        @if ($loop->first) <div class="editorial-list"> @endif
                        <article class="editorial-item editorial-item-with-image">
                            @if ($post['image_url']) <img src="{{ $post['image_url'] }}" alt=""> @endif
                            <div class="editorial-item-copy">
                                <p class="eyebrow">{{ ucfirst($post['type']) }}</p>
                                <h2>{{ $post['title'] }}</h2>
                                @if ($post['excerpt']) <p>{{ $post['excerpt'] }}</p> @endif
                                <span class="text-link">Read more <span>→</span></span>
                            </div>
                        </article>
                        @if ($loop->last) </div> @endif
                    @empty
                        <div class="empty-state"><h2>Stories coming soon</h2><p>Check back for updates from the foundation.</p></div>
                    @endforelse
                </section>
            @elseif ($slug === 'our-causes')
                <section class="page-content">
                    @forelse ($causes as $cause)
                        @if ($loop->first) <div class="editorial-list"> @endif
                        <article class="editorial-item editorial-item-with-image">
                            @if ($cause['image_url']) <img src="{{ $cause['image_url'] }}" alt=""> @endif
                            <div class="editorial-item-copy">
                                <h2>{{ $cause['title'] }}</h2>
                                @if ($cause['excerpt']) <p>{{ $cause['excerpt'] }}</p> @endif
                                <span class="text-link">Read more <span>→</span></span>
                            </div>
                        </article>
                        @if ($loop->last) </div> @endif
                    @empty
                        <div class="empty-state"><h2>Programme information coming soon</h2></div>
                    @endforelse
                </section>
            @elseif ($slug === 'contacts')
                <section class="contact-layout">
                    <div>
                        @if ($siteDetails['contact_email'] ?? '')
                            <p><a href="mailto:{{ $siteDetails['contact_email'] }}">{{ $siteDetails['contact_email'] }}</a></p>
                        @endif
                        @if ($siteDetails['contact_phone'] ?? '')
                            <p><a href="tel:{{ preg_replace('/[^0-9+]/', '', $siteDetails['contact_phone']) }}">{{ $siteDetails['contact_phone'] }}</a></p>
                        @endif
                    </div>
                    <form class="contact-form">
                        <label>Your name<input name="name" disabled></label>
                        <label>Email address<input name="email" type="email" disabled></label>
                        <label>Subject<input name="subject" disabled></label>
                        <label>Your message<textarea name="message" rows="6" disabled></textarea></label>
                        <button class="button button-primary" type="button">Send message</button>
                    </form>
                </section>
            @elseif ($slug === 'donate')
                @if ($donationOptions !== [])
                    <section class="page-content">
                        <div class="section-heading"><p class="eyebrow">Ways to give</p><h2>Choose an option</h2></div>
                        <div class="editorial-list">
                            @foreach ($donationOptions as $index => $option)
                                <article class="editorial-item">
                                    <span class="editorial-number">{{ sprintf('%02d', $index + 1) }}</span>
                                    <div class="editorial-item-copy">
                                        <h3>{{ $option['title'] }}</h3>
                                        <p>{{ $option['description'] }}</p>
                                        @if ($option['suggested_amount'])
                                            <span class="text-link">Support for {{ number_format((float) $option['suggested_amount'], 0) }} {{ $option['currency'] }}</span>
                                        @else
                                            <span class="text-link">Ask how to give</span>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif
                <section class="contact-layout">
                    <form class="contact-form">
                        <h2>Record a giving pledge</h2>
                        <label>Your name (optional)<input name="donor_name" disabled></label>
                        <label>Email (optional)<input name="donor_email" type="email" disabled></label>
                        <label>Amount (KES)<input name="amount" type="number" disabled></label>
                        <button class="button button-primary" type="button">Record pledge</button>
                    </form>
                </section>
                <section class="donate-banner"><div><h2>Contact the Foundation</h2><p>We will guide you through the available giving options.</p></div><span class="button button-light">Get in touch</span></section>
            @endif
        @endif
    </main>
    @include('partials.site-footer')
</body>
</html>
