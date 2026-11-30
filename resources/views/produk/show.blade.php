@extends('layouts.app')

@section('judul', $produk->nama)

@section('isi')
<a href="{{ route('produk.index') }}" class="mb-4 inline-flex text-sm text-brand-700 hover:underline">&larr; Kembali ke katalog</a>

<div class="grid gap-6 lg:grid-cols-2">
    {{-- Gambar --}}
    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white p-5">
        <div class="aspect-square overflow-hidden rounded-lg bg-gray-50">
            <x-gambar-produk :foto="$produk->foto" :nama="$produk->nama" />
        </div>
    </section>

    {{-- Info & aksi --}}
    <section class="rounded-xl border border-gray-200 bg-white p-5">
        <span class="text-xs uppercase tracking-wide text-teal-600">{{ $produk->kategori?->nama ?? 'Tanpa kategori' }}</span>
        <h1 class="mt-1 text-2xl font-semibold">{{ $produk->nama }}</h1>
        <p class="mt-2 text-xl font-medium text-brand-700">Rp {{ number_format($produk->harga, 0, ',', '.') }}</p>

        @if ($produk->deskripsi)
            <p class="mt-3 text-sm leading-relaxed text-gray-600">{{ $produk->deskripsi }}</p>
        @endif

        @if ($produk->stok > 0)
            <p class="mt-3 inline-flex rounded-full bg-lime-50 px-3 py-1 text-xs font-medium text-lime-700">Tersisa {{ number_format($produk->stok) }}</p>
        @else
            <p class="mt-3 inline-flex rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-500">Stok habis</p>
        @endif

        <div class="mt-5 border-t border-gray-200 pt-4">
            @if ($produk->stok > 0)
                <div class="mb-4 flex items-center gap-3">
                    <label for="qty-produk" class="text-sm font-medium text-gray-700">Jumlah</label>
                    <input type="number" id="qty-produk" min="1" max="{{ $produk->stok }}" value="1"
                           class="w-24 rounded-lg border border-gray-300 px-3 py-2 text-center text-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600"
                           oninput="var v = Math.min(Number(this.max), Math.max(1, Number(this.value) || 1)); document.getElementById('qty-langsung').value = v; document.getElementById('qty-keranjang').value = v;"
                           onchange="var v = Math.min(Number(this.max), Math.max(1, Number(this.value) || 1)); this.value = v; document.getElementById('qty-langsung').value = v; document.getElementById('qty-keranjang').value = v;">
                    <span class="text-xs text-gray-500">Maks. {{ number_format($produk->stok) }} unit</span>
                </div>

                <div class="grid gap-2.5 sm:grid-cols-2">
                    <form method="GET" action="{{ route('checkout.langsung', $produk) }}">
                        <input type="hidden" id="qty-langsung" name="qty" value="1">
                        <x-button class="w-full py-3">Beli Sekarang</x-button>
                    </form>

                    <form method="POST" action="{{ route('keranjang.tambah') }}">
                        @csrf
                        <input type="hidden" name="produk_id" value="{{ $produk->id }}">
                        <input type="hidden" id="qty-keranjang" name="qty" value="1">
                        <x-button varian="brand-outline" class="w-full py-3">Tambah ke Keranjang</x-button>
                    </form>
                </div>
            @else
                <x-button class="w-full py-3" disabled>Stok Habis</x-button>
            @endif
        </div>
    </section>
</div>

@if ($terkait->isNotEmpty())
    <section class="mt-8">
        <h2 class="mb-4 text-lg font-semibold">Produk Serupa</h2>
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
            @foreach ($terkait as $t)
                <x-produk-card :produk="$t" :favorit-produk-ids="$favoritProdukIds" />
            @endforeach
        </div>
    </section>
@endif
@endsection
