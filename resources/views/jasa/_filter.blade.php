<form method="GET" action="{{ route('jasa.index') }}" class="space-y-3">
    @if (filled($q))
        <input type="hidden" name="q" value="{{ $q }}">
    @endif
    <div>
        <label for="{{ $idFilter }}" class="mb-1 block text-sm font-medium">Kategori jasa</label>
        <select id="{{ $idFilter }}" name="kategori" class="min-h-10 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-sm">
            <option value="">Semua kategori</option>
            @foreach ($kategori as $item)
                <option value="{{ $item->id }}" @selected((int) $kategoriAktif === $item->id)>{{ $item->nama }}</option>
            @endforeach
        </select>
    </div>
    <x-button type="submit" class="w-full">Terapkan Filter</x-button>
</form>
