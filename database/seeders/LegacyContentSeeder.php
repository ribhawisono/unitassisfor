<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LegacyContentSeeder extends Seeder
{
    public function run(): void
    {
        $events = $this->read('events');
        $curriculum = $this->read('kurikulum');

        DB::transaction(function () use ($events, $curriculum) {
            foreach ($events as $event) {
                if (DB::table('events')->where('id', $event['id'])->exists()) {
                    continue;
                }

                $cover = $event['cover_image'] ?? null;

                // Old local URLs include the original machine's hostname.
                if ($cover && parse_url($cover, PHP_URL_HOST) === 'web-unitas.test') {
                    $cover = ltrim(parse_url($cover, PHP_URL_PATH) ?? '', '/');
                }

                DB::table('events')->insert([
                    'id' => $event['id'],
                    'slug' => $event['slug'],
                    'title' => $event['title'],
                    'category' => $event['category'],
                    'date' => $event['date'],
                    'date_label' => $event['date_label'],
                    'cover_image' => $cover,
                    'excerpt' => $event['excerpt'],
                    'description' => $event['description'],
                    'drive_folder_id' => $event['drive_folder_url'] ?? $event['drive_folder_id'] ?? null,
                    'gallery' => json_encode($event['gallery'] ?? $event['photos'] ?? [], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            foreach ($curriculum as $semester) {
                if (DB::table('academic_modules')->where('semester', $semester['semester'])->exists()) {
                    continue;
                }

                DB::table('academic_modules')->insert([
                    'semester' => $semester['semester'],
                    'module_path' => $semester['module_path'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    private function read(string $name): array
    {
        return json_decode(file_get_contents(base_path("data/{$name}.json")), true, flags: JSON_THROW_ON_ERROR);
    }
}
