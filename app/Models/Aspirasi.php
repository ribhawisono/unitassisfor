<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Aspirasi extends Model
{
    protected $table = 'aspirasis';

    protected $fillable = ['anonymous', 'name', 'npm', 'message'];

    protected $casts = ['anonymous' => 'boolean'];
}
