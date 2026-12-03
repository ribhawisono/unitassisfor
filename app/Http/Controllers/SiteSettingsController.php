<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use App\Services\ContentSnapshot;
use App\Services\SiteSettings;
use App\Support\ArticleHtml;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class SiteSettingsController extends Controller
{
    public function index(SiteSettings $settings, ContentSnapshot $snapshot)
    {
        $groups = ['Identitas' => ['brand', 'navigation', 'footer'], 'Homepage' => ['hero', 'about', 'unitas_about', 'quick_access', 'features', 'gallery'], 'Profil' => ['profile_unitas', 'profile_prodi'], 'Kontak' => ['contact'], 'Ketersediaan Fitur' => ['feature_voting', 'feature_oprec', 'feature_shop']];

        return view('admin.settings.index', ['values' => $settings->all(), 'versions' => SiteSetting::pluck('version', 'key'), 'groups' => $groups, 'defaults' => $settings->defaults(), 'snapshot' => $snapshot->summary()]);
    }

    public function restoreSnapshot(ContentSnapshot $snapshot)
    {
        try {
            $synced = $snapshot->restore();
        } catch (Throwable $error) {
            report($error);

            return redirect()->route('admin.settings')->withErrors([
                'snapshot' => 'Pemulihan snapshot konten gagal. Periksa berkas snapshot dan izin tulis media sebelum mencoba lagi.',
            ], 'snapshot');
        }

        return redirect()->route('admin.settings')
            ->with('success', "Snapshot konten dipulihkan. {$synced['records']} data dan {$synced['media']} berkas media tersinkron.");
    }

    public function update(Request $request, SiteSettings $settings)
    {
        $input = $request->validate(['key' => 'required|string', 'version' => 'required|integer|min:0', 'value' => 'sometimes|array', 'empty_paths' => 'sometimes|array', 'empty_paths.*' => 'nullable|string|max:200']);
        $key = $input['key'];
        abort_unless(array_key_exists($key, $settings->defaults()), 404);
        $value = $input['value'] ?? [];
        foreach ($input['empty_paths'] ?? [] as $path) {
            if ($path === null || $path === '') {
                $value = [];
            } else {
                data_set($value, $path, []);
            }
        }
        if ($request->boolean('empty_list') && array_is_list($settings->defaults()[$key])) {
            $value = [];
        }
        if (str_starts_with($key, 'feature_')) {
            $value = validator($value, ['coming_soon' => 'required|boolean', 'title' => 'required|string|max:150', 'description' => 'required|string|max:2000', 'status' => 'required|string|max:150', 'cta' => 'required|string|max:100', 'destination' => 'nullable|string|max:2000'])->validate();
            $value['coming_soon'] = (bool) $value['coming_soon'];
            if (! $value['coming_soon'] && ! SiteSettings::validDestination($value['destination'] ?? '')) {
                throw ValidationException::withMessages(['value.destination' => 'Saat fitur dibuka, isi URL HTTPS resmi atau rute internal yang diizinkan.']);
            }
        } elseif ($key === 'navigation') {
            $this->validateNavigation($value);
        } else {
            $this->validateShape($value, $settings->defaults()[$key]);
        }
        if ($key === 'contact') {
            validator($value, ['email' => 'required|email|max:254', 'whatsapp' => ['nullable', 'regex:/^[0-9]{8,16}$/']])->validate();
        }
        $walk = function (&$items) use (&$walk, $key) {
            foreach ($items as $name => &$item) {
                if (is_array($item)) {
                    $walk($item);

                    continue;
                }
                if (! is_scalar($item) && $item !== null) {
                    throw ValidationException::withMessages(['value' => 'Nilai pengaturan tidak valid.']);
                }
                $item = $item ?? '';
                if (is_string($item) && strlen($item) > 20000) {
                    throw ValidationException::withMessages(['value' => 'Teks terlalu panjang (maksimum 20.000 karakter per kolom).']);
                }
                if (str_starts_with($key, 'profile_')) {
                    $item = ArticleHtml::sanitize((string) $item);
                }
                if (in_array($name, ['url', 'cta_url', 'link', 'instagram', 'youtube', 'tiktok', 'destination'], true) && $item !== '' && ! SiteSettings::validDestination((string) $item)) {
                    // Existing navigation also uses section anchors and other public routes.
                    if (! preg_match('~^/(?:about/(?:struktural|unitas|prodi)|informasi/(?:akademis|atribut|denah-kampus)|kontak(?:/(?:aspirasi|tulis-artikel))?|events|blog|voting|oprec|shop)(?:#[a-z-]+)?$~D', (string) $item)) {
                        throw ValidationException::withMessages(['value' => 'Tautan harus memakai HTTPS atau rute publik yang diizinkan.']);
                    }
                }
                if (in_array($name, ['src', 'logo', 'profile_logo', 'prodi_logo', 'bg_image', 'image'], true) && ! preg_match('~^(?:images/[a-zA-Z0-9_./ -]+|https://[^\s]+)$~D', (string) $item)) {
                    throw ValidationException::withMessages(['value' => 'Gambar harus memakai jalur images/ atau URL HTTPS.']);
                }
            }
        };
        $walk($value);
        $required = match ($key) {
            'brand' => ['name','short_name','logo','profile_logo','prodi_logo','founding_year'],
            'hero' => ['title','tagline','badge','cta_primary.text','cta_primary.url','cta_secondary.text','cta_secondary.url'],
            'about', 'unitas_about' => ['title','description','cta_text','cta_url'],
            'quick_access' => ['*.title','*.url'],
            'features' => ['*.id','*.title','*.link'],
            'gallery' => ['*.title','*.image','*.url'],
            'footer' => ['description','links.*.name','links.*.url'],
            'profile_unitas','profile_prodi' => ['judul'],
            default => [],
        };
        validator($value, array_fill_keys($required,'required|string|max:20000'))->validate();

        if ($key === 'hero') {
            validator($value, ['slides.*.duration' => 'required|integer|between:2000,20000', 'slides.*.focus' => ['required', 'regex:/^(center|left|right|top|bottom|[0-9]{1,3}%)( (center|left|right|top|bottom|[0-9]{1,3}%))?$/']])->validate();
        }
        DB::transaction(function () use ($key, $value, $input, $request) {
            $previous = SiteSetting::whereKey($key)->first()?->value;
            // The compare-and-swap condition prevents two editors from silently overwriting each other.
            if ($input['version'] == 0) {
                $saved = DB::table('site_settings')->insertOrIgnore(['key' => $key, 'value' => json_encode($value, JSON_THROW_ON_ERROR), 'version' => 1, 'updated_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            } else {
                $saved = SiteSetting::where('key', $key)->where('version', $input['version'])->update(['value' => json_encode($value, JSON_THROW_ON_ERROR), 'version' => $input['version'] + 1, 'updated_by' => $request->user()->id, 'updated_at' => now()]);
            }
            if (! $saved) {
                throw ValidationException::withMessages(['version' => 'Pengaturan telah diubah admin lain. Buka ulang halaman dan bandingkan perubahan sebelum menyimpan.']);
            }
            \App\Models\AdminActivityLog::record($input['version'] == 0 ? 'created' : 'updated', 'Sistem', $key,
                SiteSetting::class, null, ['value' => ['old' => $previous, 'new' => $value]]);
        });

        return back()->with('success', 'Pengaturan website tersimpan.');
    }

    private function validateNavigation(array $items, int $depth = 0): void
    {
        if ($depth > 2 || ! array_is_list($items) || count($items) > 30) {
            throw ValidationException::withMessages(['value' => 'Navigasi tidak valid.']);
        }
        foreach ($items as $item) {
            if (!is_array($item)) throw ValidationException::withMessages(['value'=>'Baris navigasi tidak valid.']);
            validator($item, ['name' => 'required|string|max:100', 'url' => 'required|string|max:2000', 'dropdown' => 'sometimes|array'])->validate();
            if (array_diff(array_keys($item), ['name', 'url', 'dropdown'])) {
                throw ValidationException::withMessages(['value' => 'Kolom navigasi tidak dikenal.']);
            }
            if (isset($item['dropdown'])) {
                $this->validateNavigation($item['dropdown'], $depth + 1);
            }
        }
    }

    private function validateShape(array $value, array $template): void
    {
        if (array_is_list($template)) {
            if (! array_is_list($value) || count($value) > 100) {
                throw ValidationException::withMessages(['value' => 'Daftar tidak valid (maksimum 100 baris).']);
            }
            foreach ($value as $index => $row) {
                if (isset($template[0]) && is_array($template[0])) {
                    if (! is_array($row)) {
                        throw ValidationException::withMessages(['value' => 'Baris harus berupa kumpulan kolom.']);
                    }
                    $this->validateShape($row, $template[$index] ?? $template[0]);
                }
            }

            return;
        }
        foreach ($template as $field => $example) {
            if (! array_key_exists($field, $value)) {
                throw ValidationException::withMessages(['value' => 'Kolom '.$field.' wajib ada.']);
            }
            if (is_array($example)) {
                if (! is_array($value[$field])) {
                    throw ValidationException::withMessages(['value' => 'Struktur '.$field.' tidak valid.']);
                }
                $this->validateShape($value[$field], $example);
            } elseif (! is_scalar($value[$field]) && $value[$field] !== null) {
                throw ValidationException::withMessages(['value' => 'Kolom '.$field.' harus berupa teks.']);
            }
        }
        foreach (array_diff(array_keys($value), array_keys($template)) as $extra) {
            throw ValidationException::withMessages(['value' => 'Kolom tidak dikenal: '.$extra]);
        }
    }
}
