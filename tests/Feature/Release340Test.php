<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Division;
use App\Models\Event;
use App\Models\Information;
use App\Models\Member;
use App\Models\Period;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\ViteManifestNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;
use RuntimeException;
use Tests\TestCase;

class Release340Test extends TestCase
{
    use RefreshDatabase;

    private const PREVIEW_NOTICE = 'Mode Pratinjau Admin — Konten ini belum tayang untuk publik.';

    public function test_missing_page_renders_the_branded_404(): void
    {
        $response = $this->get('/phase-10-missing-page')
            ->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('Kembali ke Beranda');

        $this->assertCleanErrorPage($response->getContent(), 404);
    }

    public function test_expired_form_renders_the_branded_419(): void
    {
        config(['session.driver' => 'array']);
        $this->app->bind(ValidateCsrfToken::class, static fn ($app) => new class($app, $app['encrypter']) extends ValidateCsrfToken
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        Route::post('/phase-10-expired-form', fn () => response()->noContent())->middleware('web');

        $response = $this->post('/phase-10-expired-form')
            ->assertStatus(419)
            ->assertSee('Sesi Halaman Kedaluwarsa')
            ->assertSee('Draf lokal yang sudah tersimpan tetap aman di browser ini.')
            ->assertSee('Muat Ulang Halaman')
            ->assertSee('window.location.replace', false);

        $this->assertCleanErrorPage($response->getContent(), 419);

        Route::get('/phase-10-expired-page', fn () => abort(419));
        $this->get('/phase-10-expired-page')
            ->assertStatus(419)
            ->assertSee('window.location.reload()', false);
    }

    public function test_production_exception_renders_the_branded_500_without_a_database_or_build(): void
    {
        $database = config('database.default');
        config(['app.debug' => false, 'database.default' => 'unavailable']);
        Vite::shouldReceive('asset')->once()->andThrow(new ViteManifestNotFoundException('Missing build'));
        Route::get('/phase-10-server-error', fn () => throw new RuntimeException('private error detail'));

        try {
            $response = $this->get('/phase-10-server-error')
                ->assertStatus(500)
                ->assertSee('Terjadi Gangguan pada Server')
                ->assertSee('Kembali ke Beranda')
                ->assertDontSee('private error detail');
        } finally {
            config(['database.default' => $database]);
        }
        $this->assertCleanErrorPage($response->getContent(), 500);
    }

    public function test_draft_and_scheduled_details_and_quick_links_require_admin_preview(): void
    {
        $details = [];
        foreach (['draft', 'scheduled'] as $status) {
            $publication = ['status' => $status, 'published_at' => $status === 'scheduled' ? now()->addHour() : null];
            $article = Article::create($publication + [
                'title' => "Artikel pratinjau $status", 'slug' => "article-preview-$status",
                'content' => 'Isi artikel untuk pratinjau.', 'author_name' => 'Admin',
                'author_npm' => 'ADMIN', 'photo_primary' => 'article-preview.jpg',
            ]);
            $event = Event::create($publication + [
                'title' => "Kegiatan pratinjau $status", 'slug' => "event-preview-$status", 'category' => 'Seminar',
                'date' => '2090-12-01', 'date_label' => '1 Desember 2090',
                'excerpt' => 'Ringkasan kegiatan.', 'description' => 'Isi kegiatan untuk pratinjau.',
            ]);
            $info = Information::create($publication + [
                'title' => "Informasi pratinjau $status", 'category' => 'Ensiklopedi Sisfor',
                'excerpt' => 'Ringkasan informasi.', 'content' => 'Isi informasi untuk pratinjau.',
                'is_active' => true,
            ]);
            $details[] = ['articles', "blog/{$article->slug}", $article];
            $details[] = ['events', "events/{$event->slug}", $event];
            $details[] = ['informasi', "informasi/{$info->id}", $info];
        }

        foreach ($details as [, $path, $record]) {
            $this->get("/$path?preview=1")->assertNotFound()->assertDontSee($record->title);
            $this->get("/$path")->assertNotFound();
        }
        $this->get('/')->assertOk()->assertDontSee('Informasi pratinjau');
        $this->get('/informasi/akademis')->assertOk()->assertDontSee('Informasi pratinjau');

        $this->actingAs(User::factory()->create(['is_admin' => false]));
        foreach ($details as [, $path]) {
            $this->get("/$path?preview=1")->assertNotFound();
        }

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach ($details as [$section, $path, $record]) {
            $previewUrl = url("/$path?preview=1");
            $this->get($previewUrl)->assertOk()->assertSee($record->title)->assertSee(self::PREVIEW_NOTICE)
                ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
                ->assertHeader('Cache-Control', 'no-store, private');
            $this->get("/$path")->assertNotFound();
            $this->get(route("admin.$section"))->assertOk()->assertSee('href="'.$previewUrl.'"', false);
            $this->get(route("admin.$section.edit", $record->id))->assertOk()
                ->assertSee('Lihat di Web')->assertSee('href="'.$previewUrl.'"', false);
        }

        $this->travel(2)->hours();
        $this->app['auth']->forgetGuards();
        foreach ($details as [, $path, $record]) {
            if ($record->status === 'scheduled') {
                $this->get("/$path")->assertOk()->assertSee($record->title)->assertDontSee(self::PREVIEW_NOTICE);
            }
        }
    }

    public function test_empty_filtered_catalogs_offer_a_one_click_reset(): void
    {
        $this->get('/blog?q=phase10-no-result')->assertOk()
            ->assertSee('Reset Semua Filter')->assertSee('href="'.route('blog.index').'"', false);
        $this->get('/events?category=phase10-no-result')->assertOk()
            ->assertSee('Reset Semua Filter')->assertSee('href="'.route('events.index').'"', false);
        $this->get('/modul?module_q=phase10-no-result&module_semester=1&kelas=R3A')->assertOk()
            ->assertSee('Reset Semua Filter')
            ->assertSee('href="'.url('/modul?kelas=R3A').'#kurikulum"', false);

        foreach (['/blog?q=phase10-no-result', '/events?category=phase10-no-result', '/modul?module_q=phase10-no-result'] as $url) {
            $this->getJson($url)->assertOk()->assertJsonPath('pagination.total', 0)->assertSee('Reset Semua Filter');
        }
    }

    public function test_admin_can_schedule_information_from_wib_and_keep_it_inactive(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $scheduled = now('Asia/Jakarta')->addDay()->startOfHour();
        $fields = [
            'title' => 'Pengumuman terjadwal', 'category' => 'Ensiklopedi Sisfor',
            'excerpt' => 'Ringkasan pengumuman.', 'content' => 'Isi pengumuman.',
            'status' => 'scheduled', 'published_at' => $scheduled->format('Y-m-d\TH:i'),
            'is_active' => '0',
        ];

        $this->from(route('admin.informasi'))->post(route('admin.informasi.store'), $fields)
            ->assertRedirect(route('admin.informasi'))->assertSessionHasNoErrors();
        $info = Information::sole();
        $this->assertSame('scheduled', $info->status);
        $this->assertTrue($scheduled->equalTo($info->published_at));

        $this->travel(2)->days();
        $this->get(route('information.show', $info))->assertNotFound();
        $this->put(route('admin.informasi.update', $info), array_replace($fields, ['is_active' => '1']))
            ->assertRedirect(route('admin.informasi'))->assertSessionHasNoErrors();
        $this->get(route('information.show', $info))->assertOk()->assertDontSee(self::PREVIEW_NOTICE);
    }

    public function test_inactive_period_can_be_deleted_but_active_period_is_protected(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $active = Period::create(['slug' => 'active-period', 'label' => 'Periode aktif', 'is_active' => true]);
        $inactive = Period::create(['slug' => 'past-period', 'label' => 'Periode lama', 'is_active' => false]);
        $this->get(route('admin.periods'))->assertOk()
            ->assertSee('Hapus Periode Kepengurusan')->assertSee($inactive->label);
        $this->deleteJson(route('admin.periods.destroy', $active))->assertUnprocessable()->assertJsonValidationErrors('period');
        $this->assertModelExists($active);
        $this->delete(route('admin.periods.destroy', $inactive))->assertRedirect();
        $this->assertModelMissing($inactive);
    }

    public function test_admin_guide_is_available_only_to_admins(): void
    {
        $url = route('admin.panduan');
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => false]))->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))->get($url)->assertOk()
            ->assertSee('Panduan Admin')->assertSee('Menulis dan menjadwalkan konten')
            ->assertSee('Mengelola proker, event, dan kiriman mahasiswa')
            ->assertSee('Menindaklanjuti dan mengarsipkan Aspirasi')
            ->assertSee('php artisan content:snapshot')->assertSee('<details', false);
    }

    public function test_dashboard_reports_handover_status_and_only_counts_unpublished_workflow_content(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin')->assertOk()->assertSee('Belum ada periode aktif.')->assertSee('0 konten (Draft dan Scheduled)');
        Period::create(['slug' => 'handover-active', 'label' => '2026/2027', 'name' => 'Kabinet Serah Terima', 'is_active' => true]);
        foreach (['draft' => null, 'future' => now()->addDay(), 'due' => now()->subDay()] as $stage => $publishedAt) {
            $publication = ['status' => $stage === 'draft' ? 'draft' : 'scheduled', 'published_at' => $publishedAt];
            Article::create($publication + [
                'title' => "Artikel $stage", 'slug' => "handover-article-$stage", 'content' => 'Isi.',
                'author_name' => 'Admin', 'author_npm' => 'ADMIN', 'photo_primary' => 'cover.jpg',
            ]);
            Event::create($publication + [
                'title' => "Kegiatan $stage", 'slug' => "handover-event-$stage", 'category' => 'Seminar',
                'date' => '2090-12-01', 'date_label' => '1 Desember 2090', 'excerpt' => 'Ringkasan.', 'description' => 'Isi.',
            ]);
            Information::create($publication + [
                'title' => "Informasi $stage", 'category' => 'Ensiklopedi Sisfor',
                'excerpt' => 'Ringkasan.', 'is_active' => true,
            ]);
        }
        Information::create([
            'title' => 'Informasi nonaktif lama', 'category' => 'Ensiklopedi Sisfor', 'excerpt' => 'Ringkasan.',
            'status' => 'published', 'is_active' => false,
        ]);

        $link = public_path('storage');
        $target = config('filesystems.links')[$link] ?? storage_path('app/public');
        $linked = is_dir($link) && realpath($link) === realpath($target);
        $this->get('/admin')->assertOk()->assertSee('Status Sistem dan Serah Terima')->assertSee('Kabinet Serah Terima')
            ->assertSee('6 konten (Draft dan Scheduled)')->assertSee(route('admin.panduan'))
            ->assertSee($linked ? 'public/storage terhubung' : 'public/storage belum terhubung')
            ->assertSee(extension_loaded('gd') ? 'GD tersedia' : 'GD belum tersedia');

        config(['filesystems.links' => [$link => storage_path('missing-phase-10-target')]]);
        $this->get('/admin')->assertOk()->assertSee('public/storage belum terhubung');
    }

    public function test_member_archive_mutations_require_explicit_unlock_for_both_source_and_destination(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Storage::fake('public');
        $archive = Period::create(['slug' => 'archive-members', 'label' => 'Periode Arsip', 'is_active' => false]);
        $active = Period::create(['slug' => 'active-members', 'label' => 'Periode Aktif', 'is_active' => true]);
        $division = Division::create(['slug' => 'handover-members', 'name' => 'Divisi Serah Terima']);
        $division->periods()->attach([$archive->id, $active->id]);
        $fields = ['name' => 'Pengurus Arsip', 'role' => 'Anggota', 'period_id' => $archive->id, 'division_id' => $division->id];
        $photo = fn () => UploadedFile::fake()->createWithContent('foto.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a7xkAAAAASUVORK5CYII='
        ));

        $list = route('admin.members', ['period_id' => $archive->id]);
        $unlocked = route('admin.members', ['period_id' => $archive->id, 'unlock_archive' => 1]);
        $this->post(route('admin.members.store'), $fields + ['photo_primary' => $photo()])->assertForbidden();
        $this->assertDatabaseCount('members', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->from($unlocked)->post(route('admin.members.store'), $fields + ['photo_primary' => $photo(), 'unlock_archive' => 1])
            ->assertRedirect($unlocked)->assertSessionHasNoErrors();
        $member = Member::sole();
        $edit = route('admin.members.edit', $member);
        $this->get($list)->assertOk()->assertSee('Periode Arsip — Data dikunci secara default untuk menjaga histori kepengurusan.')
            ->assertSee($member->name)->assertDontSee('Tambah Pengurus')->assertDontSee($edit);
        $this->get($unlocked)->assertOk()->assertSee('Kunci Kembali Arsip')->assertSee('Tambah Pengurus');
        $this->get($edit)->assertRedirect($list);
        $this->get($edit.'?unlock_archive=1')->assertOk()->assertSee('name="unlock_archive" value="1"', false);

        $update = route('admin.members.update', $member);
        $delete = route('admin.members.destroy', $member);
        $updated = array_replace($fields, ['name' => 'Pengurus Dikoreksi']);
        $this->putJson($update, $updated)->assertForbidden();
        $this->putJson($update, array_replace($updated, ['period_id' => $active->id]))->assertForbidden();
        $this->deleteJson($delete, ['unlock_archive' => 'yes'])->assertForbidden();
        $this->assertDatabaseHas('members', $fields);

        $other = Member::create(array_replace($fields, ['name' => 'Pengurus Aktif', 'period_id' => $active->id, 'photo_primary' => 'images/logo-unitas.png']));
        $this->putJson(route('admin.members.update', $other), $fields)->assertForbidden();
        $this->put($update, $updated + ['unlock_archive' => 1])->assertRedirect();
        $this->assertDatabaseHas('members', $updated);
        $this->delete($delete.'?unlock_archive=1')->assertRedirect();
        $this->assertModelMissing($member);
        Storage::disk('public')->assertMissing($member->photo_primary);
    }

    private function assertCleanErrorPage(string $html, int $code): void
    {
        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);

        $this->assertSame('id', $xpath->evaluate('string(/html/@lang)'));
        $this->assertSame((string) $code, $xpath->evaluate('normalize-space(//main/h1/span[@class="code"])'));
        $this->assertSame(1, $xpath->query('//h1')->length);
        $this->assertSame(1, $xpath->query('//main/a | //main/button')->length);
        $this->assertSame(0, $xpath->query('//img | //svg | //picture | //canvas | //script[@src] | //link[@rel="stylesheet"]')->length);
        $this->assertStringContainsString('Plus Jakarta Sans', $html);
        $this->assertStringNotContainsString('gradient(', $html);
    }
}
