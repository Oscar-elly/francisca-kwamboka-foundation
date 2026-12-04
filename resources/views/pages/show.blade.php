@extends('layouts.site')
@section('title', $page->title)
@section('description', $page->excerpt)
@section('content')
<section class="page-hero"><p class="eyebrow">Francisca Kwamboka Foundation</p><h1>{{ $page->title }}</h1>@if($page->excerpt)<p>{{ $page->excerpt }}</p>@endif</section>
@foreach ($sections as $section)
<section class="page-content section-story">
    @if ($section->eyebrow)<p class="eyebrow">{{ $section->eyebrow }}</p>@endif
    @if ($section->title)<h2>{{ $section->title }}</h2>@endif
    @if ($section->body)<div class="prose">{!! nl2br(e($section->body)) !!}</div>@endif
    @if ($section->image_path)<img class="intro-image" src="{{ str_starts_with($section->image_path, 'assets/') ? '/'.$section->image_path : '/storage/'.$section->image_path }}" alt="{{ $section->title }}">@endif
</section>
@endforeach
@if ($sections->isEmpty())<section class="page-content"><div class="prose">{!! nl2br(e($page->body)) !!}</div></section>@endif
@endsection
