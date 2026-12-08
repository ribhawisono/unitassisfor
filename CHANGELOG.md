# 📜 Changelog Web Unitas SI

Semua catatan perubahan, rilis fitur, dan pembaruan sistem dicatat dalam dokumen ini.

---

## [3.9.9] - 2026-12-08

- Menyederhanakan kepala struk akademis dan menonjolkan jam serta ruang di bawah nama mata kuliah.
- Merapikan lokasi ujian pada jadwal, salinan informasi, dan PNG agar hanya menampilkan metode serta kode ruang yang relevan.
- Menambahkan filter status, pengarsipan, dan penerbitan kembali pada artikel serta event dengan tanggal terbit asli.

## [3.9.8] - 2026-12-08

- Menambahkan pratinjau struk akademis dengan lima tema warna dan unduhan PNG untuk jadwal kelas, ujian, kalender, kurikulum, serta materi. Gambar memuat seluruh data pilihan meski pencarian atau filter hari aktif.

## [3.9.7] - 2026-12-08

- Menerapkan tema biru malam pada panel admin, termasuk formulir, navigasi, tabel, dan grafik kunjungan.
- Menyatukan tombol salin publik dan admin dengan cadangan untuk HTTP serta konfirmasi setelah penyalinan berhasil.
- Menambahkan dukungan agenda berbasis bulan dan rentang bulan pada impor JSON dan tampilan Kalender Akademik.

## [3.9.6] - 2026-12-08

- Menghapus tombol Cek Jadwal Kelas dari hero beranda dan mempertahankan dua tautan utama.
- Menghitung divisi periode aktif tanpa memasukkan Koordinator dan BPH.
- Menambahkan tab Kalender Akademik dengan filter, pencarian, dan tautan berbagi, serta impor JSON per tahun dengan validasi dan histori aktivitas.
- Menyeragamkan hierarki halaman admin, kartu KPI, kontrol formulir, tabel, dialog, dan tombol dengan desain publik Web Unitas.

## [3.9.5] - 2026-12-07

### Changed
- **Penyeragaman Global Tombol Pagination (`Sebelumnya` & `Berikutnya`) di Seluruh Web** — Menetapkan template pil editorial Web Unitas melalui `AppServiceProvider` dan `vendor/pagination/` untuk Kurikulum & Materi, Blog, Event, serta seluruh daftar berhalaman lainnya.
- **Peningkatan Kontras & Ketegasan Visual Pagination** — Mempertegas tipografi dengan `font-semibold`, menandai halaman aktif dengan pil biru solid `#334EAC`, memperkuat border tombol, serta menambahkan latar biru solid dan pergeseran panah saat hover.

## [3.9.4] - 2026-12-07

### Changed
- **Paritas Animasi Hover Kartu Kurikulum (`modules-results.blade.php`)** — Menambahkan garis aksen biru di bagian atas kartu `SEMESTER 1–8` yang memanjang dari kiri ke kanan saat hover, sama seperti pada kartu `Jadwal Kuliah`.
- **Peningkatan Desain & Micro-Interaction Tombol Pagination** — Memperbarui tombol `Sebelumnya` dan `Berikutnya` menjadi tombol bergaya editorial Web Unitas dengan transisi warna border, elevasi halus dan pergeseran ikon panah saat hover, serta tampilan status nonaktif yang rapi.

## [3.9.3] - 2026-12-07

### Removed
- **Hero Search Bar Redundan di Pusat Informasi Akademis:** Menghapus kolom pencarian global di atas navigasi tab (`akademis.blade.php`) beserta indeks pencariannya agar tata letak lebih ringkas dan pencarian terfokus pada filter lokal di masing-masing tab.

### Fixed
- **Paritas Hover Kartu & Kontras Baris Kurikulum (`modules-results.blade.php`):** Menyamakan interaksi hover kartu semester (`SEMESTER 1–8`) dengan kartu `Jadwal Kuliah` (`hover:-translate-y-1`, `hover:shadow-xl`, `hover:border-[#334EAC]`), mempertahankan `border-slate-200` bersih saat diam, serta menjaga transisi baris mata kuliah (`hover:bg-slate-50/90`) agar keterbacaan teks tetap tajam.

## [3.9.2] - 2026-12-07

### Changed
- **Penyeragaman Input Pencarian & Filter Publik:** Menyamakan tinggi kontrol (`44px`), sudut membulat (`rounded-xl`), border slate, *focus ring*, dan teks *placeholder* di seluruh halaman katalog dan informasi publik (`Blog`, `Event`, `Kurikulum & Materi`, `Jadwal Kuliah`, `Jadwal Praktikum Lab`, `Jadwal Ujian`, `Biaya & Ujian`, dan `Ensiklopedi Sisfor`).
- **Paritas Tombol & Micro-Interaction `Salin Link`:** Menyeragamkan desain pil (`rounded-full`), komponen ikon (`clipboard-icon`), transisi hover/focus, status konfirmasi tersalin, serta *fallback* clipboard HTTP/HTTPS pada `Jadwal Kuliah`, `Jadwal Praktikum Lab`, `Jadwal Ujian`, dan modal berbagi informasi akademik.

### Fixed
- **Hover Logo & Mobile Card `/about/unitas`:** Menghilangkan kotak latar biru di luar lingkaran logo saat melakukan hover pada kartu *Makna & Filosofi Logo Unitas SI* (menyisakan animasi pembesaran `105%` pada *wrapper* transparan) serta memperbaiki pemotongan teks `2025/2026` di kartu `PERIODE AKTIF` pada layar mobile (`360px–414px`).
- **Deteksi IP & Lokasi Pengunjung Proxy InfinityFree:** Mengaktifkan `trustProxies(at: '*')` di `bootstrap/app.php` dan memperbarui middleware `TrackPublicPageView` agar IP asli pengunjung terbaca dari header `X-Forwarded-For`, memisahkan trafik lokal (`Lokal / Jaringan Kampus`) dari pengunjung publik (via GeoIP `ipwho.is` ber-cache dengan *fallback* `Indonesia / Publik`).

## [3.9.1] - 2026-12-06

### Added
- **Sinkronisasi Parameter URL pada `Salin Link Jadwal` (`UX-01`):** Menyimpan filter `semester` dan kata kunci pencarian mata kuliah ke parameter URL sehingga tautan yang dibagikan langsung memuat tampilan filter yang sama di perangkat penerima, serta otomatis mereset semester yang tidak tersedia saat berpindah jenis ujian atau kelas.
- **Cakupan Jadwal Ujian pada Backup Penuh (`DATA-01`):** Menambahkan tabel `exam_schedules` beserta seluruh field opsionalnya ke dalam aliran ekspor JSON backup serah terima penuh (`HandoverController`), sembari menjaga ekspor per periode kepengurusan tetap terfokus pada data struktur organisasi.

### Changed
- **Ringkasan Lokasi Gedung Dinamis (`UX-02`):** Menghitung daftar gedung pada banner periode jadwal ujian berdasarkan mata kuliah yang sedang tampil (`visibleRows`) dan menyembunyikannya otomatis saat hasil filter kosong atau seluruhnya bersifat `Daring`.
- **Kejelasan Label Timpa Jadwal Admin (`UX-03`):** Memperjelas label checkbox pada modal impor jadwal ujian menjadi *"Timpa jadwal lama hanya untuk kelas yang tercantum dalam impor ini"*.
- **Penguatan Cakupan Uji Arsip (`QA-01`):** Memperbarui `DivisionMandateTest` untuk menguji halaman periode arsip (`?periode=2024-2025`) secara langsung dan memastikan data anggota/divisi arsip termuat sebelum memverifikasi ketiadaan tupoksi periode aktif.

### Fixed
- **Lokalisasi Bahasa Indonesia & Pagination (`config/app.php`, `lang/id/`):** Menetapkan bahasa Indonesia (`id`) sebagai *default locale* dan melengkapi terjemahan ringkasan hasil serta label navigasi halaman (`pagination.php` & `lang/id.json`) sehingga kunci mentah seperti `pagination.next` tidak lagi bocor di tampilan publik.
- **Proteksi Gambar Beranda pada Pembersihan Media (`UPL-01`):** Menyertakan nilai `site_settings` (termasuk normalisasi URL HTTP/HTTPS lokal) pada pemindaian awal dan verifikasi akhir `PruneOrphanMedia` agar gambar galeri beranda yang aktif tidak ikut terhapus saat artikel asalnya dihapus.
- **Pembersihan Aset Foto & Banner Periode Arsip (`UPL-02`):** Menghapus file foto anggota (`members/`) dan banner divisi (`division-banners/`) yang dimiliki secara eksklusif setelah penghapusan periode arsip berhasil di-commit, sambil mempertahankan file yang masih digunakan periode aktif lainnya.
- **Status Jadwal Ujian Tanpa Tanggal (`BUG-01`):** Memisahkan penentuan label *"Jadwal Tersendiri"* agar hanya muncul jika `metode` memang diatur ke `Jadwal Tersendiri`, sementara ujian `Luring`/`Daring` tanpa tanggal tetap menampilkan hari ujian atau keterangan *"Tanggal belum tersedia"*.
- **Penanganan Halaman Pagination Event Kedaluwarsa (`BUG-02`):** Mengarahkan nomor halaman di luar batas (`out-of-range`) pada daftar kegiatan publik ke halaman terakhir yang tersedia pada respons HTML maupun JSON agar jumlah total dan daftar kegiatan tetap konsisten.

## [3.9.0] - 2026-12-06

### Added
- **Modul Jadwal Ujian Publik (`/informasi-akademik?tab=jadwal-ujian`):**
  - Dukungan tab jenis ujian (**UTS**, **UAS**, **UPM**) serta pemisahan kategori kelas (**Reguler** dan **Sore / Karyawan A**) lengkap dengan penghitung jumlah mata kuliah aktif.
  - **Filter Dropdown Semester Otomatis (`Semester 1–8`):** Menampilkan daftar semester yang tersedia pada periode & kelas aktif secara dinamis, terintegrasi dengan pencarian nama mata kuliah/KDMK, dan otomatis reset ke *Semua Semester* saat berpindah jenis ujian atau kelas.
  - **Auto-Mapping Semester Berbasis Kurikulum:** Resolusi otomatis semester mata kuliah (1–8) berdasarkan kurikulum Sistem Informasi Unindra dan kamus fallback deterministik (mengabaikan penanda `#)` / `+)` serta mendukung aturan khusus seperti *Tata Kelola Teknologi Informasi* pada Semester 5).
  - **Salin Jadwal & Link dengan Clipboard Fallback:** Fitur *Salin Link Jadwal* dan *Salin Info* per mata kuliah (mencakup tanggal, jam, metode, lokasi gedung, dan ruang ujian) yang kompatibel penuh baik di lingkungan HTTPS maupun plain HTTP.
  - **Grup Jadwal Tersendiri:** Pengelompokan otomatis di bagian bawah untuk mata kuliah tanpa tanggal spesifik (seperti Kerja Praktek).
- **Manajemen Jadwal Ujian Admin (`/admin/jadwal-ujian`):**
  - Fitur Bulk Import via JSON dengan opsi *Timpa jadwal lama (`replace_existing`)* yang terisolasi per kombinasi periode, jenis ujian, dan kategori kelas.
  - CRUD manual lengkap dengan indikator `Sem X` pada tabel admin dan opsi pemilihan semester (*Otomatis dari Kurikulum* atau manual `Semester 1–8`).
- **Skema Database:**
  - Penambahan tabel `exam_schedules` beserta pemisahan kolom `exam_period` (`Gasal`/`Genap`) dan kolom `semester` (`TINYINT UNSIGNED`, `1–8`), dilengkapi migrasi Laravel dan skrip SQL idempoten (`database/sql/v3.9.0_exam_course_semester.sql`).

### Changed
- **Minimalist Editorial Card UI:** Menghapus pengulangan teks nama gedung dan jumlah peserta dari kartu jadwal publik demi mengurangi beban kognitif (*cognitive overload*), menampilkan metadata ringkas (`KDMK · Semester X`), serta menyelaraskan tinggi dropdown (44px) dan animasi hover garis aksen biru kiri-ke-kanan dengan tab *Jadwal Kuliah*.

### Fixed
- Penanganan *case-insensitive* dan spasi ekstra (*whitespace*) pada filter kategori kelas sehingga import `Sore (Karyawan A)` tidak menimpa data `Reguler` pada periode yang sama.

## [3.8.1] - 2026-12-04

### Added
- **Identitas Resmi & Tupoksi Divisi (`/about/struktural`):** Menambahkan tampilan nama lengkap resmi serta daftar Tugas Pokok dan Fungsi (Tupoksi) berurutan (*a, b, c...*) untuk divisi **PSDM**, **KOMWIRA**, dan **PPPM** dengan tata letak editorial bersih di bawah kartu Kepala Divisi.
- **Skema Database & Editor Admin:** Menambahkan kolom `full_name` dan `tupoksi` pada tabel `divisions` beserta migrasi *backfill* dan formulir pengelolaan di panel Admin yang terintegrasi dengan `AdminActivityLog`.

### Changed
- **Custom Period Switcher (Mobile & Desktop):** Mengganti dropdown `<select>` bawaan OS pada pemilih periode kepengurusan menjadi komponen *custom pill dropdown* berbasis Alpine.js dengan posisi rata tengah, lebar dinamis mengikuti teks periode aktif/demisioner, dan animasi transisi halus.
- **Penyelarasan Tema Mobile (`< 768px`):** Mengonversi tampilan halaman `/about/struktural` pada layar mobile ke tema terang minimalis (kartu putih dengan aksen `#334EAC`) agar selaras dengan navbar dan footer, sementara tampilan *dark glassmorphism* pada desktop tetap dipertahankan.

### Fixed
- **Artefak Dropdown & Focus Ring:** Menghilangkan kotak fokus persegi panjang bawaan browser serta *double highlight* saat pemilih periode diklik pada perangkat mobile maupun desktop.
- **Tampilan Banner & Tab Divisi Mobile:** Menghapus gradasi gelap bagian bawah pada foto grup divisi (PSDM, KOMWIRA, PPPM) agar wajah seluruh pengurus terlihat utuh, serta menyembunyikan *scrollbar* horizontal pada bar navigasi tab tanpa mengurangi fungsi *swipe*.

## [3.8.0] - 2026-12-03

- Histori Aktivitas mencatat tindakan admin, identitas pelaku, perangkat, dan perubahan data secara permanen. Admin dapat mencari dan menyaring catatan dalam zona waktu WIB.
- Dashboard menampilkan enam aktivitas terbaru, penjelasan pengunjung unik, dan nama halaman populer beserta jalurnya.
- Menu sidebar admin kini dikelompokkan menjadi Utama, Akademik & Perkuliahan, Organisasi, dan Publikasi & Kampus.

## [3.7.2] - 2026-12-02

- Foto utama dan foto pose Pengurus serta foto divisi pada Periode Kepengurusan menerima JPG, JPEG, dan PNG hingga 8 MB per foto, mengikuti batas PHP jika lebih rendah.
- Browser mengompres foto sebelum unggah, membatasi sisi terpanjang hingga 1800 piksel saat optimasi, dan mempertahankan transparansi PNG. Total berkas yang dikirim harus kurang dari 9 MB.

## [3.7.0]

- Tutup rute perubahan akademik lama dan arahkan URL lama ke `/admin/akademik` dengan filter arsip yang relevan. Hapus tautan grup mahasiswa dari halaman publik.
- Utamakan tabel Event dan Informasi, gunakan label publikasi yang seragam, dan ringkas metadata kartu menjadi teks. Tambahkan **Cek Jadwal Kelas** di Beranda.
- Layani proyek Laravel utuh di `htdocs/` dengan `.htaccess` akar, penolakan akses ke berkas internal, dan rute media publik tanpa symlink.
- Ekspor konten terbit, struktur organisasi, data akademik, dan media terkait dalam snapshot portabel. Pulihkan snapshot 3.3.0 atau 3.7.0 dari Pengaturan Website atau seeder.
- Tambahkan panduan deploy InfinityFree dan pengujian regresi untuk arsip akademik, pembatasan media, pemulihan snapshot, dan tautan jadwal.

## [3.6.1]

- Tampilkan dampak pergantian semester, perubahan tahun akademik, dan penyimpanan jadwal lama. Pergantian periode memerlukan kotak konfirmasi dan frasa `GANTI PERIODE`.
- Tab Arsip Periode menampilkan jadwal lama berdasarkan semester dan kelas. Pemulihan mengaktifkan kembali periode yang dipilih dan menyimpan jadwal periode sebelumnya di arsip.

## [3.6.0]

- Ringkas halaman Jadwal Akademik menjadi Ruang Kerja Kelas dan Import JSON. Admin dan mahasiswa memilih semester aktif, lalu kelas dari daftar yang sama.
- Pergantian Ganjil dan Genap menaikkan semester setiap angkatan, membuka Semester 1 baru setelah Semester 8 lulus, dan mengarsipkan jadwal periode sebelumnya.
- SKS dapat dikosongkan saat menyimpan atau mengimpor jadwal. Pengingat menunjukkan jumlah mata kuliah yang belum memiliki SKS.
- Impor JSON dapat melewati atau memperbarui jadwal yang cocok. Laporan mencantumkan jumlah jadwal yang disimpan, diperbarui, dan dilewati.

## [3.5.0]

- Cari kelas menurut kode dan buka ruang kerja sesuai periode dan semester. Tambah beberapa jadwal sekaligus, lalu edit atau hapus jadwal dari ruang kerja yang sama.
- Impor JSON per periode dari teks atau berkas mendukung daftar kelas, objek kelas tunggal, dan rentang jam seperti `08:00 - 10:30`. Laporan merinci jadwal tersimpan, bentrok, dan entri tidak valid.
- Pencarian publik dan tab Jadwal menggunakan sumber jadwal akademik yang sama.

## [3.4.0]

- **10A · Ketahanan produksi.** Admin dapat memulihkan draft lokal bertanda waktu WIB pada formulir Artikel, Event, dan Informasi. Draft bertahan jika validasi atau sesi gagal dan dihapus setelah penyimpanan berhasil. Validasi ukuran dan format unggahan, termasuk foto sisipan, berjalan sebelum berkas dikirim. Formulir memblokir pengiriman ganda. Halaman 404, 419, dan 500 kini memakai tampilan Unitas SI.
- **10B · Pratinjau dan alur seluler.** Tautan daftar dan edit membuka pratinjau Draft atau Scheduled khusus admin. Informasi kini memiliki status publikasi, penjadwalan WIB, dan halaman detail publik. Dialog konfirmasi menjelaskan akibat penghapusan atau penolakan. Kartu publik memakai rasio gambar konsisten, aksi utama tetap terjangkau pada lebar 360 px, dan Blog, Event, serta Modul menyediakan reset filter saat hasil kosong.
- **10C · Serah terima organisasi.** Admin dapat membuka SOP melalui Panduan Admin. Dashboard menampilkan periode aktif, kesiapan media, dan jumlah konten belum tayang. Data pengurus pada periode arsip hanya dapat diubah setelah admin membuka kunci secara eksplisit.
- **10D · Penguatan pascaaudit.** Perubahan data, foto divisi, dan penghapusan arsip berisi pengurus atau divisi memerlukan pembukaan kunci. Pembersihan media terjadwal hanya melaporkan kandidat. Draft lintas tab menyimpan salinan terpisah saat konflik dan perubahan yang kembali ke nilai awal tidak membuat draft kosong. Unduhan modul dilayani melalui aplikasi, dan kegagalan pengiriman Aspirasi anonim tidak menyimpan identitas di input lama. Sitemap mencakup Informasi terbit, tautan lampiran konsisten, pengaturan situs memakai nilai bawaan saat pembacaan basis data gagal, dan data kunjungan mentah disimpan selama 400 hari.


## [3.3.0] – 2026-12-01

### Added

- Optimasi foto unggahan melalui PHP GD dengan koreksi orientasi EXIF, pembatasan dimensi, dan penyimpanan gambar asli saat optimasi tidak dapat dijalankan.
- Pratinjau dan pembersihan media yatim berdasarkan referensi konten dan batas usia berkas.
- Status terbit, draft, dan jadwal tayang untuk artikel dan event. Beranda, katalog, pencarian, halaman detail, dan sitemap mengikuti jadwal publikasi.
- Ekspor dan pemulihan artikel, event, serta informasi lewat snapshot JSON. Snapshot artikel dan event mencakup status dan waktu tayang.

### Fixed

- Jadwal tayang artikel dan event memakai WIB. Status di tabel admin beralih ke Published tepat pada waktu tayang.

### Changed

- Tabel admin menampilkan tanggal pembuatan hingga menit dalam WIB.
- Toolbar Quill menampilkan petunjuk nama dan fungsi setiap kontrol dalam bahasa Indonesia.

---

## [3.2.0] – 2026-11-30

### Added
- Unggah foto sisipan admin melalui endpoint terproteksi, Figure Blot Quill dengan caption, serta penanganan gambar paste/drop tanpa menyimpan base64 ke database.
- Toast bersama, peringatan perubahan belum disimpan, penguncian submit saat unggah/pengiriman, dan fallback gambar Artikel/Event.
- Perintah `articles:snapshot` dan `ArticleSnapshotSeeder` untuk sinkronisasi artikel berbasis slug melalui snapshot JSON yang dapat dilacak Git.

### Changed
- Batas foto Artikel, Event, dan kiriman mahasiswa menjadi 8 MB per berkas, dengan validasi JPEG/JPG/PNG/WebP dan pesan bahasa Indonesia.
- Canvas editor admin menjadi 450px; form kiriman mahasiswa memakai Quill dengan canvas 350px.
- Sanitasi DOM mendukung figure/caption aman, menghilangkan caption kosong dan URL gambar berbahaya, serta menormalkan spasi non-breaking.

---

## [3.1.1] – 2026-11-27

### Fixed
- **Normalisasi Spasi & Tipografi Mobile Blog** — Menormalkan karakter non-breaking space (` ` / `\u{00A0}`) dari editor Quill menjadi spasi standar pada `ArticleHtml`, serta mengganti aturan CSS `overflow-wrap: anywhere` menjadi `word-break: normal; overflow-wrap: break-word` dan menyesuaikan padding mobile di detail artikel agar judul serta paragraf tidak terpotong di tengah kata pada layar smartphone.

---

## [3.1.0] – 2026-11-27

### Added
- Editor Quill v2 lokal dengan toolbar rich text, kanvas luas, dan sanitasi HTML untuk artikel, event, serta informasi akademis.
- Tombol kembali ke atas pada halaman publik dan admin untuk layar mobile.

### Changed
- Filter Blog/Event diseragamkan dengan kategori, urutan, pencarian, dan tombol Cari; tata letak filter mobile serta area tap navigasi diperbaiki.
- Form konten diperlebar dan tipografi rich text publik mendukung heading, daftar, kutipan, dan tautan aman.

---

## [3.0.0] – 2026-11-27

### Added
- Analytics pihak pertama dengan hash pengunjung harian, filter bot, dan dashboard empat tingkat dengan rentang 7 hari hingga 1 tahun.
- Metadata SEO dan OpenGraph dinamis, sitemap XML, serta ekspor JSON serah terima lengkap dan per periode kepengurusan.

### Changed
- **QA Pra-rilis (Batch 7.1–7.3)** — Validasi MySQL, aktivasi periode, publikasi akademik, fallback CMS, URL media, ekspor JSON bertahap, analytics, dan aksesibilitas UI diperkuat.
- Bobot navigasi desktop menjadi semibold dengan perilaku dropdown dan aksesibilitas tetap terjaga.

---

## [2.9.1] – 2026-11-27

### Penyempurnaan Navigasi

- **Sidebar Admin** — Menu dikelompokkan ke Utama, Akademik & Perkuliahan, Publikasi & Kampus, dan Organisasi. Kelompok rute aktif terbuka otomatis; drawer mobile memakai navigasi yang sama.
- **Navbar Publik** — Tinggi, perataan, dan jarak ikon diseragamkan. Dropdown desktop mendukung hover dengan jeda tutup 150 ms, area penghubung pointer, dan satu submenu aktif, serta tetap mendukung klik dan keyboard.

---

## [2.9.0] – 2026-11-26

### Phase 6 — Tata Kelola Periode & Konten Dinamis

- **Periode Kepengurusan** — Aktivasi periode mengarsipkan periode sebelumnya sebagai Demisioner. Struktur divisi dapat disalin tanpa menyalin foto; arsip pengurus dan banner divisi dikelola per periode.
- **Kurikulum** — Mata kuliah delapan semester tersimpan di database dengan pengelolaan SKS, urutan, dan publikasi melalui tabel serta modal admin.
- **Denah & Atribut Mahasiswa** — Kampus, fasilitas, panduan pengambilan atribut, tahapan, dan FAQ dapat diperbarui melalui admin tanpa mengedit JSON.
- **Arsip Artikel & Event** — Importer mempertahankan slug, kategori, tanggal, dan referensi media. Setelah impor, daftar publik menggunakan database tanpa penggabungan ulang arsip JSON.
- **Migrasi Aman** — Perintah impor dapat dijalankan ulang tanpa menimpa perubahan pengurus. Sumber JSON tetap menjadi fallback sebelum impor selesai.

---

## [2.8.0] – 2026-11-26

### 🛠️ CMS Dinamis & Peningkatan Pengalaman Phase 5

#### ⚙️ Pengaturan Website & Konten Akademik
- **Pengaturan Website** — Identitas, homepage, profil, kontak, dan ketersediaan fitur dapat dikelola dari admin. Nilai memakai fallback bertingkat dari database, JSON lama, lalu nilai aman per pengaturan. Toggle Voting, Open Recruitment, dan Sisformerch mengarahkan mahasiswa ke halaman pengantar dengan tautan resmi saat fitur dibuka.
- **Jadwal & Kalender Akademik** — Jadwal kelas, tanggal pertemuan sebelum dan sesudah UTS, kalender akademik, tautan grup mahasiswa, serta FAQ dikelola melalui tabel dan layar admin terpisah. Importer data lama dapat dijalankan ulang tanpa menimpa perubahan pengurus, dan konflik waktu ditampilkan sebagai peringatan.

#### 🔎 Pencarian & Penyaringan Reaktif
- **Blog, Event & Bank Modul** — Pencarian, filter, pengurutan, dan pagination diperbarui tanpa memuat ulang halaman. Perubahan teks pencarian memperbarui URL aktif, sedangkan filter kategori, urutan, semester, dan halaman tersimpan dalam riwayat browser. Navigasi Back/Forward, hasil HTML server, pagination blog dari database dan arsip JSON, serta fallback tampilan tanpa JavaScript tetap didukung.
- **Status Pemuatan** — Hasil menyediakan skeleton, jumlah hasil yang diumumkan ke pembaca layar, pembatalan request lama, dan aksi coba lagi ketika permintaan gagal.

---

## [2.7.0] - 2026-11-26

### 🛠️ Refactoring Phase 3 & Penyempurnaan Phase 4

#### 💾 Publikasi, Media & Keamanan
- **Draf & Artikel** — Informasi nonaktif tersimpan sebagai draf. Artikel kosong ditolak setelah sanitasi, dan publikasi serentak memakai percobaan ulang slug unik.
- **Media Kiriman** — Foto artikel baru disimpan privat, ditampilkan melalui preview admin, lalu dipublikasikan saat disetujui. Penggantian gambar mempertahankan file lama sampai metadata berhasil tersimpan.
- **Data & Performa** — Pasangan periode–divisi disimpan untuk validasi pengurus. Blog memakai pagination server, durasi baca tersimpan, dan query beranda dibatasi. Kontak memakai sumber data bersama, serta dependensi keamanan diperbarui.

#### 🎨 Navigasi, Formulir & Aksesibilitas
- **Menu Admin** — Sidebar desktop memakai breakpoint 1024 px. Menu mobile dibuka melalui dialog dengan backdrop, pengelolaan fokus, dan dukungan Escape.
- **Kiriman Mahasiswa** — Form artikel menampilkan batas file, nama berkas, error per isian, dan langkah setelah pengiriman. Pilihan Aspirasi anonim menonaktifkan bidang identitas.
- **Akademis & Alur Publik** — Tab tersinkron dengan hash URL dan riwayat browser. Salin tautan memiliki pesan kegagalan. Empty state menawarkan tindakan pemulihan, Coming Soon memiliki tujuan lanjutan, dan halaman artikel mengarah ke formulir kontribusi.
- **Ikon & Tata Letak** — Sembilan emoji atau simbol centang diganti SVG. Copy terpilih diperjelas, border dan radius kartu diselaraskan, serta padding formulir mobile dikurangi.

---

## [2.6.0] - 2026-11-25

### 🛠️ Refactoring Phase 1 & Phase 2

#### 💾 Backend, Data & Keamanan
- **Suara Mahasiswa (Aspirasi)** — Kiriman disimpan di MySQL dengan opsi anonim. Form memakai proteksi CSRF dan pembatasan kiriman, mempertahankan isian saat gagal, dan menampilkan konfirmasi setelah data tersimpan. Perintah `php artisan unitas:debug-aspirasi` menampilkan database aktif, jumlah kiriman, dan lima entri terbaru.
- **Event & Dokumentasi** — Data event diimpor dari `events.json` ke MySQL dengan slug dan referensi media lama. Halaman detail menampilkan galeri yang tersedia dan tombol dokumentasi Google Drive jika ada tautannya. Cover event divalidasi berdasarkan tipe dan ukuran file.
- **Modul Akademis** — Metadata unduhan dipindahkan dari `kurikulum.json` ke MySQL. Data mata kuliah tetap dibaca dari JSON. File modul lama baru dihapus setelah file pengganti dan metadata berhasil disimpan.
- **Kurasi & Publikasi Artikel** — Persetujuan memakai transaksi database dan tautan unik ke kiriman untuk mencegah publikasi ganda. HTML disaring dengan daftar tag yang diizinkan untuk mencegah XSS. Foto tambahan tampil di detail artikel, dan perubahan judul artikel atau event mempertahankan slug publik.
- **Akses Admin** — Rute `/admin` memeriksa izin administrator. Login dan kiriman artikel publik diberi batas request. Akun admin dibuat atau diberi akses lewat `php artisan unitas:grant-admin <email>`.

#### 🛡️ Dashboard Admin & Moderasi Aspirasi
- **Sidebar Bersama** — Dashboard, Kurasi Artikel, dan `/admin/aspirasi` memakai layout yang sama, dengan menu aktif beraksen Royal Blue `#334EAC`.
- **Tabel Aspirasi & Review Isi** — Kiriman terbaru tampil di atas dengan pengirim atau label Anonim, ringkasan, waktu kirim, dan status `PENDING` atau `DITINJAU`. Modal **Review Isi** menampilkan pesan lengkap serta aksi untuk menandai kiriman sebagai ditinjau atau menghapusnya setelah konfirmasi.
- **Kartu Dashboard** — Kartu Artikel Pending, Artikel Disetujui, Total Pengurus, dan Total Aspirasi tertaut ke halaman pengelolaannya. Total Aspirasi dan inbox membaca database utama yang sama.

#### 🎨 Arsitektur Frontend, Aksesibilitas & Performa
- **Bundle Lokal & Tipografi** — Layout Blade bersama memuat Tailwind CSS v4 dan Alpine.js lewat Vite lokal. Font `Plus Jakarta Sans` dibundel sendiri dan dipakai secara global. Halaman publik memakai `lang="id"`.
- **Navbar & Beranda** — Dropdown mendukung keyboard, Escape, dan indikator fokus. Jadwal Kuliah, Informasi Akademis, dan Agenda Unitas diprioritaskan di beranda. Voting, Open Recruitment, dan Sisformerch tetap tersedia dengan keterangan status masing-masing.
- **Struktural Responsif** — Memperbaiki overflow horizontal pada lebar 320–1440 px. Tab divisi bisa digeser di layar sempit. Foto tim layar penuh, *glassmorphism* gelap, banner mobile 16:9, dan pergantian foto *hover* setiap 1.500 ms dipertahankan. Animasi mengikuti preferensi *reduced motion*.
- **Optimasi Gambar** — Mengompresi 46 JPEG dari sekitar 228 MB menjadi 31 MB dengan nama file yang sama. Gambar di bawah area tampilan awal memakai *lazy loading* dan ruang gambar disiapkan sebelum file dimuat.

---

## [2.5.2] - 2026-11-14

### 🗓️ Jadwal Kuliah & Praktikum Lab

#### 📅 Tab Jadwal di Pusat Informasi Akademis
- **Dua Mode Jadwal**: Switch "Jadwal Kuliah" dan "Jadwal Praktikum Lab" di atas filter.
- **Filter Semester dan Kelas**: Angkatan dihapus, pilihan sekarang semester dan kelas. Semester 1, 3, 5, dan 7 tersedia.
- **Pencarian Lintas Kelas**: Kolom cari di tab Jadwal mencari di semua semester dan kelas, lengkap dengan semester dan kelas di tiap hasil.
- **Praktikum per Kelas**: Setiap kelas hanya menampilkan praktikumnya sendiri, dengan ruang lab sebagai chip navy.
- **Semua Pertemuan Ditampilkan**: Tanggal sebelum dan sesudah UTS ditampilkan dengan status "Sudah lewat", "Hari ini", atau "Akan datang".
- **Hierarki Kartu**: Jam dan ruang di kolom kiri, nama mata kuliah dan dosen di tengah, SKS di kanan.
- **Link Jadwal**: URL menyimpan semester, kelas, mode, hari, dan pencarian. Tombol "Salin link jadwal ini" tersedia.

#### 🗂️ Data Jadwal
- **`data/jadwal.json`**: Jadwal resmi semester 1, 3, dan 5 dari sheet jadwal lab, termasuk dosen, SKS, dan tanda UPM atau praktikum.
- **Jadwal Kuliah**: Hanya RG yang sudah berisi data resmi. Kelas lain kosong dan menampilkan status "sedang disiapkan".
- **Semester 7**: Kelas R7A dan S7A ditambahkan sebagai placeholder kosong.

#### 🔍 Pencarian Akademis
- **Search Atas**: Kolom pencarian utama sekarang ikut mencari kurikulum dan jadwal. Klik hasil jadwal langsung membuka tab yang tepat.

### 🎨 Halaman Event

- **Deskripsi Event**: Paragraf di kolom deskripsi admin tampil sebagai paragraf terpisah di halaman detail, sesuai baris kosong yang ditulis.
- **Halaman Detail**: Cover ditampilkan di bagian atas, dengan kategori, tanggal, judul, dan excerpt.
- **SiBelajar Goes to School**: Status diubah ke selesai, dan deskripsi diisi laporan kegiatan.

### 🌐 Favicon

- **Favicon di Semua Halaman**: Logo favicon ditambahkan lewat komponen navbar, sehingga tidak lagi berganti ke ikon default di halaman selain beranda.

### 🐛 Bug Fixes
- **Pencarian Jadwal**: Kata kunci seperti "Pemrograman Web" yang ada di jadwal sekarang bisa ditemukan.
- **Urutan Kelas**: Kelas diurutkan abjad, dengan RG sebagai default.
- **Keterangan Praktikum**: Keterangan tanda dihapus dari tampilan sesuai permintaan.

### 📝 Catatan
- **Jadwal Placeholder**: Data kelas selain RG belum resmi dan hanya untuk pengujian.
- **Galeri Detail Event**: Foto dokumentasi di halaman detail event belum tampil karena `$photos` masih kosong.
- **Favicon**: Di beberapa halaman, ikon bola dunia masih bisa tampil sebentar sebelum berganti. Perbaikan permanen perlu layout bersama.

---

## [2.5.1] - 2026-11-14

### 🗓️ Jadwal Kuliah

#### 📅 Tab Jadwal di Pusat Informasi Akademis
- **Tab Baru**: Tab "Jadwal Kuliah" ditambahkan di `/informasi/akademis`, dan bisa dibuka langsung dari beranda lewat `#jadwal`.
- **Filter**: Pilihan angkatan, semester, kelas, hari, dan pencarian mata kuliah atau dosen.
- **Ingat Pilihan**: Pilihan terakhir pengguna disimpan di browser, jadi tidak perlu dipilih ulang.
- **Jadwal Dikelompokkan per Hari**: Setiap hari menampilkan jumlah kelas, jam mulai dan selesai, mata kuliah, dosen, ruang, dan SKS.
- **Status Kuliah**: Kelas yang sedang berlangsung atau akan datang ditandai otomatis sesuai waktu WIB.

#### 🗂️ Data Jadwal
- **`data/jadwal.json`**: Jadwal R5G semester 5 dari screenshot resmi, dengan nama dosen, ruang, dan SKS.
- **Kelas Placeholder**: Kelas RA sampai RI dan SA sampai SB berisi jadwal acak untuk pengujian, dengan dosen `Placeholder Dosen`.
- **Angkatan Lain**: Angkatan 2023, 2025, dan 2026 sudah punya pilihan kelas kosong dan menampilkan status "sedang disiapkan".

### 📱 Tampilan Mobile

- **Tab Akademis Bisa Digeser**: Di HP, tab tidak lagi mengecil dan menumpuk. Tab berjajar satu baris dan bisa digeser ke kiri dan kanan.
- **Desktop Tetap**: Tampilan grid 5 kolom di desktop tidak berubah.

### 🔗 Beranda

- **Quick Access**: Kartu "Event" diganti "Tulis Artikel", karena kartu Event sudah mengulang section Event & Kegiatan Terbaru di bawahnya.

### 🐛 Bug Fixes
- **Urutan Kelas**: Kelas diurutkan abjad (RA sampai RI, RG, lalu SA dan SB), dan kode kelas R5G diganti menjadi RG sesuai kelas asli.
- **Foto Event Tidak Tampil**: Symlink `public/storage` dibuat ulang agar file upload admin bisa diakses lewat browser.

### 📝 Catatan
- **Jadwal Placeholder**: Data kelas selain RG hanya untuk pengujian dan belum boleh dipublikasikan.
- **Galeri Detail Event**: Foto dokumentasi di halaman detail event belum tampil karena route `/events/{slug}` masih mengirim galeri kosong.
- **Validasi Upload**: Belum ada batas tipe dan ukuran file cover event di admin.

---

## [2.5.0] - 2026-11-13

### 🚀 Revisi Beranda & Hero Baru

#### 🖼️ Hero & Sambutan
- **Hero Slideshow**: Foto hero bergantian otomatis dengan efek clip-path, progress bar, label per foto, dan kontrol titik navigasi.
- **Sambutan Baru**: Teks "Selamat datang di Unitas SI" di atas judul hero, dengan hierarki sambutan, judul, tagline, lalu tombol.
- **Judul & Tagline**: Judul diganti menjadi "Wadah Kreasi dan Kolaborasi Mahasiswa Sistem Informasi", tagline diganti menjadi info jadwal, kurikulum, dan kegiatan.
- **Efek Hover**: Kotak hero naik sedikit dan mendapat bayangan saat di-hover, foto ikut zoom pelan, dan tombol CTA berubah biru `#334EAC` dengan panah yang bergeser.
- **Slide Tetap Berjalan**: Slideshow tidak lagi berhenti saat kursor berada di atas hero.

#### 🧭 Struktur Beranda
- **Urutan Section Baru**: Hero, Quick Access, Pojok Informasi, Tentang, Event & Kegiatan Terbaru, Blog, Sisformerch, FAQ.
- **Quick Access**: Lima kartu akses cepat (Kurikulum, Jadwal Kuliah, Info Atribut, Denah Kampus, Event) di bawah hero.
- **Tentang Dua Kolom**: Ringkasan Program Studi dan Unitas SI dengan tautan selengkapnya.
- **Sisformerch**: Section baru yang mengambil data dari `unitas.json` dan mengarah ke `/shop`, dengan keterangan katalog sedang disiapkan.

#### 🎉 Event & Pojok Informasi
- **Event Terbaru**: Event di beranda diurutkan dari tanggal terbaru, satu kartu utama dan dua kartu samping. Sumbernya sama dengan halaman `/events`.
- **Cover Event**: Gambar cover dari URL penuh sekarang tampil dengan benar.
- **Pojok Informasi**: Ambil tiga informasi aktif terbaru dari database, tidak lagi acak.

#### 🎨 Desain & Interaksi Kartu
- **Pola Hover Seragam**: Kartu di beranda (Quick Access, Event, Blog, Tentang, Sisformerch, FAQ) memakai pola hover yang sama dengan kartu Kurikulum di Pusat Informasi Akademis: naik, bayangan, border biru, bar aksen tumbuh dari kiri, judul berubah warna, dan panah bergeser.
- **Pembersihan Elemen Dekoratif**: Tag, teks italic, divider, border berlebih, dan penomoran section dihapus dari beranda.
- **Palet Warna**: Beranda memakai warna navy `#072B63`, aksen `#334EAC`, dan slate sebagai warna dasar.

### 🐛 Bug Fixes
- **Error Slide Hero**: Memperbaiki `Undefined array key "src"` karena key slide di `unitas.json` tidak sesuai dengan komponen.
- **Teks Hero Tidak Terbaca**: Teks hero dibuat putih dengan overlay gelap di sisi kiri agar kontras di atas foto terang.
- **Foto Divisi di Galeri**: Foto struktural tidak lagi tampil di galeri beranda.

### 🗑️ Dihapus dari Beranda
- **Section Departemen**: Dihapus dari beranda, data di `unitas.json` ikut dibuang.
- **Section Features**: Kartu Sisformerch, Voting, dan Event lama dihapus dari beranda.
- **Section Akademis Lama**: Digantikan oleh Quick Access.
- **Galeri Highlight**: Dicabut dari beranda sementara sampai foto dokumentasi kegiatan siap. File komponennya tetap disimpan.

### 📝 Catatan
- **FAQ**: Jawaban belum diverifikasi ke pengurus. Jangan dipublikasikan sebelum dicek.
- **Foto Hero dan Galeri**: Masih memakai dua foto dokumentasi sementara.
- **Deskripsi Divisi PSDM, Komwira, dan PPPM**: Sudah dikonfirmasi pemilik, tapi belum tampil di beranda setelah section departemen dihapus.

---

## Release v2.4.1 (ABORTED)

### 🎨 UI/UX & Responsive Refactoring
- 📱 **Mobile Structural Layout**: Implemented **Hybrid Card Aspect-Ratio (16:9)** header banner for mobile viewports to prevent landscape image cropping.
- 🏷️ **Mobile Division Overlay**: Relocated full division titles to **Center-Bottom Overlay** inside group banner images with dark gradient masks.
- ✨ **Glassmorphism Consistency**: Unified mobile & desktop component styling using `bg-slate-900/60` and `backdrop-blur-2xl` to eliminate unwanted white block artifacts on mobile.
- 🔘 **Filter Tab Buttons**: Fixed inactive tab state on mobile from solid white to transparent glassmorphism (`bg-white/20`) while maintaining `#334EAC` Royal Blue active highlights.

### 🐛 Bug Fixes
- 🖼️ **Brand Logo Path**: Resolved broken image rendering in `navigation.blade.php` by aligning asset paths with `public/images/`.
- 🔤 **Contrast & Visibility**: Fixed unreadable dark text (`text-slate-900`) on dark backgrounds in mobile Tupoksi and division titles.

---
**Core Brand Preservation**: All accent colors remain locked to `#334EAC` Royal Blue with Minimalist White foundational layout structure.

---

## [2.4.0] (ABORTED)

### 👨‍💻 Modul Informasi Akademis, Admin CMS, & Layout Architecture Refactoring

#### 🛠️ Core Bug Fixes & Architecture Refactoring
- **Category Mismatch Resolution (Database vs Frontend)**:
  - **Sebelumnya**: Dropdown opsi pada Form Admin Panel menginput kategori lama (*Jadwal Praktikum*, *Pengumuman Akademik*, *Panduan Ujian*), sementara filter frontend menggunakan kategori gabungan (*Panduan KRS & Praktikum*, *Biaya & Syarat Ujian*, *Ensiklopedi Sisfor*). Hal ini menyebabkan data dari database tidak pernah tampil di tab mana pun.
  - **Sesudahnya**: Opsi kategori pada Admin Panel diselaraskan 100% dengan tab navigasi publik (*Panduan KRS & Praktikum*, *Biaya & Syarat Ujian*, dan *Ensiklopedi Sisfor*).

- **Fix Blade Parser Exception (Malformed `@foreach`)**:
  - **Sebelumnya**: Terjadi `ViewCompilationException` akibat sintaks `@foreach` yang terbungkus kurung ganda `(($data) as$item)` serta hilangnya spasi antara keyword `as` dan nama variabel.
  - **Sesudahnya**: Sintaks Blade dibersihkan sesuai standar compiler Laravel: `@foreach ($data as$item)`.

- **Fix Missing Route Context**:
  - **Sebelumnya**: Route `/informasi/akademis` di `routes/web.php` hanya membaca file JSON lokal tanpa mengeksekusi query database Model `Information`.
  - **Sesudahnya**: Route diperbarui untuk menarik seluruh record aktif langsung dari MySQL: `Information::where('is_active', true)->latest()->get()` dan mempassingnya ke View.

- **Fix Broken Inline JS Escaping (Data Attributes & Search Filter)**:
  - **Refaktor**: Memperbaiki potensi *breakage* pada atribut `json_encode()` akibat pembatas kutip ganda (`"`) serta pencarian string via template literal backtick (`` ` ``) ketika judul/excerpt memuat karakter khusus.

#### 🎨 UI/UX & Design System Enhancements
- **Pattern Preview Card & Modal Detail Pop-Up**: Mengganti render *wall of text* (konten penuh ditaruh langsung di kartu) dengan pola **Preview Card + Pop-Up Modal Detail** berbasis Alpine.js.

- **Uniform Card Layout & Height Alignment**: Menerapkan CSS `line-clamp-2` pada judul dan `line-clamp-3` pada excerpt untuk menjaga konsistensi tinggi kartu (*grid height uniformity*).

- **Visual Anchor & Color-Coding System**: Menambahkan *Accent Top Bar* dan *Color Coding* berbasis kategori untuk memberikan hirarki visual yang tegas:
  - **Panduan KRS & Praktikum**: Accent Blue (`#334EAC`)
  - **Biaya & Syarat Ujian**: Accent Amber (`#D97706`)
  - **Ensiklopedi Sisfor**: Accent Indigo (`#4F46E5`)

- **Micro-Interactions & Affordance**: Menambahkan efek *Hover Lift* (`-translate-y-1.5`), pelebaran aksen garis, serta transisi gerak pada indikator panah (`→`) saat kartu di-hover.

- **Instant Client-Side Search**: Kolom pencarian kini menyaring kartu secara *real-time* menggunakan Alpine.js tanpa perlu *reload* halaman.

#### ⚙️ Modifikasi & Revisi Admin Panel (`admin/informasi`)
- **Penyelarasan Option Dropdown Kategori**: Mengubah elemen `<select name="category">` pada file `resources/views/admin/informasi/index.blade.php` dan `edit.blade.php` menjadi: *Panduan KRS & Praktikum*, *Biaya & Syarat Ujian*, dan *Ensiklopedi Sisfor*.

- **Manajemen Lampiran Gambar/Dokumen**: Mendukung unggah gambar/infografis pendukung yang terintegrasi langsung dengan *modal pop-up* di halaman depan.

- **Integrasi Status Aktif (`is_active`)**: Menambahkan *toggle checkbox* `is_active` untuk mengontrol visibilitas postingan di halaman publik secara dinamis.

#### 🔗 Deep-Linking & Interactive Share Features
- **Dynamic Query Parameter & Auto-Trigger Modal (`?open=ID`)**:
  - **State Management**: Menambahkan fungsi inisialisasi Alpine.js (`init()`) untuk membaca URL *search parameters* secara otomatis saat halaman dimuat (`window.location.search`).
  - **Auto-Routing & Auto-Open**: Sistem otomatis mendeteksi parameter `?open=ID` dari tautan eksternal (seperti WhatsApp), mencari data informasi yang sesuai di array koleksi, memicu *pop-up modal detail*, sekaligus mengalihkan tab navigasi kategori secara otomatis.

- **Fitur "Salin Link" Interaktif (Clipboard API)**:
  - **Clipboard API Integration**: Menambahkan fungsi `copyLink(id)` di dalam modal detail untuk menyalin tautan spesifik (`window.location.origin + window.location.pathname + ?open=ID`) langsung ke clipboard perangkat.
  - **Dynamic Domain Resolution**: Tautan yang disalin bersifat dinamis mengikuti domain/URL yang aktif (*development* lokal maupun hosting *production*).
  - **UI Feedback State**: Indikator visual berupa perubahan teks tombol menjadi **"Link Berhasil Disalin! ✓"** selama 2 detik untuk memberikan kepastian (*feedback*) bagi pengguna.

#### 🔍 Global Search Integration & Content Indexing
- **Fix Tab-Isolation Search Limitation**:
  - **Sebelumnya**: Pencarian menggunakan filter `x-show` per tab kategori, sehingga kata kunci di luar tab aktif tidak akan pernah muncul (hasil kosong).
  - **Sesudahnya**: Memisahkan logika tampilan menggunakan *computed property* Alpine.js (`searchResults`). Saat kolom pencarian diisi, sistem otomatis mengabaikan batasan tab dan memindai seluruh data dari semua kategori secara serentak.

- **Fix Incomplete Content Indexing**:
  - **Sebelumnya**: Pencarian hanya membaca string dari `title` dan `excerpt`.
  - **Sesudahnya**: Menambahkan parameter `content` ke dalam fungsi pencarian string, memastikan pencarian mencakup judul, ringkasan, hingga isi deskripsi lengkap di dalam modal.
  
- **Fix Null/Undefined Exception & UI State Management**:
  - Menerapkan *string fallback* `(item.content || '').toLowerCase()` untuk mengantisipasi data `null` dari database.
  - Menambahkan indikator **Clear Search Button** (`× Bersihkan Pencarian`) serta tampilan *Empty State* dinamis saat kata kunci tidak ditemukan.

#### 📐 Layout Normalization & Grid Alignment (Information Corner)
- **Fix Asymmetric Container Width & Margin**:
  - **Sebelumnya**: Komponen `info-corner` menggunakan struktur kontainer dan grid standar (`grid-cols-2`) yang tidak seragam dengan section lain di sekitarnya, membuat batas kartu terlihat tidak sejajar.
  - **Sesudahnya**: Menyamakan struktur kontainer luar menggunakan wrapper `max-w-[1440px] px-6 lg:px-12` dan menerapkan sistem grid presisi **12-kolom Tailwind (`grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8`)** dengan ukuran kartu `lg:col-span-6`. Hasilnya, layout sejajar presisi (*aligned*) dengan `about-section` dan `academic-section`.

---

## [2.3.0] - 2026-09-15

### 🚀 Pembaruan Utama & Penyempurnaan Visual Struktural

#### 🏛️ Halaman Struktural Organisasi (`/struktur`)
- **Standar Aspek Rasio Foto Latar Belakang (16:9)**:
  - Melakukan migrasi dan penyesuaian total pada seluruh aset foto grup divisi/angkatan menggunakan aspek rasio 16:9 Landscape.
  - Menghapus logika *ambient blur* di sisi kiri-kanan serta membuang mode `object-contain` yang sebelumnya sempat membuat tampilan tidak proporsional.
  - Mengonfigurasi ulang elemen latar belakang menggunakan pendekatan *full viewport display* (`object-cover object-center`) yang memastikan foto grup tampil secara penuh, tajam, dan proporsional di berbagai ukuran layar desktop tanpa terpotong.
- **Penyempurnaan Efek Glassmorphism**:
  - Mengubah tingkat transparansi dan efek buram pada kartu pengurus, kotak Tupoksi, serta tombol navigasi periode/divisi menjadi gaya transparan bening modern (`bg-slate-900/40 backdrop-blur-2xl` dengan border tipis `border-white/30`).
  - Penambahan teknik *drop shadow* pada teks dan elemen di dalam kartu untuk memastikan legibilitas tetap tajam dan kontras di atas latar belakang foto yang dinamis.
- **Pemulihan Detail Tugas (Tupoksi Individu)**:
  - Mengembalikan blok perulangan data Tupoksi individu untuk jajaran Badan Pengurus Harian (BPH) dan Koordinator yang sebelumnya sempat terlewat saat restrukturisasi komponen kartu.

#### 🎨 Desain Global & Komponen Pendukung
- **Redesain Footer Komponen (`footer.blade.php`)**:
  - Melakukan *refactoring* pada file komponen footer untuk varian *light mode*, mengubah basis inline CSS lama menjadi kelas utilitas Tailwind penuh.
  - Menyerasikan gaya visual footer agar selaras dengan Navbar atas melalui penerapan *glassmorphism* bening (`bg-white/80 backdrop-blur-xl`).
  - Menambahkan properti posisi `relative z-20` secara eksplisit pada footer untuk mengatasi konflik *z-index* dengan lapisan latar belakang halaman utama.

---

## [2.2.0] - 2026-09-10

### 🛠️ Refactoring Struktural & Desain Visual

#### 🏛️ Halaman Struktural Organisasi (`/struktur`)
- **Refactoring Layout**: Melakukan refactoring total pada struktur layout halaman untuk periode 2025–2026 dan 2026–2027. CSS dan logika Alpine.js disederhanakan untuk menghilangkan kompleksitas dan memperbaiki *rendering* tampilan.
- **Perubahan Dasar Layout**:
  - Wrapper utama diubah menjadi `bg-transparent` dan `relative` untuk menghilangkan lapisan latar belakang `bg-slate-950` yang menyebabkan duplikasi visual dan menimpa *background* divisual.
  - Lapisan gambar latar belakang (Layer 1) dan *scrim* (Layer 2) di-upgrade menjadi elemen dengan `z-0` (lapisan terbawah) dan sepenuhnya menggunakan `fixed inset-0`. Sebelumnya, *scrim* menggunakan `z-10` dan elemen *wrapper* tidak memiliki `z-index`, menyebabkan konflik visual dengan *fixed background*.
- **Perbaikan Visual & Z-Index**:
  - Menambahkan logika `x-show` yang didorong ke lapisan paling dalam (Lapisan 1 dan 2) agar *background* dan *scrim* dapat merender dengan benar tanpa terhalang oleh elemen konten (`relative z-10`).
  - Menambahkan penanganan `onerror` pada elemen `<img>` untuk menampilkan *placeholder* gambar jika file aset tidak ditemukan, mencegah elemen menjadi hilang atau patah.

#### 🎨 Gaya & Estetika (`app.css`)
- **Desain Ulang Hero Section**:
  - Mengganti warna `hero-glass-container` dari transparan menjadi biru tua (`bg-blue-950/40`) untuk menciptakan kontras yang lebih tajam dan mewah terhadap *background* foto yang cerah.
  - Menghapus *scrollbar* bawaan sistem (`scrollbar-hide`) secara global di seluruh tubuh halaman untuk estetika visual yang bersih.
  - **Modern Dual-Layer Drop Shadow**: Penggunaan teknik `.text-clean-readable` untuk menghadirkan tipografi tajam, estetik, dan mudah dibaca di atas background dengan tekstur ramai.
  - **Master Glass Containment**: Pembungkusan kelompok header, dropdown periode, filter divisi, dan tupoksi ke dalam single glass container (`bg-slate-900/60 backdrop-blur-md rounded-3xl`).
  - **Micro-interaction & Layout Fixes**: Meringkas format label periode menjadi versi modern (2025/26), serta membersihkan *whitespace/seam* di bawah header.

#### 🛡️ Admin Panel, Auth & Keamanan
- **Authentication Middleware**: Mengamankan seluruh grup rute `/admin` menggunakan middleware `auth`.
- **Credential System**: Penambahan halaman login (`/login`), `AuthController.php`, dan `AdminSeeder.php` untuk manajemen akun administrator.
- **Konsistensi Sidebar UI**: Menyamakan struktur `<nav>` di seluruh view admin (Dashboard, Submissions, Articles, Events, Members) lengkap dengan kontrol tombol Logout.

#### 💾 Backend, Arsitektur Data & CMS
- **Full Structural Persistence**: Migrasi seluruh data pengurus periode 2024/2025, 2025/2026 (34 anggota asli), dan 2026/2027 ke database via `StructureSeeder.php`.
- **Dual-Path Asset Logic**: Integrasi foto statis (`public/images/pengurus/`) dan foto dinamis (`storage/members/`) tanpa memutus fitur hover pose.
- **Admin Filter Periode**: Penambahan dropdown filter periode di `/admin/members` untuk efisiensi tabel pengurus.
- **Unifikasi Artikel (Hybrid Blog System)**: Penggabungan data artikel database dengan legacy `blog.json`, perbaikan kalkulasi `read_time`, dan otomatisasi URL slug unik.
- **File-Based Event Management**: Implementasi sistem CRUD penuh untuk `events.json` via `/admin/events`, termasuk update foto cover dan link Google Drive dokumentasi.

---

## [2.0.0] - 2026-08-30

### 🚀 Major Visual, Structural & Feature Overhaul

#### 🏛️ Modul Organisasi & Pengurus
- **Pemisahan Periode Layout**: Memisahkan logika layout struktur pengurus antara periode 2024–2025 (grid center) dan periode 2025–2026 hingga 2026–2027 (hierarki struktural lengkap Kepala Divisi di atas dan anggota di bawah).
- **Pembaruan Data Pengurus**: Menambahkan data lengkap struktur kepengurusan baru untuk periode 2026/2027 (Koordinator M. Daffa Athaya, BPH, PSDM, KOMWIRA, dan PPPM) serta merapikan data periode 2024/2025.
- **Asset Foto & Efek Hover**: Memperbaiki path foto sekunder/pose serta menyempurnakan animasi *hover* berganti foto pada pengurus periode aktif tanpa ada elemen yang patah.

#### 🌐 Navigasi & Tampilan Utama (`Navbar & Hero`)
- **Perubahan CTA Hero**: Mengubah tombol aksi utama (*Call to Action*) di bagian *hero* halaman utama dari "Lihat Struktural Organisasi" menjadi "About Us".
- **Rebranding Menu Hubungi Kami**: Mengganti nama menu "Hubungi Kami" menjadi **"Partisipasi"** sebagai pusat interaksi mahasiswa.
- **Modul Partisipasi & Interaksi**: Memindahkan dan mewadahi fitur-fitur interaktif baru seperti *voting pilkoor* dan *open recruitment* (oprec) ke dalam kanal Partisipasi.

#### 📄 Integrasi Konten & Halaman Statis
- **Integrasi Laman Informasi**: Memasukkan dan menyelaraskan data penting yang ditarik langsung dari laman informasi ke dalam struktur web.
- **Perombakan About & Prodi**: Merombak total narasi serta tata letak pada halaman profil organisasi (*About Unitas*) dan profil Program Studi agar tampil lebih tajam dan representatif.

#### 📰 Modul Blog & Artikel
- **Efek Hover Kartu Terkait**: Menambahkan animasi *hover* eksklusif (garis aksen biru dari atas, efek naik, dan bayangan *glow*) pada kartu "Artikel Terkait Lainnya" di halaman detail blog (`show.blade.php`).

#### 🛠️ Desain Sistem Global & Footer Profesional
- **Desain Sistem (`app.css`)**: Menambahkan kelas utilitas global untuk *glassmorphism* halus, *smooth scroll*, dan *scrollbar* minimalis yang konsisten di seluruh halaman.
- **Perombakan Total Footer**: 
  - Menghapus menu navigasi footer yang menumpuk.
  - Menyematkan ikon media sosial resmi berbasis SVG murni khusus untuk **Instagram, TikTok, dan YouTube**.
  - Mengaktifkan tautan langsung (*clickable*) ke nomor WhatsApp organisasi (`+6289638943275`) dan email resmi (`unitassi@unindra.ac.id`).
  - Memperbarui teks *copyright* menjadi `© 2025–2026 Unitas Sistem Informasi. All rights reserved.` serta merapikan struktur tata letaknya menggunakan fleksibilitas murni agar sejajar sempurna.

---

## [1.1.0] - 2026-08-29

### 🚀 Core Features Development & Data Updates

#### 🏛️ Pembaruan Struktur Pengurus
- **Data Pengurus 2025/2026**: Menambahkan data dan foto pengurus periode 2025/2026 pada Koordinator & BPH, PSDM, serta PPPM.
- **Manajemen Aset Foto**: Memperbarui path dan file gambar formal serta pose untuk anggota divisi yang sudah lengkap (divisi Komwira menyusul menunggu kelengkapan foto).

---

## [1.0.0] - 2026-08-29

### 🚀 Initial Release & Core Features Development

#### 🌐 Navigasi & Tampilan Utama
- **Navbar & Footer**: Pembuatan komponen navigasi utama bergaya kapsul/pill dengan dropdown interaktif berbasis Alpine.js.
- **Halaman Statis & Informasi**: Integrasi halaman profil Unitas SI, profil Program Studi Sistem Informasi, dan struktur organisasi.

#### 🏛️ Modul Informasi Kampus (`/informasi`)
- **Akademis & Kurikulum**: Halaman informasi KRS, alur pembayaran biaya kuliah, aturan akademik, serta daftar mata kuliah Prodi SI.
- **Denah Kampus**: Visualisasi peta lokasi Kampus A, B, dan C Unindra.
- **Pengambilan Atribut**: Informasi panduan dan jadwal lengkap pengambilan atribut mahasiswa.

#### 🎉 Modul Event & Dokumentasi (`/events`)
- **Daftar Kegiatan**: Sistem katalog program kerja Unitas SI lengkap dengan filter kategori, sorting (terbaru/terlama), dan paginasi *client-side*.
- **Detail Event & Galeri**: Halaman spesifik per event (`/events/{slug}`) memuat deskripsi lengkap dan galeri dokumentasi foto.

#### 📰 Modul Blog & Artikel (`/blog`)
- **Katalog Artikel**: Halaman daftar artikel dengan *search bar* instan, filter kategori, estimasi waktu baca, serta halaman detail postingan (`/blog/{slug}`).

#### 💬 Modul Kontak & Ruang Interaksi (`/kontak`)
- **Hubungi Kami**: Halaman informasi kanal resmi (Email Unitas, WhatsApp Official, dan lokasi Sekretariat).
- **Suara Mahasiswa (Aspirasi)**: Form interaktif pengiriman kritik, saran, dan keluhan mahasiswa dengan validasi input NPM wajib dan state sukses.
- **Tulis & Kirim Artikel**: Form submission draf tulisan mahasiswa yang memerlukan kurasi/persetujuan admin sebelum diterbitkan ke Blog.

#### ⏳ Modul Coming Soon & Perangkat Sistem
- **Halaman Coming Soon**: Desain placeholder bersih dan kontras untuk modul **Open Recruitment (`/oprec`)** dan **Sisformerch (`/shop`)**.
- **Dokumentasi & Konfigurasi**: Pembuatan file `ARCHITECTURE.md` dan `CHANGELOG.md`, serta konfigurasi `.gitignore` untuk proteksi file aset berskala besar.