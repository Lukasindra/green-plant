<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex, nofollow">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul') | Green Plant</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-brand-50/70 font-sans text-gray-800 antialiased">
    <div class="mx-auto flex min-h-screen max-w-[54rem] flex-col items-center justify-center p-4 sm:p-6">
        <div class="mb-3 flex w-full items-center justify-between">
            <a href="{{ url('/') }}"
                class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-medium text-brand-800 transition hover:bg-brand-100/70 hover:text-brand-900">
                <span aria-hidden="true">&larr;</span>
                <span>Kembali ke Beranda</span>
            </a>
            <div class="md:hidden">
                <x-logo />
            </div>
        </div>

        <div class="grid w-full overflow-hidden rounded-2xl border border-brand-100/90 bg-white shadow-xl shadow-brand-900/5 md:min-h-[560px] md:grid-cols-2">

            {{-- Panel kiri --}}
            @hasSection('panel_kiri')
                @yield('panel_kiri')
            @else
                <div class="relative isolate hidden flex-col items-center justify-start overflow-hidden bg-[#e3ede3] px-9 pt-20 text-center md:flex">
                    <img src="{{ asset('images/brand/auth-login.webp') }}"
                        alt="" aria-hidden="true"
                        class="absolute inset-0 -z-20 h-full w-full object-cover object-bottom">
                    <div aria-hidden="true"
                        class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-64 bg-gradient-to-b from-[#e6efe6]/85 via-[#e6efe6]/35 to-transparent"></div>
                    <x-logo-icon class="h-14 w-14 text-brand-700 drop-shadow-xs" />
                    <p class="mt-3 text-3xl font-bold tracking-tight text-brand-900">Green Plant</p>
                    <p class="mt-2 max-w-[15rem] text-balance text-sm leading-relaxed text-brand-900/80">
                        Solusi hijau untuk taman impian Anda
                    </p>
                </div>
            @endif

            {{-- Panel kanan (form, center vertikal & horizontal) --}}
            <main class="flex flex-col items-center justify-center px-7 py-9 sm:px-10 sm:py-10">
                <div class="w-full max-w-sm">
                    @yield('isi')
                </div>
            </main>
        </div>
    </div>
</body>
</html>
