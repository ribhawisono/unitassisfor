<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    use HasFactory;

    protected $fillable = [
        'article_submission_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'author_name',
        'author_npm',
        'photo_primary',
        'photo_secondary',
        'photo_extra',
    ];
}