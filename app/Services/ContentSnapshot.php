<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Event;
use App\Models\Information;
use App\Support\ArticleHtml;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use JsonException;
use RuntimeException;

class ContentSnapshot
{
    private const VERSION = '3.7.0';

    private const CMS = [
        'articles' => Article::class,
        'events' => Event::class,
        'information' => Information::class,
    ];

    // Match portable keys after replacing source foreign IDs with destination IDs.
    // Array order places parents before children.
    private const KEYS = [
        'academic_terms' => ['academic_year', 'term'],
        'academic_classes' => ['term_id', 'semester', 'code'],
        'academic_schedules' => ['class_id', 'type', 'course_name'],
        'academic_schedule_dates' => ['schedule_id', 'meeting_date', 'phase'],
        'academic_timelines' => ['term_id', 'type', 'title', 'starts_on'],
        'academic_courses' => ['semester', 'code'],
        'faqs' => ['placement', 'question'],
        'site_settings' => ['key'],
        'periods' => ['slug'],
        'divisions' => ['slug'],
        'division_period' => ['period_id', 'division_id'],
        'members' => ['period_id', 'name', 'role'],
        'campuses' => ['slug'],
        'campus_facilities' => ['campus_id', 'name'],
        'attribute_guides' => ['title'],
        'attribute_steps' => ['guide_id', 'title'],
        'attribute_faqs' => ['guide_id', 'question'],
    ];

    private const PARENTS = [
        'academic_classes' => ['term_id' => 'academic_terms'],
        'academic_schedules' => ['class_id' => 'academic_classes'],
        'academic_schedule_dates' => ['schedule_id' => 'academic_schedules'],
        'academic_timelines' => ['term_id' => 'academic_terms'],
        'division_period' => ['period_id' => 'periods', 'division_id' => 'divisions'],
        'members' => ['period_id' => 'periods', 'division_id' => 'divisions'],
        'campus_facilities' => ['campus_id' => 'campuses'],
        'attribute_steps' => ['guide_id' => 'attribute_guides'],
        'attribute_faqs' => ['guide_id' => 'attribute_guides'],
    ];

    private const PUBLIC_TABLES = ['academic_timelines', 'academic_courses', 'faqs', 'periods', 'campuses', 'attribute_guides'];

    private const IMPORT_SCOPES = [
        'content_imports' => ['blog', 'events', 'kurikulum', 'campus'],
        'academic_import_scopes' => ['schedules', 'faqs'],
    ];

    public static function path(): string
    {
        return config('content.snapshot_path', database_path('seeders/data/content_snapshot.json'));
    }

    public function export(string $path, string $only): array
    {
        $parts = array_keys(self::CMS + self::KEYS);
        $only = $only === 'informations' ? 'information' : $only;
        if ($only !== 'all' && ! isset(self::CMS[$only])) {
            throw new RuntimeException('Pilihan --only harus berupa all, articles, events, atau information.');
        }

        $existing = $only !== 'all' && File::isFile($path) && File::size($path) > 0 ? $this->read($path) : null;
        $snapshot = $existing['records'] ?? [];
        if (($existing['meta']['version'] ?? null) === '3.3.0') {
            foreach (array_keys(self::CMS) as $table) {
                $snapshot[$table] = array_values(array_filter($snapshot[$table], function (array $item) use ($table) {
                    return ($table !== 'information' || ! empty($item['is_active']))
                        && (($item['status'] ?? 'published') === 'published'
                            || (($item['status'] ?? null) === 'scheduled' && ! empty($item['published_at'])
                                && now()->gte($item['published_at'])));
                }));
            }
            $snapshot['articles'] = array_map(fn ($item) => Arr::except($item, ['author_npm', 'article_submission_id']), $snapshot['articles']);
        }
        $snapshot += array_fill_keys($parts, []);

        [$snapshot, $scopes] = DB::transaction(function () use ($snapshot, $only, $existing) {
            foreach (self::CMS as $table => $model) {
                if ($only === 'all' || $table === $only) {
                    $snapshot[$table] = $model::published()->orderBy('id')->get()
                        ->map(fn ($record) => $this->cmsAttributes($record))->all();
                }
            }

            if ($only === 'all') {
                foreach (self::KEYS as $table => $key) {
                    $snapshot[$table] = $this->exportTable($table, $snapshot);
                }
            }

            $scopes = $existing['meta']['import_scopes'] ?? [];
            foreach (self::IMPORT_SCOPES as $table => $allowed) {
                if ($only === 'all') {
                    $scopes[$table] = DB::table($table)->whereIn('scope', $allowed)->orderBy('scope')->pluck('scope')->all();
                }
            }

            return [$snapshot, $scopes];
        });

        File::ensureDirectoryExists(dirname($path));
        $files = (new SnapshotMedia($path))->export($snapshot);
        $meta = [
            'version' => self::VERSION,
            'exported_at' => now()->toIso8601String(),
            'counts' => array_map('count', $snapshot),
            'media' => $files,
            'import_scopes' => $scopes,
        ];
        File::replace($path, json_encode(['meta' => $meta] + $snapshot,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n", 0644);

        return ['records' => array_sum($meta['counts']), 'media' => count($files)];
    }

    private function cmsAttributes(Article|Event|Information $record): array
    {
        $fields = [...$record->getFillable(), 'created_at', 'updated_at'];
        if ($record instanceof Article) {
            $fields = [...array_diff($fields, ['article_submission_id', 'author_npm']),
                'category', 'published_on', 'date_label', 'read_time'];
        }

        $data = Arr::only($record->getAttributes(), $fields);
        if ($record instanceof Event) {
            $data['gallery'] = $record->gallery;
        }

        return $data;
    }

    private function exportTable(string $table, array $snapshot): array
    {
        $query = DB::table($table);
        if (in_array($table, self::PUBLIC_TABLES, true)) {
            $query->where('is_published', true);
        }
        if ($table === 'academic_terms') {
            $query->where(fn ($terms) => $terms->whereNotNull('schedule_archived_at')
                ->orWhere('published_at', '<=', now()));
        }
        foreach (self::PARENTS[$table] ?? [] as $field => $parent) {
            $query->whereIn($field, array_column($snapshot[$parent], 'id'));
        }

        $columns = Schema::getColumnListing($table);
        foreach (in_array('id', $columns, true) ? ['id'] : self::KEYS[$table] as $field) {
            $query->orderBy($field);
        }

        return $query->get()->map(fn ($row) => Arr::except((array) $row, ['updated_by']))->all();
    }

    public function summary(): ?array
    {
        try {
            $document = $this->read(self::path());
            $files = $this->mediaFiles(self::path(), $document['meta']);
        } catch (RuntimeException) {
            return null;
        }

        return [
            'version' => $document['meta']['version'],
            'exported_at' => $document['meta']['exported_at'],
            'records' => array_sum($document['meta']['counts']),
            'media' => count($files),
        ];
    }

    public function restore(): array
    {
        return Cache::lock('content-snapshot-restore', 300)->get(function () {
            $path = self::path();
            ['meta' => $meta, 'records' => $snapshot] = $this->read($path);
            $this->validateCms($snapshot);
            $files = $this->mediaFiles($path, $meta);

            $media = new SnapshotMedia($path);
            $media->assertNoConflictingFiles($files);
            $media->restore($files);

            return DB::transaction(function () use ($snapshot, $meta, $files) {
                $this->restoreCms($snapshot);
                $this->restoreTables($snapshot);
                $this->restoreImportScopes($meta['import_scopes'] ?? []);

                \App\Models\AdminActivityLog::record('restored', 'Sistem', 'Snapshot konten');
                return ['records' => array_sum($meta['counts']), 'media' => count($files)];
            });
        }) ?: throw new RuntimeException('Pemulihan snapshot konten sedang berlangsung.');
    }

    private function read(string $path): array
    {
        if (! File::isFile($path)) {
            throw new RuntimeException('Berkas snapshot konten tidak ditemukan.');
        }

        try {
            $document = json_decode(File::get($path), flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw new RuntimeException('JSON snapshot konten tidak valid.', previous: $error);
        }

        $version = $document->meta->version ?? null;
        if (! in_array($version, ['3.3.0', self::VERSION], true)
            || ! is_object($document->meta->counts ?? null)
            || ! is_string($document->meta->exported_at ?? null)
            || ! Validator::make(['date' => $document->meta->exported_at], ['date' => 'date_format:Y-m-d\TH:i:sP'])->passes()) {
            throw new RuntimeException('Metadata snapshot konten tidak valid.');
        }

        $legacy = $version === '3.3.0';
        $parts = array_keys($legacy ? self::CMS : self::CMS + self::KEYS);
        $records = [];
        foreach ($parts as $table) {
            $key = $legacy && $table === 'information' ? 'informations' : $table;
            $items = $document->{$key} ?? null;
            if (! is_array($items) || ($document->meta->counts->{$key} ?? null) !== count($items)
                || array_filter($items, fn ($item) => ! is_object($item))) {
                throw new RuntimeException('Struktur atau jumlah data snapshot konten tidak valid pada bagian '.$key.'.');
            }
            $records[$table] = $items;
        }

        return json_decode(json_encode(['meta' => $document->meta, 'records' => $records], JSON_THROW_ON_ERROR),
            true, flags: JSON_THROW_ON_ERROR);
    }

    private function mediaFiles(string $path, array $meta): array
    {
        $files = (new SnapshotMedia($path))->files();
        if (isset($meta['media']) && $meta['media'] !== $files) {
            throw new RuntimeException('Berkas media snapshot konten tidak lengkap atau berbeda dari daftar.');
        }

        return $files;
    }

    private function restoreTables(array $snapshot): void
    {
        $destinationIds = [];
        foreach (self::KEYS as $table => $fields) {
            $columns = array_flip(Schema::getColumnListing($table));
            $matched = [];
            foreach ($snapshot[$table] ?? [] as $item) {
                $sourceId = $item['id'] ?? null;
                $data = array_intersect_key(Arr::except($item, ['id', 'updated_by']), $columns);
                foreach (self::PARENTS[$table] ?? [] as $field => $parent) {
                    $data[$field] = $destinationIds[$parent][$item[$field] ?? 0]
                        ?? throw new RuntimeException('Relasi snapshot konten tidak valid pada bagian '.$table.'.');
                }
                $key = Arr::only($data, $fields);
                if (count($key) !== count($fields)) {
                    throw new RuntimeException('Kunci snapshot konten tidak lengkap pada bagian '.$table.'.');
                }

                if ($table === 'faqs' && isset($data['legacy_key'])) {
                    $key = ['legacy_key' => $data['legacy_key']];
                }

                $row = DB::table($table)->where($key);
                if (isset($columns['id'])) {
                    if (! is_int($sourceId) || $sourceId < 1 || isset($destinationIds[$table][$sourceId])) {
                        throw new RuntimeException('ID snapshot konten tidak valid pada bagian '.$table.'.');
                    }
                    // Distinct rows can share descriptive keys in legacy data. Match each once.
                    $id = (clone $row)->whereNotIn('id', $matched)->orderBy('id')->value('id');
                    if ($id === null) {
                        if ($table === 'divisions') {
                            // Legacy archives omit the mandate. Supply defaults only for new rows.
                            $data += \Database\Seeders\DivisionMandates::DEFAULTS[$data['slug']] ?? [];
                        }
                        $id = DB::table($table)->insertGetId($data);
                    } else {
                        DB::table($table)->where('id', $id)->update($data);
                    }
                    $matched[] = $id;
                    $destinationIds[$table][$sourceId] = $id;
                } elseif ($row->exists()) {
                    $row->update($data);
                } else {
                    DB::table($table)->insert($data);
                }
            }
        }
    }

    private function restoreImportScopes(array $scopes): void
    {
        foreach (self::IMPORT_SCOPES as $table => $allowed) {
            foreach (array_intersect($scopes[$table] ?? [], $allowed) as $scope) {
                DB::table($table)->insertOrIgnore(['scope' => $scope, 'imported_at' => now()]);
            }
        }
    }

    private function validateCms(array $snapshot): void
    {
        $validator = Validator::make($snapshot, [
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
            'information.*.title' => 'required|string|max:255',
            'information.*.category' => 'required|string|max:255',
            'information.*.excerpt' => 'required|string|max:255',
            'information.*.content' => 'nullable|string',
            'information.*.image_path' => 'nullable|string|max:255',
            'information.*.is_active' => 'required|boolean',
            'information.*.status' => 'sometimes|required|in:published,draft,scheduled',
            'information.*.published_at' => 'nullable|required_if:information.*.status,scheduled|date',
        ]);

        if ($validator->fails()) {
            throw new RuntimeException('Data snapshot konten tidak valid pada kolom '.$validator->errors()->keys()[0].'.');
        }
    }

    private function restoreCms(array $snapshot): void
    {
        $articleColumns = array_flip(Schema::getColumnListing((new Article)->getTable()));
        foreach ($snapshot['articles'] as $item) {
            $data = Arr::only($item, [
                'title', 'category', 'excerpt', 'author_name', 'author_npm', 'photo_primary',
                'photo_secondary', 'photo_extra', 'published_on', 'date_label', 'read_time',
                'status', 'published_at', 'created_at', 'updated_at',
            ]);
            $data += ['status' => Article::STATUS_PUBLISHED, 'published_at' => null];
            $data = array_intersect_key($data, $articleColumns);
            $article = Article::firstOrNew(['slug' => $item['slug']]);
            if (array_key_exists('author_npm', $item) || ! $article->exists) {
                $data['author_npm'] = $item['author_npm'] ?? '';
            }
            $data['content'] = ArticleHtml::validated($item['content']);
            $article->forceFill($data)->save();
        }

        foreach ($snapshot['events'] as $item) {
            $event = Event::withTrashed()->firstOrNew(['slug' => $item['slug']]);
            $data = Arr::only($item, [...$event->getFillable(), 'created_at', 'updated_at'])
                + ['status' => Event::STATUS_PUBLISHED, 'published_at' => null];
            $data['description'] = ArticleHtml::sanitize($data['description'] ?? '');
            $event->forceFill($data);
            if ($event->trashed()) {
                $event->restore();
            } else {
                $event->save();
            }
        }

        $matched = [];
        foreach ($snapshot['information'] as $item) {
            $key = Arr::only($item, ['title', 'category']);
            $information = Information::where($key)->whereNotIn('id', $matched)->orderBy('id')->first()
                ?? new Information($key);
            $data = Arr::only($item, [...$information->getFillable(), 'created_at', 'updated_at'])
                + ['status' => Article::STATUS_PUBLISHED, 'published_at' => null];
            if (isset($data['content'])) {
                $data['content'] = ArticleHtml::sanitize($data['content']);
            }
            $information->forceFill($data)->save();
            $matched[] = $information->getKey();
        }
    }
}
