<form method="POST" action="{{ $jasa ? route('admin.jasa.update', $jasa) : route('admin.jasa.store') }}" enctype="multipart/form-data" class="space-y-5 rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-7">
    @csrf
    @if ($jasa)
        @method('PUT')
    @endif

    <x-input nama="nama" label="Nama layanan" wajib maxlength="100" autofocus value="{{ old('nama', $jasa?->nama) }}" />

    <x-select nama="kategori_id" label="Kategori">
        <option value="">Tanpa kategori</option>
        @foreach ($kategori as $item)
            <option value="{{ $item->id }}" @selected(old('kategori_id', $jasa?->kategori_id) == $item->id)>{{ $item->nama }}</option>
        @endforeach
    </x-select>

    <x-textarea nama="deskripsi" label="Deskripsi" baris="4" maxlength="5000">{{ old('deskripsi', $jasa?->deskripsi) }}</x-textarea>

    <div class="grid gap-5 sm:grid-cols-2">
        <x-input nama="harga" label="Harga (Rp)" tipe="number" wajib min="0" max="4294967295" step="1" value="{{ old('harga', $jasa?->harga) }}" />
        <x-select nama="satuan" label="Satuan" wajib>
            @foreach (['paket' => 'paket', 'm2' => 'm2 (meter persegi)', 'kunjungan' => 'kunjungan'] as $kode => $label)
                <option value="{{ $kode }}" @selected(old('satuan', $jasa?->satuan) === $kode)>{{ $label }}</option>
            @endforeach
        </x-select>
    </div>

    <x-upload-foto-katalog tipe="jasa" label="Foto layanan" :foto="$jasa?->foto" :nama="$jasa?->nama ?? ''" />

    <div class="flex flex-wrap justify-end gap-3 border-t border-gray-100 pt-5">
        <x-button varian="outline" href="{{ route('admin.jasa.index') }}">Batal</x-button>
        <x-button>{{ $jasa ? 'Simpan Perubahan' : 'Simpan Jasa' }}</x-button>
    </div>
</form>
