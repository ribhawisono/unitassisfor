<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'slug', 'title', 'category', 'date', 'date_label', 'cover_image',
        'excerpt', 'description', 'drive_folder_id', 'gallery',
    ];

    protected $casts = ['gallery' => 'array'];

    public const IMAGE_RULE = 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048';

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
