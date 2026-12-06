<x-admin-layout>
    <x-slot:head><title>Jadwal Ujian</title></x-slot:head>
    <h1 class="text-3xl font-black">Jadwal Ujian</h1>
    @if (session('success')) <p role="status">{{ session('success') }}</p> @endif
    <form action="{{ route('admin.exams.import') }}" method="post" enctype="multipart/form-data" class="my-6 grid gap-4 rounded-2xl border border-slate-200 bg-white p-5">
        @csrf
        <h2 class="text-xl font-bold">Import JSON</h2>
        @foreach ($errors->all() as $message) <p role="alert">{{ $message }}</p> @endforeach
        <label>Tempel JSON<textarea class="block w-full rounded-xl border p-3" rows="5" name="json">{{ old('json') }}</textarea></label>
        <label>Atau unggah berkas JSON <input type="file" name="file" accept=".json,application/json"></label>
        <label><input type="checkbox" name="replace_existing" value="1" @checked(old('replace_existing'))> Timpa jadwal lama untuk periode &amp; jenis ujian yang sama</label>
        <button class="justify-self-start rounded-xl bg-[#334EAC] px-4 py-2 text-white">Import JSON</button>
    </form>
    <form class="flex gap-3"><label>Jenis ujian <select name="jenis"><option value="">Semua</option>
        @foreach (\App\Models\ExamSchedule::TYPES as $type)<option @selected(request('jenis') === $type)>{{ $type }}</option>@endforeach
    </select></label><button class="underline">Terapkan</button></form>
    <ul class="my-4 divide-y">
        @forelse ($exams as $exam)
        <li class="flex flex-wrap items-center justify-between gap-2 py-3">
            <div><strong>{{ $exam->kdmk }} · {{ $exam->mata_kuliah }}</strong><p>{{ $exam->jenis_ujian }} · {{ $exam->semester }} {{ $exam->tahun_akademik }} · {{ $exam->kategori_kelas }} · {{ $exam->tanggal?->format('d/m/Y') }}</p></div>
            <form method="post" action="{{ route('admin.exams.destroy', $exam) }}" onsubmit="return confirm('Hapus jadwal ujian ini?')">@csrf @method('DELETE')<button class="text-red-700">Hapus</button></form>
        </li>
        @empty <li>Belum ada jadwal ujian.</li> @endforelse
    </ul>
    {{ $exams->links() }}
</x-admin-layout>
