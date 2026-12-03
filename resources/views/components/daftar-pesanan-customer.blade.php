@props(['pesanan', 'tipe'])

@php
    $jasa = $tipe === 'jasa';
    $ruteDetail = $jasa ? 'pesanan-jasa.show' : 'pesanan.show';
    $ruteKatalog = $jasa ? 'jasa.index' : 'produk.index';
@endphp

<h1 class="mb-5 text-2xl font-semibold text-brand-900">Pesanan Saya</h1>
<nav aria-label="Jenis pesanan" class="mb-5 flex w-fit items-center gap-1 rounded-xl border border-gray-200 bg-white p-1">
    @foreach ([['produk', 'Produk', 'pesanan.index'], ['jasa', 'Jasa', 'pesanan-jasa.index']] as [$jenis, $label, $rute])
        <a href="{{ route($rute) }}" @if ($jenis === $tipe) aria-current="page" @endif
            class="rounded-lg px-5 py-2 text-sm font-semibold transition {{ $jenis === $tipe ? 'bg-brand-100 text-brand-900' : 'text-gray-600 hover:bg-gray-50 hover:text-brand-800' }}">
            {{ $label }}
        </a>
    @endforeach
</nav>

@if ($pesanan->count())
    <div class="lg:overflow-x-auto lg:rounded-xl lg:border lg:border-gray-200 lg:bg-white">
        <table role="table" aria-label="{{ $jasa ? 'Riwayat pesanan jasa' : 'Riwayat pesanan produk' }}" class="block w-full text-left text-sm lg:table">
            <thead class="hidden bg-gray-50 text-xs font-semibold text-gray-600 lg:table-header-group">
                <tr>
                    <th scope="col" class="px-5 py-3.5">Kode Pesanan</th>
                    <th scope="col" class="px-4 py-3.5">Tanggal Pesanan</th>
                    @if ($jasa)
                        <th scope="col" class="px-4 py-3.5">Jadwal Pengerjaan</th>
                    @endif
                    <th scope="col" class="px-4 py-3.5">Pembayaran</th>
                    <th scope="col" class="px-4 py-3.5">Status Pesanan</th>
                    <th scope="col" class="px-4 py-3.5 text-right">Total</th>
                    <th scope="col" class="px-5 py-3.5 text-right">Tindakan</th>
                </tr>
            </thead>
            <tbody role="rowgroup" class="grid gap-3 lg:table-row-group">
                @foreach ($pesanan as $item)
                    @php
                        $bisaBayar = $item->masihBelumDibayar() && ! $item->pembayaranKedaluwarsa()
                            && ! in_array($item->status_pesanan, ['dibatalkan', 'perlu_tindakan'], true);
                    @endphp
                    <tr role="row" class="grid grid-cols-2 gap-3 rounded-xl border border-gray-200 bg-white p-4 lg:table-row lg:rounded-none lg:border-x-0 lg:border-t-0 lg:border-gray-100 lg:p-0 lg:transition lg:last:border-b-0 lg:hover:bg-gray-50/70">
                        <th role="rowheader" scope="row" class="min-w-0 text-left font-semibold text-brand-900 lg:px-5 lg:py-4">
                            <a href="{{ route($ruteDetail, $item) }}" class="wrap-anywhere underline-offset-4 hover:underline">{{ $item->kode }}</a>
                        </th>
                        <td role="cell" class="text-right text-gray-600 lg:px-4 lg:py-4 lg:text-left">
                            <time datetime="{{ $item->tanggal_pesan->toDateString() }}">{{ $item->tanggal_pesan->translatedFormat('d M Y') }}</time>
                        </td>
                        @if ($jasa)
                            <td role="cell" class="col-span-2 text-gray-700 lg:px-4 lg:py-4">
                                <span class="block text-xs text-gray-600 lg:hidden">Jadwal Pengerjaan</span>
                                @if ($item->jadwal_pengerjaan)
                                    @php $jadwalWib = \App\Support\Waktu::wib($item->jadwal_pengerjaan); @endphp
                                    <time datetime="{{ $jadwalWib->toIso8601String() }}">{{ $jadwalWib->translatedFormat('d M Y, H:i') }} WIB</time>
                                @else
                                    <span class="text-gray-600">Belum dijadwalkan</span>
                                @endif
                            </td>
                        @endif
                        <td role="cell" class="lg:px-4 lg:py-4">
                            <span class="mb-1 block text-xs text-gray-600 lg:hidden">Pembayaran</span>
                            <x-status-badge :nilai="$item->status_pembayaran" />
                        </td>
                        <td role="cell" class="lg:px-4 lg:py-4">
                            <span class="mb-1 block text-xs text-gray-600 lg:hidden">Status Pesanan</span>
                            <x-status-badge :nilai="$item->status_pesanan" />
                        </td>
                        <td role="cell" class="self-center font-semibold text-gray-900 tabular-nums lg:px-4 lg:py-4 lg:text-right lg:whitespace-nowrap">
                            <span class="block text-xs font-normal text-gray-600 lg:hidden">Total</span>
                            Rp {{ number_format($item->total_bayar, 0, ',', '.') }}
                        </td>
                        <td role="cell" class="text-right lg:px-5 lg:py-4">
                            @if ($bisaBayar)
                                <x-button :href="route('payment.show', ['tipe' => $tipe, 'pesanan' => $item->id])"
                                    ukuran="sm" aria-label="Lanjut bayar {{ $item->kode }}">Lanjut Bayar</x-button>
                            @else
                                <x-button :href="route($ruteDetail, $item)" ukuran="sm" varian="outline"
                                    aria-label="Lihat detail {{ $item->kode }}">Lihat Detail</x-button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $pesanan->links() }}</div>
@else
    <div class="rounded-xl border border-dashed border-gray-300 bg-white p-10 text-center">
        <p class="font-semibold text-gray-800">{{ $jasa ? 'Belum ada pesanan jasa.' : 'Belum ada pesanan.' }}</p>
        <x-button :href="route($ruteKatalog)" class="mt-4">{{ $jasa ? 'Lihat Jasa' : 'Mulai Belanja' }}</x-button>
    </div>
@endif
