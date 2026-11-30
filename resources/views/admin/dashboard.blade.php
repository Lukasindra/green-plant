@extends('layouts.admin')

@section('judul', 'Dashboard')

@section('isi')
    @php
        // Angka ringkas untuk label sumbu grafik: 2,5 jt / 750 rb
        $ringkas = function (int $angka): string {
            if ($angka >= 1000000) {
                return 'Rp ' . rtrim(rtrim(number_format($angka / 1000000, 1, ',', '.'), '0'), ',') . ' jt';
            }
            if ($angka >= 1000) {
                return 'Rp ' . number_format($angka / 1000, 0, ',', '.') . ' rb';
            }

            return 'Rp ' . $angka;
        };
    @endphp

    <section aria-label="Ringkasan data" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-card class="p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm text-gray-500">Total Pesanan</p>
                    <p class="mt-3 text-3xl font-bold text-gray-900">{{ number_format($jumlahPesanan) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Produk + jasa</p>
                </div>
                <span class="rounded-lg bg-emerald-50 p-3 text-emerald-700" aria-hidden="true"><x-sidebar-ikon nama="pesanan" class="h-6 w-6" /></span>
            </div>
        </x-card>

        <x-card class="p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm text-gray-500">Total Produk</p>
                    <p class="mt-3 text-3xl font-bold text-gray-900">{{ number_format($jumlahProduk) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Item katalog</p>
                </div>
                <span class="rounded-lg bg-lime-50 p-3 text-lime-700" aria-hidden="true"><x-sidebar-ikon nama="produk" class="h-6 w-6" /></span>
            </div>
        </x-card>

        <x-card class="p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm text-gray-500">Total Jasa</p>
                    <p class="mt-3 text-3xl font-bold text-gray-900">{{ number_format($jumlahJasa) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Item katalog</p>
                </div>
                <span class="rounded-lg bg-teal-50 p-3 text-teal-700" aria-hidden="true"><x-sidebar-ikon nama="jasa" class="h-6 w-6" /></span>
            </div>
        </x-card>

        <x-card class="p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm text-gray-500">Total Pendapatan</p>
                    <p class="mt-3 text-2xl font-bold text-brand-800">Rp {{ number_format($pendapatanBulanIni, 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-gray-500">Bulan ini (pesanan lunas)</p>
                </div>
                <span class="rounded-lg bg-green-50 p-3 text-green-700" aria-hidden="true"><x-sidebar-ikon nama="pembayaran" class="h-6 w-6" /></span>
            </div>
        </x-card>
    </section>

    @if ($pembayaranGagal > 0 || $stokRendah->isNotEmpty())
        <section aria-label="Perlu tindakan" class="grid gap-4 sm:grid-cols-2">
            @if ($pembayaranGagal > 0)
                <a href="{{ route('admin.pembayaran.index', ['jenis' => 'failed']) }}"
                    class="flex items-center gap-4 rounded-xl border border-amber-200 bg-amber-50 p-5 shadow-sm transition hover:bg-amber-100">
                    <span class="rounded-lg bg-amber-100 p-3 text-amber-700" aria-hidden="true"><x-sidebar-ikon nama="jam" class="h-6 w-6" /></span>
                    <span class="min-w-0">
                        <span class="block font-semibold text-amber-900">{{ $pembayaranGagal }} pembayaran gagal/kedaluwarsa</span>
                        <span class="mt-0.5 block text-xs text-amber-700">Periksa statusnya di halaman Pembayaran &rarr;</span>
                    </span>
                </a>
            @endif

            @if ($stokRendah->isNotEmpty())
                <a href="{{ route('admin.produk.index', ['stok' => 'rendah']) }}"
                    class="flex items-center gap-4 rounded-xl border border-red-200 bg-red-50 p-5 shadow-sm transition hover:bg-red-100">
                    <span class="rounded-lg bg-red-100 p-3 text-red-700" aria-hidden="true"><x-sidebar-ikon nama="peringatan" class="h-6 w-6" /></span>
                    <span class="min-w-0">
                        <span class="block font-semibold text-red-900">
                            {{ $jumlahStokRendah }} produk stok rendah atau habis
                        </span>
                        <span class="mt-0.5 block truncate text-xs text-red-700">
                            {{ $stokRendah->pluck('nama')->implode(', ') }} &mdash; kelola stok &rarr;
                        </span>
                    </span>
                </a>
            @endif
        </section>
    @endif

    <section class="grid gap-6 xl:grid-cols-[minmax(0,1.3fr)_minmax(20rem,0.9fr)]">
        <x-panel judul="Pesanan Terbaru" subjudul="Pesanan produk dan jasa yang baru dibuat">

            @if ($recentOrders->isEmpty())
                <p class="px-5 py-10 text-center text-sm text-gray-500">Belum ada pesanan.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[40rem] text-left text-sm">
                        <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-medium">Kode / Pelanggan</th>
                                <th scope="col" class="px-3 py-3 font-medium">Jenis</th>
                                <th scope="col" class="px-3 py-3 font-medium">Status</th>
                                <th scope="col" class="px-3 py-3 font-medium">Tanggal</th>
                                <th scope="col" class="px-5 py-3 text-right font-medium">Nilai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($recentOrders as $order)
                                @php
                                    $ruteDetail = $order['tipe'] === 'Jasa'
                                        ? 'admin.pesanan.jasa.show'
                                        : 'admin.pesanan.produk.show';
                                @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-3.5">
                                        <a href="{{ route($ruteDetail, $order['id']) }}" class="block font-medium text-gray-900 hover:text-brand-800" title="Lihat detail pesanan">{{ $order['kode'] }}</a>
                                        <span class="mt-1 block text-xs text-gray-500">{{ $order['pelanggan'] }}</span>
                                    </td>
                                    <td class="px-3 py-3.5 text-gray-600">{{ $order['tipe'] }}</td>
                                    <td class="px-3 py-3.5">
                                        @if ($order['status'])
                                            <x-status-badge :nilai="$order['status']" />
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5 text-gray-600">{{ $order['tanggal']->translatedFormat('d M Y') }}</td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right font-medium text-gray-800">Rp {{ number_format($order['nilai'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-panel>

        <x-card class="p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-gray-900">Penjualan</h2>
                    <p class="mt-1 text-xs text-gray-500">{{ $keteranganPeriode }}</p>
                </div>

                <form method="GET" action="{{ route('admin.dashboard') }}">
                    <label for="periode-grafik" class="sr-only">Rentang grafik penjualan</label>
                    <select id="periode-grafik" name="periode" onchange="this.form.submit()" title="Pilih rentang grafik"
                        class="cursor-pointer rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">
                        @foreach ($periodeGrafik as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($periodeAktif === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <noscript>
                        <button type="submit" class="mt-2 w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">
                            Terapkan
                        </button>
                    </noscript>
                </form>
            </div>

            <div class="mt-5">
                <svg viewBox="0 0 600 210" role="img" aria-label="Grafik penjualan {{ $keteranganPeriode }}" class="h-52 w-full overflow-visible">
                    <line x1="0" y1="20" x2="600" y2="20" stroke="#e5e7eb" stroke-dasharray="4 5" />
                    <line x1="0" y1="100" x2="600" y2="100" stroke="#e5e7eb" stroke-dasharray="4 5" />
                    <line x1="0" y1="180" x2="600" y2="180" stroke="#e5e7eb" />
                    <polygon points="0,180 {{ $chartPoints }} 600,180" fill="#e0efe1" opacity="0.65" />
                    <polyline points="{{ $chartPoints }}" fill="none" stroke="#1f6f31" stroke-linecap="round" stroke-linejoin="round" stroke-width="3" />
                    <text x="2" y="14" font-size="11" fill="#9ca3af">{{ $ringkas($puncakNilai) }}</text>
                    <text x="2" y="94" font-size="11" fill="#9ca3af">{{ $ringkas(intdiv($puncakNilai, 2)) }}</text>
                    <text x="2" y="174" font-size="11" fill="#9ca3af">Rp 0</text>
                </svg>
                <div class="flex justify-between text-xs text-gray-500">
                    <span>{{ $salesChart->first()['label'] }}</span>
                    <span>{{ $salesChart->slice(intdiv($salesChart->count() - 1, 2), 1)->first()['label'] }}</span>
                    <span>{{ $salesChart->last()['label'] }}</span>
                </div>
                <p class="mt-4 text-xs leading-5 text-gray-500">
                    Grafik hanya menghitung pesanan yang sudah lunas.
                    @if ($periodeAktif === 90)
                        Nilai ditampilkan per minggu.
                    @elseif ($periodeAktif === 365)
                        Nilai ditampilkan per bulan.
                    @endif
                </p>
                <details class="mt-3 border-t border-gray-200 pt-3">
                    <summary class="cursor-pointer text-sm font-medium text-brand-800">Lihat nilai per periode</summary>
                    <div class="mt-2 max-h-64 overflow-auto">
                        <table class="w-full text-sm">
                            <thead class="sticky top-0 bg-gray-50 text-gray-600">
                                <tr><th scope="col" class="p-2 text-left">Periode</th><th scope="col" class="p-2 text-right">Penjualan</th></tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($salesChart as $titik)
                                    <tr><th scope="row" class="p-2 text-left font-medium">{{ $titik['label'] }}</th><td class="p-2 text-right tabular-nums">Rp {{ number_format($titik['nilai'], 0, ',', '.') }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </div>
        </x-card>
    </section>
@endsection

