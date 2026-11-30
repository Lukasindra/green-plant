@props(['tipe', 'kategori', 'kategoriAktif', 'kata', 'stok' => null])
<form method="get" action="{{ route('admin.'.$tipe.'.index') }}" class="flex flex-wrap items-end gap-3">
    <x-input nama="q" label="Cari {{ $tipe }}" tipe="search" :value="$kata" maxlength="100" />
    <div>
        <label for="kategori" class="mb-1 block text-sm font-medium">Kategori</label>
        <select id="kategori" name="kategori" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua kategori</option>
            @foreach ($kategori as $item)
                <option value="{{ $item->id }}" @selected($kategoriAktif === (int) $item->id)>{{ $item->nama }}</option>
            @endforeach
        </select>
    </div>
    @if ($tipe === 'produk')
        <div>
            <label for="stok" class="mb-1 block text-sm font-medium">Stok</label>
            <select id="stok" name="stok" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua stok</option>
                <option value="tersedia" @selected($stok === 'tersedia')>Tersedia</option>
                <option value="rendah" @selected($stok === 'rendah')>Stok rendah dan habis</option>
                <option value="habis" @selected($stok === 'habis')>Habis</option>
            </select>
        </div>
    @endif
    <x-button>Filter</x-button>
    <a class="self-center text-sm font-medium text-brand-800 underline" href="{{ route('admin.'.$tipe.'.index') }}">Reset</a>
</form>
