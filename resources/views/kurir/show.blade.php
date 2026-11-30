@extends('layouts.app')

@section('judul', 'Antar ' . $pesanan->kode)

@section('isi')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-xl font-semibold">Pesanan {{ $pesanan->kode }}</h1>
        <a href="{{ route('kurir.index') }}" class="text-sm text-brand-700 hover:underline">&larr; Tugas antar</a>
    </div>

    @php
        $noHp = $pesanan->customer?->akun?->no_hp;
        $hpBersih = $noHp ? preg_replace('/[^0-9]/', '', $noHp) : null;
        $wa = $hpBersih
            ? (str_starts_with($hpBersih, '0') ? '62' . substr($hpBersih, 1) : $hpBersih)
            : null;
        $mapsUrl = filled($pesanan->alamat_pengiriman)
            ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($pesanan->alamat_pengiriman)
            : null;
    @endphp

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-gray-200 bg-white p-5">
            <h2 class="mb-3 text-sm font-semibold">Tujuan Pengantaran</h2>
            <dl class="grid grid-cols-[110px_1fr] gap-y-1.5 text-sm">
                <dt class="text-gray-500">Penerima</dt><dd>{{ $pesanan->customer?->akun?->nama ?? '-' }}</dd>
                <dt class="text-gray-500">No. HP</dt>
                <dd>
                    @if ($noHp)
                        <a href="tel:{{ $noHp }}" class="font-medium text-brand-700 hover:underline">{{ $noHp }}</a>
                    @else
                        -
                    @endif
                </dd>
                <dt class="text-gray-500">Alamat</dt><dd>{{ $pesanan->alamat_pengiriman }}</dd>
                <dt class="text-gray-500">Status</dt><dd><x-status-badge :nilai="$pesanan->status_pesanan" /></dd>
            </dl>

            @if ($mapsUrl || $wa)
                <div class="mt-4 flex flex-wrap gap-2 border-t border-gray-100 pt-4">
                    @if ($mapsUrl)
                        <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-50">
                            <svg class="h-4 w-4 text-brand-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                            </svg>
                            Buka di Google Maps
                        </a>
                    @endif
                    @if ($wa)
                        <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 rounded-lg border border-brand-200 bg-brand-50 px-3 py-2 text-xs font-semibold text-brand-800 transition hover:bg-brand-100">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                            </svg>
                            Hubungi via WhatsApp
                        </a>
                    @endif
                </div>
            @endif

            @if ($pesanan->metode_pembayaran === 'cod')
                <p class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                    Pesanan COD. Pembayaran dikonfirmasi admin.
                </p>
            @endif
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-5">
            <h2 class="mb-3 text-sm font-semibold">Isi Pesanan</h2>
            <ul class="divide-y divide-gray-100 border-t border-gray-200 text-sm">
                @foreach ($pesanan->detail as $d)
                    <li class="flex items-center justify-between py-2">
                        <span>{{ $d->produk?->nama ?? 'Produk' }}</span>
                        <span class="text-gray-500">x{{ $d->qty }}</span>
                    </li>
                @endforeach
            </ul>

            @if ($pesanan->status_pesanan === 'dikirim')
                <form method="POST" action="{{ route('kurir.selesai', $pesanan) }}" class="mt-5"
                      onsubmit="return confirm('Tandai pesanan ini sudah diterima customer?')">
                    @csrf
                    <button type="submit"
                            class="w-full rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-800">
                        Tandai Terkirim
                    </button>
                </form>
            @endif
        </section>
    </div>
@endsection
