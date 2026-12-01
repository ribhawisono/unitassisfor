@props(['name', 'value' => '', 'label' => 'Isi', 'placeholder' => 'Mulai menulis di sini…', 'id' => null, 'media' => false, 'public' => false])
@php
    $editorId = $id ?? 'rich-'.Illuminate\Support\Str::uuid();
    $submitted = old($name, $value);
    $html = \App\Support\ArticleHtml::sanitize(is_string($submitted) ? $submitted : '');
@endphp
<div {{ $attributes->class(['rich-editor min-w-0', 'rich-editor-public' => $public]) }} x-data="richEditor(@js($html), { uploadUrl: @js($media && auth()->user()?->can('access-admin') ? route('admin.media.upload') : null) })" x-modelable="value">
    <label x-ref="label" id="{{ $editorId }}-label" for="{{ $editorId }}-field" class="mb-2 block text-sm font-semibold text-slate-700">{{ $label }}</label>
    <div x-ref="canvas" id="{{ $editorId }}" data-placeholder="{{ $placeholder }}" class="bg-white rounded-b-xl border-slate-300 focus-within:border-[#334EAC]"></div>
    <input x-ref="upload" type="file" hidden multiple data-inline-upload accept=".jpg,.jpeg,.png,.webp" @change="uploadFiles(Array.from($event.target.files))" aria-label="Pilih foto sisipan">
    <textarea data-editor-field x-ref="field" x-show="!ready" id="{{ $editorId }}-field" name="{{ $name }}" rows="14" placeholder="{{ $placeholder }}" class="{{ $public ? 'min-h-[350px]' : 'min-h-[450px]' }} w-full rounded-xl border border-slate-300 p-4 text-base">{{ $html }}</textarea>
    @error($name)<p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
</div>
