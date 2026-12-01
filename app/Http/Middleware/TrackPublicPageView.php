<?php

namespace App\Http\Middleware;

use App\Models\PageView;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class TrackPublicPageView
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        // Write after the response has been sent; analytics failure must never break a public page.
        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200
            || $request->attributes->getBoolean('adminContentPreview')
            || $request->wantsJson() || $request->ajax()
            || ! str_contains($response->headers->get('Content-Type', ''), 'text/html')
            || $request->is('admin*', 'login', 'logout', 'up', 'sitemap.xml', 'storage/*', 'build/*', 'images/*')
            || preg_match('/\.[a-z0-9]{1,8}$/i', $request->path())
            || preg_match('/bot|crawl|spider|slurp|lighthouse|pingdom|uptime/i', $request->userAgent() ?? '')) {
            return;
        }
        try {
            $date = now()->toDateString();
            $location = 'Lokal / Jaringan Kampus';
            if ($request->isFromTrustedProxy() && filter_var($request->ip(), FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                $city = rawurldecode($request->header('X-Vercel-IP-City', ''));
                $country = $request->header('X-Vercel-IP-Country', '');
                $location = ($city && $country) ? "$city, $country" : ($request->header('CF-IPCountry') ?: $location);
            }
            PageView::create([
                'path' => mb_substr('/'.ltrim($request->path(), '/'), 0, 255),
                'route_name' => $request->route()?->getName() ? mb_substr($request->route()->getName(), 0, 120) : null,
                'visitor_hash' => hash('sha256', ($request->ip() ?? '0.0.0.0').'|'.($request->userAgent() ?? '').'|'.$date),
                'location' => mb_substr(strip_tags($location), 0, 120),
                'viewed_date' => $date, 'created_at' => now(),
            ]);
        } catch (Throwable $error) {
            report($error);
        }
    }
}
