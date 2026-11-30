<form method="get" action="{{ route('produk.index') }}" class="space-y-4">
    @if (filled($q))
        <input type="hidden" name="q" value="{{ $q }}">
    @endif
    @if ($urut !== 'terbaru')
        <input type="hidden" name="urut" value="{{ $urut }}">
    @endif

    <div>
        <label for="{{ $awalan }}-kategori" class="mb-1 block text-sm font-medium">Kategori</label>
        <select id="{{ $awalan }}-kategori" name="kategori" class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-2 text-sm">
            <option value="">Semua kategori</option>
            @foreach ($kategori as $item)
                <option value="{{ $item->id }}" @selected((string) $kategoriAktif === (string) $item->id)>{{ $item->nama }}</option>
            @endforeach
        </select>
    </div>

    <fieldset>
        <legend class="mb-1 text-sm font-medium">Rentang harga (Rp)</legend>
        <div class="grid grid-cols-2 gap-2">
            <div class="min-w-0">
                <label for="{{ $awalan }}-min" class="block text-xs text-gray-700">Minimum</label>
                <input id="{{ $awalan }}-min" type="number" name="min_harga" min="0" max="100000000" inputmode="numeric"
                    value="{{ $minHarga > 0 ? $minHarga : '' }}" placeholder="0"
                    class="mt-1 w-full min-w-0 rounded-lg border border-gray-300 px-2 py-2 text-sm">
            </div>
            <div class="min-w-0">
                <label for="{{ $awalan }}-maks" class="block text-xs text-gray-700">Maksimum</label>
                <input id="{{ $awalan }}-maks" type="number" name="maks" min="0" max="100000000" inputmode="numeric"
                    value="{{ request()->filled('maks') ? $maks : '' }}" placeholder="{{ number_format($batasHarga, 0, ',', '.') }}"
                    class="mt-1 w-full min-w-0 rounded-lg border border-gray-300 px-2 py-2 text-sm">
            </div>
        </div>
        @if ($awalan === 'desktop')
            <div id="rentang-harga" class="mt-2" hidden>
                <label for="slider-maks" class="text-xs text-gray-700">Atur harga maksimum</label>
                <input type="range" id="slider-maks" min="0" max="{{ $batasHarga }}" step="5000"
                    value="{{ $maks }}" class="block w-full accent-brand-700">
            </div>
        @endif
    </fieldset>

    <div>
        <label for="{{ $awalan }}-stok" class="mb-1 block text-sm font-medium">Ketersediaan stok</label>
        <select id="{{ $awalan }}-stok" name="stok" class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-2 text-sm">
            <option value="">Semua stok</option>
            <option value="tersedia" @selected($stok === 'tersedia')>Tersedia</option>
            <option value="habis" @selected($stok === 'habis')>Habis</option>
        </select>
    </div>

    <x-button class="w-full">Terapkan Filter</x-button>
</form>
