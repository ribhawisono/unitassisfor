<?php

namespace App\Http\Middleware;

use App\Models\PageView;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\IpUtils;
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
            PageView::create([
                'path' => mb_substr('/'.ltrim($request->path(), '/'), 0, 255),
                'route_name' => $request->route()?->getName() ? mb_substr($request->route()->getName(), 0, 120) : null,
                'visitor_hash' => hash('sha256', ($request->ip() ?? '0.0.0.0').'|'.($request->userAgent() ?? '').'|'.$date),
                'location' => mb_substr(strip_tags($this->location($request)), 0, 120),
                'viewed_date' => $date, 'created_at' => now(),
            ]);
        } catch (Throwable $error) {
            report($error);
        }
    }

    private function location(Request $request): string
    {
        $ip = $request->ip();
        if ($ip && IpUtils::checkIp($ip, ['127.0.0.0/8', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', '::1', 'fc00::/7'])) {
            return 'Lokal / Jaringan Kampus';
        }

        $fallback = 'Indonesia / Publik';
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
            return $fallback;
        }

        // Only explicitly configured edge servers can supply geolocation metadata.
        if (IpUtils::checkIp((string) $request->server('REMOTE_ADDR'), config('services.geoip.header_proxies', []))) {
            $country = $request->header('X-Vercel-IP-Country');
            $city = rawurldecode($request->header('X-Vercel-IP-City', ''));
            if ($city && $country) {
                return "$city, $country";
            }
            if ($country = $request->header('CF-IPCountry')) {
                return $country;
            }
        }

        return Cache::remember('visitor-location:'.hash('sha256', $ip), now()->addHours(6), function () use ($ip, $fallback) {
            try {
                $response = Http::acceptJson()->connectTimeout(1)->timeout(2)
                    ->get('https://ipwho.is/'.$ip, ['fields' => 'success,city,country']);
            } catch (ConnectionException) {
                return $fallback;
            }

            if (! $response->successful() || $response->json('success') !== true) {
                return $fallback;
            }

            $city = $response->json('city');
            $country = $response->json('country');

            return is_string($country) && $country !== ''
                ? (is_string($city) && $city !== '' ? "$city, $country" : $country)
                : $fallback;
        });
    }
}
