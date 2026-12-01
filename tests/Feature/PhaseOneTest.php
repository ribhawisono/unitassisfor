<?php

namespace Tests\Feature;

use App\Models\AcademicModule;
use App\Models\Article;
use App\Models\ArticleSubmission;
use App\Models\Aspirasi;
use App\Models\Event;
use App\Models\User;
use Database\Seeders\LegacyContentSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PDOException;
use Tests\TestCase;
use ZipArchive;

class PhaseOneTest extends TestCase
{
    use RefreshDatabase;

    public function test_aspirasi_requires_identifiers_only_for_named_submissions(): void
    {
        $this->get('/kontak/aspirasi')->assertOk()->assertSee('for="aspirasi-npm"', false);
        $this->postJson('/kontak/aspirasi', ['anonymous' => false, 'message' => 'Masukan'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'npm']);

        $this->post('/kontak/aspirasi', [
            'anonymous' => '0', 'name' => 'Mahasiswa', 'npm' => '202433501234', 'message' => 'Perbarui jadwal.',
        ])->assertRedirect('/kontak/aspirasi')->assertSessionHas('success');

        $this->postJson('/kontak/aspirasi', [
            'anonymous' => true, 'name' => 'Mahasiswa', 'npm' => '202433501234', 'message' => 'Masukan anonim.',
        ])->assertRedirect('/kontak/aspirasi');

        $this->assertDatabaseHas('aspirasis', ['anonymous' => true, 'name' => null, 'npm' => null, 'message' => 'Masukan anonim.']);
        $this->assertDatabaseHas('aspirasis', ['anonymous' => false, 'name' => 'Mahasiswa', 'npm' => '202433501234']);
    }

    public function test_failed_aspirasi_insert_logs_safe_context_and_shows_failure(): void
    {
        $message = 'Mohon perbarui jadwal praktikum.';
        Aspirasi::creating(static function (Aspirasi $entry): never {
            throw new QueryException('sqlite', 'insert into aspirasis (message) values (?)', [$entry->message],
                new PDOException('Simulated database write failure', 1));
        });

        Log::shouldReceive('error')->once()->with('Aspirasi database insert failed.', \Mockery::on(
            fn (array $context) => ($context['code'] ?? null) === 1
                && \Illuminate\Support\Str::isUuid($context['correlation_id'] ?? '')
                && count($context) === 2
        ));

        $this->post('/kontak/aspirasi', ['anonymous' => '1', 'message' => $message])
            ->assertRedirect('/kontak/aspirasi')
            ->assertSessionMissing('success');
        $this->get('/kontak/aspirasi')->assertOk()
            ->assertSee('Aspirasi gagal disimpan.')
            ->assertSee($message)
            ->assertDontSee('Aspirasi telah tersimpan');
        $this->assertDatabaseCount('aspirasis', 0);
    }

    public function test_public_aspirasi_is_rate_limited(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/kontak/aspirasi', ['anonymous' => '1', 'message' => 'Masukan'])->assertRedirect();
        }

        $this->post('/kontak/aspirasi', ['anonymous' => '1', 'message' => 'Masukan lain'])->assertTooManyRequests();
        $this->assertDatabaseCount('aspirasis', 5);
    }

    public function test_admin_routes_require_explicit_permissions(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin')->assertOk();
        $this->get('/admin/aspirasi')->assertOk();
    }

    public function test_new_public_aspirasi_is_first_in_the_authenticated_inbox(): void
    {
        // Fill one page so the new submission must move an older record to page two.
        for ($index = 1; $index <= 25; $index++) {
            Aspirasi::create(['anonymous' => true, 'message' => "Aspirasi lama nomor {$index}."]);
        }

        $inbox = '/admin/aspirasi';
        $this->get($inbox)->assertRedirect('/login');
        $message = 'Mohon tambahkan jadwal praktikum terbaru di halaman akademik.';
        $submission = [
            'anonymous' => '0',
            'name' => 'Nadia Putri',
            'npm' => '202433501234',
            'message' => $message,
        ];

        $this->post('/kontak/aspirasi', $submission)
            ->assertRedirect('/kontak/aspirasi')
            ->assertSessionHas('success');
        $this->assertDatabaseHas('aspirasis', $submission);

        $page = $this->actingAs($this->admin())->get($inbox)
            ->assertOk()
            ->assertSeeInOrder(['Nadia Putri', '202433501234', $message, 'Aspirasi lama nomor 25.'])
            ->assertDontSee('Aspirasi lama nomor 1.');
        $this->assertTrue($page->headers->hasCacheControlDirective('no-store'));

        $this->get('/admin')->assertOk()->assertViewHas('aspirasiCount', 26)
            ->assertSee('id="aspirasi-count"', false);

        $this->artisan('unitas:debug-aspirasi')
            ->expectsOutputToContain('Total aspirasis: 26')
            ->expectsOutputToContain('Nadia Putri')
            ->expectsOutputToContain('Anonim')
            ->assertSuccessful();

        $this->get($inbox.'?page=2')->assertOk()
            ->assertSee('Aspirasi lama nomor 1.')
            ->assertDontSee($message);
    }

    public function test_only_admins_can_review_and_delete_aspirasi(): void
    {
        $entry = Aspirasi::create(['anonymous' => true, 'message' => 'Tolong tambahkan jadwal pengganti praktikum.']);
        $review = route('admin.aspirasi.review', $entry);
        $delete = route('admin.aspirasi.destroy', $entry);
        $this->assertSame('pending', $entry->fresh()->status);

        $this->patch($review)->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->patch($review)->assertForbidden();
        $this->delete($delete)->assertForbidden();

        $this->actingAs($this->admin())->get('/admin/aspirasi')->assertOk()->assertSee('PENDING');
        $this->patch($review)->assertRedirect(route('admin.aspirasi'));
        $this->assertDatabaseHas('aspirasis', ['id' => $entry->id, 'status' => 'reviewed']);
        $this->get('/admin/aspirasi')->assertOk()->assertSee('DITINJAU');

        $this->delete($delete)->assertRedirect(route('admin.aspirasi'));
        $this->assertModelMissing($entry);
    }

    public function test_imported_event_shows_drive_link_and_its_persisted_gallery(): void
    {
        $event = Event::where('slug', 'musun-si-26')->firstOrFail();
        $event->update(['gallery' => [['url' => 'storage/events/dokumentasi.jpg']]]);

        $this->get('/events/musun-si-26')->assertOk()
            ->assertSee('Buka Dokumentasi Lengkap (Google Drive)')
            ->assertSee($event->documentationUrl())
            ->assertSee('/storage/events/dokumentasi.jpg');
    }

    public function test_reimport_keeps_changes_and_does_not_restore_deleted_events(): void
    {
        $event = Event::where('slug', 'musun-si-26')->firstOrFail();
        $event->delete();
        AcademicModule::findOrFail(1)->update(['module_path' => null]);

        $this->seed(LegacyContentSeeder::class);

        $this->assertSoftDeleted($event);
        $this->assertNull(AcademicModule::findOrFail(1)->module_path);
    }

    public function test_curation_publishes_once_and_retains_the_public_slug_and_photos(): void
    {
        $submission = ArticleSubmission::create([
            'title' => 'Belajar Laravel',
            'author_name' => 'Mahasiswa',
            'author_npm' => '202433501234',
            'content' => '<p class="lead"><strong>Isi artikel</strong></p>',
            'photo_primary' => 'submissions/utama.jpg',
            'photo_secondary' => 'submissions/kedua.jpg',
            'photo_extra' => 'submissions/ketiga.jpg',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin());
        $approve = route('admin.submissions.approve', $submission);
        $this->post($approve)->assertRedirect(route('admin.submissions'));
        $this->post($approve)->assertConflict();
        $this->post(route('admin.submissions.reject', $submission))->assertConflict();

        $this->assertDatabaseCount('articles', 1);
        $article = Article::where('article_submission_id', $submission->id)->sole();
        $this->assertNotSame('belajar-laravel', $article->slug);
        $this->put(route('admin.articles.update', $article), [
            'title' => 'Judul baru', 'author_name' => 'Mahasiswa', 'content' => $submission->content,
        ])->assertRedirect(route('admin.articles'));

        $this->assertSame($article->slug, $article->fresh()->slug);
        $this->get('/blog/'.$article->slug)->assertOk()
            ->assertSee('<p><strong>Isi artikel</strong></p>', false)
            ->assertDontSee('class="lead"', false)
            ->assertSee('/storage/submissions/kedua.jpg')
            ->assertSee('/storage/submissions/ketiga.jpg');
    }

    public function test_event_updates_keep_legacy_slugs_and_validate_covers(): void
    {
        $event = Event::where('slug', 'musun-si-26')->firstOrFail();
        $data = [
            'title' => 'Judul event baru', 'category' => 'Organisasi', 'date' => '2026-11-25',
            'date_label' => '25 November 2026', 'excerpt' => 'Ringkasan', 'description' => 'Dokumentasi',
        ];

        $this->actingAs($this->admin())->putJson(route('admin.events.update', $event), $data + [
            'cover_image' => UploadedFile::fake()->createWithContent('cover.txt', 'test'),
        ])->assertUnprocessable()->assertJsonValidationErrors('cover_image');

        $this->put(route('admin.events.update', $event), $data)->assertRedirect(route('admin.events'));
        $this->assertSame('musun-si-26', $event->fresh()->slug);
        $this->get('/events/musun-si-26')->assertOk()->assertSee('Judul event baru');
    }

    public function test_module_replacement_keeps_old_file_on_invalid_upload_and_checks_semester(): void
    {
        $disk = Storage::fake('public');
        $old = AcademicModule::findOrFail(1)->module_path;
        $disk->put($old, 'Previously published file');
        $this->actingAs($this->admin());

        $this->post('/admin/modul/999/upload', ['module_file' => $this->zip()])->assertNotFound();
        $this->assertSame([$old], $disk->allFiles('modules'));

        $this->postJson('/admin/modul/1/upload', [
            'module_file' => UploadedFile::fake()->createWithContent('modul.txt', 'invalid'),
        ])->assertUnprocessable()->assertJsonValidationErrors('module_file');
        $disk->assertExists($old);

        $this->post('/admin/modul/1/upload', ['module_file' => $this->zip()])->assertRedirect(route('admin.modul'));
        $replacement = AcademicModule::findOrFail(1)->module_path;
        $this->assertNotSame($old, $replacement);
        $disk->assertExists($replacement);
        $disk->assertMissing($old);

        $this->delete('/admin/modul/1/delete')->assertRedirect();
        $this->assertNull(AcademicModule::findOrFail(1)->module_path);
        $disk->assertMissing($replacement);
    }

    public function test_module_keeps_previous_download_when_metadata_update_is_cancelled(): void
    {
        $disk = Storage::fake('public');
        $old = AcademicModule::findOrFail(1)->module_path;
        $disk->put($old, 'Previously published file');
        AcademicModule::updating(fn () => false);

        $this->actingAs($this->admin())
            ->post('/admin/modul/1/upload', ['module_file' => $this->zip()])
            ->assertInternalServerError();

        $this->assertSame($old, AcademicModule::findOrFail(1)->module_path);
        $this->assertSame([$old], $disk->allFiles('modules'));
    }

    public function test_non_admin_cannot_sign_in_and_login_attempts_are_rate_limited(): void
    {
        $user = User::factory()->create();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'password'])
                ->assertSessionHasErrors('email');
        }

        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertTooManyRequests();
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function zip(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'unitas-zip-');
        try {
            $zip = new ZipArchive;
            $zip->open($path, ZipArchive::OVERWRITE);
            $zip->addFromString('modul.txt', 'Materi kuliah');
            $zip->close();

            return UploadedFile::fake()->createWithContent('modul.zip', file_get_contents($path));
        } finally {
            unlink($path);
        }
    }
}
