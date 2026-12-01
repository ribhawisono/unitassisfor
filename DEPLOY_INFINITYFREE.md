# Deploy Web Unitas SI 3.7.0 di InfinityFree

## 1. Siapkan rilis di PC atau laptop

- Pakai versi PHP InfinityFree yang kompatibel dengan `composer.lock` (minimal PHP 8.2), beserta ekstensi PDO MySQL, DOM, Fileinfo, Mbstring, OpenSSL, dan GD. Jalankan `composer install --no-dev --optimize-autoloader` dengan versi PHP yang sesuai.
- Jalankan `npm ci` dan `npm run build`. Sertakan `public/build/manifest.json` serta semua aset hasil build saat mengunggah rilis.
- Dari PC dengan basis data sumber dan media aslinya, jalankan `php artisan content:snapshot`. Tinjau JSON dan media sebelum menyimpan keduanya di GitHub. Laptop dapat mengambil revisi yang sama, menjalankan migrasi, lalu memulihkan dengan `php artisan db:seed --class=ContentSnapshotSeeder`.
- Snapshot menyertakan konten CMS yang sudah tayang, jadwal periode terbit dan arsipnya, serta media yang ditemukan pada disk publik. Media yang dirujuk tetapi hilang dari PC sumber perlu dipulihkan di PC tersebut sebelum mengekspor ulang.
- Untuk beberapa cadangan lokal, buat direktori tersendiri per snapshot. Perintah `php artisan content:snapshot --path=../cadangan/2026-12-01/content_snapshot.json` memakai folder `media/` di sebelah JSON dan membersihkan berkas lama dari folder media tersebut. Simpan Aspirasi, kiriman artikel yang belum terbit, dan ZIP modul melalui cadangan terpisah yang aksesnya terbatas. Ekspor serah terima mencatat metadata modul. Salin berkas ZIP dari disk hosting secara terpisah.

## 2. Buat basis data dan akun admin

1. Buat basis data MySQL melalui panel InfinityFree. Catat **MySQL Host Name**, **Database Name**, **User Name**, dan kata sandinya. Gunakan nama lengkap dengan prefiks akun sesuai panel.
2. Untuk pemasangan baru tanpa terminal hosting, buat basis data **MySQL atau MariaDB lokal yang kosong** dengan versi server yang kompatibel. Arahkan konfigurasi Laravel lokal ke basis data persiapan itu, lalu jalankan:

   ```bash
   php artisan migrate --force
   php artisan unitas:grant-admin admin@example.com
   ```

   Ganti alamat contoh dengan alamat admin. Ekspor skema dan data basis data persiapan melalui phpMyAdmin lokal, termasuk tabel `migrations` dan baris admin di tabel `users`. Impor berkas SQL ke basis data InfinityFree melalui phpMyAdmin hosting. Untuk pembaruan, buat cadangan basis data hosting dan terapkan migrasi yang belum tercatat pada salinan MySQL lokal terlebih dahulu. Bawa perubahan skema dan entri migrasinya ke hosting melalui phpMyAdmin. Jika hosting menyediakan terminal, jalankan `php artisan migrate --force` langsung di sana.
3. Periksa bahwa basis data hosting memuat tabel `migrations`, `users`, `sessions`, `cache`, dan tabel konten. Simpan berkas SQL di luar `htdocs/`.

## 3. Unggah struktur Laravel ke `htdocs/`

Unggah **isi akar proyek** ke `htdocs/` melalui FTP atau pengelola berkas. Pertahankan `app/`, `bootstrap/`, `config/`, `data/`, `database/`, `public/`, `resources/`, `routes/`, `storage/`, dan `vendor/` pada posisi aslinya. Sertakan `.htaccess` akar dan `public/.htaccess`, serta `database/seeders/data/content_snapshot.json` dan isi folder `media/` sesuai rilis. Aktifkan tampilan berkas tersembunyi untuk memeriksa kedua `.htaccess`. Lewati `.git/`, `node_modules/`, dan artefak pengembangan. Aktifkan HTTPS untuk domain dan pastikan PHP bisa menulis ke `storage/` dan `bootstrap/cache/`. Siapkan subfolder `storage/framework/cache/data`, `storage/framework/sessions`, `storage/framework/views`, `storage/logs`, dan `storage/app/public`.

Buat `htdocs/.env` dari `.env.example` dan isi nilai khusus hosting. Untuk proyek baru, hasilkan kunci dari terminal lokal dengan `php artisan key:generate --show` di salinan persiapan. Pada pembaruan situs, gunakan kembali `APP_KEY` produksi. Simpan semua kredensial di konfigurasi hosting.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.example
APP_KEY=base64:ISI_KUNCI_APLIKASI

DB_CONNECTION=mysql
DB_HOST=HOST_MYSQL_DARI_PANEL
DB_PORT=3306
DB_DATABASE=NAMA_DATABASE_LENGKAP
DB_USERNAME=NAMA_USER_MYSQL_LENGKAP
DB_PASSWORD="KATA_SANDI_MYSQL"
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
```

Unggah tanpa cache konfigurasi lokal. Bila cache konfigurasi dari unggahan lama masih ada, hapus `bootstrap/cache/config.php` melalui pengelola berkas agar Laravel membaca `.env` produksi. Aturan `.htaccess` di akar melayani aset dari `public/` dan meneruskan media publik ke Laravel. Instalasi ini dapat berjalan tanpa `php artisan storage:link`.

## 4. Pulihkan dan periksa rilis

1. Buka `/login`, masuk sebagai admin, lalu buka `/admin/settings`.
2. Pada kartu **Pulihkan Snapshot Konten**, periksa versi, waktu ekspor (WIB), jumlah data, dan jumlah media. Klik **Pulihkan Snapshot Konten**, baca konfirmasi, lalu pilih **Pulihkan Konten**. Laravel memperbarui baris yang cocok dan menyalin media ke `storage/app/public/`. Cadangkan perubahan yang dibuat langsung di hosting sebelum mengulangi pemulihan.
3. Periksa ringkasan jumlah data dan media, lalu buka Beranda, **Cek Jadwal Kelas**, Blog, Kegiatan, dan satu foto yang dipulihkan. Periksa juga bahwa `/.env`, `/database/seeders/data/content_snapshot.json`, dan direktori internal mengembalikan akses ditolak.
4. Untuk sinkronisasi berikutnya, unggah JSON dan folder media dari commit yang sama dan bersihkan berkas media paket unggahan lama yang sudah tidak tercantum sebelum menekan tombol pemulihan.
