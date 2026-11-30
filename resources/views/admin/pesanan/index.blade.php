@extends('layouts.admin')

@section('judul', 'Pesanan')

@section('isi')
    @php
        $daftarStatus = [
            '' => 'Semua status',
            'unpaid' => 'Belum dibayar',
            'paid' => 'Lunas',
            'failed' => 'Pembayaran gagal',
            'refunded' => 'Dana dikembalikan',
            'dijadwalkan' => 'Dijadwalkan',
            'dikerjakan' => 'Dikerjakan',
            'dikirim' => 'Dikirim',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            'perlu_tindakan' => 'Perlu tindakan',
        ];

        $daftarTipe = [
            'semua' => 'Semua',
            'produk' => 'Produk',
            'jasa' => 'Jasa',
        ];
    @endphp

    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center gap-2">
            @foreach ($daftarTipe as $tipeOpsi => $labelTipe)
                <a href="{{ route('admin.pesanan.index', ['tipe' => $tipeOpsi, 'status' => $status, 'q' => $kata, 'tinjau' => $tinjau ? 1 : null]) }}"
                   @if ($tipe === $tipeOpsi) aria-current="page" @endif
                   class="rounded-full px-4 py-1.5 text-sm font-medium {{ $tipe === $tipeOpsi ? 'bg-brand-700 text-white' : 'border border-gray-300 bg-white text-gray-600 hover:bg-gray-50' }}">
                    {{ $labelTipe }}
                </a>
            @endforeach

            <form method="GET" action="{{ route('admin.pesanan.index') }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="tipe" value="{{ $tipe }}">
                <x-input nama="q" label="Cari kode, invoice, atau pelanggan" tipe="search" :value="$kata" maxlength="100" />
                <div>
                    <label for="status" class="mb-1 block text-sm font-medium">Status</label>
                    <select id="status" name="status"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">
                    @foreach ($daftarStatus as $nilai => $labelStatus)
                        <option value="{{ $nilai }}" @selected($status === $nilai)>{{ $labelStatus }}</option>
                    @endforeach
                    </select>
                </div>
                <label class="flex items-center gap-2 py-2 text-sm">
                    <input type="checkbox" name="tinjau" value="1" @checked($tinjau)> Pembayaran perlu ditinjau
                </label>
                <x-button>Filter</x-button>
            </form>
        </div>

        <x-panel>
            @if ($pesanan->isEmpty())
                <div class="px-6 py-14 text-center">
                    <p class="font-semibold text-gray-800">Belum ada pesanan pada filter ini.</p>
                    <a href="{{ route('admin.pesanan.index') }}"
                        class="mt-3 inline-flex text-sm font-semibold text-brand-800 hover:text-brand-900">Lihat semua pesanan</a>
                </div>
            @else
                <ul class="divide-y divide-gray-100 xl:hidden" aria-label="Daftar pesanan" data-pesanan-kartu>
                    @foreach ($pesanan as $item)
                        @php
                            $jasa = $item instanceof \App\Models\PesananJasa;
                            $ruteDetail = $jasa ? 'admin.pesanan.jasa.show' : 'admin.pesanan.produk.show';
                        @endphp
                        <li class="space-y-3 p-4 sm:p-5">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h2 class="wrap-anywhere font-semibold text-gray-900">{{ $item->kode }}</h2>
                                    <p class="mt-0.5 wrap-anywhere text-sm text-gray-600">{{ $item->customer?->akun?->nama ?? 'Tanpa nama' }}</p>
                                </div>
                                <p class="text-sm font-semibold text-gray-900">Rp {{ number_format($item->total_bayar, 0, ',', '.') }}</p>
                            </div>

                            <p class="text-xs text-gray-600">{{ $jasa ? 'Jasa' : 'Produk' }} · {{ $item->tanggal_pesan?->translatedFormat('d M Y') ?? 'Tanpa tanggal' }}</p>
                            <dl class="grid grid-cols-2 gap-3 text-xs">
                                <div>
                                    <dt class="mb-1 text-gray-600">Pembayaran</dt>
                                    <dd><x-status-badge :nilai="$item->status_pembayaran" /></dd>
                                </div>
                                <div>
                                    <dt class="mb-1 text-gray-600">Status pesanan</dt>
                                    <dd>
                                        @if ($item->status_pesanan)
                                            <x-status-badge :nilai="$item->status_pesanan" />
                                        @else
                                            <span class="text-gray-600">Belum tercatat</span>
                                        @endif
                                    </dd>
                                </div>
                            </dl>
                            <x-button :href="route($ruteDetail, ['pesanan' => $item, ...\App\Support\DaftarPesanan::konteksAdmin(request(), 'pesanan')])" varian="brand-outline" ukuran="sm"
                                class="min-h-9 w-full sm:w-auto" aria-label="Lihat detail {{ $item->kode }}">Lihat detail</x-button>
                        </li>
                    @endforeach
                </ul>

                <div class="hidden overflow-x-auto xl:block">
                    <table class="w-full min-w-[52rem] text-left text-sm">
                        <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-medium">Kode / Pelanggan</th>
                                <th scope="col" class="px-3 py-3 font-medium">Jenis</th>
                                <th scope="col" class="px-3 py-3 font-medium">Pembayaran</th>
                                <th scope="col" class="px-3 py-3 font-medium">Status</th>
                                <th scope="col" class="px-3 py-3 font-medium">Tanggal</th>
                                <th scope="col" class="px-3 py-3 text-right font-medium">Nilai</th>
                                <th scope="col" class="px-5 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($pesanan as $item)
                                @php
                                    $ruteDetail = $item instanceof \App\Models\PesananJasa
                                        ? 'admin.pesanan.jasa.show'
                                        : 'admin.pesanan.produk.show';
                                @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-3.5">
                                        <span class="block font-medium text-gray-900">{{ $item->kode }}</span>
                                        <span class="mt-1 block text-xs text-gray-500">{{ $item->customer?->akun?->nama ?? '-' }}</span>
                                    </td>
                                    <td class="px-3 py-3.5 text-gray-600">{{ $item instanceof \App\Models\PesananJasa ? 'Jasa' : 'Produk' }}</td>
                                    <td class="px-3 py-3.5">
                                        <x-status-badge :nilai="$item->status_pembayaran" />
                                    </td>
                                    <td class="px-3 py-3.5">
                                        @if (isset($item->status_pesanan) && $item->status_pesanan)
                                            <x-status-badge :nilai="$item->status_pesanan" />
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5 text-gray-600">{{ $item->tanggal_pesan?->translatedFormat('d M Y') }}</td>
                                    <td class="whitespace-nowrap px-3 py-3.5 text-right font-medium text-gray-800">Rp {{ number_format($item->total_bayar, 0, ',', '.') }}</td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center justify-end gap-3">
                                            <a href="{{ route($ruteDetail, ['pesanan' => $item, ...\App\Support\DaftarPesanan::konteksAdmin(request(), 'pesanan')]) }}" class="font-medium text-brand-800 hover:text-brand-900">Detail</a>
                                        </div>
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
