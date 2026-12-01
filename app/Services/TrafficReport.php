<?php

namespace App\Services;

use App\Models\PageView;
use DateTimeInterface;

class TrafficReport
{
    public const RANGES = ['7d' => '7 Hari', '14d' => '14 Hari', '30d' => '1 Bulan', '90d' => '3 Bulan', '365d' => '1 Tahun'];

    public function forRange(mixed $input): array
    {
        $range = is_string($input) && array_key_exists($input, self::RANGES) ? $input : '7d';
        $end = today();
        $start = today()->subDays((int) $range - 1);
        $query = PageView::whereBetween('viewed_date', [$start->toDateString(), $end->toDateString()]);
        $total = (clone $query)->count();
        $daily = (clone $query)->selectRaw('viewed_date, COUNT(*) as total')->groupBy('viewed_date')->pluck('total', 'viewed_date');
        $buckets = [];
        // Group already aggregated days in PHP so SQLite and MySQL use identical bucket boundaries.
        for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
            $key = $range === '365d' ? $cursor->format('Y-m') : ($range === '90d' ? (string) intdiv((int) $start->diffInDays($cursor), 7) : $cursor->toDateString());
            if (! isset($buckets[$key])) {
                $buckets[$key] = ['label' => $cursor->format('d M'), 'total' => 0];
            }
            $buckets[$key]['total'] += (int) ($daily[$cursor->toDateString()] ?? 0);
        }

        return compact('range', 'start', 'end', 'total', 'buckets') + [
            'label' => self::RANGES[$range], 'ranges' => self::RANGES,
            'unique' => (clone $query)->distinct()->count('visitor_hash'),
            'today' => PageView::where('viewed_date', today()->toDateString())->distinct()->count('visitor_hash'),
            'paths' => (clone $query)->selectRaw('path, COUNT(*) as total')->groupBy('path')->orderByDesc('total')->orderBy('path')->limit(5)->get(),
            'locations' => (clone $query)->selectRaw('location, COUNT(*) as total')->groupBy('location')->orderByDesc('total')->orderBy('location')->limit(5)->get(),
        ];
    }
    public function pruneBefore(DateTimeInterface $cutoff): int
    {
        $query = PageView::where('viewed_date', '<', $cutoff->format('Y-m-d'));
        $deleted = 0;
        foreach ($query->select('id')->lazyById(1000)->chunk(1000) as $rows) {
            $deleted += (clone $query)->whereKey($rows->pluck('id')->all())->delete();
        }

        return $deleted;
    }
}
