<?php

namespace App\Services;

use Illuminate\Support\Str;

class SeoMetadata
{
    public static function image(?string $path): string
    {
        if (! $path) {
            $path = app(SiteSettings::class)->get('brand')['logo'] ?? 'images/logo-unitas.png';
        }
        if (preg_match('~^https?://~i', $path)) {
            return $path;
        }

        return asset(str_starts_with($path, '/') || Str::startsWith($path, ['images/', 'storage/']) ? $path : 'storage/'.$path);
    }

    public static function resolve(array $overrides, string $head): array
    {
        $settings = app(SiteSettings::class);
        $brand = $settings->get('brand')['name'] ?? 'Unitas Sistem Informasi';
        preg_match('~<title>(.*?)</title>~si', $head, $title);
        $descriptions = [
            '/' => 'Informasi kegiatan, layanan akademik, dan kabar mahasiswa Sistem Informasi.',
            'about/struktural' => 'Kenali pengurus Unitas Sistem Informasi dan arsip kepengurusan setiap periode.',
            'informasi/akademis' => 'Jadwal kuliah, kurikulum, modul perkuliahan, dan panduan akademik mahasiswa Sistem Informasi.',
            'informasi/denah-kampus' => 'Temukan lokasi gedung dan fasilitas kampus.',
            'informasi/atribut' => 'Panduan atribut mahasiswa dan langkah persiapannya.',
            'blog' => 'Artikel, pengalaman, dan gagasan mahasiswa Sistem Informasi.',
            'events' => 'Agenda kegiatan dan dokumentasi Unitas Sistem Informasi.',
        ];

        return array_replace(['site_name' => $brand, 'title' => html_entity_decode(strip_tags($title[1] ?? $brand)),
            'description' => $descriptions[request()->path()] ?? strip_tags($settings->get('footer')['description'] ?? $brand),
            'url' => url(request()->path()), 'image' => self::image(null), 'type' => 'website'], $overrides);
    }
}
