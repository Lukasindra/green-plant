@extends('layouts.app')

@section('judul', 'Pembayaran ' . ($pesanan->invoice_number ?? $pesanan->kode))

@section('isi')
@php
$dibatalkan = $pesanan->status_pesanan === 'dibatalkan';
$gagal = $pesanan->status_pembayaran === 'failed';
$provider = $pesanan->getAttribute('payment_provider');
$vaNumber = $pesanan->getAttribute('va_number');
$qrUrl = $pesanan->getAttribute('qr_url');
$modeCore = filled($provider) && (filled($vaNumber) || filled($qrUrl));
$mandiri = $provider === 'mandiri' ? \App\Services\MidtransCoreService::pecahMandiri($vaNumber) : null;
$panduan = $modeCore ? \App\Services\MidtransCoreService::panduan($provider) : [];
$labelProvider = $modeCore ? \App\Services\MidtransCoreService::labelProvider($provider) : 'Midtrans';

$punyaToken = ! $dibatalkan && ! $gagal && filled($pesanan->snap_token);
$adaTransaksi = ! $dibatalkan && ($modeCore || $punyaToken || filled($pesanan->midtrans_order_id));
$menunggu = ($modeCore || $punyaToken) && request()->boolean('menunggu');
$clientKey = config('midtrans.client_key');
$bisaBukaSnap = ! $modeCore && $punyaToken && filled($clientKey);
$snapUrl = config('midtrans.is_production')
? 'https://app.midtrans.com/snap/snap.js'
: 'https://app.sandbox.midtrans.com/snap/snap.js';
$parameter = ['tipe' => $tipe, 'pesanan' => $pesanan->id];
$detail = route($tipe === 'jasa' ? 'pesanan-jasa.show' : 'pesanan.show', $pesanan);
$batasBayar = $pesanan->pembayaran_kedaluwarsa_pada
? \Illuminate\Support\Carbon::parse($pesanan->pembayaran_kedaluwarsa_pada)->setTimezone('Asia/Jakarta')
: null;
@endphp

@if ($tipe === 'produk')
<x-langkah-checkout :aktif="3" />
@endif

<div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-semibold text-brand-900">Menunggu Pembayaran</h1>
        <p class="mt-0.5 text-sm text-gray-600">Invoice <strong class="wrap-anywhere">{{ $pesanan->invoice_number ?? $pesanan->kode }}</strong></p>
    </div>

    @if ($batasBayar && ! $dibatalkan && ! $gagal)
    <div class="w-full rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 sm:w-auto sm:text-right">
        <p class="text-[11px] font-medium uppercase tracking-wide text-amber-800">Sisa waktu bayar</p>
        <p id="hitung-mundur" data-expiry="{{ $batasBayar->toIso8601String() }}"
            class="font-mono text-lg font-bold tabular-nums text-amber-900">--:--:--</p>
        <p class="text-[11px] text-amber-700">Batas: {{ $batasBayar->translatedFormat('d M Y, H:i') }} WIB</p>
    </div>
    @endif
</div>

<div id="halaman-pembayaran"
    data-url-status="{{ route('payment.status', $parameter) }}"
    data-url-detail="{{ $detail }}"
    data-url-kembali="{{ route('payment.show', $parameter) }}"
    data-snap-token="{{ $bisaBukaSnap ? $pesanan->snap_token : '' }}"
    class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(22rem,.8fr)_minmax(0,1fr)] lg:gap-6">
    <div class="min-w-0 space-y-5 lg:order-2">
        <section class="rounded-xl border border-brand-200 bg-white p-5 lg:p-6" aria-labelledby="judul-bayar">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-4">
                <div>
                    <h2 id="judul-bayar" class="text-base font-semibold text-gray-900">
                        {{ $modeCore ? $labelProvider : 'Bayar via Midtrans Snap' }}
                    </h2>
                    <p id="label-status-bayar" class="mt-0.5 text-xs font-medium text-brand-700">
                        @if ($dibatalkan) Pesanan dibatalkan
                        @elseif ($gagal) Pembayaran gagal / kedaluwarsa
                        @elseif ($menunggu) Menunggu konfirmasi pembayaran
                        @else Menunggu pembayaran
                        @endif
                    </p>
                </div>
                <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-800">
                    Rp {{ number_format($pesanan->total_bayar, 0, ',', '.') }}
                </span>
            </div>

            <p id="pesan-status-bayar" class="mt-3 rounded-lg bg-brand-50/70 px-3.5 py-2.5 text-sm text-gray-700" role="status" aria-atomic="true">
                @if ($dibatalkan)
                Pesanan ini sudah ditutup. Hubungi toko jika Anda sudah membayar.
                @elseif ($gagal)
                Transaksi sebelumnya gagal atau kedaluwarsa. Pilih metode pembayaran di bawah untuk mencoba lagi.
                @elseif ($menunggu)
                Pembayaran belum dikonfirmasi Midtrans. Jika sudah membayar, pilih Cek Status Pembayaran.
                @elseif ($modeCore && $provider === 'qris')
                Scan kode QRIS di bawah ini menggunakan aplikasi e-wallet atau mobile banking Anda.
                @elseif ($modeCore)
                Selesaikan transfer ke nomor Virtual Account di bawah ini sesuai nominal tagihan.
                @elseif ($punyaToken)
                Tekan Bayar Sekarang untuk membuka jendela Midtrans, lalu ikuti instruksinya.
                @else
                Pilih metode pembayaran di bawah ini untuk membuat instruksi pembayaran baru.
                @endif
            </p>

            {{-- Instruksi Core API: VA / Mandiri / QRIS --}}
            @if ($modeCore && ! $dibatalkan && ! $gagal)
            @if ($provider === 'qris' && filled($qrUrl))
            <div class="mt-5 flex flex-col items-center rounded-xl border border-gray-200 bg-gray-50 p-5 text-center">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Scan QRIS</p>
                <div class="mt-3 rounded-xl border border-gray-200 bg-white p-3 shadow-xs">
                    <img src="{{ $qrUrl }}" alt="Kode QRIS Pembayaran {{ $pesanan->invoice_number ?? $pesanan->kode }}"
                        class="h-56 w-56 object-contain">
                </div>
                <p class="mt-3 text-xs text-gray-500">Mendukung GoPay, OVO, DANA, ShopeePay, dan seluruh Mobile Banking berlogo QRIS.</p>
                <div class="mt-4 flex flex-wrap justify-center gap-2">
                    <a href="{{ $qrUrl }}" target="_blank" rel="noopener noreferrer" download="qris-{{ $pesanan->invoice_number ?? $pesanan->kode }}.png"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-brand-700 bg-white px-4 py-2 text-xs font-semibold text-brand-800 transition hover:bg-brand-50">
                        Download QR
                    </a>
                </div>
            </div>
            @elseif ($provider === 'mandiri' && $mandiri)
            <div class="mt-5 space-y-3 rounded-xl border border-gray-200 bg-gray-50 p-4">
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 bg-white p-3.5">
                    <div class="min-w-0 max-w-full">
                        <p class="text-xs text-gray-500">Kode Perusahaan (Biller Code)</p>
                        <p class="mt-0.5 break-all font-mono text-base font-bold tracking-wide text-gray-900 sm:text-lg sm:tracking-wider">{{ $mandiri['biller_code'] }}</p>
                    </div>
                    <button type="button" data-salin="{{ $mandiri['biller_code'] }}"
                        class="shrink-0 rounded-lg border border-brand-200 bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-800 transition hover:bg-brand-100">
                        Salin
                    </button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 bg-white p-3.5">
                    <div class="min-w-0 max-w-full">
                        <p class="text-xs text-gray-500">Kode Bayar (Bill Key)</p>
                        <p class="mt-0.5 break-all font-mono text-base font-bold tracking-wide text-brand-900 sm:text-lg sm:tracking-wider">{{ $mandiri['bill_key'] }}</p>
                    </div>
                    <button type="button" data-salin="{{ $mandiri['bill_key'] }}"
                        class="shrink-0 rounded-lg border border-brand-200 bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-800 transition hover:bg-brand-100">
                        Salin
                    </button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 bg-white p-3.5">
                    <div class="min-w-0 max-w-full">
                        <p class="text-xs text-gray-500">Total Tagihan</p>
                        <p class="mt-0.5 font-mono text-base font-bold text-gray-900 sm:text-lg">Rp {{ number_format($pesanan->total_bayar, 0, ',', '.') }}</p>
                    </div>
                    <button type="button" data-salin="{{ (int) $pesanan->total_bayar }}"
                        class="shrink-0 rounded-lg border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-100">
                        Salin Nominal
                    </button>
                </div>
            </div>
            @elseif (filled($vaNumber))
            <div class="mt-5 space-y-3 rounded-xl border border-gray-200 bg-gray-50 p-4">
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 bg-white p-3.5">
                    <div class="min-w-0 max-w-full">
                        <p class="text-xs text-gray-500">Nomor {{ $labelProvider }}</p>
                        <p class="mt-0.5 break-all font-mono text-base font-bold tracking-wide text-brand-900 sm:text-xl sm:tracking-wider">{{ $vaNumber }}</p>
                    </div>
                    <button type="button" data-salin="{{ $vaNumber }}"
                        class="shrink-0 rounded-lg border border-brand-200 bg-brand-50 px-3.5 py-2 text-xs font-semibold text-brand-800 transition hover:bg-brand-100">
                        Salin
                    </button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 bg-white p-3.5">
                    <div class="min-w-0 max-w-full">
                        <p class="text-xs text-gray-500">Total Tagihan</p>
                        <p class="mt-0.5 font-mono text-base font-bold text-gray-900 sm:text-lg">Rp {{ number_format($pesanan->total_bayar, 0, ',', '.') }}</p>
                    </div>
                    <button type="button" data-salin="{{ (int) $pesanan->total_bayar }}"
                        class="rounded-lg border border-gray-200 bg-gray-50 px-3.5 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-100">
                        Salin Nominal
                    </button>
                </div>
            </div>
            @endif
            @endif

            {{-- Tombol Aksi --}}
            <div class="mt-5 flex flex-wrap gap-2.5">
                @foreach ($menunggu ? ['status', 'bayar'] : ['bayar', 'status'] as $tindakan)
                @if ($tindakan === 'bayar' && $bisaBukaSnap)
                <x-button id="tombol-bayar" type="button" varian="{{ $menunggu ? 'brand-outline' : 'primary' }}" class="w-full sm:w-auto">
                    {{ $menunggu ? 'Buka Kembali Midtrans' : 'Bayar Sekarang' }}
                </x-button>
                @elseif ($tindakan === 'status' && $adaTransaksi && ! $dibatalkan)
                <x-button id="cek-status-bayar" :href="route('payment.success', $parameter)" varian="{{ $bisaBukaSnap && ! $menunggu ? 'brand-outline' : 'primary' }}" class="w-full sm:w-auto">
                    Cek Status Pembayaran
                </x-button>
                @endif
                @endforeach

                <x-button varian="outline" :href="$detail" class="w-full sm:w-auto">Lihat Detail Pesanan</x-button>
            </div>

            {{-- Ganti Metode / Coba Bayar Ulang --}}
            @unless ($dibatalkan)
            <details class="mt-5 rounded-xl border border-gray-200 px-4" @if ($gagal || (! $modeCore && ! $punyaToken)) open @endif>
                <summary class="cursor-pointer py-3 text-sm font-medium text-gray-700">
                    {{ $gagal || (! $modeCore && ! $punyaToken) ? 'Pilih metode pembayaran' : 'Ganti metode pembayaran / bayar ulang' }}
                </summary>
                <form method="POST" action="{{ route('payment.retry', $parameter) }}" class="space-y-4 border-t border-gray-100 py-4">
                    @csrf
                    <x-pilih-metode-bayar :terpilih="$provider" />
                    <x-button class="w-full sm:w-auto">Buat Instruksi Pembayaran</x-button>
                </form>
            </details>
            @endunless

            @if (! config('midtrans.is_production'))
            <p class="mt-4 border-t border-gray-200 pt-3 text-xs text-gray-500">
                Mode Sandbox Midtrans aktif. Uji pembayaran VA / QRIS melalui <strong>Midtrans Payment Simulator</strong>.
            </p>
            @endif
        </section>

        {{-- Panduan Cara Pembayaran (Accordion dinamis sesuai metode) --}}
        @if ($panduan !== [] && ! $dibatalkan && ! $gagal)
        <section class="rounded-xl border border-gray-200 bg-white p-5 lg:p-6">
            <h2 class="mb-3 text-base font-semibold text-gray-900">Cara Pembayaran ({{ $labelProvider }})</h2>
            <div class="divide-y divide-gray-100 rounded-lg border border-gray-200">
                @foreach ($panduan as $idx => $bagian)
                <details class="group px-4" @if ($idx===0) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between py-3 text-sm font-medium text-gray-800 [&::-webkit-details-marker]:hidden">
                        <span>{{ $bagian['kanal'] }}</span>
                        <svg class="h-4 w-4 text-gray-400 transition group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                        </svg>
                    </summary>
                    <ol class="list-decimal space-y-1.5 border-t border-gray-100 py-3 pl-5 text-sm text-gray-600">
                        @foreach ($bagian['langkah'] as $langkah)
                        <li>{{ $langkah }}</li>
                        @endforeach
                    </ol>
                </details>
                @endforeach
            </div>
        </section>
        @endif
    </div>

    {{-- Ringkasan Pesanan --}}
    <section class="rounded-xl border border-gray-200 bg-white p-5 lg:order-1 lg:sticky lg:top-6 lg:p-6">
        <h2 class="mb-3 text-base font-semibold text-gray-900">Ringkasan Pesanan</h2>
        <dl class="mb-4 grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 gap-y-1 text-sm">
            <dt class="text-gray-600">Kode</dt>
            <dd class="wrap-anywhere">{{ $pesanan->kode }}</dd>
            <dt class="text-gray-600">Tanggal</dt>
            <dd>{{ $pesanan->tanggal_pesan->translatedFormat('d M Y') }}</dd>
            @if ($modeCore)
            <dt class="text-gray-600">Metode</dt>
            <dd class="font-medium text-brand-800">{{ $labelProvider }}</dd>
            @endif
        </dl>
        <ul class="divide-y divide-gray-100 border-t border-t-gray-200 text-sm">
            @foreach ($pesanan->detail as $d)
            <li class="flex items-start justify-between gap-3 py-2">
                <span class="min-w-0 wrap-anywhere">{{ $d->produk?->nama ?? $d->jasa?->nama }} <span class="text-gray-600">&times;{{ $d->qty }}</span></span>
                <span class="shrink-0">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</span>
            </li>
            @endforeach
        </ul>
        <dl class="mt-3 space-y-1 border-t border-gray-200 pt-3 text-sm">
            @if ($tipe === 'produk')
            <div class="flex justify-between gap-3">
                <dt>Subtotal</dt>
                <dd>Rp {{ number_format($pesanan->detail->sum('subtotal'), 0, ',', '.') }}</dd>
            </div>
            <div class="flex justify-between gap-3">
                <dt>Ongkir</dt>
                <dd>Rp {{ number_format($pesanan->ongkir, 0, ',', '.') }}</dd>
            </div>
            @endif
            <div class="mt-3 flex flex-wrap items-baseline justify-between gap-x-3 rounded-lg bg-brand-50 p-3 font-semibold text-brand-900">
                <dt>Total Pembayaran</dt>
                <dd class="text-lg tabular-nums">Rp {{ number_format($pesanan->total_bayar, 0, ',', '.') }}</dd>
            </div>
        </dl>
    </section>
</div>

@if ($bisaBukaSnap)
<script src="{{ $snapUrl }}" data-client-key="{{ $clientKey }}"></script>
@endif

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function() {
        // 1. Tombol Salin (Clipboard API + fallback untuk HTTP seperti green-plant.test)
        function salinTeks(teks) {
            if (navigator.clipboard && window.isSecureContext) {
                return navigator.clipboard.writeText(teks);
            }
            return new Promise(function(resolve, reject) {
                var area = document.createElement('textarea');
                area.value = teks;
                area.setAttribute('readonly', '');
                area.style.position = 'fixed';
                area.style.opacity = '0';
                document.body.appendChild(area);
                area.select();
                try {
                    if (document.execCommand('copy')) {
                        resolve();
                    } else {
                        reject(new Error('Gagal menyalin'));
                    }
                } catch (err) {
                    reject(err);
                } finally {
                    document.body.removeChild(area);
                }
            });
        }

        document.querySelectorAll('[data-salin]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var teks = btn.getAttribute('data-salin') || '';
                var labelAsli = btn.textContent.trim();
                salinTeks(teks).then(function() {
                    btn.textContent = 'Tersalin!';
                    setTimeout(function() {
                        btn.textContent = labelAsli;
                    }, 1800);
                });
            });
        });

        // 2. Countdown Timer menuju expiry_time
        var timerEl = document.getElementById('hitung-mundur');
        if (timerEl && timerEl.dataset.expiry) {
            var targetMs = new Date(timerEl.dataset.expiry).getTime();

            function updateTimer() {
                var sisa = Math.floor((targetMs - Date.now()) / 1000);
                if (sisa <= 0) {
                    timerEl.textContent = '00:00:00';
                    return;
                }
                var jam = String(Math.floor(sisa / 3600)).padStart(2, '0');
                var menit = String(Math.floor((sisa % 3600) / 60)).padStart(2, '0');
                var detik = String(sisa % 60).padStart(2, '0');
                timerEl.textContent = jam + ':' + menit + ':' + detik;
            }
            updateTimer();
            setInterval(updateTimer, 1000);
        }

        // 3. Cek Status Pembayaran (AJAX fetch tanpa reload + polling ringan)
        var rootEl = document.getElementById('halaman-pembayaran');
        var tombolCek = document.getElementById('cek-status-bayar');
        var labelEl = document.getElementById('label-status-bayar');
        var pesanEl = document.getElementById('pesan-status-bayar');
        var urlStatus = rootEl ? rootEl.dataset.urlStatus : '';
        var urlDetail = rootEl ? rootEl.dataset.urlDetail : '';
        var urlKembali = rootEl ? rootEl.dataset.urlKembali : '';
        var snapToken = rootEl ? rootEl.dataset.snapToken : '';
        var tombolSnap = document.getElementById('tombol-bayar');
        var sedangCek = false;

        async function cekStatus(manual) {
            if (sedangCek) return;
            sedangCek = true;
            var teksAsli = tombolCek ? tombolCek.textContent.trim() : '';
            if (manual && tombolCek) {
                tombolCek.disabled = true;
                tombolCek.textContent = 'Memeriksa status...';
            }

            try {
                var res = await fetch(urlStatus, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                var data = await res.json();

                if (data.status === 'paid' || data.status === 'refunded' || data.status === 'dibatalkan') {
                    window.location.href = urlDetail;
                    return;
                }
                if (data.status === 'failed') {
                    window.location.href = urlKembali;
                    return;
                }
                if (manual && pesanEl) {
                    if (labelEl) labelEl.textContent = 'Menunggu pembayaran';
                    pesanEl.textContent = 'Pembayaran belum diterima oleh Midtrans. Selesaikan pembayaran lalu coba cek kembali beberapa saat lagi.';
                }
            } catch (e) {
                if (manual && pesanEl) {
                    pesanEl.textContent = 'Gagal menghubungi server. Coba klik Cek Status Pembayaran beberapa saat lagi.';
                }
            } finally {
                sedangCek = false;
                if (manual && tombolCek) {
                    tombolCek.disabled = false;
                    tombolCek.textContent = teksAsli;
                }
            }
        }

        if (tombolCek) {
            tombolCek.addEventListener('click', function(e) {
                e.preventDefault();
                cekStatus(true);
            });
            setInterval(function() {
                if (!document.hidden) cekStatus(false);
            }, 8000);
        }

        // 4. Fallback Snap untuk pesanan lama yang hanya punya snap_token
        if (tombolSnap && snapToken && window.snap) {
            tombolSnap.addEventListener('click', function() {
                window.snap.pay(snapToken, {
                    onSuccess: function() {
                        cekStatus(true);
                    },
                    onPending: function() {
                        cekStatus(true);
                    },
                    onError: function() {
                        window.location.href = urlKembali;
                    }
                });
            });
        }
    })();
</script>
@endsection