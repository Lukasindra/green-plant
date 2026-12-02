@extends('layouts.app')

@section('judul', 'Beranda')

@section('isi')
{{-- Hero --}}
<section class="relative isolate flex min-h-[290px] items-center overflow-hidden rounded-3xl bg-brand-900 sm:min-h-[340px]">
    <img src="{{ asset('images/brand/green-plant-1200.webp') }}"
        srcset="{{ asset('images/brand/green-plant-480.webp') }} 480w, {{ asset('images/brand/green-plant-768.webp') }} 768w, {{ asset('images/brand/green-plant-1200.webp') }} 1200w"
        sizes="(min-width: 1440px) 1408px, 100vw"
        width="1200" height="800" alt="Monstera dan tanaman tropis dalam pot terakota"
        class="absolute inset-0 -z-20 h-full w-full object-cover object-center" fetchpriority="high">
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-brand-900/90 via-brand-900/65 to-brand-900/20" aria-hidden="true"></div>

    <div class="max-w-2xl p-6 sm:p-10 lg:p-14">
        <span class="inline-flex rounded-full bg-white/15 px-3 py-1 text-xs font-medium text-brand-100 backdrop-blur-xs">
            Tanaman Hias &amp; Jasa Taman
        </span>
        <h1 class="mt-3 text-3xl font-bold leading-tight text-white sm:text-4xl lg:text-5xl">
            Tanaman hias dan jasa taman untuk rumahmu
        </h1>
        <p class="mt-3 max-w-lg text-sm leading-relaxed text-brand-50/90 sm:text-base">
            Pilih tanaman untuk ruangmu, atau pesan jasa pembuatan dan perawatan taman sesuai kebutuhan.
        </p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('produk.index') }}"
                class="inline-flex items-center justify-center rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-brand-900 shadow-sm transition hover:bg-brand-50">
                Jelajahi Produk
            </a>
            <a href="{{ route('jasa.index') }}"
                class="inline-flex items-center justify-center rounded-lg border border-white/75 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-white/15">
                Lihat Jasa
            </a>
        </div>
    </div>
</section>

{{-- Produk unggulan --}}
<section class="mt-8" aria-label="Produk terbaru">
    <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="text-lg font-semibold">Produk Terbaru</h2>
        <a href="{{ route('produk.index') }}" class="text-sm font-medium text-brand-700 hover:underline">Lihat semua &rarr;</a>
    </div>
    @if ($produk->count())
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
            @foreach ($produk as $p)
                <x-produk-card :produk="$p" :favorit-produk-ids="$favoritProdukIds" />
            @endforeach
        </div>
    @else
        <p class="rounded-xl border border-dashed border-gray-300 bg-white p-10 text-center text-sm text-gray-500">Katalog produk belum tersedia.</p>
    @endif
</section>

{{-- Jasa unggulan --}}
<section class="mt-8" aria-label="Jasa terbaru">
    <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="text-lg font-semibold">Jasa Kami</h2>
        <a href="{{ route('jasa.index') }}" class="text-sm font-medium text-brand-700 hover:underline">Lihat semua &rarr;</a>
    </div>
    @if ($jasa->count())
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
            @foreach ($jasa as $j)
                <x-jasa-card :jasa="$j" />
            @endforeach
        </div>
    @else
        <p class="rounded-xl border border-dashed border-gray-300 bg-white p-10 text-center text-sm text-gray-500">Layanan jasa belum tersedia.</p>
    @endif
</section>

@if ($testimoni = array_filter((array) config('toko.testimoni'), fn ($ulasan) => filled($ulasan['kutipan'] ?? null)))
    <section class="mt-10 rounded-2xl border border-brand-100 bg-brand-50 p-5 sm:p-8">
        <h2 class="text-xl font-semibold text-brand-900">Pengalaman pelanggan</h2>
        <div class="mt-4 grid gap-4 md:grid-cols-3">
            @foreach ($testimoni as $ulasan)
                <figure class="rounded-xl bg-white p-5">
                    <blockquote class="text-sm leading-relaxed text-gray-700">“{{ $ulasan['kutipan'] }}”</blockquote>
                    <figcaption class="mt-4 text-sm font-semibold text-brand-900">
                        {{ $ulasan['nama'] }}
                        @if (filled($ulasan['konteks'] ?? null))
                            <span class="block text-xs font-normal text-gray-600">{{ $ulasan['konteks'] }}</span>
                        @endif
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </section>
@endif
@endsection
