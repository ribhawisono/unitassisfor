<?php

namespace App\Models;

use App\Traits\LogsAdminActivity;

use Illuminate\Database\Eloquent\Model;

class Period extends Model
{
    use LogsAdminActivity;

    protected function activityModule(): string
    {
        return 'Periode';
    }

    protected $guarded = ['id'];

    public function divisions()
    {
        return $this->belongsToMany(Division::class)->withPivot('banner_image');
    }

    public function members()
    {
        return $this->hasMany(Member::class);
    }
}