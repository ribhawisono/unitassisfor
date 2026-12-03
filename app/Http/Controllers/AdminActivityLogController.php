<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Request;

class AdminActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:255',
            'module' => 'nullable|string|max:255',
            'action' => 'nullable|string|max:50',
        ]);
        $query = AdminActivityLog::query();
        if (filled($filters['q'] ?? null)) {
            $pattern = '%'.$filters['q'].'%';
            $query->where(fn ($q) => $q->where('actor_name', 'like', $pattern)->orWhere('subject_label', 'like', $pattern));
        }
        foreach (['module', 'action'] as $field) {
            if (filled($filters[$field] ?? null)) {
                $query->where($field, $filters[$field]);
            }
        }

        return response()->view('admin.activity-logs.index', [
            'logs' => $query->latest()->orderByDesc('id')->paginate(25)->withQueryString(),
            'features' => collect(['Artikel', 'Event', 'Pengurus', 'Periode', 'Jadwal', 'Modul Akademik', 'Aspirasi', 'Pengaturan'])
                ->merge(AdminActivityLog::distinct()->orderBy('module')->pluck('module'))->unique()->values(),
            'fieldLabels' => [
                'published_at' => 'Waktu Publikasi', 'title' => 'Judul', 'status' => 'Status',
                'description' => 'Deskripsi', 'content' => 'Konten', 'is_active' => 'Status Aktif',
                'category' => 'Kategori', 'name' => 'Nama', 'is_published' => 'Status Publikasi',
                'dates' => 'Tanggal Pertemuan', 'meeting_date' => 'Tanggal Pertemuan',
                'course_name' => 'Nama Mata Kuliah', 'schedule_archived_at' => 'Waktu Pengarsipan',
                'excerpt' => 'Ringkasan', 'deleted_at' => 'Waktu Penghapusan', 'value' => 'Nilai',
            ],
            'formatValue' => self::formatValue(...),
            'actions' => AdminActivityLog::ACTIONS,
        ])->header('Cache-Control', 'private, no-store');
    }

    private static function formatValue(mixed $value): string
    {
        if (is_array($value)) {
            array_walk_recursive($value, function (&$item) {
                if (is_string($item)) {
                    $item = self::formatValue($item);
                }
            });

            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }
        if (! is_string($value)) {
            return is_bool($value) ? ($value ? 'Ya' : 'Tidak') : (string) ($value ?? '—');
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}(?:[T ]\d{2}:\d{2}(?::\d{2}(?:\.\d+)?)?(?:Z|[+-]\d{2}:?\d{2})?)?$/D', $value)) {
            return $value;
        }

        try {
            $date = new DateTimeImmutable($value, new DateTimeZone(config('app.timezone')));
        } catch (\Exception) {
            return $value;
        }
        if (DateTimeImmutable::getLastErrors() !== false) {
            return $value;
        }

        return strlen($value) === 10 ? $date->format('d M Y')
            : $date->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d M Y, H:i').' WIB';
    }
}
