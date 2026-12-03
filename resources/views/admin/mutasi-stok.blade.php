@extends('layouts.admin')
@section('judul', 'Kartu Stok')
@section('isi')
    <section class="space-y-4 rounded-xl border border-gray-200 bg-white p-4">
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <x-select nama="produk" label="Produk">
                <option value="">Semua produk</option>
                @foreach ($produk as $item)
                    <option value="{{ $item->id }}" @selected((string) ($filter['produk'] ?? '') === (string) $item->id)>{{ $item->nama }} · {{ $item->stok }} unit</option>
                @endforeach
            </x-select>
            <x-input nama="dari" label="Dari (WIB)" tipe="date" :value="$filter['dari'] ?? ''" />
            <x-input nama="sampai" label="Sampai (WIB)" tipe="date" :value="$filter['sampai'] ?? ''" />
            <x-button>Terapkan</x-button>
            <x-button varian="outline" :href="route('admin.stok.csv', $filter)">Unduh CSV</x-button>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 bg-gray-50 text-gray-700">
                    <tr>
                        <th scope="col" class="px-3 py-2">Waktu (WIB)</th>
                        <th scope="col" class="px-3 py-2">Produk</th>
                        <th scope="col" class="px-3 py-2">Perubahan</th>
                        <th scope="col" class="px-3 py-2">Stok awal → akhir</th>
                        <th scope="col" class="px-3 py-2">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($mutasi as $item)
                        <tr>
                            <td class="px-3 py-2">{{ \App\Support\Waktu::wib($item->created_at)->translatedFormat('d M Y H:i') }}</td>
                            <th scope="row" class="px-3 py-2 font-semibold">{{ $item->nama_produk }}</th>
                            <td class="px-3 py-2">{{ ucfirst($item->tipe) }} ({{ $item->qty > 0 ? '+' : '' }}{{ $item->qty }})</td>
                            <td class="px-3 py-2 tabular-nums">{{ $item->stok_sebelum }} → {{ $item->stok_sesudah }}</td>
                            <td class="px-3 py-2">{{ $item->catatan ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-4 text-gray-600">Belum ada mutasi stok untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $mutasi->links() }}
    </section>
@endsection
