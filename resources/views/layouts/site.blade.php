<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('description', 'Francisca Kwamboka Foundation')">
    <title>@yield('title', 'Francisca Kwamboka Foundation') | {{ $settings['site_name'] ?? 'Francisca Kwamboka Foundation' }}</title>
    <link rel="stylesheet" href="/assets/site.css">
</head>
<body class="site-shell">
@include('partials.site-header')
<main>@yield('content')</main>
@include('partials.site-footer')
<script src="/assets/site.js" defer></script>
</body>
</html>
