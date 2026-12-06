<?php

namespace App\Http\Controllers;

use App\Models\Period;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HandoverController extends Controller
{
    public const TABLES = ['site_settings', 'periods', 'divisions', 'division_period', 'members', 'academic_terms', 'academic_classes', 'academic_schedules', 'exam_schedules', 'academic_schedule_dates', 'academic_timelines', 'academic_group_links', 'faqs', 'academic_courses', 'academic_modules', 'campuses', 'campus_facilities', 'attribute_guides', 'attribute_steps', 'attribute_faqs', 'articles', 'events', 'information', 'article_submissions', 'aspirasis', 'content_imports', 'academic_import_scopes'];

    public function export(Request $request)
    {
        $input = $request->validate(['period' => 'nullable|integer|exists:periods,id']);
        $metadata = ['exported_at' => now()->toAtomString(), 'app_version' => config('app.version')];
        if (empty($input['period'])) {
            return response()->streamDownload(
                fn () => $this->streamFullSnapshot($metadata),
                'unitas-si-backup-'.today()->toDateString().'.json',
                ['Content-Type' => 'application/json', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'],
            );
        }
        $payload = DB::transaction(function () use ($input, $metadata) {
            $period = Period::with(['divisions', 'members'])->findOrFail($input['period']);
            return ['metadata' => $metadata, 'period' => $period->makeHidden(['divisions', 'members'])->toArray(),
                'divisions' => $period->divisions->toArray(), 'members' => $period->members->toArray()];
        });
        $name = 'unitas-si-kepengurusan-'.Str::slug($payload['period']['name']);

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }, $name.'-'.today()->toDateString().'.json', ['Content-Type' => 'application/json', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function streamFullSnapshot(array $metadata): void
    {
        // Keep reads in one transaction, and encode rows individually to bound PHP memory.
        // A repeatable-read database isolation level provides a consistent cross-table snapshot.
        DB::transaction(function () use ($metadata) {
            $flags = JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;
            echo '{"metadata":'.json_encode($metadata, $flags).',"tables":{';
            foreach (self::TABLES as $index => $table) {
                if ($index > 0) {
                    echo ',';
                }
                echo json_encode($table, $flags).':[';
                $keys = match ($table) {
                    'site_settings' => ['key'],
                    'academic_modules' => ['semester'],
                    'content_imports', 'academic_import_scopes' => ['scope'],
                    'division_period' => ['period_id', 'division_id'],
                    default => ['id'],
                };
                $query = DB::table($table);
                foreach ($keys as $key) {
                    $query->orderBy($key);
                }
                $first = true;
                foreach ($query->lazy(250) as $row) {
                    if (! $first) {
                        echo ',';
                    }
                    echo json_encode($row, $flags);
                    $first = false;
                }
                echo ']';
            }
            echo '}}';
        });
    }
}
