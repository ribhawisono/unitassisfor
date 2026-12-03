<?php

namespace App\Models;

use App\Traits\LogsAdminActivity;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Information extends Model
{
    use LogsAdminActivity;

    protected function activityModule(): string
    {
        return 'Informasi';
    }

    use HasFactory;

    protected $fillable = [
        'title',
        'category',
        'excerpt',
        'content',
        'image_path',
        'is_active',
        'status',
        'published_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function isEffectivelyPublished(): bool
    {
        return $this->is_active && ($this->status === Article::STATUS_PUBLISHED
            || ($this->status === Article::STATUS_SCHEDULED && $this->published_at?->lte(now())));
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_active', true)->where(function (Builder $query) {
            $query->where('status', Article::STATUS_PUBLISHED)
                ->orWhere(fn (Builder $query) => $query->where('status', Article::STATUS_SCHEDULED)
                    ->where('published_at', '<=', now()));
        });
    }
}
