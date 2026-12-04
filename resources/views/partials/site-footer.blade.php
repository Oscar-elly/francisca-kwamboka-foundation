@php($settings = $settings ?? [])
@php($siteName = $settings['site_name'] ?? 'Francisca Kwamboka Foundation')
@php($logoPath = $settings['logo_path'] ?? 'assets/images/fkf-logo.png')
@php($logoUrl = \App\Support\PreviewMedia::url($logoPath))

<footer class="site-footer">
    <div class="footer-about">
        <a class="brand brand-footer" href="/">
            @if ($logoUrl)<img src="{{ $logoUrl }}" alt="{{ $siteName }}">@endif
        </a>
        <p>{{ $settings['office_locations'] ?? 'Kisii, Nyamira and Machakos' }}</p>
        @if (! empty($settings['postal_address']))
            <p>{{ $settings['postal_address'] }}</p>
        @endif
    </div>
    <div>
        <h2>Explore</h2>
        <a href="/page/our-journey">Our Journey</a>
        <a href="/page/fkf-board">FKF Board</a>
        <a href="/causes">Our Causes</a>
        <a href="/news">Events &amp; News</a>
        <a href="/blog">Blog</a>
        <a href="/articles">Articles</a>
        <a href="/gallery">Gallery</a>
        <a href="/page/faqs">FAQ's</a>
    </div>
    <div>
        <h2>Get involved</h2>
        <a href="/donate">Donate</a>
        <a href="/contact">Contacts</a>
        @if (! empty($settings['contact_email']))
            <a href="mailto:{{ $settings['contact_email'] }}">{{ $settings['contact_email'] }}</a>
        @endif
        @if (! empty($settings['contact_phone']))
            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $settings['contact_phone']) }}">{{ $settings['contact_phone'] }}</a>
        @endif
    </div>
    <div class="footer-bottom">&copy; {{ date('Y') }} {{ $siteName }}.</div>
</footer>
