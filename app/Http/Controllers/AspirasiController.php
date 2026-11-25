<?php

namespace App\Http\Controllers;

use App\Models\Aspirasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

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
        $data = $request->validate([
            'anonymous' => ['required', 'boolean'],
            'name' => ['exclude_if:anonymous,1,true', 'required', 'string', 'max:255'],
            'npm' => ['exclude_if:anonymous,1,true', 'required', 'digits:12'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        Aspirasi::create($data);

        $request->session()->flash('success', 'Aspirasi telah tersimpan dan akan ditinjau oleh pengurus Unitas SI.');

        // Keep the redirect on the same origin so the browser carries its session cookie.
        return new RedirectResponse(route('aspirasi.create', absolute: false), 303);
    }

    public function index()
    {
        return view('admin.aspirasi.index', ['aspirasis' => Aspirasi::latest('id')->paginate(25)]);
    }
}
