<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleSubmission;
use App\Models\Event;
use App\Models\Information;
use App\Models\User;
use App\Support\ContentImage;
use App\Support\ImageOptimizer;
use Database\Seeders\ContentSnapshotSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Release330Test extends TestCase
{
    use RefreshDatabase;

    private array $temporary = [];

    protected function tearDown(): void
    {
        foreach ($this->temporary as $path) if (is_file($path)) unlink($path);
        parent::tearDown();
    }

    private function image(string $format = 'png', int $width = 2400, int $height = 1200): UploadedFile
    {
        if (! extension_loaded('gd')) $this->markTestSkipped('GD tidak tersedia pada runtime ini.');
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        for ($x = (int) ($width / 2); $x < $width; $x++) {
            $color = imagecolorallocatealpha($image, $x % 256, ($x * 7) % 256, ($x * 13) % 256, 0);
            imageline($image, $x, 0, $x, $height - 1, $color);
        }
        $path = tempnam(sys_get_temp_dir(), 'unitas-test-image-');
        $this->temporary[] = $path;
        match ($format) {
            'jpeg' => imagejpeg($image, $path, 100),
            'webp' => imagewebp($image, $path, 100),
            default => imagepng($image, $path, 0),
        };
        imagedestroy($image);
        return new UploadedFile($path, 'foto.'.$format, 'image/'.$format, null, true);
    }

    public function test_optimization_resizes_compresses_and_preserves_original_format_and_alpha(): void
    {
        foreach (['jpeg', 'png', 'webp'] as $format) {
            $input = $this->image($format);
            $output = app(ImageOptimizer::class)->optimize($input);
            $this->assertNotSame($input, $output);
            $this->temporary[] = $output->getPathname();
            $dimensions = getimagesize($output->getPathname());
            $this->assertSame([1600, 800], array_slice($dimensions, 0, 2));
            $this->assertSame('image/'.$format, $dimensions['mime']);
            $this->assertLessThan($input->getSize(), $output->getSize());
            if ($format !== 'jpeg') {
                $decoded = imagecreatefromstring(file_get_contents($output->getPathname()));
                $this->assertSame(127, imagecolorsforindex($decoded, imagecolorat($decoded, 5, 5))['alpha']);
                imagedestroy($decoded);
            }
            fwrite(STDOUT, sprintf("\nMETRIK %s: 2400x1200 %d byte -> 1600x800 %d byte\n", $format, $input->getSize(), $output->getSize()));
        }
    }

    public function test_small_images_are_not_upscaled_and_configured_width_is_used(): void
    {
        $input = $this->image('jpeg', 100, 50);
        $output = app(ImageOptimizer::class)->optimize($input);
        $this->temporary[] = $output->getPathname();
        $this->assertSame([100, 50], array_slice(getimagesize($output->getPathname()), 0, 2));
        config(['content.image_max_width' => 80, 'content.image_quality' => 70]);
        $output = app(ImageOptimizer::class)->optimize($input);
        $this->temporary[] = $output->getPathname();
        $this->assertSame([80, 40], array_slice(getimagesize($output->getPathname()), 0, 2));
    }

    public function test_jpeg_exif_rotations_are_applied_before_resizing(): void
    {
        if (! extension_loaded('exif')) $this->markTestSkipped('EXIF tidak tersedia pada runtime ini.');
        foreach ([3 => [100, 60], 6 => [60, 100], 8 => [60, 100]] as $orientation => $expected) {
            $input = $this->image('jpeg', 100, 60);
            $jpeg = file_get_contents($input->getPathname());
            // Minimal EXIF TIFF directory with the orientation tag, independent of external fixture files.
            $exif = "Exif\0\0II".pack('vV', 42, 8).pack('v', 1).pack('vvVv', 0x0112, 3, 1, $orientation)."\0\0".pack('V', 0);
            file_put_contents($input->getPathname(), substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2));
            $output = app(ImageOptimizer::class)->optimize($input);
            $this->temporary[] = $output->getPathname();
            $this->assertSame($expected, array_slice(getimagesize($output->getPathname()), 0, 2));
            $rotated = imagecreatefromjpeg($output->getPathname());
            [$x, $y] = match ($orientation) { 3 => [90, 30], 6 => [30, 5], 8 => [30, 95] };
            $color = imagecolorsforindex($rotated, imagecolorat($rotated, $x, $y));
            $this->assertLessThan(20, $color['red'] + $color['green'] + $color['blue']);
            imagedestroy($rotated);
        }
    }

    public function test_invalid_images_and_missing_gd_fall_back_to_the_original(): void
    {
        $bad = UploadedFile::fake()->createWithContent('rusak.jpg', 'invalid jpeg');
        $this->assertSame($bad, app(ImageOptimizer::class)->optimize($bad));
        Storage::fake('public');
        $path = ContentImage::store($bad, 'content-media', 'public');
        $this->assertSame('invalid jpeg', Storage::disk('public')->get($path));
        if (! extension_loaded('gd')) {
            $valid = UploadedFile::fake()->createWithContent('foto.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a7xkAAAAASUVORK5CYII='));
            $this->assertSame($valid, app(ImageOptimizer::class)->optimize($valid));
            $stored = ContentImage::store($valid, 'content-media', 'public');
            $this->assertSame(file_get_contents($valid->getPathname()), Storage::disk('public')->get($stored));
        }
    }

    public function test_prepared_request_replaces_cached_uploads_and_cleans_temporary_files(): void
    {
        $input = $this->image('jpeg');
        $request = \Illuminate\Http\Request::create('/', 'POST', [], [], ['photo_primary' => $input]);
        $request->file('photo_primary'); // Validation primes Laravel's convertedFiles cache.
        $temporary = null;
        try {
            ContentImage::withOptimized($request, ['photo_primary'], function ($prepared, $uploads) use (&$temporary) {
                $temporary = $uploads['photo_primary']->getPathname();
                $this->assertSame([1600, 800], array_slice(getimagesize($prepared->file('photo_primary')->getPathname()), 0, 2));
                throw new \RuntimeException('Simulasi gagal menyimpan metadata');
            });
        } catch (\RuntimeException $error) {
            $this->assertSame('Simulasi gagal menyimpan metadata', $error->getMessage());
        }
        $this->assertFileDoesNotExist($temporary);
        $this->assertSame($input, $request->file('photo_primary'));
        $this->assertFileExists($input->getPathname());
    }

    public function test_upload_routes_use_optimization_for_inline_article_event_and_private_submission(): void
    {
        $this->image('jpeg'); // Skip the integration resize assertions when the runtime has no GD.
        Storage::fake('public'); Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $url = $this->postJson('/admin/media/upload', ['image' => $this->image('jpeg')])->assertCreated()->json('url');
        $paths = [substr($url, strlen('/storage/'))];
        $article = ['title' => 'Artikel GD', 'author_name' => 'Admin', 'content' => 'Isi artikel.'];
        $this->post('/admin/articles', $article + ['photo_primary' => $this->image('jpeg')])->assertSessionHasNoErrors();
        $record = Article::firstOrFail(); $paths[] = $record->photo_primary;
        $this->put('/admin/articles/'.$record->id, $article + ['photo_secondary' => $this->image('jpeg')])->assertSessionHasNoErrors();
        $paths[] = $record->fresh()->photo_secondary;
        $event = ['title' => 'Event GD', 'category' => 'Seminar', 'date' => '2026-11-30', 'date_label' => '30 November', 'excerpt' => 'Acara', 'description' => 'Deskripsi'];
        $this->post('/admin/events', $event + ['cover_image' => $this->image('jpeg')])->assertSessionHasNoErrors();
        $e = Event::firstOrFail();
        $this->put('/admin/events/'.$e->id, $event + ['cover_image' => $this->image('jpeg')])->assertSessionHasNoErrors();
        $paths[] = preg_replace('~^(?:.*?/)?storage/~', '', $e->fresh()->getRawOriginal('cover_image'));
        foreach ($paths as $path) $this->assertSame([1600, 800], array_slice(getimagesizefromstring(Storage::disk('public')->get($path)), 0, 2), $path);
        $this->post('/kontak/tulis-artikel', ['title' => 'Kiriman GD', 'author_name' => 'Mahasiswa', 'author_npm' => '202433500123', 'content' => 'Isi kiriman.', 'photo_primary' => $this->image('jpeg')])->assertSessionHasNoErrors();
        $path = ArticleSubmission::firstOrFail()->photo_primary;
        $this->assertSame([1600, 800], array_slice(getimagesizefromstring(Storage::disk('local')->get($path)), 0, 2));
        Storage::disk('public')->assertMissing($path);
    }

    public function test_prune_dry_run_and_execution_keep_every_reference_and_recent_files(): void
    {
        $disk = Storage::fake('public');
        $this->travelTo(now()->startOfSecond());
        $keep = ['article.png', 'secondary.png', 'article-body.png', 'deleted-event.png', 'event-body.png', 'gallery.png', 'information.png', 'info-body.png', 'submission.png', 'submission-body.png', 'encoded name.png', 'gallery http.png', 'gallery https.png'];
        foreach ([...$keep, 'old-orphan.png', 'recent-orphan.png', 'boundary.png'] as $name) {
            $path = 'content-media/'.$name;
            $disk->put($path, str_repeat('x', 1024));
            touch($disk->path($path), now()->subHours($name === 'recent-orphan.png' ? 1 : ($name === 'boundary.png' ? 24 : 48))->timestamp);
        }
        $disk->put('articles/outside.png', 'outside'); touch($disk->path('articles/outside.png'), now()->subHours(48)->timestamp);
        Article::create(['title' => 'Artikel', 'slug' => 'article-prune', 'author_name' => 'Admin', 'author_npm' => 'ADMIN', 'photo_primary' => 'content-media/article.png', 'photo_secondary' => '/storage/content-media/secondary.png', 'photo_extra' => 'https://example.org/storage/content-media/encoded%20name.png?x=1', 'content' => '<img src="/storage/content-media/article-body.png">']);
        \App\Models\SiteSetting::create(['key' => 'gallery', 'value' => array_map(
            fn ($scheme) => ['image' => $scheme.'://'.parse_url(config('app.url'), PHP_URL_HOST).'/storage/content-media/gallery%20'.$scheme.'.png?v=2'],
            ['http', 'https']
        )]);
        $event = Event::create(['title' => 'Event', 'slug' => 'event-prune', 'excerpt' => 'Arsip acara', 'category' => 'Seminar', 'date' => '2026-11-30', 'date_label' => '30 November', 'cover_image' => 'https://placehold.co/storage/content-media/deleted-event.png', 'description' => '<img src="https://unitas.test/storage/content-media/event-body.png?v=2">', 'gallery' => [['url' => '/storage/content-media/gallery.png']]]);
        $event->delete();
        Information::create(['title' => 'Info', 'category' => 'Akademik', 'excerpt' => 'Info', 'image_path' => 'storage/content-media/information.png', 'content' => '<img src="/storage/content-media/info-body.png">', 'is_active' => false]);
        ArticleSubmission::create(['title' => 'Kiriman', 'author_name' => 'Mahasiswa', 'author_npm' => '202433500123', 'content' => '<img src="/storage/content-media/submission-body.png">', 'photo_primary' => 'content-media/submission.png', 'status' => 'pending']);
        $this->assertSame(0, Artisan::call('media:prune', ['--dry-run' => true]));
        $output = Artisan::output();
        $this->assertStringContainsString('content-media/old-orphan.png', $output);
        $this->assertStringContainsString('1 berkas, 1.00 KB', $output);
        fwrite(STDOUT, "\nCONTOH DRY-RUN (disk uji):\n".$output);
        $disk->assertExists('content-media/old-orphan.png');
        $this->assertSame(0, Artisan::call('media:prune'));
        $disk->assertMissing('content-media/old-orphan.png');
        foreach ([...$keep, 'recent-orphan.png', 'boundary.png'] as $name) $disk->assertExists('content-media/'.$name);
        $disk->assertExists('articles/outside.png');
        $this->assertSame(0, Artisan::call('media:prune', ['--hours' => 0]));
        $disk->assertMissing('content-media/recent-orphan.png');
        foreach ($keep as $name) $disk->assertExists('content-media/'.$name);
    }

    public function test_escaped_inline_html_references_survive_pruning_in_every_content_model(): void
    {
        $disk = Storage::fake('public');
        $html = '&lt;figure&gt;&lt;img src=&quot;https://unitas.test/storage/content-media/inline%20photo.png?x=1&amp;y=2&quot;&gt;&lt;/figure&gt;';
        $records = [
            [Article::create(['title' => 'Inline', 'slug' => 'inline-hardening', 'author_name' => 'Admin', 'author_npm' => 'ADMIN', 'photo_primary' => 'other.png', 'content' => 'Isi']), 'content'],
            [Event::create(['title' => 'Inline', 'slug' => 'inline-hardening', 'category' => 'Seminar', 'date' => '2026-12-01', 'date_label' => '1 Desember', 'excerpt' => 'Isi', 'description' => 'Isi']), 'description'],
            [Information::create(['title' => 'Inline', 'category' => 'Akademik', 'excerpt' => 'Isi', 'content' => 'Isi']), 'content'],
            [ArticleSubmission::create(['title' => 'Inline', 'author_name' => 'Mahasiswa', 'author_npm' => '202433500123', 'photo_primary' => 'other.png', 'content' => 'Isi', 'status' => 'pending']), 'content'],
        ];
        foreach ($records as [$record, $field]) {
            $record->update([$field => $html]);
            $disk->put('content-media/inline photo.png', 'photo');
            $disk->put('content-media/orphan.png', 'orphan');
            foreach (['inline photo.png', 'orphan.png'] as $name) touch($disk->path('content-media/'.$name), now()->subHours(48)->timestamp);
            $this->artisan('media:prune', ['--dry-run' => true])->assertSuccessful();
            $disk->assertExists('content-media/inline photo.png');
            $this->artisan('media:prune')->assertSuccessful();
            $disk->assertExists('content-media/inline photo.png');
            $disk->assertMissing('content-media/orphan.png');
            $record->update([$field => 'Isi']);
        }
    }

    public function test_optimizer_rejects_extreme_dimensions_before_decoding_and_skips_gif_svg(): void
    {
        $optimizer = new class extends ImageOptimizer {
            public function budget(int $width, int $height): bool { return $this->hasMemoryFor($width, $height); }
        };
        $this->assertFalse($optimizer->budget(1, 40000000));
        $this->assertFalse($optimizer->budget(40000000, 1));
        $this->assertFalse($optimizer->budget(8000, 5000));
        $this->assertFalse($optimizer->budget(0, 100));
        foreach ([
            'unsupported.gif' => base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'),
            'unsupported.svg' => '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100"/>',
        ] as $name => $bytes) {
            $file = UploadedFile::fake()->createWithContent($name, $bytes);
            $this->assertSame($file, $optimizer->optimize($file));
            $this->assertSame($bytes, file_get_contents($file->getPathname()));
        }
    }

    public function test_prune_validates_age_and_honors_configured_default(): void
    {
        $disk = Storage::fake('public');
        $disk->put('content-media/orphan.png', 'bytes');
        touch($disk->path('content-media/orphan.png'), now()->subHours(2)->timestamp);
        foreach (['-1', 'invalid', 'INF'] as $hours) $this->artisan('media:prune', ['--hours' => $hours])->assertFailed();
        $disk->assertExists('content-media/orphan.png');
        config(['content.orphan_media_hours' => 1]);
        $this->artisan('media:prune')->assertSuccessful();
        $disk->assertMissing('content-media/orphan.png');
    }

    public function test_content_snapshot_round_trip_merges_modules_and_restores_event_slug(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'unitas-content-');
        $this->temporary[] = $path;
        config(['content.snapshot_path' => $path]);

        Event::withTrashed()->forceDelete();
        $articleColumns = array_flip(Schema::getColumnListing('articles'));
        $article = Article::unguarded(fn () => Article::create(array_intersect_key([
            'slug' => 'artikel-snapshot', 'title' => 'Artikel', 'category' => 'Kampus',
            'author_name' => 'Penulis', 'author_npm' => '202433500123',
            'content' => '<p>Isi artikel.</p>', 'photo_primary' => 'articles/foto.jpg',
            'published_on' => '2026-11-30', 'date_label' => '30 November', 'read_time' => '2 menit',
        ], $articleColumns)));
        $event = Event::create([
            'slug' => 'event-snapshot', 'title' => 'Event', 'category' => 'Seminar',
            'date' => '2026-12-01', 'date_label' => '1 Desember', 'excerpt' => 'Ringkasan',
            'description' => '<p><strong>Acara kampus</strong></p>', 'cover_image' => 'storage/events/cover.jpg',
            'drive_folder_id' => 'folder-123', 'gallery' => [['url' => 'storage/events/foto.jpg']],
        ]);
        $archived = $event->replicate()->fill(['slug' => 'event-arsip']);
        $archived->save();
        $archived->delete();
        $information = Information::create([
            'title' => 'Informasi', 'category' => 'Akademik', 'excerpt' => 'Ringkasan',
            'content' => '<p>Isi informasi.</p>', 'image_path' => 'informasi/foto.jpg', 'is_active' => true,
        ]);

        $this->artisan('content:snapshot', ['--path' => $path])->assertSuccessful();
        $snapshot = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(['articles' => 1, 'events' => 1, 'information' => 1],
            array_intersect_key($snapshot['meta']['counts'], array_flip(['articles', 'events', 'information'])));
        $this->assertSame('3.7.0', $snapshot['meta']['version']);
        $this->assertArrayNotHasKey('id', $snapshot['articles'][0]);
        $this->assertArrayNotHasKey('article_submission_id', $snapshot['articles'][0]);
        $this->assertArrayNotHasKey('id', $snapshot['events'][0]);
        $this->assertArrayNotHasKey('id', $snapshot['information'][0]);
        $this->assertSame('storage/events/cover.jpg', $snapshot['events'][0]['cover_image']);

        $information->update(['excerpt' => 'Ringkasan baru']);
        $article->update(['title' => 'Judul lokal']);
        $this->travel(1)->minutes();
        $this->artisan('content:snapshot', ['--path' => $path, '--only' => 'informations'])->assertSuccessful();
        $merged = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $snapshot['information'][0]['excerpt'] = 'Ringkasan baru';
        $snapshot['information'][0]['updated_at'] = $information->fresh()->getRawOriginal('updated_at');
        $snapshot['meta']['exported_at'] = now()->toIso8601String();
        $this->assertSame($snapshot, $merged);

        $article->delete();
        $event->update(['cover_image' => 'storage/events/old.jpg']);
        $event->delete();
        $information->delete();
        $this->seed(ContentSnapshotSeeder::class);
        $restored = Event::findOrFail($event->id);
        $this->assertEquals($snapshot['events'][0], array_replace(
            \Illuminate\Support\Arr::only($restored->getAttributes(), array_keys($snapshot['events'][0])),
            ['gallery' => $restored->gallery],
        ));
        $this->assertTrue($archived->fresh()->trashed());
        $this->assertDatabaseHas('articles', $snapshot['articles'][0]);
        $this->assertDatabaseHas('information', $snapshot['information'][0]);

        $this->seed(ContentSnapshotSeeder::class);
        $this->assertSame(1, Article::count());
        $this->assertSame(2, Event::withTrashed()->count());
        $this->assertSame(1, Information::count());
    }

    public function test_content_snapshot_seeder_aborts_before_writing_on_invalid_input(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'unitas-content-invalid-');
        $this->temporary[] = $path;
        config(['content.snapshot_path' => $path]);
        $eventCount = Event::withTrashed()->count();
        $snapshot = [
            'meta' => ['version' => '3.3.0', 'exported_at' => now()->toIso8601String(),
                'counts' => ['articles' => 1, 'events' => 1, 'informations' => 0]],
            'articles' => [[
                'slug' => 'valid', 'title' => 'Artikel valid', 'author_name' => 'Penulis',
                'content' => '<p>Isi artikel.</p>',
            ]],
            'events' => [['slug' => 'invalid']],
            'informations' => [],
        ];

        foreach ([null, '{"articles":', json_encode($snapshot, JSON_THROW_ON_ERROR)] as $input) {
            if ($input === null) {
                unlink($path);
            } else {
                file_put_contents($path, $input);
            }
            try {
                $this->seed(ContentSnapshotSeeder::class);
                $this->fail('Seeder harus menolak snapshot yang tidak valid.');
            } catch (\RuntimeException $error) {
                $this->assertStringContainsString('snapshot konten', $error->getMessage());
            }
            $this->assertSame(0, Article::count());
            $this->assertSame($eventCount, Event::withTrashed()->count());
            $this->assertSame(0, Information::count());
        }
    }

    public function test_editorial_visibility_across_public_surfaces(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 1)->startOfDay());
        $scheduledAt = now()->addHour();

        foreach (['published', 'draft', 'scheduled'] as $status) {
            $publication = ['status' => $status, 'published_at' => $scheduledAt];
            Article::create($publication + [
                'slug' => "editorial-article-$status",
                'title' => "Editorial Article $status",
                'content' => 'Isi artikel editorial.',
                'author_name' => 'Admin',
                'author_npm' => 'ADMIN',
                'photo_primary' => 'editorial.jpg',
            ]);
            Event::create($publication + [
                'slug' => "editorial-event-$status",
                'title' => "Editorial Event $status",
                'category' => 'Seminar',
                'date' => '2090-12-01',
                'date_label' => '1 Desember 2090',
                'excerpt' => 'Ringkasan kegiatan editorial.',
                'description' => 'Deskripsi kegiatan editorial.',
            ]);
        }

        $assertVisibility = function (bool $scheduleIsDue): void {
            $home = $this->get('/')->assertOk();
            $sitemap = $this->get('/sitemap.xml')->assertOk();
            $related = $this->get('/blog/editorial-article-published')->assertOk();

            foreach (['blog' => 'Article', 'events' => 'Event'] as $route => $type) {
                $kind = strtolower($type);
                $listing = $this->get("/$route")->assertOk();
                $search = $this->get("/$route?q=Editorial")->assertOk();
                $json = $this->getJson("/$route?q=Editorial")->assertOk()
                    ->assertJsonPath('pagination.total', $scheduleIsDue ? 2 : 1);

                foreach (['published', 'scheduled', 'draft'] as $status) {
                    $path = "/$route/editorial-$kind-$status";
                    $title = "Editorial $type $status";
                    $visible = $status === 'published' || ($status === 'scheduled' && $scheduleIsDue);
                    $assert = $visible ? 'assertSee' : 'assertDontSee';

                    $home->$assert($title);
                    $listing->$assert($title);
                    $search->$assert($title);
                    $json->$assert($title);
                    $sitemap->$assert($path);
                    if ($route === 'blog' && $status !== 'published') {
                        $related->$assert($title);
                    }
                    $this->get($path)->assertStatus($visible ? 200 : 404);
                }
            }
        };

        $assertVisibility(false);
        $this->travelTo($scheduledAt);
        $assertVisibility(true);
    }

    public function test_admin_validates_and_saves_publication_transitions(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-27 01:00:00', 'UTC'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $article = Article::create([
            'slug' => 'editorial-validation',
            'title' => 'Artikel Editorial',
            'content' => 'Isi artikel.',
            'author_name' => 'Admin',
            'author_npm' => 'ADMIN',
            'photo_primary' => 'editorial.jpg',
        ]);
        $event = Event::create([
            'slug' => 'editorial-validation',
            'title' => 'Event Editorial',
            'category' => 'Seminar',
            'date' => '2026-12-01',
            'date_label' => '1 Desember',
            'excerpt' => 'Ringkasan',
            'description' => 'Deskripsi',
        ]);

        $before = \Illuminate\Support\Carbon::parse('2026-12-02 01:29:59', 'UTC');
        foreach (['articles' => $article, 'events' => $event] as $section => $record) {
            $this->travelTo($before);
            $path = "/admin/$section/{$record->id}";
            $data = $record->only(['title', 'content', 'author_name', 'category', 'date', 'date_label', 'excerpt', 'description']);
            $this->putJson($path, $data + ['status' => 'scheduled'])->assertUnprocessable()->assertJsonValidationErrors('published_at');
            $this->putJson($path, $data + ['status' => 'scheduled', 'published_at' => 'invalid'])->assertUnprocessable()->assertJsonValidationErrors('published_at');
            $this->put($path, $data + ['status' => 'scheduled', 'published_at' => '2026-12-02T08:30'])->assertSessionHasNoErrors();
            $record->refresh();
            $this->assertSame('2026-12-02 01:30:00', $record->published_at->copy()->utc()->toDateTimeString());
            $this->assertFalse($record->isEffectivelyPublished());
            $scheduleLabel = $section === 'events' ? 'Terjadwal' : 'Scheduled';
            $this->get("/admin/$section")->assertOk()
                ->assertSee('27 Nov 2026, 08:00 WIB')->assertSee("$scheduleLabel (02 Dec 2026, 08:30 WIB)");
            $this->get("$path/edit")->assertOk()->assertSee('2026-12-02T08:30');

            $this->travelTo($before->copy()->addSecond());
            $this->assertSame('scheduled', $record->fresh()->status);
            $this->assertTrue($record->fresh()->isEffectivelyPublished());
            $response = $this->get("/admin/$section")->assertOk()->assertDontSee("$scheduleLabel (02 Dec 2026, 08:30 WIB)");
            $publishedLabel = $section === 'events' ? 'Terbit' : 'Published';
            $this->assertMatchesRegularExpression(
                '~>'.preg_quote($record->title, '~').'</td>(?:(?!</tr>).)*>'.$publishedLabel.'<~s',
                $response->getContent(),
            );

            $this->put($path, $data + ['status' => 'draft'])->assertSessionHasNoErrors();
            $this->assertSame('draft', $record->fresh()->status);
            $this->assertNull($record->fresh()->published_at);
            $this->put($path, $data + ['status' => 'published'])->assertSessionHasNoErrors();
            $this->assertSame('published', $record->fresh()->status);
            $this->assertTrue(now()->equalTo($record->fresh()->published_at));
        }
    }

    public function test_legacy_content_snapshot_round_trips_publication_and_defaults_missing_status(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'content-snapshot-');
        $this->temporary[] = $path;
        $attributes = [
            'slug' => 'editorial-snapshot',
            'title' => 'Artikel Snapshot',
            'content' => 'Isi artikel.',
            'author_name' => 'Admin',
            'author_npm' => 'ADMIN',
            'photo_primary' => 'snapshot.jpg',
        ];
        $article = Article::create($attributes + ['status' => 'draft']);
        $event = Event::create([
            'slug' => 'editorial-snapshot',
            'title' => 'Event Snapshot',
            'category' => 'Seminar',
            'date' => '2026-12-02',
            'date_label' => '2 Desember',
            'excerpt' => 'Ringkasan',
            'description' => 'Deskripsi',
            'status' => 'scheduled',
            'published_at' => '2026-12-01 08:30:00',
        ]);
        $document = [
            'meta' => ['version' => '3.3.0', 'exported_at' => now()->toIso8601String(),
                'counts' => ['articles' => 1, 'events' => 1, 'informations' => 0]],
            'articles' => [$attributes + ['status' => 'draft']],
            'events' => [$event->getAttributes()],
            'informations' => [],
        ];
        file_put_contents($path, json_encode($document, JSON_THROW_ON_ERROR));
        $article->update(['status' => 'published']);
        $event->update(['status' => 'draft', 'published_at' => null]);

        $seeder = new \Database\Seeders\ContentSnapshotSeeder;
        config(['content.snapshot_path' => $path]);
        $seeder->run();
        $this->assertSame('draft', $article->fresh()->status);
        $this->assertSame('scheduled', $event->fresh()->status);
        $this->assertSame('2026-12-01 08:30:00', $event->fresh()->published_at->toDateTimeString());

        $snapshot = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        unset($snapshot['articles'][0]['status'], $snapshot['articles'][0]['published_at']);
        file_put_contents($path, json_encode($snapshot, JSON_THROW_ON_ERROR));
        $seeder->run();
        $this->assertSame('published', $article->fresh()->status);
        $this->assertNull($article->fresh()->published_at);
    }
}
