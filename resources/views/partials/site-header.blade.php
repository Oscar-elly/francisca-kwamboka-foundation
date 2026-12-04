@php($settings = $settings ?? [])
@php($siteName = $settings['site_name'] ?? 'Francisca Kwamboka Foundation')
@php($logoPath = $settings['logo_path'] ?? 'assets/images/fkf-logo.png')
@php($logoUrl = \App\Support\PreviewMedia::url($logoPath))

<header class="site-header">
    <a class="brand" href="/" aria-label="{{ $siteName }}">
        @if ($logoUrl)<img src="{{ $logoUrl }}" alt="{{ $siteName }}">@endif
    </a>
    <button class="nav-toggle" aria-label="Toggle navigation" aria-expanded="false">&equiv;</button>
    <nav class="main-nav" aria-label="Main navigation">
        <a href="/">Home</a>
        <details class="nav-group">
            <summary>About</summary>
            <div class="nav-menu">
                <a href="/page/our-journey">Our Journey</a>
                <a href="/page/fkf-board">FKF Board</a>
            </div>
        </details>
        <details class="nav-group">
            <summary>Our Causes</summary>
            <div class="nav-menu">
                <a href="/page/health-education">Health &amp; Education</a>
                <a href="/page/youth-women-empowerment">Youth &amp; Women Empowerment</a>
                <a href="/page/girlie-camp">Girlie Camp</a>
                <a href="/page/sexual-gender-based-violence">Sexual &amp; Gender Based Violence</a>
                <a href="/page/mentorship">Mentorship</a>
                <a href="/page/scholarships">Scholarships</a>
            </div>
        </details>
        <details class="nav-group">
            <summary>Stories</summary>
            <div class="nav-menu">
                <a href="/news">Events &amp; News</a>
                <a href="/blog">Blog</a>
                <a href="/articles">Articles</a>
            </div>
        </details>
        <a href="/gallery">Gallery</a>
        <a href="/contact">Contacts</a>
        <a href="/page/faqs">FAQ's</a>
        <a class="nav-cta" href="/donate">Donate</a>
    </nav>
</header>
