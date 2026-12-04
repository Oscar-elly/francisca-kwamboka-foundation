@extends('layouts.site')
@section('title', 'Frequently Asked Questions')
@section('description', 'Answers to frequently asked questions about Francisca Kwamboka Foundation.')
@section('content')
<section class="page-hero"><p class="eyebrow">Frequently asked questions</p><h1>How can we help?</h1></section>
<section class="page-content">
@forelse ($faqs as $faq)
<article class="section-story"><h2>{{ $faq->question }}</h2><div class="prose">{{ $faq->answer }}</div></article>
@empty
<div class="empty-state"><h2>FAQs coming soon</h2></div>
@endforelse
</section>
@endsection
