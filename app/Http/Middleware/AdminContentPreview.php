<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminContentPreview
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->query('preview') !== '1') {
            return $next($request);
        }

        if (! $request->user()?->can('access-admin')) {
            return response()->view('errors.404', status: 404, headers: ['Cache-Control' => 'private, no-store']);
        }

        $request->attributes->set('adminContentPreview', true);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
