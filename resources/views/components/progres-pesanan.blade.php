@props(['pesanan', 'tipe'])
@php
    $status = $pesanan->status_pesanan;
    $lunas = $pesanan->sudahLunas();
    $jasa = $tipe === 'jasa';
    $langkah = $jasa ? ['Dibuat', 'Lunas', 'Dijadwalkan', 'Dikerjakan', 'Selesai'] : ['Dibuat', 'Lunas', 'Dikirim', 'Selesai'];
    $terakhir = match (true) {
        $status === 'selesai' => count($langkah) - 1,
        $status === 'dikerjakan' => 3,
        in_array($status, ['dikirim', 'dijadwalkan'], true) => 2,
        $lunas => 1,
        default => 0,
    };
@endphp

@if (! in_array($status, ['dibatalkan', 'perlu_tindakan'], true)
    && $pesanan->status_pembayaran !== 'refunded'
    && ($lunas || ! $pesanan->pembayaranKedaluwarsa()))
    <section class="mb-5 rounded-xl border border-gray-200 bg-white p-3 sm:p-5" aria-label="Progres pesanan">
        <ol class="grid gap-1 text-center {{ $jasa ? 'grid-cols-5' : 'grid-cols-4' }}">
            @foreach ($langkah as $indeks => $nama)
                <li @if ($indeks === $terakhir) aria-current="step" @endif class="flex min-w-0 flex-col items-center gap-1.5 text-[11px] sm:text-sm {{ $indeks === $terakhir ? 'font-semibold text-brand-900' : 'text-gray-700' }}">
                    <span aria-hidden="true" class="grid size-7 place-items-center rounded-full font-semibold {{ $indeks <= $terakhir ? 'bg-brand-700 text-white' : 'border border-gray-300 text-gray-700' }}">
                        {{ $indeks < $terakhir ? '✓' : $indeks + 1 }}
                    </span>
                    @if ($indeks < $terakhir)
                        <span class="sr-only">Selesai</span>
                    @endif
                    <span class="wrap-anywhere">{{ $nama }}</span>
                </li>
            @endforeach
        </ol>
    </section>
@endif
