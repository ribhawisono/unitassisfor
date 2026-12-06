<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\ArticleSubmission;
use App\Models\Event;
use App\Models\Information;
use App\Models\SiteSetting;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PruneOrphanMedia extends Command
{
    protected $signature = 'media:prune {--hours= : Minimum file age in hours} {--dry-run : List candidate files without deleting}';
    protected $description = 'Periksa foto sisipan lama tanpa rujukan tersimpan. Gunakan --dry-run untuk melihat kandidat tanpa menghapus';

    public function handle(): int
    {
        $hours = $this->option('hours') ?? config('content.orphan_media_hours', 24);
        if (! is_numeric($hours) || ! is_finite((float) $hours) || (float) $hours < 0) {
            $this->error('Umur minimum harus berupa angka jam nol atau lebih.');
            return self::FAILURE;
        }
        $cutoff = now()->timestamp - (float) $hours * 3600;
        $disk = Storage::disk('public');
        $count = $bytes = 0;
        try {
            // Finish every DB scan before deleting anything; a DB error must never look like zero references.
            $references = $this->references();
            foreach ($disk->allFiles('content-media') as $path) {
                if (! str_starts_with($path, 'content-media/') || isset($references[$path]) || $disk->lastModified($path) >= $cutoff) continue;
                $size = $disk->size($path);
                if (! $this->option('dry-run')) {
                    // A content edit may have completed during the scan. Recheck immediately before deletion.
                    if (isset($this->references()[$path]) || $disk->lastModified($path) >= $cutoff) continue;
                    if (! $disk->delete($path)) throw new \RuntimeException('Penghapusan berkas gagal: '.$path);
                }
                $this->line($path);
                $count++;
                $bytes += $size;
            }
        } catch (Throwable $error) {
            report($error);
            $this->error('Pembersihan dihentikan karena data atau berkas tidak dapat diakses. Periksa log aplikasi.');
            return self::FAILURE;
        }
        $this->info(sprintf('%s: %d berkas, %.2f KB (%.2f MB).', $this->option('dry-run') ? 'Kandidat tanpa penghapusan' : 'Dihapus', $count, $bytes / 1024, $bytes / 1048576));
        return self::SUCCESS;
    }

    private function references(): array
    {
        $references = [];
        $columns = [
            Article::class => ['photo_primary', 'photo_secondary', 'photo_extra', 'content', 'excerpt'],
            Event::class => ['cover_image', 'description', 'excerpt', 'gallery'],
            Information::class => ['image_path', 'content', 'excerpt'],
            ArticleSubmission::class => ['photo_primary', 'photo_secondary', 'photo_extra', 'content', 'excerpt'],
        ];
        foreach ($columns as $model => $fields) {
            $query = $model::query();
            if (in_array(SoftDeletes::class, class_uses_recursive($model), true)) $query->withTrashed();
            foreach ($query->select(['id', ...$fields])->lazyById(250) as $record) {
                foreach ($fields as $field) $this->collect($record->getRawOriginal($field), $references);
            }
        }
        foreach (SiteSetting::select('key', 'value')->lazyById(250, 'key') as $setting) {
            $this->collect($setting->getRawOriginal('value'), $references);
        }

        return $references;
    }

    private function collect(?string $value, array &$references): void
    {
        if (! $value) return;
        $decoded = json_decode($value, true);
        if (is_array($decoded)) {
            array_walk_recursive($decoded, function ($item) use (&$references) {
                if (is_string($item)) $this->collect($item, $references);
            });
            return;
        }
        $this->remember($value, $references);
        // Legacy editors may store escaped HTML. Decode before DOM parsing so encoded spaces stay inside src.
        foreach (array_unique([$value, html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8')]) as $html) {
            if (! str_contains($html, '<')) continue;
            $dom = new \DOMDocument;
            @$dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            foreach ((new \DOMXPath($dom))->query('//@src | //@href | //@poster | //@srcset') as $attribute) {
                $this->remember($attribute->nodeValue, $references);
                if ($attribute->nodeName === 'srcset') {
                    foreach (explode(',', $attribute->nodeValue) as $source) $this->remember(preg_split('/\s+/', trim($source))[0], $references);
                }
            }
        }
        // Also preserve literal paths in legacy body text, CSS URLs, and encoded HTML attributes.
        $plain = rawurldecode(html_entity_decode(str_replace('\\/', '/', $value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        preg_match_all('~content-media/[^\s"\'<>?#)]+~u', $plain, $matches);
        foreach ($matches[0] as $path) $this->remember($path, $references);
    }

    private function remember(string $url, array &$references): void
    {
        $url = html_entity_decode(trim($url), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $path = rawurldecode((string) parse_url($url, PHP_URL_PATH));
        // Normalize URL prefixes and dot segments without ever using an accessor-generated hostname.
        $parts = [];
        foreach (explode('/', str_replace('\\', '/', $path)) as $part) {
            if ($part === '..') array_pop($parts);
            elseif ($part !== '' && $part !== '.') $parts[] = $part;
        }
        $index = array_search('content-media', $parts, true);
        if ($index !== false) $references[implode('/', array_slice($parts, $index))] = true;
    }
}
