<?php

namespace App\Services;

use App\Models\AdminActivityLog;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class AdminTableActivity
{
    public static function normalizedValue(mixed $value): mixed
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('U.u');
        }
        if (is_array($value)) {
            if (! array_is_list($value)) {
                ksort($value);
            }

            return array_map(self::normalizedValue(...), $value);
        }

        return is_string($value) ? trim($value) : $value;
    }

    public static function save(string $table, string $module, ?int $id, array $data): void
    {
        DB::transaction(function () use ($table, $module, $id, $data) {
            $before = $id === null ? null : DB::table($table)->lockForUpdate()->find($id);
            if ($id === null) {
                $id = DB::table($table)->insertGetId($data + ['created_at' => now()]);
            } else {
                abort_unless($before, 404);
                DB::table($table)->where('id', $id)->update($data);
            }
            $after = DB::table($table)->find($id);
            self::record($table, $module, $before, $after);
        });
    }

    public static function record(string $table, string $module, ?object $before, ?object $after): void
    {
        $row = $after ?? $before;
        $label = $row->title ?? $row->name ?? $row->course_name ?? $row->question ?? $module.' #'.$row->id;
        $action = $after === null ? 'deleted' : 'created';
        $changes = [];
        if ($before && $after) {
            foreach (Arr::except((array) $after, ['updated_at', 'created_at']) as $field => $new) {
                if (self::normalizedValue($new) !== self::normalizedValue($before->$field)) {
                    $changes[$field] = ['old' => $before->$field, 'new' => $new];
                }
            }
            if (! $changes) {
                return;
            }
            $action = !empty($changes['is_published']['new']) ? 'approved' : 'updated';
        }
        AdminActivityLog::record($action, $module, $label, $table, $row->id, $changes ?: null);
    }

    public static function delete(string $table, string $module, int $id): void
    {
        DB::transaction(function () use ($table, $module, $id) {
            $before = DB::table($table)->lockForUpdate()->find($id);
            abort_unless($before, 404);
            DB::table($table)->where('id', $id)->delete();
            self::record($table, $module, $before, null);
        });
    }
}
