<?php

namespace Tests\Feature;

use App\Models\PageView;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ForwardedVisitorLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_forwarded_address_is_recorded_when_geoip_is_unreachable(): void
    {
        Http::fake(['https://ipwho.is/*' => Http::failedConnection()]);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
            ->withHeader('X-Forwarded-For', '8.8.8.8')
            ->get('/blog')
            ->assertOk();

        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://ipwho.is/8.8.8.8?'));
        $this->assertSame('Indonesia / Publik', PageView::where('path', '/blog')->sole()->location);
    }
}
