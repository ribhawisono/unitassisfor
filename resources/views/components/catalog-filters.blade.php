@props(['action', 'categories', 'category', 'sort', 'search', 'searchLabel'])
<form x-ref="filters" @submit.prevent="submit(false)" method="GET" action="{{ $action }}" class="grid grid-cols-1 lg:grid-cols-4 items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4">
    <label class="grid w-full min-w-0 gap-1 text-sm font-semibold">Kategori
        <select name="category" @change="submit(false)" class="public-filter">
            <option value="">Semua</option>
            @foreach($categories as $value)<option value="{{ $value }}" @selected($category === $value)>{{ $value }}</option>@endforeach
        </select>
    </label>
    <label class="grid w-full min-w-0 gap-1 text-sm font-semibold">Urutan
        <select name="sort" @change="submit(false)" class="public-filter">
            <option value="newest" @selected($sort === 'newest')>Terbaru</option>
            <option value="oldest" @selected($sort === 'oldest')>Terlama</option>
        </select>
    </label>
    <label class="grid w-full min-w-0 gap-1 text-sm font-semibold">{{ $searchLabel }}
        <input name="q" type="search" placeholder="{{ $searchLabel }}..." value="{{ $search }}" @input.debounce.300ms="submit(true)" class="public-filter">
    </label>
    <button type="submit" class="h-11 w-full min-w-0 rounded-xl bg-[#334EAC] px-4 font-semibold text-white">Cari</button>
</form>
