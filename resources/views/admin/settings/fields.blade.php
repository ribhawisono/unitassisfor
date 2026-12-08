@if(array_is_list($fields))
    <div data-settings-list data-prefix="{{ $prefix }}" class="min-w-0 space-y-3">
        <div data-list-rows class="space-y-3">
            @foreach($fields as $index=>$row)
                <div data-list-row class="space-y-3 rounded-lg border border-slate-200 p-3">
                    @include('admin.settings.fields',['fields'=>$row,'defaults'=>$defaults[$index] ?? $defaults[0] ?? [],'prefix'=>$prefix.'['.$index.']','fieldId'=>$fieldId.'-'.$index])
                    <button type="button" data-remove-row class="text-sm text-rose-300 underline">Hapus baris</button>
                </div>
            @endforeach
        </div>
        <template data-list-template>
            <div data-list-row class="space-y-3 rounded-lg border border-slate-200 p-3">
                @if(isset($defaults[0]))
                    @include('admin.settings.fields',['fields'=>$defaults[0],'defaults'=>$defaults[0],'prefix'=>$prefix.'[__ROW__]','fieldId'=>$fieldId.'-__ROW__'])
                @endif
                <button type="button" data-remove-row class="text-sm text-rose-300 underline">Hapus baris</button>
            </div>
        </template>
        @if(isset($defaults[0]))<button type="button" data-add-row class="rounded-lg border border-[#334EAC] px-3 py-2 text-sm font-semibold text-[#334EAC]">Tambah baris</button>@endif
    </div>
@else
    @foreach($fields as $name=>$value)
        @php($id = $fieldId.'-'.$name)
        @if(is_array($value))
            <fieldset class="min-w-0 space-y-3 rounded-lg border border-slate-200 p-3">
                <legend class="px-1 text-sm font-semibold">{{ ['slides'=>'Hero Slides','links'=>'Tautan Footer','stats'=>'Statistik Profil','navigation'=>'Item Navigasi'][$name] ?? ucwords(str_replace('_',' ',(string)$name)) }}</legend>
                @include('admin.settings.fields',['fields'=>$value,'defaults'=>$defaults[$name] ?? [],'prefix'=>$prefix.'['.$name.']','fieldId'=>$id])
            </fieldset>
        @elseif(is_bool($value) || $name === 'coming_soon')
            <label for="{{ $id }}" class="block text-sm font-semibold">Coming Soon</label>
            <select id="{{ $id }}" name="{{ $prefix }}[{{ $name }}]" class="w-full rounded-lg border border-slate-300 p-3"><option value="1" @selected($value)>ON — Tampilkan pengumuman</option><option value="0" @selected(!$value)>OFF — Buka tujuan resmi</option></select>
        @else
            <label for="{{ $id }}" class="block text-sm font-semibold">{{ ['slides'=>'Hero Slides','links'=>'Tautan Footer','stats'=>'Statistik Profil','navigation'=>'Item Navigasi'][$name] ?? ucwords(str_replace('_',' ',(string)$name)) }}</label>
            <textarea id="{{ $id }}" name="{{ $prefix }}[{{ $name }}]" rows="{{ strlen((string)$value)>120 ? 4 : 2 }}" class="block w-full min-w-0 rounded-lg border border-slate-300 p-3 text-sm">{{ $value }}</textarea>
        @endif
    @endforeach
@endif
