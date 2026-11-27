<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageView extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['viewed_date' => 'date:Y-m-d'];

    public function setViewedDateAttribute($value): void
    {
        // SQLite does not truncate timestamps in DATE columns as MySQL does.
        $this->attributes['viewed_date'] = \Illuminate\Support\Carbon::parse($value)->toDateString();
    }
}
