<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Throwable;

class ImageOptimizer
{
    /** The caller owns a returned temporary file, but never owns the original upload. */
    public function optimize(UploadedFile $file): UploadedFile
    {
        $image = $canvas = null;
        $temporary = null;
        try {
            if (! extension_loaded('gd')) return $file;
            $size = @getimagesize($file->getPathname());
            if (! $size || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return $file;
            // Avoid uncatchable GD memory exhaustion from small files with enormous decoded dimensions.
            $pixels = (float) $size[0] * $size[1];
            $limit = ini_get('memory_limit');
            $memoryLimit = (int) $limit;
            $suffix = strtolower(substr($limit, -1));
            $memoryLimit *= match ($suffix) { 'g' => 1073741824, 'm' => 1048576, 'k' => 1024, default => 1 };
            if ($pixels > 40000000 || ($memoryLimit > 0 && memory_get_usage(true) + $pixels * 12 + 16777216 > $memoryLimit)) return $file;
            $type = $size[2];
            $decoder = match ($type) { IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', default => 'imagecreatefromwebp' };
            if (! function_exists($decoder)) return $file;
            $image = @$decoder($file->getPathname());
            if (! $image) return $file;
            if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $orientation = 1;
                try { $orientation = (int) ((@exif_read_data($file->getPathname()) ?: [])['Orientation'] ?? 1); }
                catch (Throwable) { /* Invalid metadata must not prevent an otherwise valid upload. */ }
                if (in_array($orientation, [2, 4, 5, 7], true)) {
                    if (! imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL)) return $file;
                }
                $angle = match ($orientation) { 3 => 180, 5, 8 => 90, 6, 7 => -90, default => 0 };
                if ($angle) {
                    $rotated = @imagerotate($image, $angle, 0);
                    if (! $rotated) return $file;
                    imagedestroy($image);
                    $image = $rotated;
                }
            }
            $width = imagesx($image);
            $height = imagesy($image);
            $targetWidth = min($width, max(1, (int) config('content.image_max_width', 1600)));
            $targetHeight = max(1, (int) round($height * $targetWidth / $width));
            $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
            if (! $canvas) return $file;
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
            if (! imagecopyresampled($canvas, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height)) return $file;
            $temporary = tempnam(sys_get_temp_dir(), 'unitas-image-');
            if (! $temporary) return $file;
            $quality = max(0, min(100, (int) config('content.image_quality', 82)));
            $written = match ($type) {
                IMAGETYPE_JPEG => @imagejpeg($canvas, $temporary, $quality),
                IMAGETYPE_PNG => @imagepng($canvas, $temporary, (int) round($quality * 9 / 100)),
                default => function_exists('imagewebp') && @imagewebp($canvas, $temporary, $quality),
            };
            clearstatcache(true, $temporary);
            if (! $written || ! filesize($temporary) || ! @getimagesize($temporary)) return $file;
            $result = new UploadedFile($temporary, $file->getClientOriginalName(), $size['mime'], null, true);
            $temporary = null; // Ownership moves to ContentImage until storage/DB work finishes.
            return $result;
        } catch (Throwable) {
            return $file;
        } finally {
            if ($image) imagedestroy($image);
            if ($canvas) imagedestroy($canvas);
            if ($temporary && is_file($temporary)) @unlink($temporary);
        }
    }
}
