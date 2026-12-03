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

@if (\App\Support\SkemaCache::adaTabel('voucher'))
    <form method="GET" action="{{ $formAction ?? route('checkout.index') }}" class="mb-5 rounded-xl border border-gray-200 bg-white p-4">
        @if (! empty($langsung))
            <input type="hidden" name="qty" value="{{ $qtyLangsung }}">
        @elseif (($produkTerpilih ?? null) !== null)
            @foreach ($produkTerpilih as $idTerpilih)
                <input type="hidden" name="produk_ids[]" value="{{ $idTerpilih }}">
            @endforeach
        @endif
        <div class="flex flex-wrap items-end gap-2">
            <x-input nama="voucher" id="voucher-checkout" label="Kode voucher (opsional)" :value="$kodeVoucher" maxlength="40" />
            <x-button varian="outline">Terapkan</x-button>
        </div>
        @if ($galatVoucher)
            <p role="alert" class="mt-2 text-sm text-red-700">{{ $galatVoucher }}</p>
        @elseif ($voucher)
            <p role="status" class="mt-2 text-sm text-brand-800">Voucher {{ $voucher->kode }} diterapkan.</p>
        @endif
    </form>
@endif

<form method="POST" data-judul-memproses="Memproses pembayaran…" action="{{ $formAction ?? route('checkout.store') }}"
      class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(19rem,.85fr)]">
    @csrf
    <input type="hidden" name="ringkasan" value="{{ $ringkasan }}">
    @if ($voucher) <input type="hidden" name="voucher" value="{{ $voucher->kode }}"> @endif
    @if (! empty($langsung))
        <input type="hidden" name="qty" value="{{ $qtyLangsung }}">
    @endif
    @if (! empty($produkTerpilih))
        @foreach ($produkTerpilih as $idTerpilih)
            <input type="hidden" name="produk_ids[]" value="{{ $idTerpilih }}">
        @endforeach
    @endif

    <div class="space-y-5">
        <section class="rounded-xl border border-gray-200 bg-white p-5 lg:p-6">
            <h2 class="mb-3 text-base font-semibold text-gray-900">1. Alamat Pengiriman</h2>
            <div class="space-y-3">
                @if ($alamatTersimpan->isNotEmpty())
                    <x-select nama="alamat_id" label="Pilih alamat">
                        <option value="">Ketik alamat manual</option>
                        @foreach ($alamatTersimpan as $item)
                            <option value="{{ $item->id }}" @selected((string) old('alamat_id', $alamatTersimpan->firstWhere('utama', true)?->id) === (string) $item->id)>
                                {{ $item->label }} · {{ \Illuminate\Support\Str::limit($item->alamat, 80) }}
                            </option>
                        @endforeach
                    </x-select>
                @endif
                <x-textarea nama="alamat_pengiriman" label="{{ $alamatTersimpan->isEmpty() ? 'Alamat pengiriman' : 'Alamat manual jika tidak memilih alamat tersimpan' }}" :baris="3" :required="$alamatTersimpan->isEmpty()" maxlength="500">{{ old('alamat_pengiriman', $alamat) }}</x-textarea>
                @if (\App\Support\SkemaCache::adaTabel('alamat_customer'))
                    <details class="rounded-lg border border-gray-200 px-3 py-2" @if(old('simpan_alamat')) open @endif>
                        <summary class="cursor-pointer text-sm font-medium text-brand-800">Simpan alamat manual untuk nanti</summary>
                        <div class="mt-3 space-y-2">
                            <label class="flex gap-2 text-sm"><input type="checkbox" name="simpan_alamat" value="1" @checked(old('simpan_alamat'))> Simpan alamat ini</label>
                            <x-input nama="label_alamat" label="Label (opsional)" maxlength="50" :value="old('label_alamat')" />
                        </div>
                    </details>
                @endif
            </div>
        </section>

        @if ($total > 0)
            <section class="rounded-xl border border-gray-200 bg-white p-5 lg:p-6">
                <h2 class="mb-1 text-base font-semibold text-gray-900">2. Pilih Metode Pembayaran</h2>
                <p class="mb-4 text-xs text-gray-500">Nomor Virtual Account atau kode QRIS langsung dibuat setelah Anda menekan tombol Bayar Sekarang.</p>
                <x-pilih-metode-bayar />
            </section>
        @endif
    </div>

    <section class="rounded-xl border border-brand-200 bg-white p-5 lg:sticky lg:top-6 lg:p-6">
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
            @if ($diskon > 0)
                <div class="flex justify-between gap-2 text-brand-800"><dt>Potongan voucher</dt><dd>−Rp {{ number_format($diskon, 0, ',', '.') }}</dd></div>
            @endif
            <div class="mt-3 flex flex-wrap items-baseline justify-between gap-x-3 rounded-lg bg-brand-50 p-3 font-semibold text-brand-900">
                <dt>Total Pembayaran</dt><dd class="text-lg tabular-nums">Rp {{ number_format($total, 0, ',', '.') }}</dd>
            </div>
        </dl>

        <x-button type="submit" class="mt-5 w-full py-3">{{ $total > 0 ? 'Bayar Sekarang' : 'Buat Pesanan' }}</x-button>
        @if (empty($langsung))
            <x-button varian="outline" :href="route('keranjang.index')" class="mt-2 w-full">Ubah Pilihan</x-button>
        @endif
        @if ($total > 0)
            <p class="mt-3 text-xs leading-relaxed text-gray-500">Instruksi pembayaran Virtual Account atau QRIS akan langsung tampil di halaman berikutnya.</p>
        @endif
    </section>
</form>
@endsection
