<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class PublicSlug
{
    public static function unique(string $title, Builder $records, string $legacyFile, string $fallback): string
    {
        $legacy = json_decode(file_get_contents(base_path("data/{$legacyFile}.json")), true, flags: JSON_THROW_ON_ERROR);
        $reserved = array_map('strtolower', array_column($legacy, 'slug'));
        $base = rtrim(substr(Str::slug($title), 0, 220), '-') ?: $fallback;
        $slug = $base;

        for ($suffix = 2; in_array($slug, $reserved, true) || (clone $records)->where('slug', $slug)->exists(); $suffix++) {
            $slug = $base.'-'.$suffix;
        }

        return $slug;
    }
}
