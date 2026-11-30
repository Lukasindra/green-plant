@if ($status === 'siap')
    @php
        $galatKurir = old('pengiriman_id') == $item->id && $errors->has('kurir_id');
        $pilihanKurir = old('pengiriman_id') == $item->id ? old('kurir_id') : $item->kurir_id;
        $idGalat = "galat-kurir-{$tampilan}-{$item->id}";
    @endphp
    <form method="POST" action="{{ route('admin.pengiriman.aksi', $item) }}" class="space-y-2">
        @csrf
        <input type="hidden" name="aksi" value="kirim">
        <input type="hidden" name="pengiriman_id" value="{{ $item->id }}">
        <div class="flex flex-wrap items-center gap-2 {{ $tampilan === 'desktop' ? 'justify-end' : '' }}">
            <select name="kurir_id" aria-label="Pilih kurir untuk {{ $item->kode }}"
                @if ($galatKurir) aria-invalid="true" aria-describedby="{{ $idGalat }}" @endif
                class="min-h-9 min-w-0 flex-1 rounded-lg border border-gray-300 bg-white px-2 text-sm aria-invalid:border-red-600">
                <option value="">Tanpa kurir</option>
                @foreach ($daftarKurir as $kurir)
                    <option value="{{ $kurir->id }}" @selected($pilihanKurir == $kurir->id)>{{ $kurir->akun?->nama ? $kurir->akun->nama . ' (' . $kurir->username . ')' : $kurir->username }}</option>
                @endforeach
            </select>
            <x-button type="submit" ukuran="sm" class="min-h-9">Tandai Dikirim</x-button>
        </div>
        @if ($galatKurir)
            <p id="{{ $idGalat }}" role="alert" class="text-xs text-red-700">{{ $errors->first('kurir_id') }}</p>
        @endif
    </form>
@elseif ($status === 'dikirim')
    <form method="POST" action="{{ route('admin.pengiriman.aksi', $item) }}">
        @csrf
        <input type="hidden" name="aksi" value="selesai">
        <x-button type="submit" varian="sukses" ukuran="sm" class="min-h-9">Tandai Selesai</x-button>
    </form>
@endif
