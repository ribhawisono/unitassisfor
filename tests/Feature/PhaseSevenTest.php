<?php

namespace Tests\Feature;

use App\Http\Controllers\HandoverController;
use App\Models\Article;
use App\Models\Event;
use App\Models\PageView;
use App\Models\Period;
use App\Models\User;
use App\Services\TrafficReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseSevenTest extends TestCase
{
    use RefreshDatabase;

    public function test_tracking_hash_exclusions_and_locations(): void
    {
        $this->withHeader('User-Agent', 'Student Browser')->get('/')->assertOk();
        $this->assertDatabaseHas('page_views', ['path' => '/', 'visitor_hash' => hash('sha256', '127.0.0.1|Student Browser|'.today()->toDateString()), 'location' => 'Lokal / Jaringan Kampus']);
        $count = PageView::count();
        $this->withHeader('User-Agent', 'Googlebot')->get('/')->assertOk();
        $this->get('/login');
        $this->get('/admin/dashboard');
        $this->getJson('/blog')->assertOk();
        $this->get('/sitemap.xml')->assertOk();
        $this->assertSame($count, PageView::count());
        $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])->withHeaders(['User-Agent' => 'Student Browser', 'X-Vercel-IP-City' => 'Jakarta', 'X-Vercel-IP-Country' => 'ID'])->get('/');
        $this->assertDatabaseHas('page_views', ['location' => 'Jakarta, ID']);
    }

    public function test_dashboard_ranges_and_bucket_counts(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach (['7d' => 7, '14d' => 14, '30d' => 30, '90d' => 13, '365d' => 12] as $range => $count) {
            $this->get('/admin/dashboard?range='.$range)->assertOk()->assertSee('Pengunjung Unik Hari Ini')->assertSee('Tren Kunjungan Website')->assertSee('Top 5 Halaman Terpopuler')->assertSee('Periode Kepengurusan Aktif');
            $this->assertCount($count, app(TrafficReport::class)->forRange($range)['buckets']);
        }
        $this->assertSame('7d', app(TrafficReport::class)->forRange('bad')['range']);
        $this->assertSame(0, PageView::count());
        PageView::create(['path' => '/blog', 'visitor_hash' => str_repeat('a', 64), 'location' => 'Jakarta', 'viewed_date' => today(), 'created_at' => now()]);
        $this->get('/admin/dashboard')->assertOk()->assertSee('Jakarta')->assertSee('/blog');
    }

    public function test_dynamic_seo_and_sitemap(): void
    {
        $this->artisan('legacy:import-content')->assertSuccessful();
        $article = Article::firstOrFail();
        $event = Event::firstOrFail();
        foreach (['blog' => $article, 'events' => $event] as $prefix => $record) {
            $response = $this->get('/'.$prefix.'/'.$record->slug)->assertOk();
            $response->assertSee('<meta property="og:title" content="'.e($record->title).'">', false)->assertSee('property="og:description"', false)->assertSee('property="og:image" content="http', false);
            $this->assertSame(1, substr_count($response->getContent(), '<title>'));
        }
        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->assertSee($article->slug)->assertSee($event->slug);
        $this->assertNotFalse(simplexml_load_string($xml->getContent()));
    }

    public function test_exports_are_authorized_and_contain_related_data(): void
    {
        $this->get('/admin/settings/export')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['is_admin' => false]))->get('/admin/settings/export')->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/settings')->assertOk()->assertSee('Serah Terima &amp; Backup Data', false);
        $response = $this->get('/admin/settings/export')->assertOk()->assertDownload('unitas-si-backup-'.today()->toDateString().'.json');
        $data = json_decode($response->streamedContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('3.0.0', $data['metadata']['app_version']);
        foreach (HandoverController::TABLES as $table) {
            $this->assertArrayHasKey($table, $data['tables']);
        }
        $this->assertArrayNotHasKey('users', $data['tables']);
        $period = Period::create(['name' => '2026/2027', 'slug' => '2026-2027', 'label' => '2026/2027', 'status' => 'active', 'is_active' => true, 'is_published' => true]);
        $export = $this->get('/admin/settings/export?period='.$period->id)->assertOk();
        $data = json_decode($export->streamedContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($period->id, $data['period']['id']);
        $this->assertArrayHasKey('members',$data);
        $this->assertArrayHasKey('divisions',$data);
    }
}
