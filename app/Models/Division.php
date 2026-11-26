<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Division extends Model
{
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