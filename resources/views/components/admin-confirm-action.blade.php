@props(['action', 'heading', 'item', 'consequence', 'method' => 'DELETE', 'trigger' => 'Hapus', 'confirm' => 'Hapus Permanen', 'archiveUnlocked' => false])

@php($dialogId = 'confirm-'.Illuminate\Support\Str::uuid())

<form x-data method="POST" action="{{ $action }}" class="inline-block">
    @csrf
    @if ($archiveUnlocked)<input type="hidden" name="unlock_archive" value="1">@endif
    @if ($method !== 'POST')
        @method($method)
    @endif
    <button type="button" x-ref="trigger" @click="$refs.confirmation.showModal()" aria-haspopup="dialog"
            {{ $attributes->class('cursor-pointer px-3 py-1.5 font-bold') }}>{{ $trigger }}</button>

    <dialog x-ref="confirmation" @close="$refs.trigger.focus()"
            aria-labelledby="{{ $dialogId }}-title" aria-describedby="{{ $dialogId }}-description"
            class="m-auto max-h-[85dvh] w-[calc(100%-2rem)] max-w-md overflow-y-auto whitespace-normal rounded-2xl border border-slate-200 bg-white p-5 text-left text-slate-900 shadow-xl backdrop:bg-slate-950/65 sm:p-6">
        <h2 id="{{ $dialogId }}-title" class="text-lg font-black">{{ $heading }}</h2>
        <div id="{{ $dialogId }}-description" class="mt-3 space-y-2 [overflow-wrap:anywhere]">
            <p class="font-semibold">{{ $item }}</p>
            <p class="text-sm leading-relaxed text-slate-700">{{ $consequence }}</p>
        </div>
        <div class="mt-6 flex flex-wrap justify-end gap-2">
            <button type="button" autofocus @click="$refs.confirmation.close()"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">Batalkan</button>
            <button type="submit" class="rounded-lg bg-rose-700 px-4 py-2 text-sm font-bold text-white hover:bg-rose-800">{{ $confirm }}</button>
        </div>
    </dialog>
</form>
