<?php

namespace App\Traits;

use App\Models\AdminActivityLog;
use Illuminate\Support\Arr;

trait LogsAdminActivity
{
    public static function bootLogsAdminActivity(): void
    {
        static::created(fn ($model) => $model->recordActivity('created'));
        static::deleted(fn ($model) => $model->recordActivity('deleted'));
        static::updated(function ($model) {
            if (! auth()->check()) {
                return;
            }
            $changes = [];
            foreach (Arr::except($model->getDirty(), ['updated_at', 'created_at', 'password', 'remember_token']) as $field => $value) {
                $changes[$field] = ['old' => $model->getOriginal($field), 'new' => $model->getAttribute($field)];
            }
            if ($changes) {
                $action = match (true) {
                    in_array($changes['status']['new'] ?? null, ['approved', 'published'], true) => 'approved',
                    isset($changes['deleted_at']) && $changes['deleted_at']['new'] === null => 'restored',
                    default => 'updated',
                };
                $model->recordActivity($action, $changes);
            }
        });
    }

    private function recordActivity(string $action, ?array $changes = null): void
    {
        $module = $this->activityModule();
        $label = $this->title ?? $this->name ?? $this->label ?? $this->key
            ?? (isset($this->semester) ? 'Semester '.$this->semester : $module.' #'.$this->getKey());
        AdminActivityLog::record($action, $module, $label, static::class,
            is_numeric($this->getKey()) ? (int) $this->getKey() : null, $changes);
    }
}
