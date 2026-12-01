@extends('errors.layout')

@section('code', '419')
@section('heading', 'Sesi Halaman Kedaluwarsa')
@section('description', 'Sesi berakhir karena halaman tidak aktif untuk beberapa waktu. Draf lokal yang sudah tersimpan tetap aman di browser ini. Muat ulang halaman untuk memulai sesi baru, lalu pulihkan draf dari formulir.')

@section('action')
    <button class="action" type="button" id="reload-page">Muat Ulang Halaman</button>
    <script>
        document.getElementById('reload-page').addEventListener('click', () => {
            @if (! request()->isMethodSafe())
                // Return to the form with a GET so an expired submission is not replayed.
                const previous = document.referrer && new URL(document.referrer);
                window.location.replace(previous && previous.origin === window.location.origin
                    ? previous.href : window.location.href);
            @else
                window.location.reload();
            @endif
        });
    </script>
@endsection
