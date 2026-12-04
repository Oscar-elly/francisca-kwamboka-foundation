@extends('layouts.site')
@section('title', 'Contact Us')
@section('content')
<section class="page-hero"><p class="eyebrow">Get involved</p><h1>{{ $page->title ?? 'Contacts' }}</h1><p>{{ $page->excerpt ?? '' }}</p></section>
<section class="contact-layout">
<div><p><strong>{{ $settings['contact_email'] ?? '' }}</strong></p><p>{{ $settings['contact_phone'] ?? '' }}</p><p>{{ $settings['postal_address'] ?? '' }}</p></div>
<form class="contact-form" method="post" action="/contact">
@csrf
@if(request('sent'))<div class="alert alert-success">Thank you. Your message has been received.</div>@endif
<label>Your name<input name="name" required maxlength="150" value="{{ old('name') }}"></label>
<label>Email address<input name="email" type="email" required maxlength="190" value="{{ old('email') }}"></label>
<label>Phone (optional)<input name="phone" maxlength="50" value="{{ old('phone') }}"></label>
<label>Subject<input name="subject" required maxlength="190" value="{{ old('subject', request('subject')) }}"></label>
<label>Your message<textarea name="message" rows="6" required maxlength="5000">{{ old('message') }}</textarea></label>
<button class="button button-primary" type="submit">Send message</button>
</form>
</section>
@endsection
