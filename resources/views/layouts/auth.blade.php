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
    <div class="mx-auto flex min-h-screen max-w-5xl items-center justify-center p-4 sm:p-6">
        <div class="grid w-full overflow-hidden rounded-2xl border border-brand-100 bg-white shadow-xl md:min-h-[540px] md:grid-cols-2">

            {{-- Panel kiri --}}
            @hasSection('panel_kiri')
                @yield('panel_kiri')
            @else
                <div class="relative isolate hidden flex-col items-center justify-start overflow-hidden bg-[#e3ede3] px-10 pt-20 text-center md:flex">
                    <img src="{{ asset('images/brand/auth-login.webp') }}"
                        alt="" aria-hidden="true"
                        class="absolute inset-0 -z-10 h-full w-full object-cover object-bottom">
                    <x-logo-icon class="h-16 w-16 text-brand-700 drop-shadow-xs" />
                    <p class="mt-3 text-4xl font-bold tracking-tight text-brand-900">Green Plant</p>
                    <p class="mt-2 max-w-[14rem] text-sm leading-relaxed text-brand-900/80">
                        Solusi hijau untuk taman impian Anda
                    </p>
                </div>
            @endif

            {{-- Panel kanan (form) --}}
            <main class="flex flex-col justify-center p-8 sm:p-10 lg:px-12">
                <a href="{{ url('/') }}" class="mb-5 inline-flex w-fit items-center gap-1 text-xs font-medium text-brand-700 hover:underline">&larr; Kembali ke Beranda</a>
                @yield('isi')
            </main>
        </div>
    </div>
</body>
</html>
