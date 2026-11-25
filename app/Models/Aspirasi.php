<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Aspirasi extends Model
{
    public const REVIEWED = 'reviewed';

    protected $table = 'aspirasis';

    protected $fillable = ['anonymous', 'name', 'npm', 'message'];

    protected $casts = ['anonymous' => 'boolean'];
}
