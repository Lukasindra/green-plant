@extends('layouts.admin')

@section('judul', 'Ulasan Pembeli')

@section('isi')
    <div class="space-y-4">
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <x-select nama="status" label="Status">
                <option value="">Semua status</option>
                @foreach (\App\Models\Ulasan::STATUS as $kode => $label)
                    <option value="{{ $kode }}" @selected($status === $kode)>{{ $label }}</option>
                @endforeach
            </x-select>
            <x-button varian="outline">Terapkan</x-button>
        </form>

        <ul class="grid gap-3 lg:grid-cols-2">
            @forelse ($ulasan as $item)
                @php
                    $tipe = $item->produk_id ? 'produk' : 'jasa';
                    $idPesanan = $item->pesanan_produk_id ?? $item->pesanan_jasa_id;
                @endphp
                <li class="min-w-0 rounded-xl border border-gray-200 bg-white p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <a class="font-semibold text-brand-800 underline" href="{{ route('admin.pesanan.' . $tipe . '.show', $idPesanan) }}">Pesanan {{ $tipe }} #{{ $idPesanan }}</a>
                        <span class="text-sm font-semibold">{{ $item->rating }}/5</span>
                    </div>
                    <p class="mt-2 whitespace-pre-line break-words text-sm">{{ $item->komentar ?: 'Tanpa komentar.' }}</p>
                    <div class="mt-4 flex flex-wrap items-end gap-2">
                        <form method="POST" action="{{ route('admin.ulasan.update', $item) }}" class="flex flex-wrap items-end gap-2">
                            @csrf @method('PUT')
                            <x-select nama="status" id="status-{{ $item->id }}" label="Status ulasan">
                                @foreach (\App\Models\Ulasan::STATUS as $kode => $label)
                                    <option value="{{ $kode }}" @selected($item->status === $kode)>{{ $label }}</option>
                                @endforeach
                            </x-select>
                            <x-button>Simpan</x-button>
                        </form>
                        <form method="POST" action="{{ route('admin.ulasan.destroy', $item) }}" data-konfirmasi="Hapus ulasan ini?">
                            @csrf @method('DELETE')
                            <x-button varian="danger">Hapus</x-button>
                        </form>
                    </div>
                </li>
            @empty
                <li class="rounded-xl border border-dashed border-gray-300 bg-white p-6 text-sm text-gray-600">Tidak ada ulasan untuk status ini.</li>
            @endforelse
        </ul>
        {{ $ulasan->links() }}
    </div>
@endsection
