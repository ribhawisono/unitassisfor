# Arsitektur & Struktur Proyek Web Unitas SI

Dokumentasi teknis struktur direktori dan arsitektur sistem website resmi **Unitas Sistem Informasi (Unindra)**.

---

## Tech Stack & UI System — v3.1.0
- **Framework**: Laravel 12 dengan PHP 8.x.
- **Database**: MySQL untuk produksi, dengan validasi dan normalisasi nilai yang kompatibel dengan strict mode; SQLite digunakan pada pengujian otomatis.
- **Frontend**: Tailwind CSS v4, Alpine.js, serta Quill v2 dan Snow CSS yang dibundel lokal melalui Vite tanpa CDN eksternal.
- **Identitas visual**: Plus Jakarta Sans, Royal Blue `#334EAC`, dan baseline Minimalist White. Ikon menggunakan SVG tanpa emoji dekoratif.

---

## Struktur Direktori Utama

```text
Web Unitas/
├── app/
│   ├── Http/Controllers/     # Controller logika aplikasi
│   ├── Models/               # Eloquent Models (Period, Division, Member, User)
│   └── Providers/            # Service Providers
├── bootstrap/                # Konfigurasi bootstrap & cache aplikasi
├── config/                   # File konfigurasi sistem (database, app, auth, dll)
├── data/                     # Sumber JSON legacy untuk import idempoten dan fallback sebelum migrasi
├── database/                 # Migrations, seeders, factories, & SQLite database
├── public/                   # Public assets (favicon.ico, index.php, images/)
├── resources/
│   ├── css/                  # Styling aplikasi (Tailwind)
│   ├── js/                   # JavaScript & entrypoints (Alpine.js, Quill v2)
│   └── views/                # Blade views (components & pages)
├── routes/                   # Routing aplikasi (web.php & console.php)
└── storage/                  # Log framework, file session, dan storage app

```

## Riwayat Hybrid Data Design
Pada arsitektur awal, aplikasi menerapkan Hybrid Data Storage:

JSON Data (/data): Menyimpan konten informasi statis/semi-dinamis (Akademis, Blog, Event, Kurikulum, Kontak, Denah) agar ringan dan mudah disunting.

Database Relasional (/database): Menyimpan data struktural dinamis organisasi (Periode, Divisi, dan Anggota) melalui Eloquent ORM.

Pada v3.1.0, konten yang telah diimpor dan diaktifkan dikelola melalui database dan CMS admin. JSON legacy tetap tersedia sebagai sumber import idempoten dan fallback sesuai cakupan yang belum dimigrasikan. Import ulang tidak menimpa perubahan admin; arsip Blog/Event yang telah diimpor tidak digabung ulang dengan JSON.

## Database & Governance

- **Kepengurusan multi-periode**: `periods`, `divisions`, pivot `division_period`, dan `members` menyimpan kabinet, pembagian divisi, serta anggota setiap periode. Aktivasi periode berlangsung atomik dalam transaksi dengan penguncian baris; periode aktif sebelumnya menjadi demisioner tanpa menghapus arsip anggota. Banner divisi tersimpan per periode, dan penyalinan struktur divisi tidak menyalin foto periode sebelumnya.
- **Pengaturan website**: `site_settings` mengelola identitas, homepage, profil, kontak, serta ketersediaan fitur. Resolver memakai fallback per key dari database, JSON legacy, lalu default aman; nilai `false` dan daftar kosong tetap dihormati. Penyimpanan memakai pemeriksaan versi untuk mencegah perubahan admin saling menimpa.
- **Akademik**: `academic_terms`, `academic_classes`, `academic_schedules`, `academic_schedule_dates`, `academic_timelines`, `academic_group_links`, `academic_courses`, dan `academic_modules` mengelola periode kuliah, kelas, jadwal, tanggal pertemuan, kalender, grup, kurikulum, serta modul. Periode akademik terpisah dari periode kepengurusan; publikasi mengikuti waktu terbit.
- **Informasi dan kampus**: `informations`, `campuses`, `campus_facilities`, `attribute_phases`, dan `faqs` menjadi bagian CMS dinamis untuk informasi akademis, denah, atribut mahasiswa, dan FAQ.
- **Publikasi dan moderasi**: `articles` dan `events` menyimpan konten publik di database. Kurasi pengajuan artikel menggunakan transaksi dan pencegahan publikasi ganda. `aspirasis` menyimpan aspirasi mahasiswa beserta status peninjauan yang tersedia pada dashboard dan halaman moderasi admin.
- **Admin**: otorisasi admin diterapkan pada rute pengelolaan. Antarmuka pengelolaan memakai tabel, modal sesuai modul, dan pembungkus tabel responsif untuk layar kecil.

## Editor, Security & Analytics

- **Editor Mini-WordPress**: `<x-rich-editor>` menggunakan Quill v2 lokal dengan heading H2/H3, bold, italic, underline, strike, daftar, kutipan, tautan, serta penghapusan format. HTML disinkronkan ke textarea saat perubahan dan submit; form Artikel, Event, serta Informasi menggunakan layout `max-w-5xl` dengan canvas minimal 380px.
- **Keamanan HTML**: `ArticleHtml` membangun ulang HTML menggunakan DOM allowlist. Format teks yang aman dipertahankan; script, atribut event seperti `onerror`, dan URL `javascript:` dibuang. Tautan aman mendapat `target="_blank"` dan `rel="noopener noreferrer"`. Konten lama juga disanitasi pada jalur tampilan yang merender rich HTML, termasuk modal informasi.
- **Keamanan permintaan**: form menggunakan CSRF, validasi server, pembatasan pengiriman publik, serta validasi tipe dan ukuran unggahan. Penyimpanan media mengikuti storage dan routing standar Laravel.
- **Analytics**: `page_views` menyediakan analytics first-party yang mengutamakan privasi, dengan identitas pengunjung yang di-hash harian, filter bot, dan dashboard empat tingkat (4-tier). Dukungan trusted proxy dikonfigurasi melalui `TRUSTED_PROXY_IPS`; header lokasi hanya dipercaya dari proxy tepercaya dengan IP klien publik yang valid. Rentang 365 hari menggunakan jendela bergulir.
- **SEO**: metadata SEO dan OpenGraph dinamis memakai resolver URL media yang konsisten; `/sitemap.xml` disajikan dengan cache.
- **Serah terima**: ekspor JSON database penuh menggunakan streaming per tabel, urutan deterministik, dan pembacaan bertahap melalui `lazy(250)` dalam transaksi agar seluruh dataset tidak dimuat sekaligus ke memori.
- **UX mobile dan pencarian**: `<x-catalog-filters>` menyamakan urutan Kategori, Urutan, Pencarian, dan tombol Cari pada Blog/Event. Filter tersusun satu kolom di mobile dan empat kolom di desktop. Pencarian reaktif mempertahankan fallback GET, pagination, serta navigasi Back/Forward. Tautan drawer mobile dapat diketuk sepanjang baris; `<x-scroll-to-top />` tersedia melalui komponen/layout bersama.

## Guardrails

`resources/views/structure.blade.php` dan `resources/views/components/structure.blade.php` dikunci dari modifikasi struktural. Pertahankan dark glassmorphism, kartu foto full-bleed, banner mobile 16:9, dan transisi hover foto 1500ms. Perubahan komponen bersama harus menjaga tampilan halaman struktural tersebut.
