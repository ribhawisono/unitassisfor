<x-site-layout :seo="['title' => $info->title, 'description' => $info->excerpt, 'image' => \App\Services\SeoMetadata::image($info->image_path), 'type' => 'article']" body-class="flex min-h-screen flex-col bg-white text-slate-800 antialiased">
    <x-navbar />
    @if ($adminPreview)
        <x-admin-preview-notice />
    @endif

    <main class="mx-auto w-full max-w-4xl flex-1 space-y-6 px-4 py-10 sm:px-6">
        <a href="{{ route('academic.index') }}" class="inline-block text-sm font-bold text-[#334EAC]">&larr; Kembali ke Informasi Akademis</a>

        <article class="space-y-6 rounded-2xl border border-slate-200 p-5 sm:p-8">
            <header class="space-y-2">
                <p class="text-sm font-semibold text-[#334EAC]">{{ $info->category }}</p>
                <h1 class="break-words text-2xl font-black text-slate-900 sm:text-4xl">{{ $info->title }}</h1>
                <p class="break-words text-slate-600">{{ $info->excerpt }}</p>
            </header>

            @if ($info->image_path)
                <div class="aspect-[16/10] overflow-hidden rounded-xl bg-slate-100">
                    <img data-image-fallback src="{{ \App\Services\SeoMetadata::image($info->image_path) }}" alt="{{ $info->title }}" class="h-full w-full object-cover object-center">
                </div>
            @endif

            <div class="rich-content break-words">{!! \App\Support\ArticleHtml::sanitize($info->content ?? '') !!}</div>
        </article>
    </main>

    <x-footer />
</x-site-layout>
