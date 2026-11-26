<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Period extends Model
{
    protected $guarded = ['id'];

    public function divisions()
    {
        return $this->belongsToMany(Division::class);
    }

    public function members()
    {
        return $this->hasMany(Member::class);
    }
}