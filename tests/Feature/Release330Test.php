<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleSubmission;
use App\Models\Event;
use App\Models\Information;
use App\Models\User;
use App\Support\ContentImage;
use App\Support\ImageOptimizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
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
        $keep = ['article.png', 'secondary.png', 'article-body.png', 'deleted-event.png', 'event-body.png', 'gallery.png', 'information.png', 'info-body.png', 'submission.png', 'submission-body.png', 'encoded name.png'];
        foreach ([...$keep, 'old-orphan.png', 'recent-orphan.png', 'boundary.png'] as $name) {
            $path = 'content-media/'.$name;
            $disk->put($path, str_repeat('x', 1024));
            touch($disk->path($path), now()->subHours($name === 'recent-orphan.png' ? 1 : ($name === 'boundary.png' ? 24 : 48))->timestamp);
        }
        $disk->put('articles/outside.png', 'outside'); touch($disk->path('articles/outside.png'), now()->subHours(48)->timestamp);
        Article::create(['title' => 'Artikel', 'slug' => 'article-prune', 'author_name' => 'Admin', 'author_npm' => 'ADMIN', 'photo_primary' => 'content-media/article.png', 'photo_secondary' => '/storage/content-media/secondary.png', 'photo_extra' => 'https://example.org/storage/content-media/encoded%20name.png?x=1', 'content' => '<img src="/storage/content-media/article-body.png">']);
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
}
