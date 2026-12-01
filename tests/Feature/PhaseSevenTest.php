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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use App\Services\AcademicResolver;
use App\Services\ContentMigration;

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
        $this->assertDatabaseMissing('page_views', ['location' => 'Jakarta, ID']);
    }

    public function test_dashboard_ranges_and_bucket_counts(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-27 12:00:00'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach (['7d' => 7, '14d' => 14, '30d' => 30, '90d' => 13, '365d' => 13] as $range => $count) {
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

    public function test_information_text_limits_apply_to_create_and_update(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $valid = ['title' => 'Pengumuman', 'category' => 'Akademik',
            'excerpt' => str_repeat('a', 255), 'content' => str_repeat('界', 16000)];
        $this->post('/admin/informasi', $valid)->assertRedirect()->assertSessionHasNoErrors();
        $record = \App\Models\Information::firstOrFail();
        foreach (['excerpt' => str_repeat('a', 256), 'content' => str_repeat('界', 16001)] as $field => $value) {
            $invalid = array_replace($valid, [$field => $value]);
            $this->postJson('/admin/informasi', $invalid)->assertUnprocessable()->assertJsonValidationErrors($field);
            $this->putJson('/admin/informasi/'.$record->id, $invalid)->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->assertDatabaseCount('information', 1);
        $this->assertSame($valid['excerpt'], $record->fresh()->excerpt);
        $this->assertSame($valid['content'], $record->fresh()->content);
        $this->put('/admin/informasi/'.$record->id, array_replace($valid, ['content' => null]))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNull($record->fresh()->content);
    }

    private function academicFixtures(): array
    {
        $term = \Illuminate\Support\Facades\DB::table('academic_terms')->insertGetId([
            'academic_year' => '2026/2027', 'term' => 'ganjil',
        ]);
        $class = \Illuminate\Support\Facades\DB::table('academic_classes')->insertGetId([
            'term_id' => $term, 'semester' => 1, 'code' => 'A',
        ]);
        return [$term, $class];
    }

    public function test_academic_optional_fields_and_sort_order_are_normalized(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        [$term, $class] = $this->academicFixtures();
        $cases = [
            'schedules' => ['class_id' => $class, 'type' => 'kuliah', 'course_name' => 'Basis Data',
                'lecturer' => '', 'room' => '', 'sks' => 3, 'weekday' => 'Senin', 'starts_at' => '08:00', 'ends_at' => '10:00'],
            'timelines' => ['term_id' => $term, 'type' => 'krs', 'title' => 'KRS', 'starts_on' => '2026-11-01', 'ends_on' => '2026-11-02'],
            'faqs' => ['placement' => 'home', 'question' => 'Bagaimana mengisi KRS?', 'answer' => 'Hubungi bagian akademik.'],
        ];
        foreach ($cases as $kind => $payload) {
            $table = $kind === 'faqs' ? 'faqs' : 'academic_'.$kind;
            $this->post('/admin/academic/'.$kind, $payload + ['sort_order' => ''])
                ->assertRedirect()->assertSessionHasNoErrors();
            $row = \Illuminate\Support\Facades\DB::table($table)->first();
            $this->assertSame(0, (int) $row->sort_order);
            if ($kind === 'schedules') {
                $this->assertSame('', $row->lecturer);
                $this->assertSame('', $row->room);
            }
            $this->put('/admin/academic/'.$kind.'/'.$row->id, $payload + ['sort_order' => null])
                ->assertRedirect()->assertSessionHasNoErrors();
            foreach ([-1, 1000000] as $invalid) {
                $this->postJson('/admin/academic/'.$kind, $payload + ['sort_order' => $invalid])
                    ->assertUnprocessable()->assertJsonValidationErrors('sort_order');
            }
            $this->put('/admin/academic/'.$kind.'/'.$row->id, $payload + ['sort_order' => 999999])
                ->assertRedirect()->assertSessionHasNoErrors();
        }
    }

    public function test_academic_composite_uniqueness_allows_unchanged_updates(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        [$term, $class] = $this->academicFixtures();
        $cases = [
            'terms' => [$term, 'academic_year', ['academic_year' => '2026/2027', 'term' => 'ganjil']],
            'classes' => [$class, 'code', ['term_id' => $term, 'semester' => 1, 'code' => 'A']],
        ];
        foreach ($cases as $kind => [$id, $field, $payload]) {
            $this->postJson('/admin/academic/'.$kind, $payload)->assertUnprocessable()->assertJsonValidationErrors($field);
            $this->put('/admin/academic/'.$kind.'/'.$id, $payload)->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->post('/admin/academic/terms', ['academic_year' => '2026/2027', 'term' => 'genap'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/admin/academic/classes', ['term_id' => $term, 'semester' => 2, 'code' => 'A'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('academic_terms', 2);
        $this->assertDatabaseCount('academic_classes', 2);
    }

    public function test_academic_unique_insert_races_return_validation_errors(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        [$term] = $this->academicFixtures();
        // Simulate a competing writer winning after validation but before transaction insert.
        $connection = \Illuminate\Support\Facades\DB::connection();
        \Illuminate\Support\Facades\DB::shouldReceive('connection')->andReturn($connection);
        \Illuminate\Support\Facades\DB::shouldReceive('transaction')->twice()->andThrow(
            new \Illuminate\Database\UniqueConstraintViolationException(
                $connection->getName(), 'insert into academic data', [], new \PDOException('Duplicate entry')
            )
        );
        $this->postJson('/admin/academic/terms', ['academic_year' => '2027/2028', 'term' => 'ganjil'])
            ->assertUnprocessable()->assertJsonValidationErrors('academic_year');
        $this->postJson('/admin/academic/classes', ['term_id' => $term, 'semester' => 1, 'code' => 'B'])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
    }

    private function governancePeriod(string $name): Period
    {
        return Period::create(['name' => $name, 'label' => $name, 'slug' => str_replace('/', '-', $name),
            'status' => 'demisioner', 'is_active' => false, 'is_published' => true]);
    }

    public function test_repeated_period_activation_keeps_exactly_one_active_period(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $first = $this->governancePeriod('2025/2026');
        $second = $this->governancePeriod('2026/2027');
        foreach ([$first, $first, $second, $second] as $period) {
            $this->post(route('admin.periods.activate', $period))->assertRedirect();
            $this->assertSame(1, Period::where('is_active', true)->count());
            $this->assertSame(1, Period::where('status', 'active')->count());
            $this->assertDatabaseHas('periods', ['id' => $period->id, 'status' => 'active', 'is_active' => true, 'is_published' => true]);
        }
        $this->assertDatabaseHas('periods', ['id' => $first->id, 'status' => 'demisioner']);
    }

    public function test_period_edit_validation_retains_update_mode_and_native_modal(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $period = $this->governancePeriod('2026/2027');
        $period->update(['is_active' => true, 'status' => 'active']);
        $this->from(route('admin.periods'))->put(route('admin.periods.update', $period), [
            '_edit' => $period->id, 'name' => '', 'is_published' => '0', 'clone_from' => '',
        ])->assertSessionHasErrors('name')->assertRedirect(route('admin.periods'));
        $this->get(route('admin.periods'))->assertOk()
            ->assertSee('editing: true', false)
            ->assertSee(route('admin.periods.update', $period), false)
            ->assertSee('name="_edit"', false)
            ->assertSee('x-model="form.clone_from"', false)
            ->assertSee('$el.showModal()', false)->assertSee('$el.close()', false)
            ->assertDontSee(':open="open"', false);
        $this->put(route('admin.periods.update', $period), ['name' => '2026/2027 Revisi', 'is_published' => '0'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('periods', 1);
        $this->assertSame('2026/2027 Revisi', $period->fresh()->name);
    }

    public function test_banner_requires_upload_unless_reset_and_preserves_old_photo_on_storage_failure(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Storage::fake('public');
        $period = $this->governancePeriod('2026/2027');
        $period->update(['is_active' => true, 'status' => 'active']);
        $division = \App\Models\Division::create(['name' => 'PSDM', 'slug' => 'psdm']);
        $period->divisions()->attach($division, ['banner_image' => 'division-banners/old.jpg']);
        Storage::disk('public')->put('division-banners/old.jpg', 'old');
        $url = route('admin.periods.banner', [$period, $division->id]);
        $this->postJson($url, ['reset' => '0'])->assertUnprocessable()->assertJsonValidationErrors('banner_image');
        $this->assertDatabaseHas('division_period', ['period_id' => $period->id, 'banner_image' => 'division-banners/old.jpg']);
        $this->post($url, ['reset' => '1'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('division_period', ['period_id' => $period->id, 'banner_image' => null]);
        Storage::disk('public')->assertMissing('division-banners/old.jpg');
        $period->divisions()->updateExistingPivot($division->id, ['banner_image' => 'division-banners/keep.jpg']);
        $disk = \Mockery::mock();
        $disk->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('public')->andReturn($disk);
        $this->postJson($url, ['reset' => '0', 'banner_image' => UploadedFile::fake()->createWithContent('photo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a7xkAAAAASUVORK5CYII='))])
            ->assertUnprocessable()->assertJsonValidationErrors('banner_image');
        $this->assertDatabaseHas('division_period', ['period_id' => $period->id, 'banner_image' => 'division-banners/keep.jpg']);
    }

    public function test_academic_publication_uses_the_same_current_term_as_dashboard(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-27 12:00:00'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        DB::table('academic_import_scopes')->insert(['scope' => 'schedules', 'imported_at' => now()]);
        $resolver = app(AcademicResolver::class);
        $this->assertNull($resolver->activeTerm());
        $this->assertSame(['kelas' => []], $resolver->schedules());
        $ids = [];
        foreach (['2026/2027' => '2026-11-01', '2025/2026' => '2025-11-01', '2027/2028' => '2027-01-01'] as $year => $published) {
            $id = DB::table('academic_terms')->insertGetId(['academic_year' => $year, 'term' => 'ganjil', 'published_at' => $published]);
            $ids[] = $id;
            DB::table('academic_timelines')->insert(['term_id' => $id, 'type' => 'krs', 'title' => $year,
                'starts_on' => $published, 'ends_on' => $published, 'is_published' => true]);
        }
        $this->assertSame($ids[0], $resolver->activeTerm()->id);
        $this->assertSame('2026/2027', $resolver->schedules()['tahun_ajaran']);
        $this->get('/admin/dashboard')->assertOk()->assertViewHas('activeTerm', fn ($term) => $term->id === $ids[0]);
        $this->assertCount(2, $resolver->timelines());
        DB::table('academic_terms')->where('id', $ids[1])->update(['published_at' => '2026-11-01']);
        $this->assertSame($ids[1], $resolver->activeTerm()->id);
    }

    public function test_admin_created_cms_records_are_visible_without_import_markers(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post('/admin/academic/faqs', ['placement' => 'home', 'question' => 'FAQ dari admin', 'answer' => 'Jawaban resmi', 'is_published' => 1])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('FAQ dari admin', app(AcademicResolver::class)->faqs('home')[0]['question']);
        $this->post('/admin/content/courses', ['semester' => 1, 'code' => 'CMS101', 'name' => 'Kursus CMS',
            'teori_sks' => 2, 'praktikum_sks' => 1, 'praktek_sks' => 0, 'sort_order' => 0, 'is_published' => 1])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('CMS101', \App\Models\AcademicModule::curriculum()[0]['courses'][0]['code']);
        $this->post('/admin/content/campuses', ['slug' => 'kampus-cms', 'name' => 'Kampus CMS', 'code' => 'CMS',
            'address' => 'Alamat resmi', 'sort_order' => 0, 'is_published' => 1])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Kampus CMS', ContentMigration::campuses()[0]['name']);
        // One domain becoming DB-backed must not disable the other domain's legacy fallback.
        $this->assertSame(ContentMigration::legacy('atribut'), ContentMigration::attributes());
        $this->post('/admin/content/attributes', ['title' => 'Atribut CMS', 'description' => 'Panduan resmi',
            'periode' => '2026', 'lokasi' => 'Kampus', 'jam_operasional' => '09:00', 'is_published' => 1])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Atribut CMS', ContentMigration::attributes()['title']);
        $this->assertDatabaseCount('content_imports', 0);
        $this->assertDatabaseCount('academic_import_scopes', 0);
        foreach (['faqs', 'academic_courses', 'campuses', 'attribute_guides'] as $table) {
            DB::table($table)->update(['is_published' => false]);
        }
        $this->assertSame([], app(AcademicResolver::class)->faqs('home'));
        $this->assertSame([], \App\Models\AcademicModule::curriculum()[0]['courses']);
        $this->assertSame([], ContentMigration::campuses());
        $this->assertSame([], ContentMigration::attributes());
    }

    public function test_article_media_urls_match_across_public_surfaces(): void
    {
        $main = Article::create(['title' => 'Media consistency main', 'slug' => 'media-main', 'content' => 'Konten artikel',
            'author_name' => 'Admin', 'author_npm' => 'ADMIN', 'photo_primary' => 'images/main.jpg']);
        $related = Article::create(['title' => 'Media related', 'slug' => 'media-related', 'content' => 'Konten terkait',
            'author_name' => 'Admin', 'author_npm' => 'ADMIN', 'photo_primary' => 'images/related.jpg']);
        foreach (['images/check.jpg', '/images/check.jpg', 'storage/articles/check.jpg', 'articles/check.jpg', 'https://cdn.example.org/check.jpg'] as $path) {
            $main->update(['photo_primary' => $path, 'photo_secondary' => $path, 'photo_extra' => $path]);
            $related->update(['photo_primary' => $path]);
            $expected = \App\Services\SeoMetadata::image($path);
            foreach (['/', '/blog?q=Media', '/blog/media-main'] as $url) {
                $this->get($url)->assertOk()->assertSee($expected)->assertDontSee('storage/storage/');
            }
            $this->get('/blog/media-main')->assertViewHas('post', fn ($post) => $post['photos'] === [$expected, $expected])
                ->assertViewHas('relatedPosts', fn ($posts) => collect($posts)->firstWhere('slug', 'media-related')['thumbnail'] === $expected);
        }
    }

    public function test_full_backup_streams_multiple_ordered_chunks(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        for ($i = 0; $i < 501; $i++) {
            DB::table('aspirasis')->insert(['anonymous' => true, 'message' => 'Pesan '.$i, 'created_at' => now(), 'updated_at' => now()]);
        }
        $period = $this->governancePeriod('2026/2027');
        $division = \App\Models\Division::create(['name' => 'PSDM', 'slug' => 'psdm']);
        $period->divisions()->attach($division);
        $response = $this->get('/admin/settings/export')->assertOk();
        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            if (str_contains($query->sql, 'aspirasis')) $queries[] = $query->sql;
        });
        $payload = json_decode($response->streamedContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(501, $payload['tables']['aspirasis']);
        $this->assertSame(range(1, 501), array_column($payload['tables']['aspirasis'], 'id'));
        $this->assertCount(3, $queries);
        foreach ($queries as $sql) $this->assertStringContainsString('limit 250', strtolower($sql));
        $this->assertSame($period->id, $payload['tables']['division_period'][0]['period_id']);
        $this->assertSame('3.0.0', $payload['metadata']['app_version']);
    }

    public function test_settings_overlay_preserves_saved_scalars_and_explicit_lists(): void
    {
        $settings = app(\App\Services\SiteSettings::class);
        $fallback = $settings->defaults();
        foreach ([
            'hero' => ['cta_primary' => ['text' => 'Teks tersimpan'], 'slides' => []],
            'feature_voting' => ['coming_soon' => false],
            'navigation' => [],
        ] as $key => $value) {
            \App\Models\SiteSetting::create(['key' => $key, 'value' => $value, 'version' => 1]);
        }
        $hero = $settings->get('hero');
        $this->assertSame('Teks tersimpan', $hero['cta_primary']['text']);
        $this->assertSame($fallback['hero']['cta_primary']['url'], $hero['cta_primary']['url']);
        $this->assertSame([], $hero['slides']);
        $this->assertSame([], $settings->get('navigation'));
        $this->assertFalse($settings->get('feature_voting')['coming_soon']);
        $this->get('/')->assertOk()->assertSee('Teks tersimpan');
    }

    public function test_rolling_year_includes_exactly_365_dates_including_leap_year(): void
    {
        foreach (['2026-11-27', '2024-03-01'] as $date) {
            $this->travelTo(\Illuminate\Support\Carbon::parse($date));
            PageView::query()->delete();
            foreach ([364, 365] as $days) {
                PageView::create(['path' => '/', 'visitor_hash' => hash('sha256', (string) $days), 'location' => 'Lokal',
                    'viewed_date' => today()->subDays($days), 'created_at' => now()]);
            }
            $report = app(TrafficReport::class)->forRange('365d');
            $this->assertSame(today()->subDays(364)->toDateString(), $report['start']->toDateString());
            $this->assertSame(1, $report['total']);
            $this->assertSame(1, array_sum(array_column($report['buckets'], 'total')));
        }
    }

    public function test_location_headers_require_trusted_proxy_and_public_client_ip(): void
    {
        \Illuminate\Http\Middleware\TrustProxies::at(['10.0.0.1']);
        try {
            $this->withHeaders(['User-Agent' => 'Student Browser', 'X-Vercel-IP-City' => 'Jakarta', 'X-Vercel-IP-Country' => 'ID']);
            $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])->get('/')->assertOk();
            $this->assertSame('Lokal / Jaringan Kampus', PageView::latest('id')->first()->location);
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])->withHeader('X-Forwarded-For', '8.8.8.8')->get('/')->assertOk();
            $this->assertSame('Jakarta, ID', PageView::latest('id')->first()->location);
            $this->assertSame(hash('sha256', '8.8.8.8|Student Browser|'.today()->toDateString()), PageView::latest('id')->first()->visitor_hash);
            $this->withHeader('X-Forwarded-For', '192.168.1.5')->get('/')->assertOk();
            $this->assertSame('Lokal / Jaringan Kampus', PageView::latest('id')->first()->location);
            $this->withHeaders(['X-Forwarded-For' => '8.8.8.8', 'X-Vercel-IP-City' => '', 'X-Vercel-IP-Country' => '', 'CF-IPCountry' => 'ID'])->get('/')->assertOk();
            $this->assertSame('ID', PageView::latest('id')->first()->location);
        } finally {
            \Illuminate\Http\Middleware\TrustProxies::at([]);
            \Illuminate\Http\Request::setTrustedProxies([], \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR | \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO);
        }
    }

    public function test_admin_articles_paginate_at_25_records(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        for ($i = 1; $i <= 26; $i++) {
            Article::create(['title' => 'Article '.$i, 'slug' => 'pagination-'.$i, 'content' => 'Konten artikel',
                'author_name' => 'Admin', 'author_npm' => 'ADMIN', 'photo_primary' => 'images/check.jpg']);
        }
        $this->get('/admin/articles')->assertOk()
            ->assertViewHas('articles', fn ($articles) => $articles->count() === 25 && $articles->total() === 26)
            ->assertSee('page=2', false);
        $this->get('/admin/articles?page=2')->assertOk()
            ->assertViewHas('articles', fn ($articles) => $articles->count() === 1);
    }
}
