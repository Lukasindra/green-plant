@extends('layouts.admin')
@section('judul', 'Kartu Stok')
@section('isi')
    @if ($produk->isNotEmpty())
        <details class="mb-4 rounded-xl border border-gray-200 bg-white p-4" @if ($errors->has('produk_id') || $errors->has('stok_fisik') || $errors->has('catatan_opname')) open @endif>
            <summary class="cursor-pointer font-semibold text-brand-900">Catat stock opname</summary>
            <form method="POST" action="{{ route('admin.stok.opname') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                @csrf
                <x-select nama="produk_id" label="Produk yang dihitung" :wajib="true">
                    <option value="">Pilih produk</option>
                    @foreach ($produk as $item)
                        <option value="{{ $item->id }}" @selected((string) old('produk_id', $filter['produk'] ?? '') === (string) $item->id)>{{ $item->nama }} ({{ $item->stok }} unit)</option>
                    @endforeach
                </x-select>
                <x-input nama="stok_fisik" label="Stok fisik (unit)" tipe="number" min="0" max="2147483647" :value="old('stok_fisik')" :wajib="true" />
                <div class="sm:col-span-2">
                    <x-input nama="catatan_opname" label="Catatan (opsional)" maxlength="255" :value="old('catatan_opname')" />
                </div>
                <div class="sm:col-span-2"><x-button>Simpan hasil opname</x-button></div>
            </form>
        </details>
    @endif
    <section class="space-y-4 rounded-xl border border-gray-200 bg-white p-4">
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <x-select nama="produk" label="Produk">
                <option value="">Semua produk</option>
                @foreach ($produk as $item)
                    <option value="{{ $item->id }}" @selected((string) ($filter['produk'] ?? '') === (string) $item->id)>{{ $item->nama }} · {{ $item->stok }} unit</option>
                @endforeach
            </x-select>
            <x-select nama="tipe" label="Tipe mutasi">
                <option value="">Semua tipe</option>
                @foreach (['masuk' => 'Masuk', 'keluar' => 'Keluar', 'penyesuaian' => 'Penyesuaian', 'opname' => 'Stock opname'] as $kode => $label)
                    <option value="{{ $kode }}" @selected(($filter['tipe'] ?? '') === $kode)>{{ $label }}</option>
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
