@extends('layouts.admin')

@section('judul', 'Laporan')

@section('isi')
    @php
        $formatUang = fn ($nilai) => 'Rp ' . number_format((float) $nilai, 0, ',', '.');
    @endphp

    <div class="space-y-6">
        @php
            $hariIniLap = \Carbon\CarbonImmutable::today('Asia/Jakarta');
            $presetLaporan = [
                '7 hari terakhir' => [$hariIniLap->subDays(6)->toDateString(), $hariIniLap->toDateString()],
                '30 hari terakhir' => [$hariIniLap->subDays(29)->toDateString(), $hariIniLap->toDateString()],
                'Bulan ini' => [$hariIniLap->startOfMonth()->toDateString(), $hariIniLap->toDateString()],
            ];
        @endphp

        {{-- Preset periode cepat --}}
        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Preset periode cepat">
            <span class="text-xs font-medium text-gray-500">Preset:</span>
            @foreach ($presetLaporan as $labelPreset => [$awalPreset, $akhirPreset])
                <a href="{{ route('admin.laporan.index', ['awal' => $awalPreset, 'akhir' => $akhirPreset, 'mode' => $mode]) }}"
                    @if ($awal === $awalPreset && $akhir === $akhirPreset) aria-current="page" @endif
                    class="rounded-full px-3 py-1.5 text-xs font-medium {{ $awal === $awalPreset && $akhir === $akhirPreset ? 'bg-brand-700 text-white' : 'border border-gray-300 bg-white text-gray-600 hover:bg-gray-50' }}">
                    {{ $labelPreset }}
                </a>
            @endforeach
        </div>

        {{-- Filter periode --}}
        <form method="GET" action="{{ route('admin.laporan.index') }}"
            class="flex flex-wrap items-end gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <div>
                <label for="awal" class="mb-1 block text-sm font-medium text-gray-700">Dari tanggal</label>
                <input type="date" id="awal" name="awal" value="{{ $awal }}"
                    class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">
            </div>
            <div>
                <label for="akhir" class="mb-1 block text-sm font-medium text-gray-700">Sampai tanggal</label>
                <input type="date" id="akhir" name="akhir" value="{{ $akhir }}"
                    class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">
            </div>
            <div>
                <label for="mode" class="mb-1 block text-sm font-medium text-gray-700">Jenis laporan</label>
                <select id="mode" name="mode" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                    <option value="pembayaran" @selected($mode === 'pembayaran')>Pembayaran diterima</option>
                    <option value="masuk" @selected($mode === 'masuk')>Pesanan masuk</option>
                </select>
            </div>
            <x-button>Terapkan</x-button>
            <x-button varian="brand-outline" :href="route('admin.laporan.index', compact('awal', 'akhir', 'mode') + ['format' => 'csv'])">Ekspor CSV</x-button>
        </form>

        <p class="text-sm text-gray-600">
            @if ($mode === 'pembayaran')
                Rekap pesanan yang berstatus lunas berdasarkan tanggal bayar. Data lama tanpa tanggal bayar memakai tanggal pesan. Nilai ditampilkan sebelum pengurangan refund sebagian.
            @else
                Rekap semua pesanan berdasarkan tanggal pesan. Nilai mengikuti total pesanan, termasuk pesanan yang belum dibayar atau dibatalkan.
            @endif
        </p>

        {{-- Ringkasan --}}
        <section aria-label="Ringkasan laporan" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Total Pesanan</p>
                <p class="mt-3 text-2xl font-bold text-gray-900">{{ $total->jumlah_produk + $total->jumlah_jasa }}</p>
                <p class="mt-1 text-xs text-gray-500">Produk {{ $total->jumlah_produk }} · Jasa {{ $total->jumlah_jasa }}</p>
            </article>
            <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Total Nilai</p>
                <p class="mt-3 text-2xl font-bold text-gray-900">{{ $formatUang($total->total_nilai) }}</p>
            </article>
            <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Nilai Produk</p>
                <p class="mt-3 text-2xl font-bold text-gray-900">{{ $formatUang($total->nilai_produk) }}</p>
            </article>
            <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Nilai Jasa</p>
                <p class="mt-3 text-2xl font-bold text-gray-900">{{ $formatUang($total->nilai_jasa) }}</p>
            </article>
        </section>

        {{-- Rekap per tanggal --}}
        <x-panel>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[48rem] text-left text-sm">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Tanggal</th>
                            <th scope="col" class="px-3 py-3 text-center font-medium">Pesanan Produk</th>
                            <th scope="col" class="px-3 py-3 text-right font-medium">Nilai Produk</th>
                            <th scope="col" class="px-3 py-3 text-center font-medium">Pesanan Jasa</th>
                            <th scope="col" class="px-3 py-3 text-right font-medium">Nilai Jasa</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Total Nilai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($baris as $item)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-3.5 font-medium text-gray-900">
                                    {{ \Carbon\Carbon::parse($item->tanggal)->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-3 py-3.5 text-center text-gray-600">{{ $item->jumlah_produk }}</td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right text-gray-800">{{ $formatUang($item->nilai_produk) }}</td>
                                <td class="px-3 py-3.5 text-center text-gray-600">{{ $item->jumlah_jasa }}</td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right text-gray-800">{{ $formatUang($item->nilai_jasa) }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-medium text-gray-900">{{ $formatUang($item->total_nilai) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-gray-500">
                                    Tidak ada pesanan pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="border-t border-gray-200 bg-gray-50 text-sm font-semibold text-gray-900">
                        <tr>
                            <td class="px-5 py-3">Total</td>
                            <td class="px-3 py-3 text-center">{{ $total->jumlah_produk }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right">{{ $formatUang($total->nilai_produk) }}</td>
                            <td class="px-3 py-3 text-center">{{ $total->jumlah_jasa }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right">{{ $formatUang($total->nilai_jasa) }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">{{ $formatUang($total->total_nilai) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-panel>
    </div>
@endsection
