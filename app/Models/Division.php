<?php

namespace App\Models;

use App\Traits\LogsAdminActivity;

use Illuminate\Database\Eloquent\Model;

class Division extends Model
{
    use LogsAdminActivity;

    protected function activityModule(): string
    {
        return 'Divisi';
    }

    public const MANDATE_SLUGS = ['psdm', 'komwira', 'pppm'];

    protected $fillable = ['slug', 'name', 'full_name', 'tupoksi'];

    public static function dutyLines(?string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $text ?? '');

        return array_values(array_filter(array_map('trim', $lines), fn ($line) => $line !== ''));
    }

    public function periods()
    {
        return $this->belongsToMany(Period::class);
    }

    public function members()
    {
        return $this->hasMany(Member::class);
    }
}