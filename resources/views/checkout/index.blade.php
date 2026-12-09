@extends('layouts.app')

@section('judul', 'Checkout')

@section('isi')
<x-langkah-checkout :aktif="2" />
<div class="mb-5 flex flex-wrap items-center justify-between gap-2">
    <h1 class="text-2xl font-semibold text-brand-900">{{ ! empty($langsung) ? 'Checkout Langsung' : 'Checkout' }}</h1>
    @if (! empty($langsung))
        <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-medium text-brand-800">Isi keranjang Anda tetap tersimpan</span>
    @endif
</div>

<form id="form-checkout" method="POST" action="{{ $formAction ?? route('checkout.store') }}"
      class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(19rem,.85fr)]">
    @csrf
    <input type="hidden" name="ringkasan" value="{{ $ringkasan }}">
    @if (! empty($langsung))
        <input type="hidden" name="qty" value="{{ $qtyLangsung }}">
    @endif
    @if (! empty($produkTerpilih))
        @foreach ($produkTerpilih as $idTerpilih)
            <input type="hidden" name="produk_ids[]" value="{{ $idTerpilih }}">
        @endforeach
    @endif

    <div class="min-w-0 space-y-5">
        <section class="rounded-xl border border-gray-200 bg-white p-5 lg:p-6">
            <h2 class="mb-3 text-base font-semibold text-gray-900">1. Alamat Pengiriman</h2>
            <x-textarea nama="alamat_pengiriman" label="Alamat pengiriman" :baris="3" required>{{ old('alamat_pengiriman', $alamat) }}</x-textarea>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-5 lg:p-6">
            <h2 class="mb-1 text-base font-semibold text-gray-900">2. Pilih Metode Pembayaran</h2>
            <p class="mb-4 text-xs text-gray-500">Nomor Virtual Account atau kode QRIS langsung dibuat setelah Anda menekan tombol Bayar Sekarang.</p>
            <x-pilih-metode-bayar />
        </section>
    </div>

    <section class="min-w-0 rounded-xl border border-brand-200 bg-white p-5 lg:sticky lg:top-6 lg:p-6">
        <h2 class="mb-3 text-base font-semibold text-gray-900">Ringkasan Pesanan</h2>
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
            <div class="mt-3 flex flex-wrap items-baseline justify-between gap-x-3 rounded-lg bg-brand-50 p-3 font-semibold text-brand-900">
                <dt>Total Pembayaran</dt><dd class="text-lg tabular-nums">Rp {{ number_format($total, 0, ',', '.') }}</dd>
            </div>
        </dl>

        <x-button id="tombol-bayar-checkout" type="submit" class="mt-5 w-full py-3">Bayar Sekarang</x-button>
        @if (empty($langsung))
            <x-button varian="outline" :href="route('keranjang.index')" class="mt-2 w-full">Ubah Pilihan</x-button>
        @endif
        <p class="mt-3 text-xs leading-relaxed text-gray-500">Instruksi pembayaran Virtual Account atau QRIS akan langsung tampil di halaman berikutnya.</p>
    </section>
</form>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function () {
        var form = document.getElementById('form-checkout');
        var tombol = document.getElementById('tombol-bayar-checkout');
        if (!form || !tombol) return;

        form.addEventListener('submit', function () {
            tombol.disabled = true;
            tombol.classList.add('opacity-70', 'cursor-wait');
            tombol.textContent = 'Memproses pembayaran...';
        });
    })();
</script>
@endsection
