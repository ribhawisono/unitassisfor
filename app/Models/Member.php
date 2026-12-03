<?php

namespace App\Models;

use App\Traits\LogsAdminActivity;

use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    use LogsAdminActivity;

    protected function activityModule(): string
    {
        return 'Pengurus';
    }

    protected $guarded = ['id'];
    
    protected $casts = [
        'tupoksi' => 'array',
    ];

    public function primaryPortraitUrl(): string
    {
        return self::portraitUrl($this->photo_primary) ?? asset('images/content-placeholder.svg');
    }

    public static function portraitUrl(?string $path): ?string
    {
        if (blank($path) || (str_starts_with($path, 'images/') && ! is_file(public_path($path)))) {
            return null;
        }

        return \App\Services\SeoMetadata::image($path);
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function period()
    {
        return $this->belongsTo(Period::class);
    }
}