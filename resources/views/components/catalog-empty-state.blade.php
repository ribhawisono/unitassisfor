@props(['message', 'resetUrl' => null])

<div class="col-span-full rounded-2xl border border-slate-200 bg-slate-50 px-5 py-10 text-center">
    <p class="font-semibold text-slate-800">{{ $message }}</p>
    @if ($resetUrl)
        <a href="{{ $resetUrl }}" class="mt-4 inline-flex rounded-full bg-[#334EAC] px-4 py-2 text-sm font-bold text-white hover:bg-[#263B82] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#334EAC]">Reset Semua Filter</a>
    @endif
    {{ $slot }}
</div>
