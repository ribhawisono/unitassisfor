<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $proxies = array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXY_IPS', '')))));
        if ($proxies !== []) {
            $middleware->trustProxies(at: $proxies, headers:
                \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR |
                \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO);
        }
        $middleware->trimStrings(except: ['rollover_confirmation_phrase']);
        $middleware->web(append: [\App\Http\Middleware\TrackPublicPageView::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
