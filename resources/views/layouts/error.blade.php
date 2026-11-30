<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex, nofollow">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f2f8f2">
    <title>@yield('judul', 'Terjadi Kesalahan') | Green Plant</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen flex-col bg-gray-50 font-sans text-gray-800 antialiased">
    <main class="mx-auto flex w-full max-w-xl flex-1 flex-col items-center justify-center px-4 py-16 text-center">
        <a href="{{ url('/') }}" aria-label="Green Plant - Beranda"><x-logo /></a>

        <p class="mt-10 text-xs font-semibold uppercase tracking-widest text-brand-700">@yield('kode')</p>
        <h1 class="mt-2 text-2xl font-bold text-gray-900 sm:text-3xl">@yield('judul')</h1>
        <p class="mt-3 max-w-md text-sm leading-relaxed text-gray-600">@yield('pesan')</p>

        <div class="mt-7 flex flex-wrap justify-center gap-3">
            @hasSection('aksi')
                @yield('aksi')
            @else
                <x-button href="{{ url('/') }}">Kembali ke Beranda</x-button>
                <x-button varian="outline" href="{{ route('produk.index') }}">Lihat Produk</x-button>
            @endif
        </div>
    </main>

    <footer class="px-4 py-6 text-center text-xs text-gray-500">
        &copy; {{ date('Y') }} Green Plant &middot; Solusi hijau untuk taman impian Anda.
    </footer>
</body>
</html>
