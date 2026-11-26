<?php

namespace App\Support;

use App\Models\Article;
use App\Models\ArticleSubmission;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ArticleMedia
{
    public const FIELDS = ['photo_primary', 'photo_secondary', 'photo_extra'];

    public static function remove(string $disk, string $path): void
    {
        try {
            if (! Storage::disk($disk)->delete($path)) {
                report(new RuntimeException("Gagal menghapus media {$path}"));
            }
        } catch (Throwable $error) {
            report($error);
        }
    }

    public static function publicPhotoInUse(string $path): bool
    {
        foreach ([Article::query(), ArticleSubmission::where('status', '!=', 'rejected')] as $query) {
            if ($query->where(function ($photos) use ($path) {
                foreach (self::FIELDS as $field) {
                    $photos->orWhere($field, $path);
                }
            })->exists()) {
                return true;
            }
        }

        return false;
    }
}
