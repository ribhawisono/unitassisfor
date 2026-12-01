<?php

namespace App\Http\Controllers;

use App\Models\Aspirasi;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PDOException;

class AspirasiController extends Controller
{
    public function create(): Response
    {
        // The form contains a token bound to this browser's session.
        return response()->view('pages.kontak.aspirasi')
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): RedirectResponse
    {
        // Exclude identifiers from anonymous submissions even if the browser sends them.
        $validator = Validator::make($request->all(), [
            'anonymous' => ['required', 'boolean'],
            'name' => ['exclude_if:anonymous,1,true', 'required', 'string', 'max:255'],
            'npm' => ['exclude_if:anonymous,1,true', 'required', 'digits:12'],
            'message' => ['required', 'string', 'min:5', 'max:5000'],
        ], [
            'anonymous.boolean' => 'Pilihan anonim tidak valid.',
            'name.required' => 'Isi nama jika mengirim dengan identitas.',
            'npm.required' => 'Isi NPM jika mengirim dengan identitas.',
            'npm.digits' => 'NPM harus terdiri dari 12 digit.',
            'message.required' => 'Isi pesan aspirasi.',
            'message.min' => 'Pesan aspirasi harus berisi minimal 5 karakter.',
            'message.max' => 'Pesan aspirasi maksimal 5.000 karakter.',
        ]);

        // Both outcomes return to the form on the same host, including behind a proxy.
        $redirect = (new RedirectResponse(route('aspirasi.create', absolute: false), 303))
            ->setSession($request->session());

        $input = array_filter(
            $request->only(['anonymous', 'name', 'npm', 'message']),
            'is_scalar',
        );

        if ($request->boolean('anonymous')) {
            unset($input['name'], $input['npm']);
        }

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                throw new ValidationException($validator);
            }

            return $redirect->withErrors($validator)->withInput($input);
        }

        try {
            $aspirasi = Aspirasi::create($validator->validated());
        } catch (PDOException $exception) {
            // Log the driver error without Laravel's interpolated SQL and form values.
            $driverError = $exception instanceof QueryException
                ? $exception->getPrevious() ?? $exception
                : $exception;
            Log::error('Aspirasi database insert failed.', [
                'code' => $driverError->getCode(),
                'correlation_id' => (string) Str::uuid(),
            ]);

            return $redirect->withInput($input)->with('aspirasi_error', 'Aspirasi gagal disimpan. Coba kirim kembali.');
        }

        // Eloquent can cancel creation through a model event without throwing.
        if (! $aspirasi->exists) {
            Log::error('Aspirasi creation was cancelled before insertion.');

            return $redirect->withInput($input)->with('aspirasi_error', 'Aspirasi gagal disimpan. Coba kirim kembali.');
        }

        return $redirect->with('success', 'Aspirasi telah tersimpan dan akan ditinjau oleh pengurus Unitas SI.');
    }

    public function index(): Response
    {
        // The inbox must see committed submissions even if a read replica is behind.
        $aspirasis = Aspirasi::query()->useWritePdo()->latest('id')->paginate(25);

        return response()->view('admin.aspirasi.index', ['aspirasis' => $aspirasis])
            ->header('Cache-Control', 'private, no-store');
    }

    public function review(Aspirasi $aspirasi): RedirectResponse
    {
        $aspirasi->status = Aspirasi::REVIEWED;
        $aspirasi->saveOrFail();

        return redirect()->route('admin.aspirasi', status: 303)->with('success', 'Aspirasi ditandai sudah ditinjau.');
    }

    public function destroy(Aspirasi $aspirasi): RedirectResponse
    {
        $aspirasi->deleteOrFail();

        return redirect()->route('admin.aspirasi', status: 303)->with('success', 'Aspirasi telah dihapus.');
    }
}
