<?php

namespace App\Models;

use App\Traits\LogsAdminActivity;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ArticleSubmission extends Model
{
    use LogsAdminActivity;

    protected function activityModule(): string
    {
        return 'Kiriman Artikel';
    }

    use HasFactory;

    protected $fillable = [
        'title',
        'excerpt',
        'content',
        'author_name',
        'author_npm',
        'photo_primary',
        'photo_secondary',
        'photo_extra',
        'status',
    ];
}