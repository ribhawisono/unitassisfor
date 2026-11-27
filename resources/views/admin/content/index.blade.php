@php
$defaults = collect($fields)->mapWithKeys(fn($label,$key)=>[$key => $key==='is_published' ? true : (in_array($key,['semester']) ? 1 : (str_ends_with($key,'_sks') || $key==='sort_order' ? 0 : ''))])->all();
$initial = array_merge($defaults, (array)($edit ?? []), old());
if (array_key_exists('is_published', $initial)) $initial['is_published'] = (bool) (int) $initial['is_published'];
@endphp
<x-admin-layout>
<div x-data="{ form: {{ Illuminate\Support\Js::from($initial) }}, editing: {{ Illuminate\Support\Js::from($edit?->id ?? old('_edit')) }}, open(row=null) { this.form = row ? {...row} : {{ Illuminate\Support\Js::from($defaults) }}; this.editing=row?.id ?? null; this.$refs.modal.showModal(); } }" x-init="{{ ($errors->any() || $edit) ? '$refs.modal.showModal()' : '' }}" class="min-w-0 space-y-5">
<header class="flex flex-wrap items-center justify-between gap-3"><h1 class="text-2xl font-black">{{ $title }}</h1><button type="button" @click="open()" class="inline-flex items-center gap-2 rounded-lg bg-[#334EAC] px-4 py-3 text-white"><svg class="h-4 w-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>Tambah</button></header>
@if(session('success'))<p role="status" class="rounded-lg bg-emerald-50 p-3 text-emerald-800">{{ session('success') }}</p>@endif
@if($kind==='campuses')<a class="inline-block text-sm font-semibold text-[#334EAC] underline" href="{{ route('admin.content.index','facilities') }}">Kelola fasilitas kampus</a>@endif
@if($kind==='attributes')<div class="flex gap-4 text-sm font-semibold text-[#334EAC]"> <a class="underline" href="{{ route('admin.content.index','steps') }}">Kelola tahapan</a><a class="underline" href="{{ route('admin.content.index','attribute-faqs') }}">Kelola FAQ atribut</a></div>@endif
@if($kind==='courses')<form method="GET"><label class="text-sm font-semibold">Semester <select name="semester" class="rounded-lg border p-2"><option value="">Semua</option>@foreach(range(1,8) as $n)<option value="{{ $n }}" @selected(request('semester')==$n)>{{ $n }}</option>@endforeach</select></label><button class="ml-2 rounded-lg border px-3 py-2">Filter</button></form>@endif
<div class="max-w-full overflow-x-auto rounded-xl border bg-white" role="region" aria-label="Tabel {{ $title }}" tabindex="0"><table class="w-full min-w-[720px] text-left text-sm"><thead class="bg-slate-50"><tr><th class="p-4">Data</th><th class="p-4">Detail</th><th class="p-4">Tindakan</th></tr></thead><tbody>
@forelse($rows as $row)<tr class="border-t"><td class="p-4 font-semibold">{{ $row->name ?? $row->title ?? $row->question }}</td><td class="max-w-sm break-words p-4">@if($kind==='courses')Semester {{ $row->semester }} · {{ $row->code }} · {{ $row->total_sks }} SKS @else {{ $row->address ?? $row->description ?? $row->answer ?? '' }} @endif @if(isset($row->is_published))<span class="block text-xs text-slate-500">{{ $row->is_published ? 'Terbit' : 'Draf' }}</span>@endif</td><td class="p-4"><a href="{{ route('admin.content.index',['kind'=>$kind,'edit'=>$row->id]) }}" @click.prevent="open({{ Illuminate\Support\Js::from($row) }})" class="text-[#334EAC] underline">Edit</a><form method="POST" action="{{ route('admin.content.delete',[$kind,$row->id]) }}" onsubmit="return confirm('Hapus data ini beserta data terkait?')">@csrf @method('DELETE')<button class="mt-2 text-red-700 underline">Hapus</button></form></td></tr>@empty<tr><td colspan="3" class="p-6 text-slate-600">Belum ada data. Gunakan Tambah untuk membuat data pertama.</td></tr>@endforelse
</tbody></table></div>{{ $rows->links() }}
<dialog x-ref="modal" @click.self="$el.close()" class="m-auto max-h-[90vh] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 backdrop:bg-slate-950/60" aria-labelledby="content-form-title">
<h2 id="content-form-title" class="mb-4 text-xl font-bold" x-text="editing ? 'Edit {{ $title }}' : 'Tambah {{ $title }}'"></h2>
@if($errors->any())<ul role="alert" class="mb-4 text-sm text-red-700">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
<form method="POST" :action="editing ? '{{ url('/admin/content/'.$kind) }}/'+editing : '{{ route('admin.content.store',$kind) }}'" class="grid min-w-0 gap-4 sm:grid-cols-2">@csrf<input type="hidden" name="_method" value="PUT" :disabled="!editing"><input type="hidden" name="_edit" :value="editing">
@foreach($fields as $key=>$label)
@if($key==='is_published')<label class="inline-flex items-center gap-2 sm:col-span-2"><input type="hidden" name="is_published" value="0"><input type="checkbox" name="is_published" value="1" x-model="form.is_published">{{ $label }}</label>
@else<label class="grid min-w-0 gap-1 text-sm font-semibold">{{ $label }}
@if(isset($choices[$key]))<select name="{{ $key }}" x-model="form.{{ $key }}" required class="min-w-0 rounded-lg border p-3"><option value="">Pilih</option>@foreach($choices[$key] as $value=>$text)<option value="{{ $value }}">{{ $text }}</option>@endforeach</select>
@elseif($key==='semester')<select name="semester" x-model="form.semester" class="rounded-lg border p-3">@foreach(range(1,8) as $n)<option>{{ $n }}</option>@endforeach</select>
@elseif(in_array($key,['description','answer','address']))<textarea name="{{ $key }}" x-model="form.{{ $key }}" rows="4" class="min-w-0 rounded-lg border p-3"></textarea>
@else<input name="{{ $key }}" x-model="form.{{ $key }}" type="{{ str_ends_with($key,'_sks') || $key==='sort_order' ? 'number' : 'text' }}" class="min-w-0 rounded-lg border p-3">@endif
</label>@endif
@endforeach
<footer class="flex justify-end gap-3 sm:col-span-2"><button type="button" @click="$refs.modal.close()" class="rounded-lg border px-4 py-2">Batal</button><button class="rounded-lg bg-[#334EAC] px-4 py-2 text-white">Simpan</button></footer></form></dialog>
</div></x-admin-layout>
