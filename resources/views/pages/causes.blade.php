@extends('layouts.site')
@section('title', $page->title ?? 'Our Causes')
@section('description', $page->excerpt ?? 'Community-led programmes supporting health, education, women, girls, and young people.')
@section('content')
<section class="page-hero"><p class="eyebrow">Our causes</p><h1>{{ $page->title ?? 'Our Causes' }}</h1><p>{{ $page->excerpt }}</p></section>
<section class="page-content"><div class="editorial-list">
@foreach ($causes as $cause)
<article class="editorial-item editorial-item-with-image">
    @if ($cause->image_path)<img src="{{ str_starts_with($cause->image_path, 'assets/') ? '/'.$cause->image_path : '/storage/'.$cause->image_path }}" alt="">@endif
    <div class="editorial-item-copy"><h2>{{ $cause->title }}</h2><p>{{ $cause->excerpt }}</p><a class="text-link" href="/page/{{ $cause->slug }}">Read more <span>&rarr;</span></a></div>
</article>
@endforeach
</div></section>
@endsection
