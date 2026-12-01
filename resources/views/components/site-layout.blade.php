@props(['seo' => [], 'inlineScrollToTop' => false, 'bodyClass' => 'bg-white text-slate-800 antialiased'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/jpeg" href="{{ asset('favicon.jpg') }}">
    @php
        $headMarkup = (string) ($head ?? '');
        $meta = \App\Services\SeoMetadata::resolve($seo, $headMarkup);
        // Existing page head slots retain styles/scripts, while SEO has one authoritative output.
        $headMarkup = preg_replace('~<title>.*?</title>|<meta\s+name=["\']description["\'][^>]*>~si', '', $headMarkup);
    @endphp
    <x-seo-meta :meta="$meta" />
    {!! $headMarkup !!}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="{{ $bodyClass }}">
    {{ $slot }}
    <x-scroll-to-top :inline="$inlineScrollToTop" />
    <x-toast />
</body>
</html>
