<?php

namespace App\Models;

use App\Traits\LogsAdminActivity;

use Illuminate\Database\Eloquent\Model;

class Aspirasi extends Model
{
    use LogsAdminActivity;

    protected function activityModule(): string
    {
        return 'Aspirasi';
    }

    public const REVIEWED = 'reviewed';

    protected $table = 'aspirasis';

    protected $fillable = ['anonymous', 'name', 'npm', 'message'];

    protected $casts = ['anonymous' => 'boolean'];
}
