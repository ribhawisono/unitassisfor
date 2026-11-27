<?php

namespace App\Support;

use App\Services\ContentMigration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

class PublicSlug
{
    public static function unique(string $title, Builder $records, string $legacyFile, string $fallback, Model $record): void
    {
        $legacy = ContentMigration::imported($legacyFile) ? [] : json_decode(file_get_contents(base_path("data/{$legacyFile}.json")), true, flags: JSON_THROW_ON_ERROR);
        $reserved = array_map('strtolower', array_column($legacy, 'slug'));
        $base = rtrim(substr(Str::slug($title), 0, 220), '-') ?: $fallback;
        $suffix = 1;
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            do {
                $slug = $suffix === 1 ? $base : $base.'-'.$suffix;
                $suffix++;
            } while (in_array($slug, $reserved, true) || (clone $records)->where('slug', $slug)->exists());

            // A concurrent insert can claim this candidate after the existence check.
            try {
                $record->slug = $slug;
                if (! $record->save()) {
                    throw new \RuntimeException('Publikasi dibatalkan.');
                }

                return;
            } catch (UniqueConstraintViolationException $error) {
                $detail = $error->errorInfo[2] ?? '';
                if ($attempt === 5 || ! preg_match('/(?:\.slug\b|_slug_unique\b)/i', $detail)) {
                    throw $error;
                }
            }
        }
    }
}
