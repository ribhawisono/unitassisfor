            <!-- Form Tambah Event -->
            <div class="w-full max-w-5xl mx-auto bg-white p-6 rounded-2xl border border-slate-200 shadow-xs space-y-4">
                <h2 class="text-base font-extrabold text-slate-800">Tambah Event Baru</h2>

                <form x-data="contentForm" data-content-draft @input="changed($event)" @change="changed($event)" @editor-dirty="dirty = true" @content-upload="uploads = Math.max(0, uploads + $event.detail)" @beforeunload.window="guardLeave($event)" @pageshow.window="submitting = false" @submit="handleSubmit($event)" action="{{ route('admin.events.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    <x-draft-recovery />
                    @csrf
            <p class="text-sm text-slate-600">Foto JPEG, JPG, PNG, atau WebP; maksimal 8 MB per berkas.</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">Nama Event *</label>
                            <input type="text" name="title" value="{{ old('title') }}" required placeholder="Contoh: AIMPACT 2026" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">Kategori *</label>
                            <select name="category" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                                <option value="Seminar" @selected(old('category') === 'Seminar')>Seminar</option>
                                <option value="Keakraban" @selected(old('category') === 'Keakraban')>Keakraban</option>
                                <option value="Organisasi" @selected(old('category') === 'Organisasi')>Organisasi</option>
                                <option value="Kaderisasi" @selected(old('category') === 'Kaderisasi')>Kaderisasi</option>
                                <option value="Pengabdian" @selected(old('category') === 'Pengabdian')>Pengabdian</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">Tanggal * (Format YYYY-MM-DD)</label>
                            <input type="date" name="date" value="{{ old('date') }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">Tampilan Tgl * (Misal: 28 Juni 2026)</label>
                            <input type="text" name="date_label" value="{{ old('date_label') }}" required placeholder="28 Juni 2026" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-slate-700">Ringkasan Singkat (Excerpt) *</label>
                        <input type="text" name="excerpt" value="{{ old('excerpt') }}" required placeholder="Seminar nasional seputar AI..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                    </div>

                    <div class="space-y-1">
                        <x-rich-editor :media="true" name="description" :value="''" label="Deskripsi kegiatan" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">Gambar Cover (Opsional)</label>
                            <input type="file" name="cover_image" accept=".jpeg,.jpg,.png,.webp" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2 text-xs font-medium">
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">ID atau tautan folder Google Drive (opsional)</label>
                            <input type="text" name="drive_folder_id" value="{{ old('drive_folder_id') }}" placeholder="Gunakan folder yang dapat dibuka publik" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                        </div>
                    </div>

                    @php($publicationStatus = old('status', 'published'))
                    <div x-data="{ publicationStatus: @js($publicationStatus) }" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div class="space-y-1">
                            <label for="status" class="text-xs font-bold text-slate-700">Status publikasi</label>
                            <select id="status" name="status" x-model="publicationStatus" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                                <option value="published" @selected($publicationStatus === 'published')>Terbitkan Langsung</option>
                                <option value="draft" @selected($publicationStatus === 'draft')>Simpan sebagai Draft</option>
                                <option value="scheduled" @selected($publicationStatus === 'scheduled')>Jadwalkan Tayang</option>
                            </select>
                        </div>
                        <div x-show="publicationStatus === 'scheduled'" x-cloak class="space-y-1">
                            <label for="published_at" class="text-xs font-bold text-slate-700">Tanggal dan waktu tayang ({{ config('app.timezone') }})</label>
                            <input id="published_at" type="datetime-local" name="published_at" value="{{ old('published_at', null) }}" :required="publicationStatus === 'scheduled'" :disabled="publicationStatus !== 'scheduled'" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                        </div>
                    </div>

                    <button :disabled="submitting || uploads > 0" :aria-busy="submitting || uploads > 0" type="submit" class="px-6 py-2.5 bg-[#334EAC] hover:bg-[#334EAC] text-white font-bold rounded-xl text-xs transition-all"><svg x-cloak x-show="submitting || uploads > 0" aria-hidden="true" class="inline-block mr-2 h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3a9 9 0 1 1-9 9"/></svg>
                        + Simpan Event
                    </button>
                </form>
            </div>
