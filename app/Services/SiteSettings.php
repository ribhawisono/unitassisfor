<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use PDOException;

class SiteSettings
{
    public static function legacy(string $file): array
    {
        $path = base_path('data/'.$file.'.json');
        if (! is_file($path)) {
            return [];
        }

        return json_decode(file_get_contents($path), true) ?: [];
    }

    public function defaults(): array
    {
        $unitas = self::legacy('unitas');
        $keys = ['brand', 'hero', 'about', 'unitas_about', 'navigation', 'quick_access', 'features', 'gallery', 'faq'];
        $safe=['brand'=>['name'=>'Unitas Sistem Informasi','short_name'=>'Unitas SI','logo'=>'images/logo-unitas-si.png','alt'=>'Unitas SI'],'hero'=>['badge'=>'Selamat datang di Unitas SI','title'=>'Unitas Sistem Informasi','tagline'=>'Informasi akademik dan kegiatan mahasiswa Sistem Informasi.','slides'=>[],'cta_primary'=>['text'=>'Tentang Unitas','url'=>'/about/unitas'],'cta_secondary'=>['text'=>'Lihat kegiatan','url'=>'/events']],'about'=>['label'=>'PROGRAM STUDI','title'=>'Program Studi Sistem Informasi','description'=>'Informasi Program Studi Sistem Informasi.','cta_text'=>'Selengkapnya','cta_url'=>'/about/prodi'],'unitas_about'=>['label'=>'UNITAS SI','title'=>'Unitas Sistem Informasi','description'=>'Wadah kegiatan mahasiswa Sistem Informasi.','cta_text'=>'Selengkapnya','cta_url'=>'/about/unitas'],'navigation'=>[],'quick_access'=>[],'features'=>[],'gallery'=>[],'faq'=>[]];
        $defaults=[]; foreach($keys as $key) $defaults[$key]=$this->mergeFallback($unitas[$key] ?? null,$safe[$key]);
        $defaults += ['brand' => ['name' => 'Unitas Sistem Informasi', 'short_name' => 'Unitas SI', 'logo' => 'images/logo-unitas-si.png', 'alt' => 'Unitas SI'], 'hero' => [], 'about' => [], 'unitas_about' => [], 'navigation' => [], 'quick_access' => [], 'features' => [], 'gallery' => []];
        $defaults['brand'] += ['founding_year' => '2024', 'profile_logo' => 'images/logo-unitas-si.png', 'prodi_logo' => 'images/logo-prodi-si.png','program_count'=>'1','member_count'=>''];
        $defaults['faq']=$this->mergeFallback($unitas['faq'] ?? null,[['question'=>'Bagaimana cara menghubungi pengurus?','answer'=>'Gunakan halaman kontak untuk menghubungi pengurus.']]);
        $defaults['footer'] = ['description' => 'Wadah pengembangan akademik, teknologi, dan kolaborasi mahasiswa Sistem Informasi Universitas Indraprasta PGRI.', 'links' => [['name' => 'Program Studi Sarjana Sistem Informasi Unindra', 'url' => 'https://unindra.ac.id'], ['name' => 'Beranda | Biro Administrasi Akademik (BAK) (unindra.ac.id)', 'url' => 'https://bak.unindra.ac.id']]];
        $quick = collect($defaults['quick_access'])->keyBy('url');
        $academic = $quick->pull('/informasi/akademis');
        if ($academic) {
            $academic['title'] = 'Informasi Akademis';
        }
        $defaults['quick_access'] = collect([$quick->pull('/informasi/akademis#jadwal'), $academic, ['title' => 'Agenda Unitas', 'description' => 'Jadwal dan dokumentasi kegiatan mahasiswa.', 'url' => '/events', 'icon' => 'calendar']])->filter()->concat($quick->values())->values()->all();
        $defaults['contact'] = self::legacy('kontak') + ['email' => 'unitassi@unindra.ac.id', 'whatsapp' => '', 'instagram' => '', 'sekretariat' => 'Hubungi pengurus untuk alamat sekretariat.', 'jam_layanan' => '', 'tiktok' => 'https://www.tiktok.com/', 'youtube' => 'https://www.youtube.com/'];
        $defaults += self::legacy('profile-defaults');
        foreach (['voting' => ['E-Voting Pilkoor', 'Jadwal pemilihan Koordinator Unitas SI dan ketentuan pemilih akan diumumkan di halaman ini.', 'Pemungutan suara belum dibuka'], 'oprec' => ['Open Recruitment', 'Kenali divisi dan kegiatan Unitas SI sambil menunggu pengumuman jadwal dan persyaratan pendaftaran.', 'Pendaftaran belum dibuka'], 'shop' => ['Sisformerch', 'Informasi produk dan cara pemesanan merchandise Unitas SI akan tersedia di halaman ini.', 'Katalog sedang disiapkan']] as $key => $copy) {
            $defaults['feature_'.$key] = ['coming_soon' => true, 'title' => $copy[0], 'description' => $copy[1], 'status' => $copy[2], 'destination' => '', 'cta' => 'Buka layanan resmi'];
        }

        return $defaults;
    }

    public function all(): array
    {
        if (! app()->runningInConsole() && request()->attributes->has('cms.settings')) {
            return request()->attributes->get('cms.settings');
        }
        $values = $this->defaults();
        // No cross-request cache: a saved edit is visible immediately, including on shared hosting.
        try {
            $saved = Schema::hasTable('site_settings') ? SiteSetting::all() : [];
        } catch (PDOException $error) {
            Log::warning('Pengaturan situs tidak dapat dibaca. Menggunakan nilai bawaan.', [
                'code' => $error->getCode(),
            ]);
            $saved = [];
        }
        foreach ($saved as $row) {
            if (array_key_exists($row->key, $values)) {
                $values[$row->key] = $this->overlaySaved($row->value, $values[$row->key]);
            }
        }
        if (! app()->runningInConsole()) {
            request()->attributes->set('cms.settings', $values);
        }

        return $values;
    }

    private function overlaySaved(mixed $saved, mixed $fallback): mixed
    {
        // Scalar values and whole lists are deliberate replacements, including false and [].
        if (! is_array($saved) || ! is_array($fallback)
            || array_is_list($saved) || array_is_list($fallback)) {
            return $saved;
        }
        foreach ($fallback as $key => $value) {
            $saved[$key] = array_key_exists($key, $saved)
                ? $this->overlaySaved($saved[$key], $value)
                : $value;
        }
        return $saved;
    }

    private function mergeFallback(mixed $legacy, array $safe): array
    {
        if (!is_array($legacy)) return $safe;
        if (array_is_list($safe)) return $legacy;
        foreach ($safe as $key=>$value) $safe[$key]=array_key_exists($key,$legacy) ? (is_array($value) ? $this->mergeFallback($legacy[$key],$value) : $legacy[$key]) : $value;
        return $safe;
    }

    private function fallback(string $key): mixed
    {
        $legacy=$this->defaults();
        return array_key_exists($key,$legacy) ? $legacy[$key] : null;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $values = $this->all();

        return array_key_exists($key, $values) ? $values[$key] : $default;
    }

    public function unitas(): array
    {
        $values=$this->all();
        $values['faq']=app(AcademicResolver::class)->faqs('home');
        return $values;
    }

    public static function validDestination(string $url): bool
    {
        if (in_array($url, ['/', '/kontak', '/kontak/aspirasi', '/kontak/tulis-artikel', '/about/unitas', '/about/prodi', '/informasi/akademis', '/events', '/blog'], true)) {
            return true;
        }

        return filter_var($url, FILTER_VALIDATE_URL) && parse_url($url, PHP_URL_SCHEME) === 'https'
            && ! parse_url($url, PHP_URL_USER) && ! parse_url($url, PHP_URL_PASS);
    }
}
