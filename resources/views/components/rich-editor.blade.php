@props(['name', 'value' => '', 'label' => 'Isi', 'placeholder' => 'Mulai menulis di sini…', 'id' => null])
@php
    $editorId = $id ?? 'rich-'.Illuminate\Support\Str::uuid();
    $submitted = old($name, $value);
    $html = \App\Support\ArticleHtml::sanitize(is_string($submitted) ? $submitted : '');
@endphp
<div {{ $attributes->class(['rich-editor min-w-0']) }} x-data="richEditor(@js($html))" x-modelable="value">
    <label x-ref="label" id="{{ $editorId }}-label" for="{{ $editorId }}-field" class="mb-2 block text-sm font-semibold text-slate-700">{{ $label }}</label>
    <div x-ref="canvas" id="{{ $editorId }}" data-placeholder="{{ $placeholder }}" class="bg-white rounded-b-xl border-slate-300 focus-within:border-[#334EAC]"></div>
    <textarea x-ref="field" x-show="!ready" id="{{ $editorId }}-field" name="{{ $name }}" rows="14" placeholder="{{ $placeholder }}" class="min-h-[380px] w-full rounded-xl border border-slate-300 p-4 text-base">{{ $html }}</textarea>
    @error($name)<p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
</div>
