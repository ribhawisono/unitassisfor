<?php

namespace App\Models;

use App\Traits\LogsAdminActivity;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use LogsAdminActivity;

    protected function activityModule(): string
    {
        return 'Event';
    }

    use SoftDeletes;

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

    protected $fillable = [
        'status', 'published_at',
        'slug', 'title', 'category', 'date', 'date_label', 'cover_image',
        'excerpt', 'description', 'drive_folder_id', 'gallery',
    ];

    protected $casts = ['gallery' => 'array', 'published_at' => 'datetime'];

    public const IMAGE_RULE = 'nullable|'.\App\Support\ContentImage::RULE;

    public function getCoverImageAttribute(?string $path): ?string
    {
        // Legacy records can still carry external placeholder URLs.
        return $path && parse_url($path, PHP_URL_HOST) !== 'placehold.co' ? self::mediaUrl($path) : null;
    }

    public static function mediaUrl(string $path): string
    {
        if (preg_match('~^https?://~i', $path)) {
            return $path;
        }

        return asset(ltrim($path, '/'));
    }

    public function documentationUrl(): ?string
    {
        $folder = $this->drive_folder_id ?? '';

        if (preg_match('~^https://drive\.google\.com/(?:drive/(?:u/\d+/)?folders/([\w-]+)(?:\?[^\s#]*)?|open\?id=([\w-]+)(?:&[^\s#]*)?)$~D', $folder)) {
            // Keep sharing parameters such as resourcekey from the supplied URL.
            return $folder;
        }

        return preg_match('/^[\w-]+$/D', $folder)
            ? 'https://drive.google.com/drive/folders/'.$folder
            : null;
    }
}
