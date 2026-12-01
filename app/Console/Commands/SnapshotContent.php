<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\Event;
use App\Models\Information;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use JsonException;

class SnapshotContent extends Command
{
    protected $signature = 'content:snapshot {--only=all : all|articles|events|informations} {--path= : custom output path}';

    protected $description = 'Ekspor snapshot artikel, event, dan informasi ke JSON';

    public function handle(): int
    {
        $only = $this->option('only');
        $modules = ['articles', 'events', 'informations'];
        if ($only !== 'all' && ! in_array($only, $modules, true)) {
            $this->error('Pilihan --only harus berupa all, articles, events, atau informations.');

            return self::FAILURE;
        }

        $path = $this->option('path') ?? config('content.snapshot_path', database_path('seeders/data/content_snapshot.json'));
        $snapshot = array_fill_keys($modules, []);
        $snapshot['meta'] = [
            'version' => '3.3.0',
            'exported_at' => now()->toIso8601String(),
            'counts' => array_fill_keys($modules, 0),
        ];
        if ($only !== 'all' && File::exists($path)) {
            try {
                $existing = json_decode(File::get($path), flags: JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                $existing = null;
            }
            if (($existing->meta->version ?? null) !== '3.3.0'
                || ! is_object($existing->meta->counts ?? null)
                || ! is_array($existing->articles ?? null)
                || ! is_array($existing->events ?? null)
                || ! is_array($existing->informations ?? null)) {
                $this->error('Snapshot konten yang ada memiliki format JSON yang tidak valid.');

                return self::FAILURE;
            }
            $snapshot = (array) $existing;
            $snapshot['meta'] = (array) $existing->meta;
            $snapshot['meta']['counts'] = (array) $existing->meta->counts;
        }

        foreach ($only === 'all' ? $modules : [$only] as $module) {
            $snapshot[$module] = match ($module) {
                'articles' => Article::orderBy('slug')->get()->map(function (Article $article) {
                    $fields = [...$article->getFillable(), 'category', 'published_on', 'date_label', 'read_time'];
                    $fields = array_diff($fields, ['article_submission_id']);

                    return Arr::only($article->getAttributes(), $fields);
                })->all(),
                'events' => Event::orderBy('slug')->get()->map(fn (Event $event) => array_replace(
                    $event->only($event->getFillable()),
                    [
                        'cover_image' => $event->getRawOriginal('cover_image'),
                        'published_at' => $event->getRawOriginal('published_at'),
                    ],
                ))->all(),
                'informations' => Information::orderBy('title')->orderBy('category')->orderBy('id')->get()
                    ->map(fn (Information $information) => array_replace($information->only($information->getFillable()), [
                        'published_at' => $information->getRawOriginal('published_at'),
                    ]))->all(),
            };
            $snapshot['meta']['counts'][$module] = count($snapshot[$module]);
        }

        $json = json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        File::ensureDirectoryExists(dirname($path));
        File::replace($path, $json."\n");
        $this->info('Snapshot konten disimpan ke '.$path);

        return self::SUCCESS;
    }
}
