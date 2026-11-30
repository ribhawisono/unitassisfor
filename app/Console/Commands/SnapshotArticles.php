<?php

namespace App\Console\Commands;

use App\Models\Article;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class SnapshotArticles extends Command
{
    protected $signature = 'articles:snapshot';
    protected $description = 'Ekspor artikel terbit ke snapshot JSON untuk sinkronisasi melalui Git';

    public function handle(): int
    {
        // The articles table contains published content; pending submissions live in a separate table.
        $items = Article::query()->orderBy('slug')->get()->map(fn (Article $a) => [
            'title' => $a->title, 'slug' => $a->slug, 'category' => $a->category,
            'excerpt' => $a->excerpt, 'content' => $a->content, 'cover_image' => $a->photo_primary,
            'author_name' => $a->author_name, 'author_npm' => $a->author_npm,
            'photo_secondary' => $a->photo_secondary, 'photo_extra' => $a->photo_extra,
            'status' => 'published', 'published_at' => $a->published_on ?? $a->getRawOriginal('created_at'),
            'published_on' => $a->published_on, 'date_label' => $a->date_label, 'read_time' => $a->read_time,
            'created_at' => $a->getRawOriginal('created_at'), 'updated_at' => $a->getRawOriginal('updated_at'),
        ])->all();
        $path = config('content.article_snapshot_path');
        File::ensureDirectoryExists(dirname($path));
        // Atomic replacement prevents an interrupted export from leaving a half-written tracked file.
        File::replace($path, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
        $this->info(count($items).' artikel diekspor ke '.$path);
        return self::SUCCESS;
    }
}
