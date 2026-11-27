<?php

namespace App\Services;

use App\Models\Article;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ContentMigration
{
    public static function imported(string $scope): bool
    {
        return Schema::hasTable('content_imports') && DB::table('content_imports')->where('scope', $scope)->exists();
    }

    public static function legacy(string $name): array
    {
        return json_decode(file_get_contents(base_path("data/$name.json")), true, flags: JSON_THROW_ON_ERROR);
    }

    public function run(string $scope): array
    {
        DB::transaction(function () use ($scope) {
            if (! DB::table('content_imports')->insertOrIgnore(['scope' => $scope, 'imported_at' => now()])) {
                return;
            }
            $now = ['created_at' => now(), 'updated_at' => now()];
            if ($scope === 'kurikulum') {
                foreach (self::legacy('kurikulum') as $semester) {
                    if (! DB::table('academic_modules')->where('semester', $semester['semester'])->exists()) {
                        DB::table('academic_modules')->insert(['semester' => $semester['semester'], 'module_path' => $semester['module_path'] ?? null] + $now);
                    }
                    foreach ($semester['courses'] as $i => $c) {
                        // Keep admin edits, but let invalid new rows fail and roll back the import.
                        if (DB::table('academic_courses')->where('semester', $semester['semester'])->where('code', $c['code'])->exists()) {
                            continue;
                        }
                        DB::table('academic_courses')->insert(['semester' => $semester['semester'], 'code' => $c['code'], 'name' => $c['name'], 'teori_sks' => $c['teori'], 'praktikum_sks' => $c['praktikum'], 'praktek_sks' => $c['praktek'], 'total_sks' => $c['total_sks'], 'sort_order' => $i, 'is_published' => true] + $now);
                    }
                }
            }
            if ($scope === 'campus') {
                foreach (self::legacy('denah') as $i => $c) {
                    if (DB::table('campuses')->where('slug', $c['id'])->exists()) {
                        continue;
                    }
                    $id = DB::table('campuses')->insertGetId(['slug' => $c['id'], 'name' => $c['name'], 'code' => $c['code'], 'address' => $c['address'], 'image' => $c['image'] ?? null, 'maps_iframe' => $c['maps_iframe'] ?? null, 'sort_order' => $i] + $now);
                    foreach ($c['facilities'] as $j => $name) {
                        DB::table('campus_facilities')->insert(['campus_id' => $id, 'name' => $name, 'sort_order' => $j] + $now);
                    }
                }
                $a = self::legacy('atribut');
                if (! DB::table('attribute_guides')->exists()) {
                    $id = DB::table('attribute_guides')->insertGetId(['title' => $a['title'], 'description' => $a['description']] + $a['status_info'] + $now);
                    foreach ($a['steps'] as $i => $step) {
                        DB::table('attribute_steps')->insert(['guide_id' => $id, 'title' => $step['title'], 'description' => $step['desc'], 'sort_order' => $i] + $now);
                    }
                    foreach ($a['faq'] as $i => $faq) {
                        DB::table('attribute_faqs')->insert(['guide_id' => $id, 'question' => $faq['q'], 'answer' => $faq['a'], 'sort_order' => $i] + $now);
                    }
                }
            }
            if ($scope === 'blog') {
                foreach (self::legacy('blog') as $a) {
                    if (DB::table('articles')->where('slug', $a['slug'])->exists()) {
                        continue;
                    }
                    DB::table('articles')->insert(['title' => $a['title'], 'slug' => $a['slug'], 'category' => $a['category'], 'excerpt' => $a['excerpt'] ?? null, 'content' => $a['content'], 'author_name' => $a['author'], 'author_npm' => '', 'photo_primary' => $a['thumbnail'], 'published_on' => $a['date'], 'date_label' => $a['date_label'], 'read_time' => $a['read_time'], 'reading_minutes' => Article::readingMinutes($a['content']), 'created_at' => $a['date'].' 00:00:00', 'updated_at' => now()]);
                }
            }
            if ($scope === 'events') {
                foreach (self::legacy('events') as $e) {
                    if (DB::table('events')->where('slug', $e['slug'])->exists()) {
                        continue;
                    }
                    DB::table('events')->insert(['slug' => $e['slug'], 'title' => $e['title'], 'category' => $e['category'], 'date' => $e['date'], 'date_label' => $e['date_label'], 'cover_image' => $e['cover_image'] ?? null, 'excerpt' => $e['excerpt'] ?? null, 'description' => $e['description'] ?? '', 'drive_folder_id' => $e['drive_folder_url'] ?? $e['drive_folder_id'] ?? null, 'gallery' => json_encode($e['gallery'] ?? $e['photos'] ?? [])] + $now);
                }
            }
        });
        $tables = match ($scope) {
            'kurikulum' => ['academic_courses'],'campus' => ['campuses', 'campus_facilities', 'attribute_guides', 'attribute_steps', 'attribute_faqs'],'blog' => ['articles'],'events' => ['events']
        };

        return collect($tables)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();
    }

    public static function campuses(): array
    {
        if (! self::imported('campus') && ! DB::table('campuses')->exists()) {
            return self::legacy('denah');
        }
        $facilities = DB::table('campus_facilities')->orderBy('sort_order')->orderBy('id')->get()->groupBy('campus_id');

        return DB::table('campuses')->where('is_published', true)->orderBy('sort_order')->orderBy('id')->get()->map(fn ($c) => (array) $c + ['facilities' => $facilities->get($c->id, collect())->pluck('name')->all()])->all();
    }

    public static function attributes(): array
    {
        if (! self::imported('campus') && ! DB::table('attribute_guides')->exists()) {
            return self::legacy('atribut');
        }
        $g = DB::table('attribute_guides')->where('is_published', true)->latest('id')->first();
        if (! $g) {
            return [];
        }

        return ['title' => $g->title, 'description' => $g->description, 'status_info' => ['periode' => $g->periode, 'lokasi' => $g->lokasi, 'jam_operasional' => $g->jam_operasional],
            'steps' => DB::table('attribute_steps')->where('guide_id', $g->id)->orderBy('sort_order')->orderBy('id')->get()->values()->map(fn ($s, $i) => ['step' => $i + 1, 'title' => $s->title, 'desc' => $s->description])->all(),
            'faq' => DB::table('attribute_faqs')->where('guide_id', $g->id)->orderBy('sort_order')->orderBy('id')->get()->map(fn ($f) => ['q' => $f->question, 'a' => $f->answer])->all()];
    }
}
