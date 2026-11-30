@extends('layouts.app')

@section('judul', 'Checkout')

@section('isi')
<x-langkah-checkout :aktif="2" />
<h1 class="mb-4 text-xl font-semibold">{{ ! empty($langsung) ? 'Checkout Langsung' : 'Checkout' }}</h1>

<form method="POST" action="{{ $formAction ?? route('checkout.store') }}" class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(19rem,.85fr)]">
    @csrf
    @if (! empty($langsung))
        <input type="hidden" name="qty" value="{{ $qtyLangsung }}">
    @endif
    @if (! empty($produkTerpilih))
        @foreach ($produkTerpilih as $idTerpilih)
            <input type="hidden" name="produk_ids[]" value="{{ $idTerpilih }}">
        @endforeach
    @endif

    <section class="rounded-xl border border-gray-200 bg-white p-5">
        <h2 class="mb-3 text-base font-semibold">Pengiriman</h2>
        <x-textarea nama="alamat_pengiriman" label="Alamat pengiriman" :baris="3" required>{{ old('alamat_pengiriman', $alamat) }}</x-textarea>
    </section>

    <section class="rounded-xl border border-gray-200 bg-white p-5">
        <h2 class="mb-3 text-base font-semibold">Ringkasan pesanan</h2>
        <ul class="divide-y divide-gray-100 text-sm">
            @foreach ($baris as $b)
                <li class="flex items-start justify-between gap-3 py-2">
                    <span class="min-w-0 wrap-anywhere">{{ $b['produk']->nama }} <span class="text-gray-600">×{{ $b['qty'] }}</span></span>
                    <span class="shrink-0">Rp {{ number_format($b['subtotal'], 0, ',', '.') }}</span>
                </li>
            @endforeach
        </ul>

        <dl class="mt-3 space-y-1 border-t border-gray-200 pt-3 text-sm">
            <div class="flex justify-between"><dt>Subtotal</dt><dd>Rp {{ number_format($subtotal, 0, ',', '.') }}</dd></div>
            <div class="flex justify-between"><dt>Ongkir</dt><dd>Rp {{ number_format($ongkir, 0, ',', '.') }}</dd></div>
            <div class="flex flex-wrap justify-between gap-x-3 pt-1 text-base font-semibold">
                <dt>Total Pembayaran</dt><dd class="text-brand-700">Rp {{ number_format($total, 0, ',', '.') }}</dd>
            </div>
        </dl>

        <x-button class="mt-5 w-full py-3">Lanjut ke Pembayaran</x-button>
        <p class="mt-3 text-sm leading-relaxed text-gray-600">Pesanan akan dibuat. Di halaman berikutnya, tekan <strong>Bayar Sekarang</strong> untuk memilih metode pembayaran di Midtrans.</p>
    </section>
</form>
@endsection
