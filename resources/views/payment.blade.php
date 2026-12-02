@extends('layouts.app')

@section('judul', 'Pembayaran ' . ($pesanan->invoice_number ?? $pesanan->kode))

@section('isi')
@php
    $dibatalkan = $pesanan->status_pesanan === 'dibatalkan';
    $gagal = $pesanan->status_pembayaran === 'failed';
    $punyaToken = ! $dibatalkan && ! $gagal && filled($pesanan->snap_token);
    $adaTransaksi = ! $dibatalkan && ($punyaToken || filled($pesanan->snap_token) || filled($pesanan->midtrans_order_id));
    $menunggu = $punyaToken && request()->boolean('menunggu');
    $clientKey = config('midtrans.client_key');
    $bisaBukaSnap = $punyaToken && filled($clientKey);
    $kelasTindakan = 'w-full sm:w-auto data-[utama=true]:bg-brand-700 data-[utama=true]:text-white data-[utama=true]:hover:border-brand-800 data-[utama=true]:hover:bg-brand-800';
    $snapUrl = config('midtrans.is_production')
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js';
    $parameter = ['tipe' => $tipe, 'pesanan' => $pesanan->id];
    $detail = route($tipe === 'jasa' ? 'pesanan-jasa.show' : 'pesanan.show', $pesanan);
@endphp

@if ($tipe === 'produk')
    <x-langkah-checkout :aktif="3" />
@endif
<h1 class="mb-1 text-2xl font-semibold text-brand-900">Pembayaran</h1>
<p class="mb-5 text-sm text-gray-600">Invoice <strong class="wrap-anywhere">{{ $pesanan->invoice_number ?? $pesanan->kode }}</strong></p>

<div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(22rem,.8fr)] lg:gap-6">
    <section class="rounded-xl border border-brand-200 bg-white p-5 lg:p-6" aria-labelledby="judul-bayar"
        @if ($adaTransaksi)
            data-pembayaran data-url-status="{{ route('payment.status', $parameter) }}"
            data-url-kembali="{{ route('payment.show', $parameter) }}" data-url-detail="{{ $detail }}"
            data-token="{{ $punyaToken ? $pesanan->snap_token : '' }}" data-menunggu="{{ $menunggu ? 'true' : 'false' }}"
        @endif>
        <h2 id="judul-bayar" class="text-base font-semibold">Bayar via Midtrans Snap</h2>
        @if ($pesanan->pembayaran_kedaluwarsa_pada && ! $dibatalkan)
            @php
                $batasBayar = \Illuminate\Support\Carbon::parse($pesanan->pembayaran_kedaluwarsa_pada)->setTimezone('Asia/Jakarta');
            @endphp
            <p class="mt-1 text-sm text-gray-700">Batas pembayaran <time datetime="{{ $batasBayar->toIso8601String() }}">{{ $batasBayar->translatedFormat('d M Y, H:i') }} WIB</time>.</p>
        @endif

        <div class="mt-4 rounded-lg bg-brand-50 p-4" role="status" aria-atomic="true">
            <p id="label-status-bayar" class="font-semibold text-brand-900">
                @if ($dibatalkan) Pesanan dibatalkan
                @elseif ($gagal) Pembayaran gagal
                @elseif ($menunggu) Menunggu konfirmasi
                @else Menunggu pembayaran
                @endif
            </p>
            <p id="pesan-status-bayar" class="mt-1 text-sm leading-relaxed text-gray-700">
                @if ($dibatalkan)
                    Pesanan ini sudah ditutup. Hubungi toko jika kamu sudah membayar.
                @elseif ($gagal)
                    Transaksi sebelumnya gagal atau kedaluwarsa. Kamu dapat mencoba lagi selama batas pembayaran masih berlaku.
                @elseif ($menunggu)
                    Pembayaran belum dikonfirmasi Midtrans. Jika sudah membayar, pilih Cek Status Pembayaran.
                @elseif (! $punyaToken)
                    Buat sesi pembayaran untuk melanjutkan.
                @else
                    Pilih metode pembayaran di Midtrans, lalu ikuti instruksinya.
                @endif
            </p>
        </div>

        <div class="mt-5 flex flex-wrap gap-2.5">
            @foreach ($menunggu ? ['status', 'bayar'] : ['bayar', 'status'] as $tindakan)
                @if ($tindakan === 'bayar' && $bisaBukaSnap)
                    <x-button id="tombol-bayar" type="button" varian="brand-outline" :class="$kelasTindakan" data-utama="{{ $menunggu ? 'false' : 'true' }}">
                        {{ $menunggu ? 'Buka Kembali Midtrans' : 'Bayar Sekarang' }}
                    </x-button>
                @elseif ($tindakan === 'status' && $adaTransaksi)
                    <x-button id="cek-status-bayar" :href="route('payment.success', $parameter)" varian="brand-outline"
                        :class="$kelasTindakan" data-utama="{{ $menunggu || ($punyaToken && ! $bisaBukaSnap) ? 'true' : 'false' }}">
                        Cek Status Pembayaran
                    </x-button>
                @endif
            @endforeach

            @if ($bisaBukaSnap)
                <noscript>
                    <style>#tombol-bayar { display: none; }</style>
                    <p class="text-sm text-gray-700">Aktifkan JavaScript untuk membuka jendela Midtrans.</p>
                </noscript>
            @endif

            @if ($dibatalkan || ($punyaToken && blank($clientKey)))
                <x-button :href="route('kontak')" varian="outline">Hubungi Toko</x-button>
            @endif
        </div>

        @if ($punyaToken && blank($clientKey))
            <p class="mt-3 text-sm text-red-800">Jendela pembayaran sedang tidak tersedia. Hubungi toko untuk bantuan.</p>
        @endif

        @if ($punyaToken)
            <details class="mt-5 rounded-lg border border-gray-200 px-4">
                <summary class="cursor-pointer py-3 text-sm font-medium text-gray-700">Opsi bayar ulang</summary>
                <form method="POST" action="{{ route('payment.retry', $parameter) }}" class="border-t border-gray-100 py-3">
                    @csrf
                    <p class="mb-3 text-sm text-gray-600">Gunakan jika transaksi sebelumnya sudah berakhir. Nomor invoice dan batas pembayaran tetap berlaku.</p>
                    <x-button varian="outline">Coba Bayar Ulang</x-button>
                </form>
            </details>
        @elseif (! $dibatalkan)
            <form method="POST" action="{{ route('payment.retry', $parameter) }}" class="mt-4">
                @csrf
                <x-button>{{ $gagal ? 'Coba Bayar Ulang' : 'Buat Pembayaran' }}</x-button>
            </form>
        @endif

        <a href="{{ $detail }}" class="mt-4 inline-block text-sm font-medium text-brand-800 underline underline-offset-2">Lihat detail pesanan</a>

        @if (! config('midtrans.is_production'))
            <p class="mt-4 border-t border-gray-200 pt-3 text-xs text-gray-600">Mode sandbox Midtrans. Gunakan metode pembayaran uji.</p>
        @endif
    </section>

    <section class="rounded-xl border border-gray-200 bg-white p-5 lg:p-6">
        <h2 class="mb-3 text-base font-semibold">Ringkasan pesanan</h2>
        <dl class="mb-4 grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 gap-y-1 text-sm">
            <dt class="text-gray-600">Kode</dt><dd class="wrap-anywhere">{{ $pesanan->kode }}</dd>
            <dt class="text-gray-600">Tanggal</dt><dd>{{ $pesanan->tanggal_pesan->translatedFormat('d M Y') }}</dd>
        </dl>
        <ul class="divide-y divide-gray-100 border-t border-gray-200 text-sm">
            @foreach ($pesanan->detail as $d)
                <li class="flex items-start justify-between gap-3 py-2">
                    <span class="min-w-0 wrap-anywhere">{{ $d->produk?->nama ?? $d->jasa?->nama }} <span class="text-gray-600">×{{ $d->qty }}</span></span>
                    <span class="shrink-0">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</span>
                </li>
            @endforeach
        </ul>
        <dl class="mt-3 space-y-1 border-t border-gray-200 pt-3 text-sm">
            @if ($tipe === 'produk')
                <div class="flex justify-between gap-3"><dt>Subtotal</dt><dd>Rp {{ number_format($pesanan->detail->sum('subtotal'), 0, ',', '.') }}</dd></div>
                <div class="flex justify-between gap-3"><dt>Ongkir</dt><dd>Rp {{ number_format($pesanan->ongkir, 0, ',', '.') }}</dd></div>
            @endif
            <div class="mt-3 flex flex-wrap items-baseline justify-between gap-x-3 rounded-lg bg-brand-50 p-3 font-semibold text-brand-900">
                <dt>Total Pembayaran</dt><dd class="text-lg tabular-nums">Rp {{ number_format($pesanan->total_bayar, 0, ',', '.') }}</dd>
            </div>
        </dl>
    </section>
</div>

@if ($punyaToken && filled($clientKey))
    <script src="{{ $snapUrl }}" data-client-key="{{ $clientKey }}"></script>
@endif

@endsection

