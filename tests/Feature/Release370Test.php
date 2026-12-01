<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Event;
use App\Models\Information;
use App\Models\User;
use Database\Seeders\ContentSnapshotSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class Release370Test extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScLbtAAAAABJRU5ErkJggg==';

    private ?string $snapshotDirectory = null;

    protected function tearDown(): void
    {
        if ($this->snapshotDirectory !== null) {
            File::deleteDirectory($this->snapshotDirectory);
        }

        parent::tearDown();
    }

    public function test_legacy_writes_cannot_change_archived_data_and_gets_preserve_archive_filters(): void
    {
        [$term, $class, $schedule] = $this->archivedSchedule();
        $group = DB::table('academic_group_links')->insertGetId([
            'class_id' => $class, 'title' => 'Tautan Uji', 'url' => 'https://example.test/grup', 'is_published' => true,
        ]);

        DB::table('academic_timelines')->insert([
            'term_id' => $term, 'type' => 'krs', 'title' => 'Pengisian KRS', 'is_published' => true,
            'starts_on' => '2026-09-01', 'ends_on' => '2026-09-08',
        ]);

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $writes = [
            'terms' => [$term, ['academic_year' => '2040/2041', 'term' => 'genap'], 'academic_terms'],
            'classes' => [$class, ['term_id' => $term, 'semester' => 3, 'code' => 'R3B'], 'academic_classes'],
            'groups' => [$group, ['class_id' => $class, 'title' => 'Perubahan', 'url' => 'https://example.test/ubah'], 'academic_group_links'],
            'schedules' => [$schedule, $this->scheduleAttributes($class) + ['note' => 'Perubahan'], 'academic_schedules'],
        ];

        $filters = ['panel' => 'archive', 'period' => $term, 'archive_semester' => 3, 'archive_class' => $class];
        foreach ($writes as $kind => [$id, $payload, $table]) {
            $url = '/admin/academic/'.$kind;
            $before = DB::table($table)->get()->all();
            $this->assertContains($this->post($url, $payload)->getStatusCode(), [404, 405]);
            $this->assertContains($this->put($url.'/'.$id, $payload)->getStatusCode(), [404, 405]);
            $this->assertContains($this->delete($url.'/'.$id)->getStatusCode(), [404, 405]);
            $this->assertEquals($before, DB::table($table)->get()->all());

            $this->get($url.'?'.http_build_query($filters + ['edit' => $id]))
                ->assertRedirect(route('admin.academic.schedules', $filters));
        }

        $this->assertDatabaseHas('academic_schedule_dates', ['schedule_id' => $schedule]);
        $this->get(route('admin.academic.schedules', $filters))->assertOk()->assertSee('Bahasa Basis Data');
        $this->get('/informasi/akademis')->assertOk()->assertDontSee('Grup Mahasiswa')
            ->assertDontSee('https://example.test/grup', false)->assertSee('Kalender Akademik');
    }

    public function test_public_storage_fallback_restricts_paths_and_sets_explicit_headers(): void
    {
        $disk = Storage::fake('public');
        $png = base64_decode(self::PNG);
        $disk->put('articles/photos/cover.png', $png);
        $disk->put('modules/cover.png', $png);
        $disk->put('articles/.hidden.png', $png);
        $this->get('/storage/articles/photos/cover.png')->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/storage/modules/cover.png')->assertNotFound();
        $this->get('/storage/articles/.hidden.png')->assertNotFound();
        $this->get('/storage/articles/%2E%2E/articles/photos/cover.png')->assertNotFound();

        if (DIRECTORY_SEPARATOR === '/') {
            symlink($disk->path('modules'), $disk->path('articles/link'));
            try {
                $this->get('/storage/articles/link/cover.png')->assertNotFound();
            } finally {
                unlink($disk->path('articles/link'));
            }
        }
    }

    public function test_snapshot_exports_public_records_and_restores_media_and_remapped_archives(): void
    {
        $this->snapshotDirectory = sys_get_temp_dir().'/unitas-'.Str::uuid();
        File::ensureDirectoryExists($this->snapshotDirectory.'/media/articles');
        File::put($this->snapshotDirectory.'/media/articles/stale.png', 'stale');
        $path = $this->snapshotDirectory.'/content_snapshot.json';
        config(['content.snapshot_path' => $path]);
        $disk = Storage::fake('public');
        $png = base64_decode(self::PNG);

        $media = ['articles/cover.png', 'content-media/nested/inline.png', 'events/gallery.png', 'informasi/info.png', 'members/photo.png'];
        foreach ([...$media, 'articles/private.png'] as $file) {
            $disk->put($file, $png);
        }
        [$term, $class, $schedule] = $this->archivedSchedule();
        DB::table('academic_terms')->insert(['academic_year' => '2031/2032', 'term' => 'genap']);
        DB::table('academic_courses')->insert(['semester' => 3, 'code' => 'SI01', 'name' => 'Basis Data', 'total_sks' => 3]);
        DB::table('academic_modules')->updateOrInsert(['semester' => 3], ['module_path' => 'modules/rahasia.zip']);
        $period = DB::table('periods')->insertGetId(['slug' => '2025-2026', 'label' => '2025/2026']);
        $division = DB::table('divisions')->insertGetId(['slug' => 'bph', 'name' => 'BPH']);
        DB::table('division_period')->insert(['period_id' => $period, 'division_id' => $division]);
        DB::table('members')->insert([
            'period_id' => $period, 'division_id' => $division, 'role' => 'Ketua', 'name' => 'Admin Uji', 'photo_primary' => 'members/photo.png',
        ]);
        DB::table('site_settings')->insert([
            'key' => 'gallery', 'value' => json_encode([['image' => '/storage/members/photo.png']]), 'version' => 7,
        ]);
        Article::create([
            'slug' => 'rilis', 'title' => 'Artikel publik', 'author_name' => 'Admin', 'author_npm' => 'ADMIN',
            'content' => '<p>Isi artikel.</p><img src="https://pc.test/storage/content-media/nested/inline.png">',
            'photo_primary' => 'articles/cover.png', 'status' => 'published',
        ]);
        Article::create([
            'slug' => 'draf', 'title' => 'Artikel draf', 'author_name' => 'Admin', 'author_npm' => 'ADMIN',
            'content' => 'Draf.', 'photo_primary' => 'articles/private.png', 'status' => 'draft',
        ]);
        Event::create([
            'slug' => 'kegiatan', 'title' => 'Kegiatan', 'category' => 'Seminar', 'date' => '2026-12-01',
            'date_label' => '1 Desember', 'excerpt' => 'Ringkasan', 'description' => '', 'gallery' => [['url' => '/storage/events/gallery.png']],
        ]);
        Information::create([
            'title' => 'Informasi publik', 'category' => 'Panduan KRS & Praktikum', 'excerpt' => 'Ringkasan',
            'is_active' => true, 'image_path' => 'informasi/info.png',
        ]);

        $this->artisan('content:snapshot')->assertSuccessful();
        $snapshot = json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('3.7.0', $snapshot['meta']['version']);
        $this->assertCount(1, $snapshot['articles']);
        $this->assertArrayNotHasKey('author_npm', $snapshot['articles'][0]);
        $this->assertCount(1, $snapshot['academic_terms']);
        $this->assertCount(20, $snapshot['meta']['counts']);
        $this->assertNull($snapshot['academic_schedules'][0]['sks']);
        foreach (['aspirasis', 'article_submissions', 'academic_modules', 'academic_group_links'] as $excluded) {
            $this->assertArrayNotHasKey($excluded, $snapshot);
        }
        $this->assertFileDoesNotExist($this->snapshotDirectory.'/media/articles/stale.png');
        $this->assertFileDoesNotExist($this->snapshotDirectory.'/media/articles/private.png');
        foreach ($media as $file) {
            $this->assertSame($png, File::get($this->snapshotDirectory.'/media/'.$file));
            $disk->delete($file);
        }

        DB::table('academic_terms')->where('id', $term)->delete();
        DB::table('academic_terms')->insert(['id' => $term, 'academic_year' => '1999/2000', 'term' => 'genap']);
        foreach (['articles', 'events', 'information', 'academic_courses', 'site_settings', 'periods', 'divisions'] as $table) {
            DB::table($table)->delete();
        }
        $this->seed(ContentSnapshotSeeder::class);
        $restoredTerm = DB::table('academic_terms')->where('academic_year', '2026/2027')->first();
        $restoredClass = DB::table('academic_classes')->where('term_id', $restoredTerm->id)->first();
        $restoredSchedule = DB::table('academic_schedules')->where('class_id', $restoredClass->id)->first();
        $this->assertNotEquals($term, $restoredTerm->id);
        $this->assertSame('{"3":["R3A"]}', $restoredTerm->cohort_classes);
        $this->assertNotNull($restoredTerm->schedule_archived_at);
        $this->assertDatabaseHas('academic_schedule_dates', ['schedule_id' => $restoredSchedule->id, 'meeting_date' => '2026-10-01']);
        $this->assertDatabaseHas('site_settings', ['key' => 'gallery', 'version' => 7]);
        $this->assertDatabaseHas('academic_courses', ['code' => 'SI01']);
        $this->assertDatabaseHas('information', ['title' => 'Informasi publik']);
        $this->assertDatabaseHas('members', ['period_id' => DB::table('periods')->where('slug', '2025-2026')->value('id')]);
        $this->assertStringContainsString('src="/storage/content-media/nested/inline.png"', Article::value('content'));
        $disk->assertExists($media);

        $url = route('admin.settings.snapshot.restore');
        $this->post($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => false]))->post($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/settings')->assertOk()->assertSee('Pulihkan Snapshot Konten')
            ->assertSee('Versi 3.7.0')->assertSee('5 berkas media');
        $disk->delete('articles/cover.png');
        Article::where('slug', 'rilis')->update(['title' => 'Judul lokal']);
        $this->post($url)->assertRedirect('/admin/settings')->assertSessionHas('success',
            'Snapshot konten dipulihkan. '.array_sum($snapshot['meta']['counts']).' data dan 5 berkas media tersinkron.');
        $this->assertDatabaseHas('articles', ['slug' => 'rilis', 'title' => 'Artikel publik']);
        $this->assertDatabaseCount('academic_classes', 1);
        $this->assertDatabaseCount('academic_schedules', 1);
        $this->assertDatabaseCount('academic_schedule_dates', 1);
        $this->assertDatabaseCount('members', 1);
        $disk->assertExists('articles/cover.png');
    }

    public function test_homepage_links_directly_to_the_class_schedule(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('href="/informasi/akademis#jadwal"', false)
            ->assertSee('Cek Jadwal Kelas');
        $this->get('/informasi/akademis')->assertOk()->assertSee('id="jadwal"', false);
    }

    private function archivedSchedule(): array
    {
        $term = DB::table('academic_terms')->insertGetId([
            'academic_year' => '2026/2027', 'term' => 'ganjil', 'cohort_classes' => '{"3":["R3A"]}',
            'published_at' => now()->subDays(20), 'schedule_archived_at' => now()->subDay(),
        ]);
        $class = DB::table('academic_classes')->insertGetId(['term_id' => $term, 'semester' => 3, 'code' => 'R3A']);
        $schedule = DB::table('academic_schedules')->insertGetId($this->scheduleAttributes($class));
        DB::table('academic_schedule_dates')->insert([
            'schedule_id' => $schedule, 'meeting_date' => '2026-10-01', 'phase' => 'sebelum_uts',
        ]);

        return [$term, $class, $schedule];
    }

    private function scheduleAttributes(int $class): array
    {
        return [
            'class_id' => $class, 'course_name' => 'Bahasa Basis Data', 'type' => 'kuliah',
            'weekday' => 'Senin', 'starts_at' => '08:00:00', 'ends_at' => '10:00:00', 'sks' => null,
        ];
    }
}
