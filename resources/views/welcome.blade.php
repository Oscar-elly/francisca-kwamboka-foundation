@extends('layouts.site')

@section('title', 'Safe Spaces for women and children to thrive')
@section('description', 'Francisca Kwamboka Foundation supports children, women, and young people.')

@section('content')
<section class="hero home-hero">
    <div class="home-hero-copy">
        <h1>Safe Spaces for women and children to thrive</h1>
        <p class="lead">We inspire healthier communities, end violence against women and girls, and support education for all children.</p>
        <div class="hero-actions">
            <a class="button button-primary home-donate-button" href="/donate">Help a child thrive</a>
            <a class="home-text-link" href="/causes">Explore our causes <span>&rarr;</span></a>
        </div>
    </div>
    <div class="home-hero-art">
        <div class="home-photo-shape">
            <img src="/assets/images/Slider_1A.jpg" alt="Children and community members taking part in Foundation programmes">
        </div>
    </div>
</section>

<section class="home-purpose">
    <div class="purpose-heading"><h2>Our mission</h2></div>
    <div class="purpose-layout">
        <article class="purpose-mission">
            <span class="purpose-quote" aria-hidden="true">&ldquo;</span>
            <p class="purpose-mission-copy">To inspire healthier communities, end violence against women and girls, and provide education for all children.</p>
        </article>
        <div class="purpose-principles">
            <article class="purpose-principle"><h3>Our vision</h3><p>To alleviate poverty and promote the rights of vulnerable women, girls and youth.</p></article>
            <article class="purpose-principle"><h3>Our values</h3><p>Commitment, social justice, equality and equity, gender mainstreaming, wholeness and inclusiveness.</p></article>
        </div>
    </div>
</section>

<section class="editorial-section home-programmes">
    <div class="section-heading"><h2>Our Causes</h2></div>
    <div class="editorial-list">
        <?php $causeIndex = 0; ?>
        <?php foreach ($causes as $cause): ?>
            <?php $causeIndex++; ?>
            <article class="editorial-item">
                <span class="editorial-number">{{ sprintf('%02d', $causeIndex) }}</span>
                <div class="editorial-item-copy">
                    <h3>{{ $cause->title }}</h3>
                    <p>{{ $cause->excerpt }}</p>
                    <a class="text-link" href="/page/{{ $cause->slug }}">Explore this work <span>&rarr;</span></a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="donate-banner home-donate-banner">
    <div><p class="eyebrow">Stand with our community</p><h2>Help create a safer, healthier future.</h2></div>
    <a class="button button-light" href="/donate">Find ways to give</a>
</section>
@endsection
