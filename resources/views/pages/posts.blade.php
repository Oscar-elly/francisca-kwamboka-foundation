@extends('layouts.site')
@section('title', ucfirst($type))
@section('content')
<section class="page-hero"><p class="eyebrow">Stories &amp; updates</p><h1>{{ $page->title ?? ucfirst($type) }}</h1></section>
<section class="page-content"><div class="editorial-list">
@forelse ($posts as $post)
<article class="editorial-item"><div class="editorial-item-copy"><p class="eyebrow">{{ ucfirst($post->type) }}</p><h2>{{ $post->title }}</h2><p>{{ $post->excerpt }}</p><a class="text-link" href="/{{ $post->type }}/{{ $post->slug }}">Read more <span>&rarr;</span></a></div></article>
@empty
<div class="empty-state"><h2>Stories coming soon</h2></div>
@endforelse
</div></section>
@endsection
