@props(['produk', 'parameter' => [], 'favoritProdukIds' => []])
@php
    $detail = route('produk.show', ['produk' => $produk, ...$parameter]);
    $isFavorite = in_array($produk->getKey(), $favoritProdukIds, true);
@endphp
<div id="produk-{{ $produk->id }}" class="relative flex h-full scroll-mt-4 flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm transition hover:shadow-md">
    <a href="{{ $detail }}" class="block aspect-square overflow-hidden bg-gray-50" aria-label="Lihat detail {{ $produk->nama }}">
        <x-gambar-produk :foto="$produk->foto" />
        @if ($produk->stok === 0)
            <span class="absolute left-2 top-2 rounded-full bg-red-600 px-2 py-0.5 text-[10px] font-semibold text-white">Habis</span>
        @elseif ($produk->stok <= 5)
            <span class="absolute left-2 top-2 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-900">Tersisa {{ number_format($produk->stok) }}</span>
        @else
            <span class="absolute left-2 top-2 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-semibold text-brand-800">Tersedia {{ number_format($produk->stok, 0, ',', '.') }} unit</span>
        @endif
    </a>
    <x-tombol-favorit :produk="$produk" :aktif="$isFavorite" class="absolute right-2 top-2 z-10" />
    <div class="flex flex-1 flex-col p-3">
        <h3 class="line-clamp-2 text-sm font-semibold leading-snug text-gray-900">
            <a href="{{ $detail }}" class="hover:text-brand-700">{{ $produk->nama }}</a>
        </h3>
        <p class="mt-0.5 truncate text-xs text-gray-500">{{ $produk->kategori?->nama }}</p>
        <p class="mt-auto pt-2 text-sm font-semibold text-gray-900">Rp {{ number_format($produk->harga, 0, ',', '.') }}</p>

        @if ($produk->stok > 0)
            <form method="POST" action="{{ route('keranjang.tambah') }}" class="mt-3">
                @csrf
                <input type="hidden" name="produk_id" value="{{ $produk->id }}">
                <button type="submit" class="w-full rounded-md bg-brand-700 py-2 text-xs font-medium text-white transition hover:bg-brand-800">
                    + Keranjang
                </button>
            </form>
        @else
            <button type="button" disabled class="mt-3 w-full cursor-not-allowed rounded-md bg-gray-200 py-2 text-xs font-medium text-gray-500">
                Stok habis
            </button>
        @endif
    </div>
</div>
