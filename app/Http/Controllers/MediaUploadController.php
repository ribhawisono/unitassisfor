<?php

namespace App\Http\Controllers;

use App\Support\ContentImage;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MediaUploadController extends Controller
{
    public function store(Request $request)
    {
        $request->validate(['image' => 'required|'.ContentImage::RULE], ContentImage::messages(['image']));
        // Public disk keeps the usual Laravel storage link; never persist a client-supplied filename.
        $path = ContentImage::store($request->file('image'), 'content-media', 'public');
        if (! $path) {
            throw ValidationException::withMessages(['image' => 'Foto gagal disimpan. Coba unggah kembali.']);
        }
        return response()->json(['url' => '/storage/'.$path], 201);
    }
}
