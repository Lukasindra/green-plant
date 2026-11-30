@extends('layouts.app')

@section('judul', 'Pesanan Saya')

@section('isi')
<div class="mb-4 flex items-center justify-between">
    <h1 class="text-xl font-semibold">Pesanan Saya</h1>
    <div class="text-sm">
        <span class="border-b-2 border-brand-700 py-1 font-medium text-brand-700">Produk</span>
        <span class="mx-1 text-gray-400">|</span>
        <a href="{{ route('pesanan-jasa.index') }}" class="text-gray-500 hover:text-brand-700">Jasa</a>
    </div>
</div>

@if ($pesanan->count())
    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-xs text-gray-500">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Kode</th>
                    <th scope="col" class="px-4 py-3 font-medium">Tanggal</th>
                    <th scope="col" class="px-4 py-3 font-medium">Total</th>
                    <th scope="col" class="px-4 py-3 font-medium">Pembayaran</th>
                    <th scope="col" class="px-4 py-3 font-medium">Status</th>
                    <th scope="col" class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($pesanan as $p)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $p->kode }}</td>
                        <td class="px-4 py-3">{{ $p->tanggal_pesan->translatedFormat('d M Y') }}</td>
                        <td class="px-4 py-3">Rp {{ number_format($p->total_bayar, 0, ',', '.') }}</td>
                        <td class="px-4 py-3"><x-status-badge :nilai="$p->status_pembayaran" /></td>
                        <td class="px-4 py-3"><x-status-badge :nilai="$p->status_pesanan" /></td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('pesanan.show', $p) }}" class="font-medium text-brand-700 hover:underline">Detail</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $pesanan->links() }}</div>
@else
    <div class="rounded-xl border border-dashed border-gray-300 bg-white p-10 text-center">
        <p class="font-semibold text-gray-800">Belum ada pesanan.</p>
        <x-button href="{{ route('produk.index') }}" class="mt-4">Mulai Belanja</x-button>
    </div>
@endif
@endsection
