@extends('layouts.app')

@section('judul', $produk->nama)

@section('isi')
<a href="{{ route('produk.index', $parameterKatalog) }}#produk-{{ $produk->id }}" class="mb-4 inline-flex text-sm text-brand-700 hover:underline">&larr; Kembali ke katalog</a>

<div class="grid items-start gap-4 lg:grid-cols-2 lg:gap-6">
    <section class="rounded-xl border border-gray-200 bg-white p-5 lg:col-start-2 lg:row-start-1">
        <span class="text-xs uppercase tracking-wide text-brand-800">{{ $produk->kategori?->nama ?? 'Tanpa kategori' }}</span>
        <h1 class="mt-1 text-2xl font-semibold">{{ $produk->nama }}</h1>
        <p class="mt-2 text-xl font-medium text-brand-700">Rp {{ number_format($produk->harga, 0, ',', '.') }}</p>

        @if ($produk->deskripsi)
            <p class="mt-3 text-sm leading-relaxed text-gray-600">{{ $produk->deskripsi }}</p>
        @endif

        <x-tombol-favorit :produk="$produk" :aktif="in_array($produk->getKey(), $favoritProdukIds, true)"
            :dengan-label="true" class="mt-4 w-fit" />

        @if ($produk->stok > 0)
            <p class="mt-3 inline-flex rounded-full bg-lime-50 px-3 py-1 text-xs font-medium text-lime-700">Tersisa {{ number_format($produk->stok) }}</p>
        @else
            <p class="mt-3 inline-flex rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-500">Stok habis</p>
        @endif

        @if ($produk->stok > 0)
            @php
                $maksJumlah = min(1000, $produk->stok);
                $jumlahLama = old('qty', 1);
            @endphp
            <form method="GET" action="{{ route('checkout.langsung', $produk) }}" class="mt-5 border-t border-gray-200 pt-4">
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    <label for="qty-produk" class="text-sm font-medium text-gray-700">Jumlah</label>
                    <input type="number" id="qty-produk" name="qty" min="1" max="{{ $maksJumlah }}" value="{{ is_scalar($jumlahLama) ? $jumlahLama : 1 }}"
                        required inputmode="numeric" aria-describedby="batas-qty-produk"
                        class="w-24 rounded-lg border border-gray-300 px-3 py-2 text-center text-sm focus:border-brand-600">
                    <span id="batas-qty-produk" class="text-xs text-gray-600">Maks. {{ number_format($maksJumlah, 0, ',', '.') }} unit</span>
                </div>
                @error('qty') <p class="mb-3 text-sm text-red-700">{{ $message }}</p> @enderror

                <div class="grid gap-2.5 sm:grid-cols-2">
                    <x-button type="submit" class="w-full py-3">Beli Sekarang</x-button>
                    <x-button type="submit" formmethod="post" :formaction="route('keranjang.tambah', ['produk_id' => $produk->id])"
                        name="_token" :value="csrf_token()" varian="brand-outline" class="w-full py-3">
                        Tambah ke Keranjang
                    </x-button>
                </div>
            </form>
        @endif
    </section>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white p-3 sm:p-5 lg:col-start-1 lg:row-start-1">
        <div class="aspect-[4/3] max-h-72 overflow-hidden rounded-lg bg-gray-50 lg:aspect-square lg:max-h-none">
            <x-gambar-produk :foto="$produk->foto" :nama="$produk->nama" :utama="true" sizes="(min-width: 1024px) 48vw, 100vw" />
        </div>
    </div>
</div>

@if ($terkait->isNotEmpty())
    <section class="mt-8">
        <h2 class="mb-4 text-lg font-semibold">Produk Serupa</h2>
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
            @foreach ($terkait as $t)
                <x-produk-card :produk="$t" :parameter="$parameterKatalog" :favorit-produk-ids="$favoritProdukIds" />
            @endforeach
        </div>
    </section>
@endif
<x-ulasan-publik :ulasan="$ulasanPublik" :ringkasan="$ringkasanUlasan" />
@endsection
