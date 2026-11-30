@extends('layouts.app')

@section('judul', 'Checkout')

@section('isi')
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <h1 class="text-xl font-semibold">{{ ! empty($langsung) ? 'Checkout Langsung' : 'Checkout' }}</h1>
    @if (! empty($langsung))
        <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-medium text-brand-800">Isi keranjang Anda tetap tersimpan</span>
    @endif
</div>

<p role="note" class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
    Stok pada ringkasan ini belum ditahan. Ketersediaan dapat berubah sebelum pembayaran terkonfirmasi.
</p>

<form method="POST" action="{{ $formAction ?? route('checkout.store') }}" class="grid gap-6 lg:grid-cols-2">
    @csrf
    @if (! empty($langsung))
        <input type="hidden" name="qty" value="{{ $qtyLangsung }}">
    @endif
    @if (! empty($produkTerpilih))
        @foreach ($produkTerpilih as $idTerpilih)
            <input type="hidden" name="produk_ids[]" value="{{ $idTerpilih }}">
        @endforeach
    @endif

    {{-- Detail pesanan --}}
    <section class="rounded-xl border border-gray-200 bg-white p-5">
        <h2 class="mb-3 text-sm font-semibold">Detail Pesanan</h2>

        <ul class="divide-y divide-gray-100 text-sm">
            @foreach ($baris as $b)
                <li class="flex items-center justify-between gap-4 py-2">
                    <span>
                        {{ $b['produk']->nama }} <span class="text-gray-400">x{{ $b['qty'] }}</span>
                        <span class="mt-1 block text-xs text-gray-500">Stok tersedia saat ini: {{ number_format($b['produk']->stok) }} unit</span>
                    </span>
                    <span class="shrink-0">Rp {{ number_format($b['subtotal'], 0, ',', '.') }}</span>
                </li>
            @endforeach
        </ul>

        <dl class="mt-3 space-y-1 border-t border-gray-200 pt-3 text-sm">
            <div class="flex justify-between"><dt>Subtotal</dt><dd>Rp {{ number_format($subtotal, 0, ',', '.') }}</dd></div>
            <div class="flex justify-between"><dt>Ongkir</dt><dd>Rp {{ number_format($ongkir, 0, ',', '.') }}</dd></div>
            <div class="flex justify-between pt-1 text-base font-semibold">
                <dt>Total Pembayaran</dt><dd class="text-brand-700">Rp {{ number_format($total, 0, ',', '.') }}</dd>
            </div>
        </dl>

        <div class="mt-5">
            <x-textarea nama="alamat_pengiriman" label="Alamat pengiriman" :baris="3" required>{{ old('alamat_pengiriman', $alamat) }}</x-textarea>
        </div>
    </section>

    {{-- Pembayaran --}}
    <section class="rounded-xl border border-gray-200 bg-white p-5">
        <h2 class="mb-3 text-sm font-semibold">Pembayaran via Midtrans</h2>

        <div class="mb-4 grid grid-cols-2 gap-2 text-center text-xs text-gray-600 sm:grid-cols-4">
            @foreach (['QRIS', 'E-Wallet', 'Transfer Bank', 'Kartu'] as $metode)
                <span class="rounded-lg border border-gray-200 px-2 py-2">{{ $metode }}</span>
            @endforeach
        </div>

        <x-button class="w-full py-3">Buat Pesanan &amp; Bayar</x-button>
        <p class="mt-2 text-center text-xs text-gray-500">Jendela pembayaran Midtrans (Snap) akan terbuka setelah pesanan dibuat.</p>
    </section>
</form>
@endsection
