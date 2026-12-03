<?php

namespace App\Models;

use App\Traits\LogsAdminActivity;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    use LogsAdminActivity;

    protected function activityModule(): string
    {
        return 'Sistem';
    }

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value', 'version', 'updated_by'];

    protected function casts(): array
    {
        return ['value' => 'json', 'version' => 'integer'];
    }
}
