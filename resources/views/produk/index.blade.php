@extends('layouts.app')

@section('judul', 'Produk')

@section('isi')
@php
    $maksAktif = request()->filled('maks');
    $rupiah = fn ($nilai) => 'Rp'.number_format($nilai, 0, ',', '.');
    $nonKosong = fn ($nilai) => $nilai !== null && $nilai !== '';
    $filter = array_filter([
        'q' => $q,
        'kategori' => $kategoriAktif,
        'min_harga' => $minHarga > 0 ? $minHarga : null,
        'maks' => $maksAktif ? $maks : null,
        'stok' => $stok,
    ], $nonKosong);
    $parameter = array_filter([...$filter, 'urut' => $urut === 'terbaru' ? null : $urut], $nonKosong);
    $namaKategori = $kategori->first(fn ($item) => (string) $item->id === (string) $kategoriAktif)?->nama;
    $chip = [];
    if (filled($q)) {
        $chip[] = ['Pencarian “'.$q.'”', ['q']];
    }
    if ($kategoriAktif) {
        $chip[] = [$namaKategori ?? 'Kategori dipilih', ['kategori']];
    }
    if ($minHarga > 0 || $maksAktif) {
        $harga = match (true) {
            $minHarga > 0 && $maksAktif => $rupiah($minHarga).' – '.$rupiah($maks),
            $minHarga > 0 => 'Mulai '.$rupiah($minHarga),
            default => 'Hingga '.$rupiah($maks),
        };
        $chip[] = [$harga, ['min_harga', 'maks']];
    }
    if ($stok) {
        $chip[] = [$stok === 'tersedia' ? 'Stok tersedia' : 'Stok habis', ['stok']];
    }
@endphp

<h1 class="mb-4 text-2xl font-semibold text-brand-900">Produk</h1>
<x-cari-katalog id="q-katalog" rute="produk.index" :kata="$q" :parameter="$parameterKatalog" class="mb-4 flex gap-2 lg:hidden" />

<div class="grid items-start gap-5 md:grid-cols-[14rem_minmax(0,1fr)]">
    <aside class="hidden rounded-xl border border-gray-200 bg-white p-4 md:block" aria-label="Filter katalog">
        <h2 class="mb-4 font-semibold">Filter produk</h2>
        @include('produk._filter', ['awalan' => 'desktop'])
    </aside>

    <section aria-labelledby="hasil-produk" class="min-w-0">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <h2 id="hasil-produk" class="self-center text-sm font-medium text-gray-700">
                {{ number_format($produk->total(), 0, ',', '.') }} produk
            </h2>
            <form method="get" action="{{ route('produk.index') }}" class="flex flex-wrap items-center gap-2 text-sm">
                @foreach ($filter as $kunci => $nilai)
                    <input type="hidden" name="{{ $kunci }}" value="{{ $nilai }}">
                @endforeach
                <label for="urut-produk" class="sr-only">Urutkan produk</label>
                <select id="urut-produk" name="urut" class="rounded-lg border border-gray-300 bg-white px-2.5 py-2 text-sm">
                    <option value="terbaru" @selected($urut === 'terbaru')>Terbaru</option>
                    <option value="termurah" @selected($urut === 'termurah')>Harga terendah</option>
                    <option value="termahal" @selected($urut === 'termahal')>Harga tertinggi</option>
                </select>
                <x-button varian="outline" ukuran="sm">Urutkan</x-button>
            </form>
        </div>

        <details class="mt-3 rounded-xl border border-gray-200 bg-white md:hidden">
            <summary class="cursor-pointer rounded-xl px-4 py-2.5 text-sm font-semibold text-brand-800">
                Filter @if ($chip) <span class="ml-1 text-xs font-medium">({{ count($chip) }})</span> @endif
            </summary>
            <div class="border-t border-gray-100 p-4">
                @include('produk._filter', ['awalan' => 'mobile'])
            </div>
        </details>

        @if ($chip)
            <ul aria-label="Filter aktif" class="mt-3 flex flex-wrap items-center gap-2">
                @foreach ($chip as [$label, $kunci])
                    <li class="min-w-0 max-w-full">
                        <a href="{{ route('produk.index', array_diff_key($parameter, array_flip($kunci))) }}"
                            aria-label="Hapus filter {{ $label }}"
                            class="inline-flex min-w-0 max-w-full items-center gap-2 rounded-full bg-brand-100 px-3 py-1.5 text-xs font-medium text-brand-900 hover:bg-brand-200">
                            <span class="wrap-anywhere">{{ $label }}</span>
                            <span aria-hidden="true">×</span>
                        </a>
                    </li>
                @endforeach
                <li>
                    <a href="{{ route('produk.index', array_diff_key($parameter, $filter)) }}" class="px-2 py-1 text-xs font-semibold text-brand-800 underline underline-offset-2">Reset filter</a>
                </li>
            </ul>
        @endif

        @if ($minHarga > $maks)
            <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">Harga minimum melebihi harga maksimum. Ubah rentang harga untuk melihat hasil.</p>
        @endif

        @if ($produk->isNotEmpty())
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
                @foreach ($produk as $p)
                    <x-produk-card :produk="$p" :parameter="$parameterKatalog" :favorit-produk-ids="$favoritProdukIds" />
                @endforeach
            </div>
            <div class="mt-6">{{ $produk->links() }}</div>
        @else
            <div class="mt-4 rounded-xl border border-dashed border-gray-300 bg-white p-6 text-center">
                <p class="font-semibold text-gray-800">Tidak ada produk yang cocok dengan filter ini.</p>
                <x-button :href="route('produk.index')" varian="brand-outline" class="mt-3">Lihat Semua Produk</x-button>
            </div>
        @endif
    </section>
</div>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function () {
        const slider = document.getElementById('slider-maks');
        const maksimum = document.getElementById('desktop-maks');
        document.getElementById('rentang-harga').hidden = false;
        slider.addEventListener('input', () => { maksimum.value = slider.value; });
        maksimum.addEventListener('input', () => { slider.value = maksimum.value || slider.max; });
    })();
</script>
@endsection

