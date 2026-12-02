<?php

namespace App\Support;

final class ManagementPhoto
{
    public static function rules(): array
    {
        $maxKb = 8192;
        foreach (['upload_max_filesize', 'post_max_size'] as $setting) {
            $bytes = ini_parse_quantity(ini_get($setting));
            if ($bytes > 0) {
                $maxKb = min($maxKb, intdiv($bytes, 1024));
            }
        }

        return ['image', 'extensions:jpg,jpeg,png', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', "max:$maxKb"];
    }
}
