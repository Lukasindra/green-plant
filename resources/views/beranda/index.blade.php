@extends('layouts.app')

@section('judul', 'Beranda')

@section('isi')
{{-- Hero --}}
<section class="grid overflow-hidden rounded-3xl border border-brand-200 bg-brand-50 md:grid-cols-2">
    <div class="self-center p-6 sm:p-10 xl:p-16">
        <h1 class="max-w-xl text-3xl font-bold leading-tight text-brand-900 sm:text-4xl xl:text-5xl">Tanaman hias dan jasa taman untuk rumahmu</h1>
        <p class="mt-4 max-w-lg text-sm leading-relaxed text-gray-700 sm:text-base">
            Pilih tanaman untuk ruangmu, atau pesan jasa pembuatan dan perawatan taman sesuai kebutuhan.
        </p>
        <div class="mt-6 flex flex-wrap gap-3">
            <x-button href="{{ route('produk.index') }}">Jelajahi Produk</x-button>
            <x-button href="{{ route('jasa.index') }}" varian="outline">Lihat Jasa</x-button>
        </div>
    </div>
    <img src="{{ asset('images/brand/green-plant-768.webp') }}"
        srcset="{{ asset('images/brand/green-plant-480.webp') }} 480w, {{ asset('images/brand/green-plant-768.webp') }} 768w, {{ asset('images/brand/green-plant-1200.webp') }} 1200w"
        sizes="(min-width: 1440px) 704px, (min-width: 768px) 50vw, 100vw"
        width="768" height="512" alt="Monstera dan tanaman tropis dalam pot terakota"
        class="aspect-[3/2] h-full w-full object-cover" fetchpriority="high">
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

<section class="mt-10 rounded-2xl border border-brand-100 bg-brand-50 p-5 sm:p-8">
    <h2 class="text-xl font-semibold text-brand-900">Pengalaman pelanggan</h2>
    @if ($testimoni = config('toko.testimoni'))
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
    @else
        <p class="mt-2 text-sm text-gray-700">Sudah menerima pesanan atau menggunakan jasa kami? <a href="{{ route('kontak') }}" class="font-semibold text-brand-800 underline">Bagikan pengalamanmu</a>.</p>
    @endif
</section>
@endsection
