<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Support\ArticleHtml;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ArticleSnapshotSeeder extends Seeder
{
    public function run(): void
    {
        $path = config('content.article_snapshot_path');
        if (! File::exists($path)) {
            return;
        }
        $items = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($items) || ! array_is_list($items)) {
            throw new \RuntimeException('Snapshot artikel harus berupa daftar JSON.');
        }
        // Validate the whole document first; one malformed entry must not produce a partial import.
        Validator::make(['items' => $items], [
            'items' => 'array', 'items.*' => 'array',
            'items.*.slug' => ['required', 'string', 'max:255', 'distinct'],
            'items.*.title' => 'required|string|max:255', 'items.*.category' => 'required|string|max:255',
            'items.*.content' => 'required|string', 'items.*.excerpt' => 'nullable|string|max:16000',
            'items.*.cover_image' => 'required|string|max:255',
            'items.*.author_name' => 'required|string|max:255', 'items.*.author_npm' => 'present|nullable|string|max:255',
            'items.*.status' => ['required', Rule::in(['published'])],
            'items.*.published_at' => 'nullable|date', 'items.*.published_on' => 'nullable|date',
            'items.*.created_at' => 'nullable|date', 'items.*.updated_at' => 'nullable|date',
            'items.*.date_label' => 'nullable|string|max:255', 'items.*.read_time' => 'nullable|string|max:255',
            'items.*.photo_secondary' => 'nullable|string|max:255', 'items.*.photo_extra' => 'nullable|string|max:255',
        ])->validate();
        DB::transaction(function () use ($items) {
            foreach ($items as $item) {
                $data = \Illuminate\Support\Arr::only($item, ['title', 'category', 'excerpt', 'author_name', 'photo_secondary', 'photo_extra', 'date_label', 'read_time']);
                $data['author_npm'] = $item['author_npm'] ?? '';
                $data['photo_primary'] = $item['cover_image'];
                $data['content'] = ArticleHtml::validated($item['content']);
                $data['published_on'] = array_key_exists('published_on', $item) ? ($item['published_on'] === null ? null : substr($item['published_on'], 0, 10))
                    : (isset($item['published_at']) ? substr($item['published_at'], 0, 10) : null);
                foreach (['created_at', 'updated_at'] as $timestamp) {
                    if (! empty($item[$timestamp])) $data[$timestamp] = $item[$timestamp];
                }
                // Only this explicit field map bypasses fillable; local submission IDs never cross databases.
                Article::unguarded(fn () => Article::updateOrCreate(['slug' => $item['slug']], $data));
            }
        });
    }
}
