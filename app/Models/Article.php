<?php

namespace App\Models;

use App\Traits\LogsAdminActivity;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    use LogsAdminActivity;

    protected function activityModule(): string
    {
        return 'Artikel';
    }

    use HasFactory;

    public const STATUS_PUBLISHED = 'published';
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SCHEDULED = 'scheduled';

    public function isEffectivelyPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED
            || ($this->status === self::STATUS_SCHEDULED && $this->published_at !== null && $this->published_at->lte(now()));
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->where('status', self::STATUS_PUBLISHED)
                ->orWhere(function (Builder $query) {
                    $query->where('status', self::STATUS_SCHEDULED)
                        ->where('published_at', '<=', now());
                });
        });
    }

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

    protected $casts = ['published_at' => 'datetime'];

    protected $fillable = [
        'status', 'published_at',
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