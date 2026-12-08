@php
    $name = $field['name'];
    $batch = $batch ?? false;
    $value = $batch ? '' : old($name, $edit->{$name} ?? '');
    $value = is_scalar($value) ? $value : '';
    $inputClass = 'min-w-0 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900 focus:border-[#334EAC] focus:ring-[#334EAC]';
@endphp
<label class="grid min-w-0 content-start gap-1 text-sm font-semibold text-slate-700 {{ in_array($field['type'], ['dates', 'textarea'], true) ? 'sm:col-span-2' : '' }}">
    {{ $field['label'] }}
    @if ($field['type'] === 'select')
        <select @if ($batch) :name="`rows[${index}][{{ $name }}]`" x-model="row.values.{{ $name }}" :aria-invalid="!!row.errors.{{ $name }}" @else name="{{ $name }}" @if ($errors->workspaceEdit->has($name)) aria-invalid="true" @endif @endif @required($field['required'] ?? false) class="{{ $inputClass }}">
            @foreach ($field['options'] as $option => $label)
                <option value="{{ $option }}" @selected((string) $value === (string) $option)>{{ $label }}</option>
            @endforeach
        </select>
    @elseif (in_array($field['type'], ['dates', 'textarea'], true))
        <textarea @if ($batch) :name="`rows[${index}][{{ $name }}]`" x-model="row.values.{{ $name }}" :aria-invalid="!!row.errors.{{ $name }}" @else name="{{ $name }}" @if ($errors->workspaceEdit->has($name)) aria-invalid="true" @endif @endif rows="2" class="{{ $inputClass }}">{{ $value }}</textarea>
    @else
        <input type="{{ $field['type'] }}" @if ($batch) :name="`rows[${index}][{{ $name }}]`" x-model="row.values.{{ $name }}" :aria-invalid="!!row.errors.{{ $name }}" @else name="{{ $name }}" value="{{ $value }}" @if ($errors->workspaceEdit->has($name)) aria-invalid="true" @endif @endif @required($field['required'] ?? false) @if ($field['type'] === 'number') min="0" max="{{ $name === 'sks' ? 20 : 999999 }}" @endif class="{{ $inputClass }}">
    @endif
    @if ($batch)
        <span x-show="row.errors.{{ $name }}" x-text="row.errors.{{ $name }}" class="text-xs font-medium text-rose-300"></span>
    @else
        @error($name, 'workspaceEdit')<span class="text-xs font-medium text-rose-300">{{ $message }}</span>@enderror
    @endif
</label>
