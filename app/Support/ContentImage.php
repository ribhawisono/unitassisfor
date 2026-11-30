<?php

namespace App\Support;

class ContentImage
{
    public const RULE = 'image|mimes:jpeg,jpg,png,webp|max:8192';

    public static function messages(array $fields): array
    {
        $messages = [];
        foreach ($fields as $field) {
            $messages[$field.'.max'] = 'Ukuran foto maksimal 8 MB per berkas.';
            $messages[$field.'.uploaded'] = 'Foto gagal diunggah. Pastikan ukuran maksimal 8 MB dan coba lagi.';
            $messages[$field.'.image'] = 'Berkas harus berupa gambar JPEG, JPG, PNG, atau WebP.';
            $messages[$field.'.mimes'] = $messages[$field.'.image'];
        }
        return $messages;
    }
}
