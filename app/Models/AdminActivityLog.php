<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use LogicException;

class AdminActivityLog extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['changes' => 'array', 'created_at' => 'datetime'];

    public const ACTIONS = [
        'created' => 'Ditambahkan', 'updated' => 'Diperbarui', 'deleted' => 'Dihapus',
        'approved' => 'ACC / Publish', 'restored' => 'Dipulihkan',
    ];

    protected static function booted(): void
    {
        $reject = static fn () => throw new LogicException('Histori aktivitas bersifat permanen.');
        static::updating($reject);
        static::deleting($reject);
    }

    public static function record(string $action, string $module, string $label, ?string $type = null, ?int $id = null, ?array $changes = null): void
    {
        if (! $user = auth()->user()) {
            return;
        }

        static::create([
            'user_id' => $user->getKey(), 'actor_name' => $user->name,
            'actor_role' => $user->role ?? 'Admin', 'action' => $action, 'module' => $module,
            'subject_type' => $type, 'subject_id' => $id, 'subject_label' => Str::limit($label, 255, ''),
            'changes' => $changes, 'ip_address' => request()->ip(),
            'device_info' => self::device(request()->userAgent()), 'created_at' => now(),
        ]);
    }

    private static function device(?string $agent): ?string
    {
        if (! $agent) {
            return null;
        }
        $browser = match (true) {
            Str::contains($agent, ['Edg/', 'EdgA/', 'EdgiOS/']) => 'Edge',
            Str::contains($agent, ['Firefox/', 'FxiOS/']) => 'Firefox',
            Str::contains($agent, ['Chrome/', 'CriOS/']) => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Peramban lain',
        };
        foreach (['iPhone', 'iPad', 'Android', 'Windows', 'Macintosh', 'Linux'] as $platform) {
            if (str_contains($agent, $platform)) {
                return $browser.' • '.($platform === 'Macintosh' ? 'macOS' : $platform);
            }
        }

        return $browser;
    }
}
