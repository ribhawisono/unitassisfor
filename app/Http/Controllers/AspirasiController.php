<?php

namespace App\Http\Controllers;

use App\Models\Aspirasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AspirasiController extends Controller
{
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

        return redirect()->route('aspirasi.create')
            ->with('success', 'Aspirasi telah tersimpan dan akan ditinjau oleh pengurus Unitas SI.');
    }

    public function index()
    {
        return view('admin.aspirasi.index', ['aspirasis' => Aspirasi::latest('id')->paginate(25)]);
    }
}
