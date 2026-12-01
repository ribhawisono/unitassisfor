<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleSubmission;
use App\Models\Information;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseThreeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function submission(string $content): array
    {
        return [
            'author_name' => 'Mahasiswa',
            'author_npm' => '202433501234',
            'title' => 'Publikasi mahasiswa',
            'content' => $content,
            'photo_primary' => UploadedFile::fake()->createWithContent('sampul.png', file_get_contents(public_path('logo-prodi.png'))),
        ];
    }

    public function test_unchecked_information_stays_private_until_published(): void
    {
        $this->actingAs($this->admin());
        $fields = ['title' => 'Pengumuman draf', 'category' => 'Panduan KRS & Praktikum', 'excerpt' => 'Jadwal baru'];
        $this->post('/admin/informasi', $fields)->assertSessionHasNoErrors();
        $info = Information::sole();
        $this->assertFalse((bool) $info->is_active);
        $this->get('/')->assertOk()->assertDontSee($fields['title']);
        $this->put("/admin/informasi/{$info->id}", $fields + ['is_active' => '1'])->assertSessionHasNoErrors();
        $this->get('/')->assertSee($fields['title']);
    }

    public function test_module_download_requires_a_real_file(): void
    {
        $disk = Storage::fake('public');
        $path = 'modules/semester-1-modul.zip';
        $this->get('/informasi/akademis')->assertOk()->assertSee('Modul Belum Tersedia')->assertDontSee(route('modules.download', 1));
        $disk->put($path, 'Materi');
        $this->get('/informasi/akademis')->assertSee(route('modules.download', 1));
    }

    public function test_pending_photos_require_admin_access_and_are_published_only_after_approval(): void
    {
        $private = Storage::fake('local');
        $public = Storage::fake('public');
        $this->post('/kontak/tulis-artikel', $this->submission('Isi artikel'))->assertSessionHasNoErrors();
        $submission = ArticleSubmission::sole();
        $path = $submission->photo_primary;
        $private->assertExists($path);
        $public->assertMissing($path);
        $preview = route('admin.submissions.photo', [$submission, 'photo_primary']);
        $this->get($preview)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($preview)->assertForbidden();
        $this->actingAs($this->admin())->get($preview)->assertOk();
        $this->post(route('admin.submissions.approve', $submission))->assertSessionHasNoErrors();
        $article = Article::sole();
        $public->assertExists($article->photo_primary);
        $private->assertMissing($path);
        $this->get('/blog/'.$article->slug)->assertSee('/storage/'.$article->photo_primary);
    }

    public function test_rejection_removes_private_files(): void
    {
        $private = Storage::fake('local');
        $this->post('/kontak/tulis-artikel', $this->submission('Artikel untuk kurasi'))->assertSessionHasNoErrors();
        $submission = ArticleSubmission::sole();
        $this->actingAs($this->admin())->post(route('admin.submissions.reject', $submission))->assertRedirect();
        $private->assertMissing($submission->photo_primary);
        $this->get(route('admin.submissions.photo', [$submission, 'photo_primary']))->assertNotFound();
    }

    public function test_empty_markup_fails_public_admin_and_curation_validation(): void
    {
        $fields = $this->submission('<p></p>');
        $this->post('/kontak/tulis-artikel', $fields)->assertSessionHasErrors('content');
        $this->assertDatabaseCount('article_submissions', 0);
        $this->actingAs($this->admin())->post('/admin/articles', $fields)->assertSessionHasErrors('content');
        $fields['photo_primary'] = 'submissions/legacy.png';
        $submission = ArticleSubmission::create($fields + ['status' => 'pending']);
        $this->post(route('admin.submissions.approve', $submission))->assertSessionHasErrors('content');
        $this->assertSame('pending', $submission->fresh()->status);
        $this->assertDatabaseCount('articles', 0);
    }

    public function test_information_replacement_preserves_the_old_file_on_database_failure(): void
    {
        $disk = Storage::fake('public');
        $disk->put('informasi/original.png', 'Foto lama');
        $fields = ['title' => 'Informasi kampus', 'category' => 'Akademik', 'excerpt' => 'Jadwal'];
        $info = Information::create($fields + ['image_path' => 'informasi/original.png']);
        Information::updating(fn () => false);

        $this->actingAs($this->admin())->put("/admin/informasi/{$info->id}", $fields + [
            'image_path' => $this->submission('Isi')['photo_primary'],
        ])->assertServerError();
        $this->assertSame('informasi/original.png', $info->fresh()->image_path);
        $this->assertEquals(['informasi/original.png'], $disk->allFiles('informasi'));
    }

    public function test_member_period_scope_survives_deleting_the_last_member(): void
    {
        Storage::fake('public');
        $this->seed(\Database\Seeders\StructureSeeder::class);
        $member = \App\Models\Member::whereHas('period', fn ($query) => $query->where('is_active', true))->firstOrFail();
        $other = \App\Models\Division::whereDoesntHave('periods', fn ($query) => $query->where('periods.id', $member->period_id))->firstOrFail();
        $fields = ['name' => 'Pengurus', 'role' => 'Anggota', 'period_id' => $member->period_id];
        $this->actingAs($this->admin())->putJson("/admin/members/{$member->id}", $fields + [
            'division_id' => $other->id, 'tupoksi' => ['bukan teks'],
        ])->assertUnprocessable()->assertJsonValidationErrors(['division_id', 'tupoksi']);

        $division = $member->division_id;
        \App\Models\Member::where('period_id', $member->period_id)->where('division_id', $division)->delete();
        $this->post('/admin/members', $fields + [
            'division_id' => $division, 'photo_primary' => $this->submission('Isi')['photo_primary'],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('members', $fields + ['division_id' => $division]);
    }

    public function test_blog_paginates_across_database_and_archive_without_exposing_bodies(): void
    {
        foreach (range(1, 7) as $id) {
            Article::create([
                'slug' => 'artikel-'.$id, 'title' => 'Publikasi '.$id, 'excerpt' => 'Ringkasan',
                'content' => 'Isi lengkap khusus halaman detail', 'author_name' => 'Admin',
                'author_npm' => 'ADMIN', 'photo_primary' => 'images/logo-unitas.png',
            ]);
        }
        $this->get('/blog')->assertOk()->assertSee('Publikasi 7')->assertDontSee('Isi lengkap khusus halaman detail')
            ->assertDontSee('Publikasi 1');
        $this->get('/blog?page=2')->assertOk()->assertSee('Publikasi 1')->assertSee('belajar-laravel');
        $this->get('/blog?category=Tutorial')->assertSee('belajar-laravel')->assertDontSee('Publikasi 7');
        $this->get('/blog?q=Publikasi+2')->assertSee('artikel-2')->assertDontSee('artikel-7');
    }
}
