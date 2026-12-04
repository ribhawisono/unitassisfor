<?php

namespace App\Http\Controllers;

use App\Models\Division;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DivisionMandateController extends Controller
{
    public function update(Request $request, Division $division): RedirectResponse
    {
        abort_unless(in_array($division->slug, Division::MANDATE_SLUGS, true), 404);
        $bag = 'mandate'.$division->id;
        $data = $request->validateWithBag($bag, [
            'full_name' => 'required|string|max:255',
            'tupoksi' => 'required|string|max:10000',
        ], [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute maksimal :max karakter.',
        ], ['full_name' => 'Nama lengkap divisi', 'tupoksi' => 'Tupoksi']);
        $lines = Division::dutyLines($data['tupoksi']);
        if (! $lines) {
            throw ValidationException::withMessages(['tupoksi' => 'Masukkan minimal satu tugas.'])->errorBag($bag);
        }
        $changed = DB::transaction(function () use ($division, $data, $lines) {
            $current = Division::lockForUpdate()->findOrFail($division->id);
            $current->fill(['full_name' => trim($data['full_name']), 'tupoksi' => implode("\n", $lines)]);

            return $current->isDirty() && $current->save();
        });

        return back()->with('success', $changed ? 'Identitas dan tupoksi divisi tersimpan.' : 'Tidak ada perubahan.');
    }
}
