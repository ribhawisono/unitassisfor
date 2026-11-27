<?php

namespace App\Http\Controllers;

use App\Models\Period;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HandoverController extends Controller
{
    public const TABLES = ['site_settings', 'periods', 'divisions', 'division_period', 'members', 'academic_terms', 'academic_classes', 'academic_schedules', 'academic_schedule_dates', 'academic_timelines', 'academic_group_links', 'faqs', 'academic_courses', 'academic_modules', 'campuses', 'campus_facilities', 'attribute_guides', 'attribute_steps', 'attribute_faqs', 'articles', 'events', 'information', 'article_submissions', 'aspirasis', 'content_imports', 'academic_import_scopes'];

    public function export(Request $request)
    {
        $input = $request->validate(['period' => 'nullable|integer|exists:periods,id']);
        $metadata = ['exported_at' => now()->toAtomString(), 'app_version' => '3.0.0'];
        // A single read transaction keeps related records together. Credentials and session data are excluded.
        $payload = DB::transaction(function () use ($input, $metadata) {
            if (! empty($input['period'])) {
                $period = Period::with(['divisions', 'members'])->findOrFail($input['period']);

                return ['metadata' => $metadata, 'period' => $period->makeHidden(['divisions', 'members'])->toArray(), 'divisions' => $period->divisions->toArray(), 'members' => $period->members->toArray()];
            }
            $tables = [];
            foreach (self::TABLES as $table) {
                $tables[$table] = DB::table($table)->get()->all();
            }

            return ['metadata' => $metadata, 'tables' => $tables];
        });
        $name = isset($payload['period']) ? 'unitas-si-kepengurusan-'.Str::slug($payload['period']['name']) : 'unitas-si-backup';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }, $name.'-'.today()->toDateString().'.json', ['Content-Type' => 'application/json', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
