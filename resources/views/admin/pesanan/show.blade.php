@extends('layouts.admin')

@section('judul', 'Pesanan '.$pesanan->kode)

@section('isi')
    @php
        $konteks = \App\Support\DaftarPesanan::konteksAdmin(request());
        $parameterDetail = ['pesanan' => $pesanan, ...$konteks];
        $ruteAksi = route('admin.pesanan.' . $tipe . '.aksi', $parameterDetail);
        $asal = $konteks['asal'] ?? 'pesanan';
        $kembali = route('admin.' . $asal . '.index', \Illuminate\Support\Arr::except($konteks, ['asal']));

        $punyaStatusPesanan = isset($pesanan->status_pesanan);
        $statusPesanan = $punyaStatusPesanan ? ($pesanan->status_pesanan ?? 'diproses') : 'diproses';
        $lunas = $pesanan->status_pembayaran === 'paid';
        $dibatalkan = $punyaStatusPesanan && $statusPesanan === 'dibatalkan';
    @endphp

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1.25fr)_minmax(20rem,0.95fr)]">
        {{-- Detail pesanan --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-semibold text-gray-900">Detail Pesanan</h2>
                <div class="flex items-center gap-3">
                    <a href="{{ route('admin.pesanan.' . $tipe . '.invoice', $parameterDetail) }}"
                       class="text-sm text-brand-800 hover:text-brand-900">Invoice</a>
                    <a href="{{ $kembali }}" class="text-sm text-brand-800 hover:text-brand-900">&larr; Kembali ke {{ ucfirst($asal) }}</a>
                </div>
            </div>

            <dl class="grid grid-cols-[130px_1fr] gap-y-1.5 text-sm">
                <dt class="text-gray-500">Kode</dt><dd class="font-medium">{{ $pesanan->kode }}</dd>
                <dt class="text-gray-500">Invoice</dt><dd class="font-medium">{{ $pesanan->invoice_number ?? '-' }}</dd>
                <dt class="text-gray-500">Pelanggan</dt><dd>{{ $pesanan->customer?->akun?->nama ?? '-' }}</dd>
                <dt class="text-gray-500">Tanggal</dt><dd>{{ $pesanan->tanggal_pesan?->translatedFormat('d M Y') }}</dd>
                <dt class="text-gray-500">Metode</dt><dd>Midtrans Snap</dd>
                <dt class="text-gray-500">Pembayaran</dt><dd><x-status-badge :nilai="$pesanan->status_pembayaran" /></dd>
                <dt class="text-gray-500">Status</dt>
                <dd>
                    @if ($punyaStatusPesanan)
                        <x-status-badge :nilai="$pesanan->status_pesanan" />
                    @else
                        <span class="text-gray-400">-</span>
                    @endif
                </dd>

                @if ($tipe === 'produk')
                    <dt class="text-gray-500">Alamat kirim</dt><dd class="whitespace-pre-line">{{ $pesanan->alamat_pengiriman }}</dd>
                @else
                    <dt class="text-gray-500">Lokasi kerja</dt><dd class="whitespace-pre-line">{{ $pesanan->alamat_lokasi }}</dd>
                    @if ($pesanan->catatan)
                        <dt class="text-gray-500">Catatan</dt><dd class="whitespace-pre-line">{{ $pesanan->catatan }}</dd>
                    @endif
                    @if ($pesanan->jadwal_pengerjaan)
                        <dt class="text-gray-500">Jadwal</dt><dd>{{ \App\Support\Waktu::wib($pesanan->jadwal_pengerjaan)->translatedFormat('d M Y H:i') }} WIB</dd>
                    @endif
                @endif
            </dl>

            <ul class="mt-4 divide-y divide-gray-100 border-t border-gray-200 text-sm">
                @foreach ($pesanan->detail as $d)
                    <li class="flex items-center justify-between py-2">
                        <span class="min-w-0">
                            {{ $tipe === 'jasa' ? $d->jasa?->nama : $d->produk?->nama }} <span class="text-gray-400">x{{ $d->qty }}</span>
                            @if ($tipe === 'produk' && $d->produk)
                                <span class="mt-1 block text-xs text-gray-500">Stok tersedia saat ini: {{ number_format($d->produk->stok) }} unit</span>
                                @if (! $lunas && ! $dibatalkan && $d->produk->stok < $d->qty)
                                    <span role="alert" class="mt-1 block text-xs font-medium text-red-700">
                                        Stok kurang: pesanan perlu {{ number_format($d->qty) }} unit, tersedia {{ number_format($d->produk->stok) }}.
                                    </span>
                                @endif
                            @endif
                        </span>
                        <span class="shrink-0">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</span>
                    </li>
                @endforeach
            </ul>

            <dl class="mt-3 space-y-1 border-t border-gray-200 pt-3 text-sm">
                <div class="flex justify-between"><dt>Subtotal</dt><dd>Rp {{ number_format($pesanan->detail->sum('subtotal'), 0, ',', '.') }}</dd></div>
                @if ($tipe === 'produk')
                    <div class="flex justify-between"><dt>Ongkir</dt><dd>Rp {{ number_format($pesanan->ongkir, 0, ',', '.') }}</dd></div>
                @endif
                <div class="flex justify-between pt-1 text-base font-semibold">
                    <dt>Total Pembayaran</dt><dd class="text-brand-700">Rp {{ number_format($pesanan->total_bayar, 0, ',', '.') }}</dd>
                </div>
            </dl>
        </section>

        <div class="space-y-5">
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 font-semibold text-gray-900">Tindakan Pesanan</h2>

                @if ($dibatalkan)
                    <p class="rounded-md bg-red-50 px-4 py-3 text-sm text-red-700">Pesanan ini sudah dibatalkan.</p>
                @elseif ($statusPesanan === 'selesai' || (! $lunas && ! $pesanan->masihBelumDibayar()))
                    <p class="text-sm text-gray-600">Tidak ada tindakan lanjutan untuk pesanan ini.</p>
                @else
                    <div class="flex flex-col gap-2 border-t border-gray-100 pt-4">

                        @if ($tipe === 'produk' && $lunas && $statusPesanan === 'perlu_tindakan')
                            <form method="POST" action="{{ $ruteAksi }}" class="space-y-2">
                                @csrf
                                <input type="hidden" name="dari" value="detail">
                                <input type="hidden" name="aksi" value="konfirmasi_stok">
                                <p class="text-sm text-amber-800">Stok belum mencukupi. Setelah stok ditambah, cek ulang agar pesanan bisa dikirim.</p>
                                <x-button class="w-full">Cek Ulang Stok</x-button>
                            </form>
                        @elseif ($tipe === 'produk' && $lunas && ! in_array($statusPesanan, ['dikirim', 'selesai'], true))
                            <form method="POST" action="{{ $ruteAksi }}">
                                @csrf
                                <input type="hidden" name="dari" value="detail">
                                <input type="hidden" name="aksi" value="dikirim">
                                <x-button class="w-full">Tandai Dikirim</x-button>
                            </form>
                        @endif

                        @if ($tipe === 'jasa' && $lunas && $punyaStatusPesanan && ! in_array($statusPesanan, ['dikerjakan', 'selesai'], true))
                            <form method="POST" action="{{ $ruteAksi }}" class="space-y-3" data-pemilih-jadwal
                                data-jadwal-url="{{ route('admin.pesanan.jasa.slot', $pesanan) }}"
                                data-jadwal-bermasalah="{{ $errors->has('jadwal') ? 'true' : 'false' }}">
                                @csrf
                                <input type="hidden" name="dari" value="detail">
                                <input type="hidden" name="aksi" value="jadwalkan">
                                <x-pemilih-jadwal :batas-awal="$batasAwal" :jam-operasional="$jamOperasional"
                                    :nilai="\App\Support\Waktu::wib($pesanan->jadwal_pengerjaan)?->format('Y-m-d\TH:i')" />
                                <x-button varian="brand-outline" class="w-full">
                                    {{ $statusPesanan === 'dijadwalkan' ? 'Jadwalkan Ulang' : 'Jadwalkan Pengerjaan' }}
                                </x-button>
                            </form>
                            @if ($statusPesanan === 'dijadwalkan')
                                <form method="POST" action="{{ $ruteAksi }}">
                                    @csrf
                                    <input type="hidden" name="dari" value="detail">
                                    <input type="hidden" name="aksi" value="mulai_kerja">
                                    <x-button class="w-full">Mulai Dikerjakan</x-button>
                                </form>
                            @endif
                        @endif

                        @if ($lunas && ! in_array($statusPesanan, ['selesai'], true) && ($tipe === 'jasa' || $statusPesanan === 'dikirim' || ! $punyaStatusPesanan))
                            <form method="POST" action="{{ $ruteAksi }}">
                                @csrf
                                <input type="hidden" name="dari" value="detail">
                                <input type="hidden" name="aksi" value="selesai">
                                <x-button class="w-full">Tandai Selesai</x-button>
                            </form>
                        @endif

                        @if ($pesanan->masihBelumDibayar() && ! in_array($statusPesanan, ['dikirim', 'selesai'], true))
                            <form method="POST" action="{{ $ruteAksi }}" data-konfirmasi="Yakin ingin membatalkan pesanan ini?">
                                @csrf
                                <input type="hidden" name="dari" value="detail">
                                <input type="hidden" name="aksi" value="batalkan">
                                <x-button varian="danger" class="w-full">Batalkan Pesanan</x-button>
                            </form>
                        @endif
                    </div>
                @endif
            </section>

            @if ($transaksi->isNotEmpty())
                <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h2 class="font-semibold">Riwayat Transaksi Midtrans</h2>
                        <ul class="mt-3 space-y-3 text-sm">
                            @foreach ($transaksi as $upaya)
                                <li class="rounded-md border border-gray-200 p-3">
                                    <p class="break-all font-medium">{{ $upaya->order_id }}</p>
                                    <p>{{ \App\Support\CatatanPesanan::label($upaya->status) }}</p>
                                    @if ($upaya->perlu_tinjau)
                                        <p class="mt-1 text-amber-800">Pembayaran masuk setelah transaksi ditutup. Periksa pengembalian dana di dashboard Midtrans.</p>
                                    @endif
                                    <form method="POST" action="{{ $ruteAksi }}" class="mt-2">
                                        @csrf
                                        <input type="hidden" name="dari" value="detail">
                                        <input type="hidden" name="aksi" value="cek_transaksi">
                                        <input type="hidden" name="order_id" value="{{ $upaya->order_id }}">
                                        <x-button varian="outline">Periksa status Midtrans</x-button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                </section>
            @endif
        </div>
    </div>

    @if ($pesanan->relationLoaded('riwayat') && $pesanan->riwayat->isNotEmpty())
        <section class="mt-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm" aria-label="Riwayat pesanan">
            <h2 class="mb-4 font-semibold text-gray-900">Riwayat Pesanan</h2>
            <ol class="space-y-3 border-l border-gray-200 pl-4">
                @foreach ($pesanan->riwayat->sortByDesc('created_at') as $r)
                    <li class="relative">
                        <span class="absolute -left-[21px] top-1.5 h-2.5 w-2.5 rounded-full bg-brand-600"></span>
                        <p class="text-sm font-medium">{{ \App\Support\CatatanPesanan::label($r->status) }}</p>
                        @if ($r->keterangan)
                            <p class="text-xs text-gray-500">{{ $r->keterangan }}</p>
                        @endif
                        <p class="text-xs text-gray-400">{{ $r->created_at?->translatedFormat('d M Y H:i') }}</p>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif
    <x-retur-pesanan :pesanan="$pesanan" :tipe="$tipe" :riwayat="$riwayatRetur" :admin="true" />
@endsection

