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

    protected $guarded = ['id'];

    public function periods()
    {
        return $this->belongsToMany(Period::class);
    }

    public function members()
    {
        return $this->hasMany(Member::class);
    }
}