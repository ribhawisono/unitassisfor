<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ContentAdminController extends Controller
{
    public static function definitions(): array
    {
        return [
            'courses' => ['academic_courses', 'Kurikulum / Mata Kuliah', ['semester' => 'Semester', 'code' => 'Kode', 'name' => 'Mata Kuliah', 'teori_sks' => 'SKS Teori', 'praktikum_sks' => 'SKS Praktikum', 'praktek_sks' => 'SKS Praktek', 'sort_order' => 'Urutan', 'is_published' => 'Publikasikan']],
            'campuses' => ['campuses', 'Denah Kampus', ['slug' => 'Slug', 'name' => 'Nama Kampus', 'code' => 'Kode', 'address' => 'Alamat', 'image' => 'URL / Path Gambar', 'maps_iframe' => 'URL Google Maps Embed', 'sort_order' => 'Urutan', 'is_published' => 'Publikasikan']],
            'facilities' => ['campus_facilities', 'Fasilitas Kampus', ['campus_id' => 'Kampus', 'name' => 'Fasilitas', 'sort_order' => 'Urutan']],
            'attributes' => ['attribute_guides', 'Atribut Mahasiswa', ['title' => 'Judul', 'description' => 'Deskripsi', 'periode' => 'Periode', 'lokasi' => 'Lokasi', 'jam_operasional' => 'Jam Operasional', 'is_published' => 'Publikasikan']],
            'steps' => ['attribute_steps', 'Tahapan Pengambilan', ['guide_id' => 'Panduan Atribut', 'title' => 'Judul', 'description' => 'Penjelasan', 'sort_order' => 'Urutan']],
            'attribute-faqs' => ['attribute_faqs', 'FAQ Atribut', ['guide_id' => 'Panduan Atribut', 'question' => 'Pertanyaan', 'answer' => 'Jawaban', 'sort_order' => 'Urutan']],
        ];
    }

    private function definition(string $kind): array
    {
        abort_unless(isset(self::definitions()[$kind]), 404);

        return self::definitions()[$kind];
    }

    public function index(Request $request, string $kind)
    {
        [$table,$title,$fields] = $this->definition($kind);
        $rows = DB::table($table)->when($kind === 'courses' && $request->filled('semester'), fn ($q) => $q->where('semester', $request->integer('semester')))->orderByDesc('id')->paginate(20)->withQueryString();
        $choices = ['campus_id' => DB::table('campuses')->pluck('name', 'id')->all(), 'guide_id' => DB::table('attribute_guides')->pluck('title', 'id')->all()];
        $edit = $request->integer('edit') ? DB::table($table)->find($request->integer('edit')) : null;

        return view('admin.content.index', compact('kind', 'title', 'fields', 'rows', 'choices', 'edit'));
    }

    public function save(Request $request, string $kind, ?int $id = null)
    {
        [$table,,$fields] = $this->definition($kind);
        if ($id) {
            abort_unless(DB::table($table)->where('id', $id)->exists(), 404);
        }
        $rules = [];
        foreach ($fields as $field => $label) {
            $rules[$field] = match ($field) {
                'semester' => 'required|integer|between:1,8', 'teori_sks','praktikum_sks','praktek_sks' => 'required|integer|between:0,30', 'sort_order' => 'required|integer|between:0,9999', 'is_published' => 'required|boolean',
                'campus_id' => 'required|exists:campuses,id','guide_id' => 'required|exists:attribute_guides,id',
                'maps_iframe' => 'nullable|url:https|max:2048', 'image' => 'nullable|string|max:2048',
                'slug' => ['required', 'alpha_dash', 'max:150', Rule::unique($table, 'slug')->ignore($id)],
                'description','answer','address' => 'required|string|max:10000',
                default => 'required|string|max:255'
            };
        }
        if ($kind === 'courses') {
            $rules['code'] = ['required', 'string', 'max:255', Rule::unique($table, 'code')->where('semester', $request->integer('semester'))->ignore($id)];
        }
        $data = $request->validate($rules);
        if (! empty($data['maps_iframe'])) {
            validator($data, ['maps_iframe' => [function ($attribute, $value, $fail) {
                if (! in_array(parse_url($value, PHP_URL_HOST), ['maps.google.com', 'www.google.com', 'google.com'], true)) {
                    $fail('Gunakan URL Google Maps resmi.');
                }
            }]])->validate();
        }
        if (! empty($data['image']) && ! preg_match('~^(https://|/?(?:images|storage)/)~', $data['image'])) {
            return back()->withErrors(['image' => 'Gunakan URL HTTPS atau path images/storage.'])->withInput();
        }
        if ($kind === 'courses') {
            $data['total_sks'] = $data['teori_sks'] + $data['praktikum_sks'] + $data['praktek_sks'];
        }
        $data['updated_at'] = now();
        if ($id) {
            DB::table($table)->where('id', $id)->update($data);
        } else {
            DB::table($table)->insert($data + ['created_at' => now()]);
        }

        return redirect()->route('admin.content.index', $kind)->with('success', 'Data tersimpan.');
    }

    public function delete(string $kind, int $id)
    {
        [$table] = $this->definition($kind);
        DB::table($table)->where('id',$id)->delete();

        return back()->with('success','Data dihapus.');
    }
}
