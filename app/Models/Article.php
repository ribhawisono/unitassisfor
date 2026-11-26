<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    use HasFactory;

    public static function readingMinutes(string $content): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags($content)) / 200));
    }

    protected static function booted(): void
    {
        static::saving(function (self $article) {
            if ($article->isDirty('content')) {
                $article->reading_minutes = self::readingMinutes($article->content);
            }
        });
    }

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