<?php

namespace App\Http\Controllers;

use App\Support\PublicMediaPath;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

class PublicMediaController extends Controller
{
    public function __invoke(string $path)
    {
        $file = PublicMediaPath::within(Storage::disk('public')->path(''), $path);
        abort_unless($file && is_file($file) && is_readable($file), 404);

        $type = mime_content_type($file);
        $inline = in_array($type, ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif', 'image/heic', 'image/heif', 'image/x-icon'], true);

        $response = response()->file($file, [
            'Content-Type' => $inline ? $type : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => 'sandbox',
        ]);

        if (! $inline) {
            $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, basename($file), 'media');
        }

        return $response;
    }
}
