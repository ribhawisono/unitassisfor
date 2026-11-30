<?php

namespace App\Support;

class ContentImage
{
    public const RULE = 'image|mimes:jpeg,jpg,png,webp|max:8192';

    public static function store(\Illuminate\Http\UploadedFile $file, string $directory, string $disk): string|false
    {
        $optimized = app(ImageOptimizer::class)->optimize($file);
        try {
            return $optimized->store($directory, $disk);
        } finally {
            if ($optimized !== $file) @unlink($optimized->getPathname());
        }
    }

    public static function withOptimized(\Illuminate\Http\Request $request, array $fields, callable $save): mixed
    {
        $files = $request->allFiles();
        $temporary = $uploads = [];
        try {
            foreach ($fields as $field) {
                if (! $request->hasFile($field)) continue;
                $file = $request->file($field);
                $files[$field] = $uploads[$field] = app(ImageOptimizer::class)->optimize($file);
                if ($files[$field] !== $file) $temporary[] = $files[$field]->getPathname();
            }
            // A fresh Request avoids inheriting Laravel's already-converted upload cache after validation.
            $optimizedRequest = \Illuminate\Http\Request::createFrom($request, new \Illuminate\Http\Request);
            $optimizedRequest->files->replace($files);
            return $save($optimizedRequest, $uploads);
        } finally {
            foreach ($temporary as $path) if (is_file($path)) @unlink($path);
        }
    }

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
