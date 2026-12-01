<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Event;
use App\Models\Information;
use App\Support\ArticleHtml;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use JsonException;
use RuntimeException;

class ContentSnapshotSeeder extends Seeder
{
    public function run(): void
    {
        $path = config('content.snapshot_path', database_path('seeders/data/content_snapshot.json'));
        if (! File::isFile($path)) {
            throw new RuntimeException('Berkas snapshot konten tidak ditemukan: '.$path);
        }

        try {
            $json = File::get($path);
            $document = json_decode($json, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw new RuntimeException('JSON snapshot konten tidak valid.', previous: $error);
        }

        $modules = ['articles', 'events', 'informations'];
        foreach ($modules as $module) {
            $items = $document->{$module} ?? null;
            if (! is_array($items) || ($document->meta->counts->{$module} ?? null) !== count($items)) {
                throw new RuntimeException('Struktur atau jumlah data snapshot konten tidak valid pada bagian '.$module.'.');
            }

            foreach ($items as $item) {
                if (! is_object($item)) {
                    throw new RuntimeException('Setiap entri snapshot konten harus berupa objek JSON.');
                }
            }
        }

        $snapshot = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        $validator = Validator::make($snapshot, [
            'meta.version' => 'required|in:3.3.0',
            'meta.exported_at' => 'required|date_format:Y-m-d\TH:i:sP',
            'articles.*.slug' => 'required|string|max:255|distinct',
            'articles.*.title' => 'required|string|max:255',
            'articles.*.status' => 'sometimes|required|in:published,draft,scheduled',
            'articles.*.published_at' => 'nullable|required_if:articles.*.status,scheduled|date',
            'articles.*.author_name' => 'required|string|max:255',
            'articles.*.author_npm' => 'nullable|string|max:255',
            'articles.*.content' => 'required|string',
            'articles.*.excerpt' => 'nullable|string',
            'articles.*.category' => 'nullable|string|max:255',
            'articles.*.photo_primary' => 'nullable|string|max:255',
            'articles.*.photo_secondary' => 'nullable|string|max:255',
            'articles.*.photo_extra' => 'nullable|string|max:255',
            'articles.*.published_on' => 'nullable|date_format:Y-m-d',
            'articles.*.date_label' => 'nullable|string|max:255',
            'articles.*.read_time' => 'nullable|string|max:255',
            'events.*.slug' => 'required|string|max:255|distinct',
            'events.*.title' => 'required|string|max:255',
            'events.*.status' => 'sometimes|required|in:published,draft,scheduled',
            'events.*.published_at' => 'nullable|required_if:events.*.status,scheduled|date',
            'events.*.category' => 'required|string|max:255',
            'events.*.date' => 'required|date_format:Y-m-d',
            'events.*.date_label' => 'required|string|max:255',
            'events.*.excerpt' => 'required|string|max:1000',
            'events.*.description' => 'nullable|string',
            'events.*.cover_image' => 'nullable|string|max:255',
            'events.*.drive_folder_id' => 'nullable|string|max:2048',
            'events.*.gallery' => 'nullable|array',
            'informations.*.title' => 'required|string|max:255',
            'informations.*.category' => 'required|string|max:255',
            'informations.*.excerpt' => 'required|string|max:255',
            'informations.*.content' => 'nullable|string',
            'informations.*.image_path' => 'nullable|string|max:255',
            'informations.*.is_active' => 'required|boolean',
            'informations.*.status' => 'sometimes|required|in:published,draft,scheduled',
            'informations.*.published_at' => 'nullable|required_if:informations.*.status,scheduled|date',
        ]);

        if ($validator->fails()) {
            throw new RuntimeException('Data snapshot konten tidak valid pada kolom '.$validator->errors()->keys()[0].'.');
        }

        $articleColumns = array_flip(Schema::getColumnListing((new Article)->getTable()));
        DB::transaction(function () use ($snapshot, $articleColumns) {
            foreach ($snapshot['articles'] as $item) {
                $data = Arr::only($item, [
                    'title', 'category', 'excerpt', 'author_name', 'author_npm', 'photo_primary',
                    'photo_secondary', 'photo_extra', 'published_on', 'date_label', 'read_time',
                    'status', 'published_at',
                ]);
                $data += ['status' => Article::STATUS_PUBLISHED, 'published_at' => null];
                $data = array_intersect_key($data, $articleColumns);
                $data['author_npm'] = $item['author_npm'] ?? '';
                $data['content'] = ArticleHtml::validated($item['content']);
                Article::unguarded(fn () => Article::updateOrCreate(['slug' => $item['slug']], $data));
            }

            foreach ($snapshot['events'] as $item) {
                $event = Event::withTrashed()->firstOrNew(['slug' => $item['slug']]);
                $data = Arr::only($item, $event->getFillable())
                    + ['status' => Event::STATUS_PUBLISHED, 'published_at' => null];
                if (isset($data['description'])) {
                    $data['description'] = ArticleHtml::sanitize($data['description']);
                }
                $event->fill($data);
                if ($event->trashed()) {
                    $event->restore();
                } else {
                    $event->save();
                }
            }

            foreach ($snapshot['informations'] as $item) {
                $key = Arr::only($item, ['title', 'category']);
                $information = Information::where($key)->orderBy('id')->first() ?? new Information($key);
                $data = Arr::only($item, $information->getFillable());
                if (isset($data['content'])) {
                    $data['content'] = ArticleHtml::sanitize($data['content']);
                }
                $information->fill($data)->save();
            }
        });
    }
}
