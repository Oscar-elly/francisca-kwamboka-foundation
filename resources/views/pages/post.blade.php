@extends('layouts.site')
@section('title', $post->title)
@section('description', $post->excerpt)
@section('content')
<article class="page-content">
<section class="page-hero"><p class="eyebrow">{{ ucfirst($post->type) }}</p><h1>{{ $post->title }}</h1>@if($post->excerpt)<p>{{ $post->excerpt }}</p>@endif</section>
@if ($post->image_path)<img class="intro-image" src="{{ str_starts_with($post->image_path, 'assets/') ? '/'.$post->image_path : '/storage/'.$post->image_path }}" alt="{{ $post->title }}">@endif
<div class="prose">{!! nl2br(e($post->body)) !!}</div>
</article>
@endsection
