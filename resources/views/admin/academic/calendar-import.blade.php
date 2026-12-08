@php
    $prompt = <<<'PROMPT'
Baca foto surat edaran Rektor Universitas Indraprasta PGRI. Kembalikan hanya JSON valid mengikuti contoh. Salin semua agenda sesuai urutan dan semester pada surat. Gunakan Gasal atau Genap, tahun akademik YYYY/YYYY, serta tanggal ISO YYYY-MM-DD atau YYYY-MM-DD/YYYY-MM-DD untuk rentang tanggal. Bila surat hanya mencantumkan bulan, gunakan YYYY-MM atau YYYY-MM/YYYY-MM tanpa menambahkan hari. Salin keterangan dan catatan kaki persis dari sumber. Gunakan null bila tidak ada. Jika tanggal tidak terbaca atau ambigu, minta klarifikasi tanpa menebak.
{
  "tahun_akademik": "2026/2027",
  "catatan_kaki": "*Ujian Pengendali Mutu (UPM) susulan sesuai dengan syarat dan ketentuan yang berlaku.",
  "items": [
    {"semester":"Gasal","no":1,"tanggal":"2026-09-01/2026-09-04","kegiatan":"Pengisian KRS","keterangan":"4 Hari"},
    {"semester":"Genap","no":1,"tanggal":"2027-03-01","kegiatan":"Awal perkuliahan","keterangan":null},
    {"semester":"Genap","no":2,"tanggal":"2027-01/2027-02","kegiatan":"Registrasi","keterangan":null},
    {"semester":"Genap","no":3,"tanggal":"2027-08","kegiatan":"Libur akademik","keterangan":null}
  ]
}
PROMPT;
@endphp
<dialog x-ref="importDialog" aria-labelledby="calendar-import-title" class="m-auto w-[min(36rem,94vw)] rounded-2xl border border-slate-200 bg-white p-6 shadow-xl backdrop:bg-slate-900/45"
        x-init="if (@js($errors->has('calendar_json') || $errors->has('mode'))) $el.showModal()">
    <form method="post" action="{{ route('admin.calendar.import') }}" class="space-y-4" x-data="{
        feedback: '',
        async copyTemplate() {
            try {
                await this.$writeClipboard(@js($prompt));
                this.feedback = 'Berhasil tersalin';
            } catch {
                this.$refs.prompt.open = true;
                this.feedback = 'Pilih dan salin teks template.';
            }
        }
    }">
        @csrf
        <h2 id="calendar-import-title" class="text-lg font-bold text-slate-900">Import JSON Kalender Akademik</h2>
        <p class="text-sm text-slate-600">Sertakan foto surat edaran bersama prompt, lalu periksa tanggal dan agenda sebelum mengimpor. Agenda yang diimpor langsung terbit.</p>
        <button type="button" class="admin-secondary" @click="copyTemplate()">Salin Template JSON &amp; Prompt AI</button>
        <span role="status" class="text-sm text-slate-600" x-text="feedback"></span>
        <details x-ref="prompt"><summary class="cursor-pointer text-sm text-[#334EAC]">Lihat template</summary><pre class="mt-2 whitespace-pre-wrap break-words text-xs">{{ $prompt }}</pre></details>
        <label class="grid gap-2 text-sm font-semibold">JSON kalender
            <textarea name="calendar_json" rows="7" required class="rounded-xl border border-slate-200 p-3 font-mono text-sm">{{ old('calendar_json') }}</textarea>
        </label>
        @error('calendar_json')<p role="alert" class="text-sm text-rose-300">{{ $message }}</p>@enderror
        <label class="grid gap-2 text-sm font-semibold">Metode impor
            <select name="mode" class="admin-control">
                <option value="append">Tambahkan ke data yang ada</option>
                <option value="replace" @selected(old('mode') === 'replace')>Timpa data tahun akademik ini</option>
            </select>
        </label>
        <p class="text-sm text-slate-600">Opsi timpa mengganti seluruh agenda kedua semester pada tahun yang tercantum di JSON.</p>
        <div class="flex justify-end gap-2">
            <button type="button" class="admin-secondary" @click="$refs.importDialog.close()">Batal</button>
            <button class="admin-primary">Import JSON</button>
        </div>
    </form>
</dialog>
