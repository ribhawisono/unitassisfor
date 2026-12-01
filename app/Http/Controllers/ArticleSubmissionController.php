<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;
use App\Models\ArticleSubmission;
use App\Support\ArticleHtml;

class ArticleSubmissionController extends Controller
{
    public function create()
    {
        return view('pages.kontak.tulis-artikel');
    }

    public function store(Request $request)
    {
        // Validasi input + Regex NPM SI Unindra (Angkatan 2023-2026)
        $data = $request->validate([
            'author_name' => 'required|string|max:255',
            'author_npm'  => ['required', 'regex:/^(2023|2024|2025|2026)3350\d{4}$/'],
            'title'       => 'required|string|max:255',
            'excerpt'     => 'nullable|string|max:500',
            'content'     => 'required|string|max:50000',
            'photo_primary'   => 'required|'.\App\Support\ContentImage::RULE,
            'photo_secondary' => 'nullable|'.\App\Support\ContentImage::RULE,
            'photo_extra'     => 'nullable|'.\App\Support\ContentImage::RULE,
        ], [
            'author_npm.regex' => 'NPM tidak valid! Pastikan kamu mahasiswa Sistem Informasi Unindra angkatan 2023-2026.',
            'photo_primary.required' => 'Foto utama wajib diunggah.',
        ] + \App\Support\ContentImage::messages(['photo_primary', 'photo_secondary', 'photo_extra']));

        $data['content'] = ArticleHtml::validated($data['content']);
        $data['status'] = 'pending';
        $uploads = [];

        try {
            // Until the submission exists, this request owns every uploaded file.
            foreach (['photo_primary', 'photo_secondary', 'photo_extra'] as $field) {
                if (! $request->hasFile($field)) {
                    continue;
                }

                $path = \App\Support\ContentImage::store($request->file($field), 'pending', 'local');
                if (! $path) {
                    throw ValidationException::withMessages([$field => 'Foto gagal disimpan. Coba lagi.']);
                }

                $uploads[] = $path;
                $data[$field] = $path;
            }

            if (! ArticleSubmission::create($data)->exists) {
                throw new \RuntimeException('Penyimpanan kiriman dibatalkan.');
            }
        } catch (Throwable $error) {
            if ($uploads) {
                Storage::disk('local')->delete($uploads);
            }
            throw $error;
        }

        return redirect()->back()->with('success', 'Artikel kamu berhasil dikirim dan menunggu peninjauan admin Unitas SI!');
    }
}