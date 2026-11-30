<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleSubmission;
use App\Models\Event;
use App\Models\User;
use App\Support\ArticleHtml;
use Database\Seeders\ArticleSnapshotSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Release320Test extends TestCase
{
    use RefreshDatabase;

    private ?string $snapshot = null;

    protected function tearDown(): void
    {
        if ($this->snapshot && is_file($this->snapshot)) unlink($this->snapshot);
        parent::tearDown();
    }

    private function photo(int $kb = 8192): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('foto.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a7xkAAAAASUVORK5CYII='))->size($kb);
    }

    private function admin(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Storage::fake('public');
    }

    private function figure(): string
    {
        return '<p>Paragraf pembuka.</p><figure class="article-figure evil" onclick="bad()"><img src="/storage/content-media/foto.png" alt="Foto kegiatan" onerror="bad()"><figcaption>Keterangan <strong>foto</strong></figcaption></figure><p>Penutup.</p>';
    }

    public function test_media_upload_requires_admin_and_stores_an_eight_mb_image(): void
    {
        Storage::fake('public');
        $this->postJson('/admin/media/upload', ['image' => $this->photo()])->assertUnauthorized();
        $this->actingAs(User::factory()->create(['is_admin' => false]));
        $this->postJson('/admin/media/upload', ['image' => $this->photo()])->assertForbidden();
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->admin();
        $response = $this->postJson('/admin/media/upload', ['image' => $this->photo()])->assertCreated();
        $url = $response->json('url');
        $this->assertStringStartsWith('/storage/content-media/', $url);
        Storage::disk('public')->assertExists(substr($url, strlen('/storage/')));
        $second = $this->postJson('/admin/media/upload', ['image' => $this->photo()])->assertCreated()->json('url');
        $this->assertNotSame($url, $second);
        $this->postJson('/admin/media/upload', ['image' => $this->photo(8193)])
            ->assertUnprocessable()->assertJsonPath('errors.image.0', 'Ukuran foto maksimal 8 MB per berkas.');
        foreach (['payload.svg' => '<svg xmlns="http://www.w3.org/2000/svg"><script>bad()</script></svg>', 'payload.jpg' => '<?php echo 1;'] as $name => $body) {
            $path = tempnam(sys_get_temp_dir(), 'invalid-media-');
            file_put_contents($path, $body);
            try {
                $this->postJson('/admin/media/upload', ['image' => new UploadedFile($path, $name, null, null, true)])
                    ->assertUnprocessable()->assertJsonValidationErrors('image');
            } finally { unlink($path); }
        }
        $this->assertCount(2, Storage::disk('public')->allFiles());
    }

    public function test_article_and_event_create_update_accept_eight_mb_and_reject_larger_photos(): void
    {
        $this->admin();
        $articleData = ['title' => 'Foto inline', 'author_name' => 'Redaksi', 'content' => $this->figure()];
        $this->post('/admin/articles', $articleData + ['photo_primary' => $this->photo(), 'photo_secondary' => $this->photo(), 'photo_extra' => $this->photo()])->assertSessionHasNoErrors()->assertRedirect();
        $article = Article::where('title', 'Foto inline')->firstOrFail();
        $this->get('/blog/'.$article->slug)->assertOk()->assertSee('<figure class="article-figure">', false)->assertSee('<figcaption>Keterangan <strong>foto</strong></figcaption>', false)->assertDontSee('bad()');
        $this->put('/admin/articles/'.$article->id, $articleData + ['photo_primary' => $this->photo()])->assertSessionHasNoErrors();
        $this->put('/admin/articles/'.$article->id, $articleData + ['photo_primary' => $this->photo(8193)])->assertSessionHasErrors('photo_primary');
        foreach (['photo_primary', 'photo_secondary', 'photo_extra'] as $field) {
            $files = ['photo_primary' => $this->photo(), $field => $this->photo(8193)];
            $this->post('/admin/articles', $articleData + $files)->assertSessionHasErrors($field);
        }
        $eventData = ['title' => 'Acara foto', 'category' => 'Seminar', 'date' => '2026-11-30', 'date_label' => '30 November 2026', 'excerpt' => 'Ringkasan', 'description' => $this->figure()];
        $this->post('/admin/events', $eventData + ['cover_image' => $this->photo()])->assertSessionHasNoErrors();
        $event = Event::where('title', 'Acara foto')->firstOrFail();
        $this->assertStringNotContainsString('onclick', $event->description);
        $this->get('/events/'.$event->slug)->assertOk()->assertSee('<figure class="article-figure">', false)->assertDontSee('bad()');
        $this->put('/admin/events/'.$event->id, $eventData + ['cover_image' => $this->photo()])->assertSessionHasNoErrors();
        $this->post('/admin/events', $eventData + ['cover_image' => $this->photo(8193)])->assertSessionHasErrors('cover_image');
        $this->put('/admin/events/'.$event->id, $eventData + ['cover_image' => $this->photo(8193)])->assertSessionHasErrors('cover_image');
    }

    public function test_public_submission_keeps_photos_private_and_validates_all_three_sizes(): void
    {
        Storage::fake('local');
        $data = ['title' => 'Kiriman foto', 'author_name' => 'Mahasiswa', 'author_npm' => '202433500123', 'content' => '<h2>Pengalaman</h2><p>Cerita kegiatan mahasiswa.</p>'];
        $this->post('/kontak/tulis-artikel', $data + ['photo_primary' => $this->photo(), 'photo_secondary' => $this->photo(), 'photo_extra' => $this->photo()])->assertSessionHasNoErrors()->assertSessionHas('success');
        $submission = ArticleSubmission::firstOrFail();
        foreach (['photo_primary', 'photo_secondary', 'photo_extra'] as $field) {
            Storage::disk('local')->assertExists($submission->$field);
            $files = ['photo_primary' => $this->photo(), $field => $this->photo(8193)];
            $this->post('/kontak/tulis-artikel', $data + $files)->assertSessionHasErrors([$field => 'Ukuran foto maksimal 8 MB per berkas.']);
        }
        $this->assertDatabaseCount('article_submissions', 1);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('admin.submissions.show', $submission))->assertOk()->assertSee('<h2>Pengalaman</h2>', false);
    }

    public function test_figure_sanitizer_normalizes_whitespace_and_drops_base64_scripts_and_empty_captions(): void
    {
        $input = $this->figure().'<script>bad()</script><figure style="color:red"><img src="data:image/png;base64,AAA"><figcaption>&nbsp; &#160; '."\u{00A0}".'</figcaption></figure><img src="javascript:bad()">';
        $safe = ArticleHtml::sanitize($input);
        $this->assertStringContainsString('<figure class="article-figure">', $safe);
        $this->assertStringContainsString('alt="Foto kegiatan"', $safe);
        $this->assertSame(1, substr_count($safe, '<figcaption>'));
        foreach (['data:image', 'javascript:', 'bad()', 'onclick', 'onerror', 'style=', 'evil', '<script'] as $bad) $this->assertStringNotContainsString($bad, $safe);
        $this->assertSame($safe, ArticleHtml::sanitize($safe));
        $this->assertSame('A B C', ArticleHtml::sanitize('A&nbsp;B'."\u{00A0}".'C'));
    }

    public function test_snapshot_round_trip_is_idempotent_and_preserves_metadata_without_foreign_ids(): void
    {
        $this->snapshot = tempnam(sys_get_temp_dir(), 'unitas-snapshot-');
        config(['content.article_snapshot_path' => $this->snapshot]);
        $article = Article::unguarded(fn () => Article::create(['title' => 'Artikel α', 'slug' => 'snapshot-alpha', 'category' => 'Organisasi', 'content' => '<p>Isi artikel.</p>', 'author_name' => 'Redaksi', 'author_npm' => 'ADMIN', 'photo_primary' => 'articles/cover.png', 'photo_extra' => 'articles/extra.webp', 'published_on' => '2026-11-30', 'date_label' => '30 November 2026', 'read_time' => '2 menit']));
        $this->artisan('articles:snapshot')->assertSuccessful();
        $json = File::get($this->snapshot);
        $items = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        $this->assertStringContainsString('Artikel α', $json);
        $this->assertStringContainsString('articles/cover.png', $json);
        $this->assertSame('published', $items[0]['status']);
        $this->assertSame('2026-11-30', $items[0]['published_at']);
        $this->assertArrayNotHasKey('id', $items[0]);
        $this->assertArrayNotHasKey('article_submission_id', $items[0]);
        $article->delete();
        $this->seed(ArticleSnapshotSeeder::class);
        $first = Article::firstOrFail()->getAttributes();
        $this->seed(ArticleSnapshotSeeder::class);
        $this->assertSame($first, Article::firstOrFail()->getAttributes());
        $this->assertDatabaseCount('articles', 1);
        $this->assertDatabaseHas('articles', ['slug' => 'snapshot-alpha', 'category' => 'Organisasi', 'photo_primary' => 'articles/cover.png', 'published_on' => '2026-11-30']);
        $items[0]['title'] = 'Judul diperbarui';
        File::put($this->snapshot, json_encode($items));
        $this->seed(ArticleSnapshotSeeder::class);
        $this->assertSame('Judul diperbarui', Article::first()->title);
    }

    public function test_snapshot_missing_file_is_safe_and_invalid_records_do_not_partially_import(): void
    {
        $this->snapshot = tempnam(sys_get_temp_dir(), 'unitas-snapshot-'); unlink($this->snapshot);
        config(['content.article_snapshot_path' => $this->snapshot]);
        $this->seed(ArticleSnapshotSeeder::class);
        File::put($this->snapshot, '[{"slug":"incomplete"}]');
        try { $this->seed(ArticleSnapshotSeeder::class); $this->fail('Invalid snapshot should fail.'); }
        catch (\Illuminate\Validation\ValidationException $error) { $this->assertArrayHasKey('items.0.title', $error->errors()); }
        $this->assertDatabaseCount('articles', 0);
    }

    public function test_editor_guards_toasts_and_sizes_render_on_public_and_admin_forms(): void
    {
        $this->get('/kontak/tulis-artikel')->assertOk()->assertSee('min-h-[350px]', false)->assertSee('rich-editor-public')->assertSee('toastNotifications(');
        $this->admin();
        foreach (['/admin/articles/create', '/admin/events'] as $url) {
            $response = $this->get($url)->assertOk()->assertSee('min-h-[450px]', false)->assertSee('admin\/media\/upload', false)->assertSee('guardLeave($event)', false);
            $doc = new DOMDocument; @$doc->loadHTML($response->getContent());
            $buttons = (new DOMXPath($doc))->query('//form[@x-data="contentForm"]//button[@type="submit"]');
            $this->assertSame(1, $buttons->length);
            $this->assertSame('submitting || uploads > 0', $buttons->item(0)->getAttribute(':disabled'));
        }
    }
}
