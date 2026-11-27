@props(['meta'])
<title>{{ $meta['title'] }}</title>
<meta name="description" content="{{ $meta['description'] }}">
<link rel="canonical" href="{{ $meta['url'] }}">
<meta property="og:site_name" content="{{ $meta['site_name'] }}">
<meta property="og:type" content="{{ $meta['type'] }}">
<meta property="og:title" content="{{ $meta['title'] }}">
<meta property="og:description" content="{{ $meta['description'] }}">
<meta property="og:url" content="{{ $meta['url'] }}">
<meta property="og:image" content="{{ $meta['image'] }}">
<meta name="twitter:card" content="summary_large_image">
