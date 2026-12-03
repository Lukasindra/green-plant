@extends('layouts.invoice')

@section('judul', 'Invoice ' . ($pesanan->invoice_number ?? $pesanan->kode))

@section('kembali', auth()->user()?->isAdmin()
    ? route($tipe === 'jasa' ? 'admin.pesanan.jasa.show' : 'admin.pesanan.produk.show', ['pesanan' => $pesanan, ...\App\Support\DaftarPesanan::konteksAdmin(request())])
    : route($tipe === 'jasa' ? 'pesanan-jasa.show' : 'pesanan.show', $pesanan))

@section('isi')
@php
    $akun = $pesanan->customer?->akun;
    $alamat = $tipe === 'jasa' ? $pesanan->alamat_lokasi : $pesanan->alamat_pengiriman;
    $subtotal = $pesanan->detail->sum('subtotal');
    $ongkir = $tipe === 'produk' ? (int) $pesanan->ongkir : 0;
@endphp

<div class="flex flex-wrap items-start justify-between gap-4 border-b border-gray-200 pb-6">
    <div>
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-700">Green Plant</p>
        <h1 class="mt-1 text-2xl font-semibold">Invoice</h1>
        <p class="mt-1 text-sm text-gray-500">{{ $pesanan->invoice_number ?? $pesanan->kode }}</p>
    </div>
    <div class="text-right text-sm">
        <p class="font-medium">{{ $pesanan->tanggal_pesan?->translatedFormat('d M Y') }}</p>
        <p class="text-gray-500">Kode: {{ $pesanan->kode }}</p>
        <p class="mt-1">
            <x-status-badge :nilai="$pesanan->status_pembayaran" />
        </p>
    </div>
</div>

<div class="grid gap-6 py-6 break-words sm:grid-cols-2">
    <div>
        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Ditagihkan kepada</p>
        <p class="mt-1 text-sm font-medium">{{ $akun?->nama ?? 'Pelanggan' }}</p>
        @if ($akun?->no_hp)
            <p class="text-sm text-gray-600">{{ $akun->no_hp }}</p>
        @endif
        @if ($akun?->email)
            <p class="text-sm text-gray-600">{{ $akun->email }}</p>
        @endif
        <p class="mt-2 whitespace-pre-line text-sm text-gray-600">{{ $alamat }}</p>
    </div>
    <div class="sm:text-right">
        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pembayaran</p>
        <p class="mt-1 text-sm">Midtrans Snap</p>
        @if ($pesanan->midtrans_payment_type)
            <p class="text-sm text-gray-600">{{ strtoupper($pesanan->midtrans_payment_type) }}</p>
        @endif
        @if ($pesanan->midtrans_transaction_id)
            <p class="text-xs text-gray-500">ID transaksi: {{ $pesanan->midtrans_transaction_id }}</p>
        @endif
        @if ($pesanan->tanggal_bayar)
            <p class="mt-1 text-sm text-gray-600">Dibayar {{ $pesanan->tanggal_bayar->translatedFormat('d M Y') }}</p>
        @endif
    </div>
</div>

<table class="w-full table-fixed border-collapse text-xs sm:text-sm">
    <caption class="sr-only">Rincian item invoice</caption>
    <thead>
        <tr class="border-y border-gray-200 bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
            <th scope="col" class="w-[34%] px-1 py-2 font-medium sm:px-3">Item</th>
            <th scope="col" class="w-[12%] px-1 py-2 text-center font-medium sm:px-3">Qty</th>
            <th scope="col" class="w-[27%] px-1 py-2 text-right font-medium sm:px-3">Harga</th>
            <th scope="col" class="w-[27%] px-1 py-2 text-right font-medium sm:px-3">Subtotal</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($pesanan->detail as $d)
            <tr class="border-b border-gray-100">
                <td class="break-words px-1 py-3 sm:px-3">{{ $tipe === 'jasa' ? ($d->jasa?->nama ?? 'Jasa') : ($d->produk?->nama ?? 'Produk') }}</td>
                <td class="break-words px-1 py-3 text-center sm:px-3">{{ $d->qty }}</td>
                <td class="break-words px-1 py-3 text-right sm:px-3">Rp {{ number_format((int) $d->harga, 0, ',', '.') }}</td>
                <td class="break-words px-1 py-3 text-right sm:px-3">Rp {{ number_format((int) $d->subtotal, 0, ',', '.') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<div class="total-invoice mt-4 ml-auto max-w-xs space-y-1 text-sm">
    <div class="flex justify-between"><span class="text-gray-500">Subtotal</span><span>Rp {{ number_format((int) $subtotal, 0, ',', '.') }}</span></div>
    @if ($tipe === 'produk')
        <div class="flex justify-between"><span class="text-gray-500">Ongkir</span><span>Rp {{ number_format($ongkir, 0, ',', '.') }}</span></div>
    @endif
    @if ((int) ($pesanan->diskon_voucher ?? 0) > 0)
        <div class="flex justify-between"><span>Potongan voucher</span><span>−Rp {{ number_format($pesanan->diskon_voucher, 0, ',', '.') }}</span></div>
    @endif
    <div class="flex justify-between border-t border-gray-200 pt-2 text-base font-semibold">
        <span>Total</span><span class="text-brand-700">Rp {{ number_format((int) $pesanan->total_bayar, 0, ',', '.') }}</span>
    </div>
</div>

<p class="mt-8 border-t border-gray-200 pt-4 text-xs text-gray-500">
    Invoice ini dibuat otomatis oleh Green Plant. Pembayaran diproses secara aman oleh Midtrans.
</p>
@endsection
