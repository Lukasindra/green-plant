@extends('layouts.app')

@section('judul', 'Pesanan ' . $pesanan->kode)

@section('isi')
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <h1 class="text-2xl font-semibold text-brand-900">Pesanan {{ $pesanan->kode }}</h1>
    <div class="flex items-center gap-3">
        <a href="{{ route('pesanan-jasa.index') }}" class="text-sm text-brand-700 hover:underline">&larr; Semua pesanan jasa</a>
        <x-button varian="outline" :href="route('pesanan-jasa.invoice', $pesanan)">Cetak Invoice</x-button>
    </div>
</div>

<x-ringkasan-status-pesanan :pesanan="$pesanan" tipe="jasa" />
<x-progres-pesanan :pesanan="$pesanan" tipe="jasa" />

<div class="grid items-start gap-6 lg:grid-cols-2">

    @if ($pesanan->relationLoaded('riwayat') && $pesanan->riwayat->isNotEmpty())
        <section class="rounded-xl border border-gray-200 bg-white p-5" aria-label="Riwayat pesanan">
            <h2 class="mb-4 text-sm font-semibold">Riwayat Pesanan</h2>
            <ol class="space-y-3 border-l border-gray-200 pl-4">
                @foreach ($pesanan->riwayat->sortByDesc('created_at') as $r)
                    <li class="relative">
                        <span class="absolute -left-[21px] top-1.5 h-2.5 w-2.5 rounded-full bg-brand-600"></span>
                        <p class="text-sm font-medium">{{ \App\Support\CatatanPesanan::label($r->status) }}</p>
                        @if ($r->keterangan)
                            <p class="text-xs text-gray-500">{{ $r->keterangan }}</p>
                        @endif
                        <p class="text-xs text-gray-600">{{ $r->created_at?->translatedFormat('d M Y H:i') }}</p>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    {{-- Detail pesanan --}}
    <section class="rounded-xl border border-gray-200 bg-white p-5">
        <h2 class="mb-3 text-sm font-semibold">Detail Pesanan</h2>

        <dl class="mb-4 grid grid-cols-[110px_1fr] gap-y-1 text-sm">
            <dt class="text-gray-500">Tanggal</dt><dd>{{ $pesanan->tanggal_pesan->translatedFormat('d M Y') }}</dd>
            <dt class="text-gray-500">Jadwal (WIB)</dt>
            <dd>
                @if ($jadwalWib = \App\Support\Waktu::wib($pesanan->jadwal_pengerjaan))
                    <time datetime="{{ $jadwalWib->toIso8601String() }}">{{ $jadwalWib->translatedFormat('d M Y, H:i') }}</time>
                @else
                    Belum dijadwalkan
                @endif
            </dd>
            <dt class="text-gray-500">Pembayaran</dt><dd><x-status-badge :nilai="$pesanan->status_pembayaran" /></dd>
            <dt class="text-gray-500">Status</dt><dd><x-status-badge :nilai="$pesanan->status_pesanan" /></dd>
            <dt class="text-gray-500">Invoice</dt><dd>{{ $pesanan->invoice_number ?? $pesanan->kode }}</dd>
            <dt class="text-gray-500">Lokasi</dt><dd class="whitespace-pre-line wrap-anywhere">{{ $pesanan->alamat_lokasi }}</dd>
            <dt class="text-gray-500">Catatan</dt><dd class="whitespace-pre-line wrap-anywhere">{{ $pesanan->catatan ?: '-' }}</dd>
        </dl>

        <ul class="divide-y divide-gray-100 border-t border-gray-200 text-sm">
            @foreach ($pesanan->detail as $d)
                <li class="flex items-start justify-between gap-3 py-2">
                    <span><span class="font-medium text-brand-800">{{ $d->jasa?->nama }}</span> <span class="text-gray-600">x{{ $d->qty }} {{ $d->jasa?->satuan }}</span></span>
                    <span class="shrink-0">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</span>
                </li>
            @endforeach
        </ul>

        <dl class="mt-3 space-y-1 border-t border-gray-200 pt-3 text-sm">
            @if ($pesanan->diskon_voucher > 0)
                <div class="flex justify-between"><dt>Subtotal</dt><dd>Rp {{ number_format($pesanan->detail->sum('subtotal'), 0, ',', '.') }}</dd></div>
                <div class="flex justify-between"><dt>Potongan voucher</dt><dd>−Rp {{ number_format($pesanan->diskon_voucher, 0, ',', '.') }}</dd></div>
            @endif
            <div class="flex justify-between"><dt>Total Pembayaran</dt>
                <dd class="text-base font-semibold text-brand-700">Rp {{ number_format($pesanan->total_bayar, 0, ',', '.') }}</dd>
            </div>
        </dl>
    </section>
</div>
<x-form-ulasan-pesanan :pesanan="$pesanan" tipe="jasa" :ulasan="$ulasan" />
<x-retur-pesanan :pesanan="$pesanan" tipe="jasa" :riwayat="$riwayatRetur" />
@endsection
