@extends('layouts.admin')

@section('judul', 'Pengiriman')

@section('isi')
    @php
        $statusTab = [
            'siap' => 'Siap Kirim',
            'dikirim' => 'Dikirim',
            'selesai' => 'Selesai',
        ];
        $formatUang = fn ($nilai) => 'Rp ' . number_format((float) $nilai, 0, ',', '.');
    @endphp

    <div class="space-y-6">
        {{-- Filter status --}}
        <div>
            <div class="flex flex-wrap items-center gap-2">
                @foreach ($statusTab as $kunci => $label)
                    <a href="{{ route('admin.pengiriman.index', ['status' => $kunci, 'q' => $kata]) }}"
                        @if ($status === $kunci) aria-current="page" @endif
                        class="rounded-full px-4 py-1.5 text-sm font-medium {{ $status === $kunci ? 'bg-brand-700 text-white' : 'border border-gray-300 bg-white text-gray-600 hover:bg-gray-50' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        <x-pencarian-admin rute="admin.pengiriman.index" label="Cari kode, invoice, atau pelanggan" :kata="$kata" :filter="['status' => $status]" />

        <x-panel>
            @if ($pesanan->isEmpty())
                <div class="px-5 py-14 text-center">
                    <p class="font-semibold text-gray-800">Tidak ada pesanan pada status {{ strtolower($statusTab[$status]) }}.</p>
                    <p class="mt-1 text-sm text-gray-600">Pilih tab status lain untuk melihat daftar pengiriman lainnya.</p>
                </div>
            @else
                <ul class="divide-y divide-gray-100 xl:hidden" aria-label="Daftar pengiriman" data-pengiriman-kartu>
                    @foreach ($pesanan as $item)
                        <li class="space-y-3 p-4 sm:p-5">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h2 class="wrap-anywhere font-semibold text-gray-900">
                                        <a href="{{ route('admin.pesanan.produk.show', ['pesanan' => $item, ...\App\Support\DaftarPesanan::konteksAdmin(request(), 'pengiriman')]) }}" class="hover:underline">{{ $item->kode }}</a>
                                    </h2>
                                    <p class="mt-0.5 wrap-anywhere text-sm text-gray-600">{{ $item->customer?->akun?->nama ?? 'Tanpa nama' }}</p>
                                </div>
                                <x-status-badge :nilai="$item->status_pesanan ?? 'diproses'" />
                            </div>
                            <dl class="grid grid-cols-2 gap-3 text-sm">
                                <div class="col-span-2">
                                    <dt class="text-xs text-gray-600">Alamat kirim</dt>
                                    <dd class="wrap-anywhere whitespace-pre-line">{{ $item->alamat_pengiriman ?: 'Tanpa alamat' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-gray-600">Nilai pesanan</dt>
                                    <dd class="font-medium">{{ $formatUang($item->total_bayar) }}</dd>
                                </div>
                                @if ($status !== 'siap')
                                    <div>
                                        <dt class="text-xs text-gray-600">Kurir</dt>
                                        <dd class="wrap-anywhere">{{ $item->kurir?->akun?->nama ?? $item->kurir?->username ?? 'Tanpa kurir' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-gray-600">Tanggal kirim</dt>
                                        <dd>{{ $item->tanggal_kirim?->translatedFormat('d M Y') ?? 'Belum tercatat' }}</dd>
                                    </div>
                                @endif
                            </dl>
                            @include('admin.pengiriman._aksi', ['tampilan' => 'mobile'])
                        </li>
                    @endforeach
                </ul>

                <div class="hidden overflow-x-auto xl:block">
                    <table class="w-full min-w-[56rem] text-left text-sm">
                        <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-medium">Pesanan</th>
                                <th scope="col" class="px-3 py-3 font-medium">Alamat Kirim</th>
                                <th scope="col" class="px-3 py-3 text-right font-medium">Nilai</th>
                                <th scope="col" class="px-3 py-3 font-medium">Kurir</th>
                                <th scope="col" class="px-3 py-3 font-medium">Tanggal Kirim</th>
                                <th scope="col" class="px-5 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($pesanan as $item)
                                <tr>
                                    <td class="px-5 py-4 align-top">
                                        <a href="{{ route('admin.pesanan.produk.show', ['pesanan' => $item, ...\App\Support\DaftarPesanan::konteksAdmin(request(), 'pengiriman')]) }}" class="block font-medium text-brand-800 hover:underline">{{ $item->kode }}</a>
                                        <span class="mt-1 block text-xs text-gray-500">{{ $item->customer?->akun?->nama ?? 'Tanpa nama' }}</span>
                                        <span class="mt-1 block"><x-status-badge :nilai="$item->status_pesanan ?? 'diproses'" /></span>
                                    </td>
                                    <td class="max-w-[16rem] px-3 py-4 align-top text-gray-600">
                                        {{ $item->alamat_pengiriman ?: 'Tanpa alamat' }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4 text-right align-top font-medium text-gray-800">
                                        {{ $formatUang($item->total_bayar) }}
                                    </td>
                                    <td class="px-3 py-4 align-top text-gray-600">
                                        {{ $item->kurir?->akun?->nama ?? $item->kurir?->username ?? '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4 align-top text-gray-600">
                                        {{ $item->tanggal_kirim?->translatedFormat('d M Y') ?? '-' }}
                                    </td>
                                    <td class="px-5 py-4 text-right align-top">
                                        @include('admin.pengiriman._aksi', ['tampilan' => 'desktop'])
                                        @if ($status === 'selesai')
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($pesanan->hasPages())
                    <div class="border-t border-gray-100 px-5 py-4">
                        {{ $pesanan->links() }}
                    </div>
                @endif
            @endif
        </x-panel>
    </div>
@endsection
