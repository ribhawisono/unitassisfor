<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CalendarImportController extends Controller
{
    public function __invoke(Request $request)
    {
        $request->merge(["calendar_json" => preg_replace("/^\x{FEFF}|\x{00A0}/u", " ", (string) $request->input("calendar_json"))]);
        $input = $request->validate([
            'mode' => 'required|in:append,replace',
            'calendar_json' => 'required|string|max:250000|json',
        ], [
            'calendar_json.*' => 'Masukkan JSON yang valid (maksimal 250.000 karakter).',
            'mode.*' => 'Pilih metode impor.',
        ]);

        $calendar = json_decode($input['calendar_json'], true);
        $validator = Validator::make(is_array($calendar) ? $calendar : [], [
            'tahun_akademik' => ['required', 'regex:~^\d{4}/\d{4}$~D'],
            'catatan_kaki' => 'present|nullable|string|max:5000',
            'items' => 'required|array|list|min:1|max:500',
            'items.*.semester' => 'required|in:Gasal,Genap',
            'items.*.no' => 'required|integer|between:1,999999',
            'items.*.tanggal' => 'required|string|max:32',
            'items.*.kegiatan' => 'required|string|max:255',
            'items.*.keterangan' => 'present|nullable|string|max:5000',
        ], ['*' => 'Periksa kolom :attribute sesuai template JSON.']);
        if ($validator->fails()) {
            throw ValidationException::withMessages(['calendar_json' => $validator->errors()->first()]);
        }

        $year = $calendar['tahun_akademik'];
        if ((int) substr($year, 5) !== (int) substr($year, 0, 4) + 1) {
            throw ValidationException::withMessages(['calendar_json' => 'Tahun akademik harus berurutan, misalnya 2026/2027.']);
        }

        $rows = [];
        foreach ($calendar['items'] as $index => $item) {
            $dates = explode('/', trim($item['tanggal']));
            $monthOnly = strlen($dates[0]) === 7;
            $format = $monthOnly ? 'Y-m' : 'Y-m-d';
            $end = $dates[1] ?? $dates[0];
            if (count($dates) > 2 || $end < $dates[0]) {
                $this->invalidDate($index);
            }
            $bounds = [];
            foreach ($dates as $date) {
                if (!preg_match('/^[1-9]\d{3}-\d{2}(?:-\d{2})?$/D', $date)) {
                    $this->invalidDate($index);
                }
                $parsed = \DateTimeImmutable::createFromFormat('!'.$format, $date);
                if (!$parsed || $parsed->format($format) !== $date) {
                    $this->invalidDate($index);
                }
                $bounds[] = $parsed;
            }
            $startDate = $bounds[0];
            $endDate = $bounds[1] ?? $startDate;
            if ($monthOnly) {
                $endDate = $endDate->modify('last day of this month');
            }
            $rows[$item['semester'] === 'Gasal' ? 'ganjil' : 'genap'][] = [
                'type' => 'kalender', 'title' => trim($item['kegiatan']), 'description' => $item['keterangan'],
                'sort_order' => $item['no'], 'month_only' => $monthOnly,
                'starts_on' => $startDate->format('Y-m-d'),
                'ends_on' => $endDate->format('Y-m-d'),
                'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
            ];
        }

        DB::transaction(function () use ($rows, $year, $input, $calendar) {
            foreach (['ganjil', 'genap'] as $semester) {
                if (isset($rows[$semester])) {
                    DB::table('academic_terms')->insertOrIgnore([
                        'academic_year' => $year, 'term' => $semester, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
            $terms = DB::table('academic_terms')->where('academic_year', $year)->orderBy('id')->lockForUpdate()->get();
            if ($input['mode'] === 'replace') {
                DB::table('academic_timelines')->whereIn('term_id', $terms->pluck('id'))->delete();
            }
            DB::table('academic_terms')->whereIn('id', $terms->pluck('id'))->update([
                'catatan_kaki' => $calendar['catatan_kaki'], 'updated_at' => now(),
            ]);
            foreach ($rows as $semester => $items) {
                $term = $terms->firstWhere('term', $semester);
                foreach (array_chunk($items, 50) as $chunk) {
                    DB::table('academic_timelines')->insert(array_map(fn ($row) => $row + ['term_id' => $term->id], $chunk));
                }
            }
            $mode = $input['mode'] === 'replace' ? 'Timpa' : 'Tambah';
            AdminActivityLog::record('updated', 'Kalender Akademik', "$mode kalender $year · ".count($calendar['items']).' agenda');
        }, 3);

        return redirect()->route('admin.academic.index', 'timelines')->with('success', 'Kalender akademik berhasil diimpor.');
    }

    private function invalidDate(int $index): never
    {
        throw ValidationException::withMessages(['calendar_json' => 'Tanggal item '.($index + 1).' harus berupa YYYY-MM atau YYYY-MM-DD. Untuk rentang, gunakan dua tanggal berurutan dengan format yang sama, dipisahkan garis miring.']);
    }
}
