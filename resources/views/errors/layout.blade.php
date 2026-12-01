<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') | @yield('heading') | Unitas SI</title>
    @php
        try {
            $font = \Illuminate\Support\Facades\Vite::asset('node_modules/@fontsource-variable/plus-jakarta-sans/files/plus-jakarta-sans-latin-wght-normal.woff2');
        } catch (\Illuminate\Foundation\ViteException) {
            $font = null;
        }
    @endphp
    <style>
        @if ($font)
        @@font-face {
            font-family: 'Plus Jakarta Sans';
            src: url('{{ $font }}') format('woff2');
            font-weight: 200 800;
            font-display: swap;
        }
        @endif
        * { box-sizing: border-box; }
        body {
            display: grid;
            min-height: 100vh;
            place-items: center;
            margin: 0;
            padding: 2rem 1.5rem;
            color: #0f172a;
            background: #f8fafc;
            font: 400 1rem/1.65 'Plus Jakarta Sans', system-ui, sans-serif;
        }
        main { width: min(100%, 36rem); }
        .brand { margin: 0; padding-bottom: 1rem; border-bottom: 1px solid #cbd5e1; font-weight: 700; }
        h1 { margin: 2rem 0 1rem; font-size: clamp(1.5rem, 5vw, 2.25rem); line-height: 1.2; }
        .code { display: block; margin-bottom: .75rem; font-size: clamp(4rem, 16vw, 8rem); line-height: 1; }
        .description { margin: 0 0 1.75rem; color: #475569; }
        .action {
            display: inline-block;
            padding: .75rem 1.25rem;
            border: 0;
            border-radius: 999px;
            color: #fff;
            background: #0f172a;
            font: inherit;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }
        .action:hover { background: #334155; }
        .action:focus-visible { outline: 2px solid #0f172a; outline-offset: 4px; }
    </style>
</head>
<body>
    <main>
        <p class="brand">Unitas Sistem Informasi</p>
        <h1><span class="code">@yield('code')</span> @yield('heading')</h1>
        <p class="description">@yield('description')</p>
        @section('action')
            <a class="action" href="{{ url('/') }}">Kembali ke Beranda</a>
        @show
    </main>
</body>
</html>
