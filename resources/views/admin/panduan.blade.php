<x-admin-layout>
    <div class="mx-auto max-w-4xl space-y-6">
        <header class="space-y-2">
            <h1 class="text-2xl font-black text-slate-900 sm:text-3xl">Panduan Admin</h1>
            <p class="text-sm leading-relaxed text-slate-600">SOP harian dan serah terima pengurus Unitas Sistem Informasi.</p>
        </header>

        <div class="space-y-3">
            <details open class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
                <summary class="cursor-pointer font-bold text-[#334EAC]">Menulis dan menjadwalkan konten</summary>
                <ol class="mt-4 list-decimal space-y-3 ps-5 text-sm leading-relaxed text-slate-700">
                    <li>Buka <a class="font-semibold text-[#334EAC] underline" href="{{ route('admin.articles') }}">Artikel</a>, <a class="font-semibold text-[#334EAC] underline" href="{{ route('admin.events') }}">Event</a>, atau <a class="font-semibold text-[#334EAC] underline" href="{{ route('admin.informasi') }}">Informasi</a>. Tulis judul yang jelas, ringkasan singkat, dan isi lengkap. Periksa kategori, tanggal, dan tautan.</li>
                    <li>Gunakan JPG, PNG, atau WebP. Perkecil resolusi dan kompres sebelum mengunggah. Batas foto artikel dan event adalah 8 MB per berkas. Lampiran informasi maksimal 2 MB. Pilih ulang berkas jika formulir perlu dipulihkan dari draft lokal.</li>
                    <li>Pilih <strong>Draft</strong> untuk menyimpan tanpa publikasi, <strong>Scheduled</strong> untuk memilih tanggal dan jam tayang WIB, atau <strong>Published</strong> untuk menerbitkan langsung. Aktifkan juga tombol tampil pada Informasi agar dapat tayang.</li>
                    <li>Simpan, lalu buka <strong>Lihat</strong> atau <strong>Lihat di Web</strong>. Konten yang belum tayang menampilkan pemberitahuan Pratinjau Admin. Periksa hasilnya di layar ponsel sebelum publikasi.</li>
                </ol>
            </details>

            <details class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
                <summary class="cursor-pointer font-bold text-[#334EAC]">Mengelola proker, event, dan kiriman mahasiswa</summary>
                <ol class="mt-4 list-decimal space-y-3 ps-5 text-sm leading-relaxed text-slate-700">
                    <li>Catat proker di <a class="font-semibold text-[#334EAC] underline" href="{{ route('admin.events') }}">Kelola Event</a>. Isi tanggal, uraian kegiatan, foto sampul, dan tautan folder dokumentasi Google Drive jika tersedia. Periksa hak akses folder sebelum membagikan tautannya.</li>
                    <li>Buka <a class="font-semibold text-[#334EAC] underline" href="{{ route('admin.submissions') }}">Kurasi Artikel</a> untuk meninjau tulisan dan foto yang dikirim mahasiswa melalui formulir publik. Periksa kelengkapan, izin publikasi foto, dan informasi pribadi yang tampak.</li>
                    <li>Setujui kiriman yang siap terbit. Hubungi pengirim jika ada informasi yang perlu dikonfirmasi. Penolakan menghentikan publikasi dan menghapus foto dari kiriman, jadi pastikan keputusan sebelum mengonfirmasi.</li>
                </ol>
            </details>

            <details class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
                <summary class="cursor-pointer font-bold text-[#334EAC]">Menindaklanjuti dan mengarsipkan Aspirasi</summary>
                <ol class="mt-4 list-decimal space-y-3 ps-5 text-sm leading-relaxed text-slate-700">
                    <li>Buka <a class="font-semibold text-[#334EAC] underline" href="{{ route('admin.aspirasi') }}">Aspirasi Mahasiswa</a>, lalu pilih <strong>Review Isi</strong>. Rangkum masalah, tetapkan penanggung jawab, dan catat tindak lanjut di catatan internal pengurus.</li>
                    <li>Klik <strong>Tandai Sudah Ditinjau</strong> setelah pesan ditinjau. Gunakan status <strong>Ditinjau</strong> untuk menemukan kembali catatan lama di kotak masuk.</li>
                    <li>Simpan catatan dan ekspor serah terima di tempat dengan akses terbatas. Hormati pilihan anonim. Gunakan <strong>Hapus Aspirasi</strong> hanya untuk penghapusan permanen yang sudah disepakati pengurus.</li>
                </ol>
            </details>

            <details class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
                <summary class="cursor-pointer font-bold text-[#334EAC]">Pergantian periode, arsip, dan cadangan data</summary>
                <ol class="mt-4 list-decimal space-y-3 ps-5 text-sm leading-relaxed text-slate-700">
                    <li>Sebelum pergantian, unduh ekspor serah terima melalui <a class="font-semibold text-[#334EAC] underline" href="{{ route('admin.settings') }}">Pengaturan Website</a>. Simpan salinan basis data dan berkas media di lokasi terpisah dengan akses terbatas.</li>
                    <li>Buat periode baru di <a class="font-semibold text-[#334EAC] underline" href="{{ route('admin.periods') }}">Periode Kepengurusan</a>. Salin penugasan divisi bila diperlukan, periksa tanggal pergantian, lalu klik <strong>Jadikan Periode Aktif</strong> saat serah terima. Tambahkan pengurus baru di <a class="font-semibold text-[#334EAC] underline" href="{{ route('admin.members') }}">Kelola Pengurus</a>.</li>
                    <li>Periode sebelumnya tetap dapat dibaca. Untuk koreksi yang disepakati, pilih periode tersebut, klik <strong>Buka Kunci untuk Koreksi</strong>, simpan perubahan, lalu klik <strong>Kunci Kembali Arsip</strong>.</li>
                    <li>Di PC sumber, jalankan <code>php artisan content:snapshot</code>. Sertakan <code>database/seeders/data/content_snapshot.json</code> dan folder <code>database/seeders/data/media/</code> saat mengirim perubahan ke GitHub atau mengunggah rilis ke hosting.
                        <p class="mt-2">Di laptop, jalankan <code>php artisan db:seed --class=ContentSnapshotSeeder</code>. Di hosting, buka <a class="font-semibold text-[#334EAC] underline" href="{{ route('admin.settings') }}">Pengaturan Website</a>, periksa versi, tanggal, dan jumlah data, lalu pilih <strong>Pulihkan Snapshot Konten</strong> dan konfirmasi. Periksa laporan jumlah data dan media setelah pemulihan.</p>
                        <p class="mt-2">Snapshot berisi konten publik, arsip jadwal akademik, dan media yang dirujuk. Cadangkan basis data dan simpan Aspirasi, kiriman artikel yang belum terbit, serta ZIP modul perkuliahan secara terpisah dari snapshot Git.</p>
                    </li>
                </ol>
            </details>
        </div>
    </div>
</x-admin-layout>
