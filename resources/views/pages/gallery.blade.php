@extends('layouts.site')
@section('title', $page->title ?? 'Gallery')
@section('description', $page->excerpt ?? 'Photos from the Foundation and its communities.')
@section('content')
<section class="page-hero"><p class="eyebrow">Our community</p><h1>{{ $page->title ?? 'Gallery' }}</h1><p>{{ $page->excerpt ?? '' }}</p></section>
<section class="page-content"><div class="gallery-grid">
@forelse ($items as $item)
<figure><img src="{{ str_starts_with($item->image_path, 'assets/') ? '/'.$item->image_path : '/storage/'.$item->image_path }}" alt="{{ $item->alt_text }}"><figcaption><strong>{{ $item->title }}</strong>@if($item->caption)<span>{{ $item->caption }}</span>@endif</figcaption></figure>
@empty
<div class="empty-state"><h2>Gallery coming soon</h2></div>
@endforelse
</div></section>
@endsection
