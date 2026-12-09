<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Beranda') | Green Plant</title>
    @php
        $seo = \App\Support\SeoPublik::metadata(trim($__env->yieldContent('judul', 'Beranda')));
    @endphp
    @if ($seo)
        <meta name="description" content="{{ $seo['deskripsi'] }}">
        <link rel="canonical" href="{{ $seo['url'] }}">
        <meta name="robots" content="{{ $seo['robots'] }}">
        <meta property="og:title" content="@yield('judul', 'Beranda') | Green Plant">
        <meta property="og:description" content="{{ $seo['deskripsi'] }}">
        <meta property="og:url" content="{{ $seo['url'] }}">
        <meta property="og:type" content="{{ $seo['tipe'] }}">
        <meta property="og:image" content="{{ $seo['gambar'] }}">
        <meta property="og:site_name" content="Green Plant">
        <meta property="og:locale" content="id_ID">
        <meta name="twitter:card" content="summary_large_image">
        <script type="application/ld+json">{!! $seo['data'] !!}</script>
    @else
        <meta name="robots" content="noindex, nofollow">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-gray-50 font-sans text-gray-800 antialiased">
<a href="#isi-utama"
    class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-brand-700 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
    Langsung ke konten
</a>

    @php
        $jumlahKeranjang = array_sum(session('cart', []));
        $cariJasa = request()->routeIs('jasa.*');
        $rutePencarian = $cariJasa ? 'jasa.index' : 'produk.index';
        $diKatalog = request()->routeIs('produk.index', 'jasa.index');
        $kataCari = request()->query('q');
        $kataCari = is_string($kataCari) ? $kataCari : '';
        $akun = auth()->user();
        $modeKurir = (bool) $akun?->isKurir();

        if ($modeKurir) {
            $menu = [
                ['Tugas Antar', route('kurir.index'), request()->routeIs('kurir.*')],
                ['Profil Saya', route('profil.index'), request()->routeIs('profil.*')],
            ];
        } else {
            $menu = [
                ['Beranda', url('/'), request()->is('/')],
                ['Produk', route('produk.index'), request()->routeIs('produk.*')],
                ['Jasa', route('jasa.index'), request()->routeIs('jasa.*')],
                ['Tentang Kami', route('tentang'), request()->routeIs('tentang')],
                ['Kontak', route('kontak'), request()->routeIs('kontak')],
            ];
            if ($akun?->isCustomer()) {
                $menu[] = ['Favorit', route('favorit.index'), request()->routeIs('favorit.*')];
                $menu[] = ['Pesanan Saya', route('pesanan.index'), request()->routeIs('pesanan.*', 'pesanan-jasa.*', 'payment.*')];
            }
        }
    @endphp

    <header class="border-b border-gray-200 bg-white">
        <div class="mx-auto flex max-w-[90rem] items-center justify-between gap-3 px-4 py-3 xl:gap-6">
            <a href="{{ $modeKurir ? route('kurir.index') : url('/') }}" class="shrink-0"><x-logo /></a>

            <nav aria-label="Navigasi utama" class="hidden items-center gap-3 text-sm lg:flex xl:gap-5">
                @foreach ($menu as [$nama, $link, $aktif])
                    <a href="{{ $link }}" @if ($aktif) aria-current="page" @endif
                       class="whitespace-nowrap border-b-2 py-2 {{ $aktif ? 'border-brand-700 font-semibold text-brand-700' : 'border-transparent text-gray-600 hover:text-brand-700' }}">
                        {{ $nama }}
                    </a>
                @endforeach
            </nav>

            <div class="flex shrink-0 items-center gap-1.5 text-gray-700 xl:gap-3">
                @unless ($modeKurir)
                    <x-cari-katalog id="q" :rute="$rutePencarian" :kata="$kataCari" :parameter="$parameterKatalog ?? []"
                        :tombol="false" class="hidden w-40 lg:flex xl:w-52" />
                    <a href="{{ route('keranjang.index') }}" aria-label="Keranjang{{ $jumlahKeranjang > 0 ? ', '.$jumlahKeranjang.' unit' : '' }}"
                        @if (request()->routeIs('keranjang.index')) aria-current="page" @endif
                        class="relative inline-flex h-10 w-10 items-center justify-center rounded-lg transition {{ request()->routeIs('keranjang.index') ? 'bg-brand-100 text-brand-800' : 'text-gray-600 hover:bg-gray-100 hover:text-brand-800' }}">
                        <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h8.8a1 1 0 0 0 1-.8L20 8H6"/><circle cx="9" cy="20" r="1.2"/><circle cx="17" cy="20" r="1.2"/></svg>
                        @if ($jumlahKeranjang > 0)
                            <span aria-hidden="true" class="absolute right-0 top-0 flex h-4 min-w-4 items-center justify-center rounded-full bg-brand-700 px-1 text-[10px] font-semibold text-white">{{ $jumlahKeranjang > 99 ? '99+' : $jumlahKeranjang }}</span>
                        @endif
                    </a>
                @endunless

                @auth
                    <x-lonceng />
                    <details id="menu-akun-desktop" class="relative hidden lg:block">
                        <summary class="flex min-h-10 cursor-pointer list-none items-center gap-2 rounded-lg border border-gray-200 px-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 [&::-webkit-details-marker]:hidden">
                            Akun
                            <svg aria-hidden="true" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <div class="absolute right-0 z-40 mt-2 w-56 rounded-xl border border-gray-200 bg-white p-2 shadow-lg">
                            <p class="wrap-anywhere border-b border-gray-100 px-3 py-2 text-sm font-semibold text-brand-900">{{ $akun->nama }}</p>
                            @if ($akun->isKurir())
                                <a href="{{ route('kurir.index') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-gray-50">Tugas Antar</a>
                            @endif
                            <a href="{{ route('profil.index') }}" @if (request()->routeIs('profil.*')) aria-current="page" @endif
                                class="block rounded-lg px-3 py-2 text-sm hover:bg-gray-50">Profil Saya</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="block w-full rounded-lg px-3 py-2 text-left text-sm text-red-700 hover:bg-red-50">Keluar</button>
                            </form>
                        </div>
                    </details>
                @else
                    <div class="hidden lg:block">
                        <x-button :href="route('login')" varian="outline">Masuk</x-button>
                    </div>
                @endauth
            </div>
        </div>
        <details id="navigasi-mobile" class="border-t border-gray-200 lg:hidden">
            <summary class="mx-4 cursor-pointer rounded-md py-2.5 text-sm font-semibold text-brand-800">Menu</summary>
        <nav aria-label="Navigasi utama seluler" class="flex flex-col gap-1 px-4 pb-3">
            @unless ($diKatalog)
                <x-cari-katalog id="q-mobile" :rute="$rutePencarian" :kata="$kataCari" :parameter="$parameterKatalog ?? []"
                    class="mb-2 flex gap-2" />
            @endunless
            @foreach ($menu as [$nama, $link, $aktif])
                <a href="{{ $link }}" @if ($aktif) aria-current="page" @endif
                   class="rounded-lg px-3 py-2.5 text-sm {{ $aktif ? 'bg-brand-50 font-semibold text-brand-700' : 'text-gray-600 transition hover:bg-gray-50 hover:text-brand-700' }}">
                    {{ $nama }}
                </a>
            @endforeach

            <div class="mt-2 border-t border-gray-100 pt-3">
                @auth
                    @if (auth()->user()->isKurir())
                        <a href="{{ route('kurir.index') }}" class="block rounded-lg px-3 py-2.5 text-sm text-gray-600 transition hover:bg-gray-50 hover:text-brand-700">Tugas Antar</a>
                    @endif
                    <a href="{{ route('profil.index') }}" class="block rounded-lg px-3 py-2.5 text-sm text-gray-600 transition hover:bg-gray-50 hover:text-brand-700">Profil Saya</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="block w-full rounded-lg px-3 py-2.5 text-left text-sm text-red-600 transition hover:bg-red-50">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="block rounded-lg px-3 py-2.5 text-sm text-gray-600 transition hover:bg-gray-50 hover:text-brand-700">Login</a>
                    <a href="{{ route('daftar') }}" class="block rounded-lg px-3 py-2.5 text-sm font-semibold text-brand-700 transition hover:bg-brand-50">Daftar</a>
                @endauth
            </div>
        </nav>
        </details>
    </header>

    <main id="isi-utama" tabindex="-1" class="mx-auto w-full max-w-[90rem] flex-1 px-4 py-6 outline-none">
        @if (session('status'))
            <div role="status" aria-live="polite" class="mb-4 rounded-md border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-800">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div role="alert" class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
        @endif
        @if (session('info'))
            <div role="status" aria-live="polite" class="mb-4 rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">{{ session('info') }}</div>
        @endif
        @if (session('peringatan'))
            <div role="alert" class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ session('peringatan') }}</div>
        @endif

        @yield('isi')
    </main>

    <footer class="mt-8 bg-brand-900 text-brand-100">
        <div class="mx-auto max-w-[90rem] px-4 py-8">
            <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <x-logo :terang="true" />
                    <p class="mt-2 text-sm text-brand-200">Solusi hijau untuk taman impian Anda.</p>
                </div>

                <nav aria-label="Tautan cepat">
                    <p class="text-xs font-semibold uppercase tracking-wide text-brand-200">Jelajahi</p>
                    <ul class="mt-3 space-y-2 text-sm">
                        <li><a href="{{ route('produk.index') }}" class="text-brand-100/90 hover:text-white hover:underline">Produk</a></li>
                        <li><a href="{{ route('jasa.index') }}" class="text-brand-100/90 hover:text-white hover:underline">Jasa</a></li>
                        <li><a href="{{ route('tentang') }}" class="text-brand-100/90 hover:text-white hover:underline">Tentang Kami</a></li>
                    </ul>
                </nav>

                <nav aria-label="Bantuan dan kebijakan">
                    <p class="text-xs font-semibold uppercase tracking-wide text-brand-200">Bantuan</p>
                    <ul class="mt-3 space-y-2 text-sm">
                        <li><a href="{{ route('kontak') }}" class="hover:underline">Kontak</a></li>
                        <li><a href="{{ route('faq') }}" class="hover:underline">Pertanyaan Umum</a></li>
                        <li><a href="{{ route('privasi') }}" class="hover:underline">Kebijakan Privasi</a></li>
                        <li><a href="{{ route('syarat') }}" class="hover:underline">Syarat dan Ketentuan</a></li>
                    </ul>
                </nav>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-brand-200">Metode Pembayaran</p>
                    <ul class="mt-3 flex flex-wrap gap-2">
                        @foreach (['QRIS', 'E-Wallet', 'Transfer Bank', 'Kartu'] as $namaMetode)
                            <li class="rounded-full border border-white/20 px-3 py-1 text-xs text-brand-100/90">{{ $namaMetode }}</li>
                        @endforeach
                    </ul>
                    <p class="mt-2 text-xs text-brand-200/80">Diproses aman oleh Midtrans.</p>
                </div>
            </div>

            <div class="mt-8 border-t border-white/10 pt-4 text-center text-xs text-brand-200/80">
                &copy; {{ date('Y') }} Green Plant
            </div>
        </div>
    </footer>

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        const navigasiMobile = document.getElementById('navigasi-mobile');
        navigasiMobile.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && navigasiMobile.open) {
                navigasiMobile.open = false;
                navigasiMobile.querySelector('summary').focus();
            }
        });

        const menuAkun = document.getElementById('menu-akun-desktop');
        if (menuAkun) {
            document.addEventListener('click', function (event) {
                if (menuAkun.open && !menuAkun.contains(event.target)) menuAkun.open = false;
            });
            menuAkun.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && menuAkun.open) {
                    menuAkun.open = false;
                    menuAkun.querySelector('summary').focus();
                }
            });
        }
    </script>
</body>
</html>
