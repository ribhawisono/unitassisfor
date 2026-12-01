# Aturan Engineering Web Unitas SI

- Jangan pernah memindai atau membaca isi `vendor/`, `node_modules/`, `storage/`, atau `public/build/`. Batasi pembacaan pada file yang relevan dan patuhi daftar file yang diizinkan pengguna.
- Semua pesan validasi, label, dan toast yang terlihat pengguna wajib memakai bahasa Indonesia yang alami, jelas, dan tanpa emoji dekoratif.
- Pertahankan kompatibilitas Laravel 12 dengan Windows Laragon dan shared hosting. Pemrosesan gambar hanya menggunakan PHP GD; jangan bergantung pada ImageMagick, executable gambar eksternal, atau perintah shell untuk mengolah gambar. Periksa dukungan ekstensi dan tangani EXIF yang tidak tersedia tanpa fatal error.
- Gunakan filesystem/storage dan routing standar Laravel, path portabel, validasi unggahan server-side, serta sanitasi rich HTML melalui `App\Support\ArticleHtml`.
- Selama iterasi, jalankan tes terarah dengan `php artisan test --filter=...`. Jalankan seluruh `php artisan test` hanya sekali pada akhir fase. Laporkan hasil nyata atau kendala lingkungan; jangan mengklaim pemeriksaan yang tidak dijalankan.
- Commit perubahan pada akhir setiap fase di feature branch yang sedang aktif. Jangan pernah menjalankan `git push` atau `git tag`. Jangan memasukkan perubahan pengguna yang tidak terkait fase ke dalam commit.
- Jangan mengubah struktur `resources/views/structure.blade.php` atau `resources/views/components/structure.blade.php`. Pertahankan Royal Blue `#334EAC`, Minimalist White, Plus Jakarta Sans, dan ikon SVG.
- Akhiri pekerjaan dengan laporan ringkas berisi file yang berubah, alasan perubahan, hasil verifikasi, dan commit. Audit read-only tidak boleh mengubah implementasi; buat hanya artefak yang secara eksplisit diminta.
