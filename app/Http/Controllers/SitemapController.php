<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Event;
use App\Models\Information;

class SitemapController extends Controller
{
    public function __invoke()
    {
        $urls = collect(['/', '/about/unitas', '/about/prodi', '/about/struktural', '/informasi/akademis', '/informasi/denah-kampus', '/informasi/atribut', '/blog', '/events', '/kontak', '/kontak/aspirasi', '/kontak/tulis-artikel', '/voting', '/oprec', '/shop'])->map(fn ($path) => ['loc' => url($path), 'lastmod' => null]);
        foreach ([Article::class => 'blog', Event::class => 'events'] as $model => $prefix) {
            foreach ($model::published()->select(['slug', 'updated_at'])->orderBy('id')->cursor() as $record) {
                $urls->push(['loc' => url($prefix.'/'.rawurlencode($record->slug)), 'lastmod' => $record->updated_at?->toAtomString()]);
            }
        }

        foreach (Information::published()->select(['id', 'updated_at'])->lazyById() as $info) {
            $urls->push(['loc' => route('information.show', $info->id), 'lastmod' => $info->updated_at?->toAtomString()]);
        }

        return response()->view('sitemap', compact('urls'))->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
