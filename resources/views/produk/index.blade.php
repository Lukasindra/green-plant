@extends('layouts.app')

@section('judul', 'Produk')

@section('isi')
<div class="grid gap-6 md:grid-cols-[220px_1fr]">

    {{-- Sidebar filter --}}
    <aside class="space-y-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4">
            <h2 class="mb-3 text-sm font-semibold">Kategori</h2>
            <ul class="space-y-1 text-sm">
                <li>
                    <a href="{{ route('produk.index', request()->except(['page', 'kategori'])) }}"
                       class="block rounded-md px-3 py-2 {{ blank($kategoriAktif) ? 'bg-brand-100 font-medium text-brand-800' : 'text-gray-600 hover:bg-gray-100' }}">
                        Semua Kategori
                    </a>
                </li>
                @foreach ($kategori as $k)
                    <li>
                        <a href="{{ route('produk.index', array_merge(request()->except('page'), ['kategori' => $k->id])) }}"
                           class="block rounded-md px-3 py-2 {{ $kategoriAktif == $k->id ? 'bg-brand-100 font-medium text-brand-800' : 'text-gray-600 hover:bg-gray-100' }}">
                            {{ $k->nama }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

        <form method="GET" action="{{ route('produk.index') }}" class="rounded-xl border border-gray-200 bg-white p-4">
            <h2 class="mb-3 text-sm font-semibold">Rentang Harga</h2>
            @if (filled($q)) <input type="hidden" name="q" value="{{ $q }}"> @endif
            @if (filled($kategoriAktif)) <input type="hidden" name="kategori" value="{{ $kategoriAktif }}"> @endif
            @if (filled($urut)) <input type="hidden" name="urut" value="{{ $urut }}"> @endif

            <label for="slider-maks" class="text-xs font-medium text-gray-700">Harga maksimum</label>
            <input type="range" id="slider-maks" min="0" max="{{ $batasHarga }}" step="5000"
                   value="{{ min((int) $maks, $batasHarga) }}"
                   class="mt-2 w-full accent-brand-700"
                   aria-describedby="keterangan-maks"
                   oninput="document.getElementById('input-maks').value = this.value">
            <div class="mt-2 flex items-center gap-2">
                <label for="input-maks" class="shrink-0 text-xs text-gray-500">Maks (Rp)</label>
                <input type="number" id="input-maks" name="maks" min="0" max="{{ $batasHarga }}" step="5000"
                       value="{{ (int) $maks }}" inputmode="numeric"
                       class="w-full rounded-lg border border-gray-300 px-2 py-1.5 text-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600"
                       oninput="var maks = Number(this.max); document.getElementById('slider-maks').value = Math.min(maks, Math.max(0, Number(this.value) || 0))"
                       onchange="var maks = Number(this.max); var v = Math.min(maks, Math.max(0, Number(this.value) || 0)); this.value = v; document.getElementById('slider-maks').value = v;">
            </div>
            <div id="keterangan-maks" class="mt-1 flex justify-between text-xs text-gray-500">
                <span>Rp 0</span>
                <span>Rp {{ number_format($batasHarga, 0, ',', '.') }}</span>
            </div>
            <x-button class="mt-3 w-full">Filter</x-button>
        </form>
    </aside>

        {{-- Daftar produk --}}
    <section>
        <div class="mb-4 flex items-center justify-between">
            <h1 class="text-xl font-semibold">Produk</h1>
            <form method="GET" action="{{ route('produk.index') }}" class="text-sm">
                @if (filled($q)) <input type="hidden" name="q" value="{{ $q }}"> @endif
                @if (filled($kategoriAktif)) <input type="hidden" name="kategori" value="{{ $kategoriAktif }}"> @endif
                <input type="hidden" name="maks" value="{{ $maks }}">
                <select name="urut" onchange="this.form.submit()" class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm">
                    <option value="terbaru"  @selected($urut === 'terbaru')>Urutkan: Terbaru</option>
                    <option value="termurah" @selected($urut === 'termurah')>Harga terendah</option>
                    <option value="termahal" @selected($urut === 'termahal')>Harga tertinggi</option>
                </select>
            </form>
        </div>

        @if (filled($q))
            <div class="mb-4 flex items-center gap-2">
                <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-medium text-brand-800">Pencarian: &ldquo;{{ $q }}&rdquo;</span>
                <a href="{{ route('produk.index', array_filter(request()->except(['page', 'q']))) }}"
                    class="text-xs text-gray-500 hover:text-brand-700">Hapus &times;</a>
            </div>
        @endif

        @if ($produk->count())
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
                @foreach ($produk as $p)
                    <x-produk-card :produk="$p" />
                @endforeach
            </div>
            <div class="mt-6">{{ $produk->links() }}</div>
        @else
            <div class="rounded-xl border border-dashed border-gray-300 bg-white p-10 text-center">
                <p class="font-semibold text-gray-800">Tidak ada produk yang cocok dengan filter ini.</p>
                <a href="{{ route('produk.index') }}" class="mt-3 inline-flex text-sm font-semibold text-brand-800 hover:text-brand-900">Lihat semua produk</a>
            </div>
        @endif
    </section>
</div>
@endsection
