@props(['pesanan', 'tipe'])
@php
    $jasa = $tipe === 'jasa';
    $status = $pesanan->status_pesanan;
    $bayar = $pesanan->status_pembayaran;
    $kedaluwarsa = $pesanan->pembayaranKedaluwarsa();
    $proses = $bayar === 'paid' && $status !== 'dibatalkan';
    $riwayat = $pesanan->relationLoaded('riwayat') ? $pesanan->riwayat : collect();
    $tinjauanTerakhir = $riwayat->sortByDesc('id')->first(
        fn ($catatan) => in_array($catatan->status, ['pembayaran_perlu_ditinjau', 'refund'], true)
    );
    $perluTinjau = $tinjauanTerakhir?->status === 'pembayaran_perlu_ditinjau';

    [$judul, $pesan] = match (true) {
        $perluTinjau => ['Pembayaran sedang ditinjau', 'Toko sedang memeriksa pembayaran yang masuk setelah sesi pembayaran ditutup.'],
        $bayar === 'refunded' => ['Dana dikembalikan', 'Pengembalian dana sudah dikonfirmasi oleh Midtrans.'],
        $status === 'dibatalkan' => ['Pesanan dibatalkan', 'Jika kamu sudah melakukan pembayaran, hubungi toko dan sertakan kode pesanan.'],
        $proses && $status === 'perlu_tindakan' => ['Stok sedang ditangani', 'Pembayaran sudah diterima. Toko sedang memeriksa stok sebelum pesanan bisa dikirim.'],
        $proses && $status === 'selesai' => ['Pesanan selesai', $jasa ? 'Pengerjaan jasa sudah selesai.' : 'Pesanan sudah selesai diantar.'],
        $proses && $status === 'dikirim' => ['Pesanan sedang dikirim', 'Pesanan sedang dalam perjalanan ke alamat pengiriman.'],
        $proses && $status === 'dikerjakan' => ['Jasa sedang dikerjakan', 'Tim sudah mulai mengerjakan pesanan jasamu.'],
        $proses && $status === 'dijadwalkan' => ['Jadwal pengerjaan dikonfirmasi', 'Lihat tanggal dan jam pengerjaan pada detail pesanan.'],
        $proses => $jasa
            ? ['Pembayaran diterima', 'Toko akan mengonfirmasi jadwal pengerjaan.']
            : ['Pesanan sedang disiapkan', 'Pembayaran sudah diterima. Toko sedang menyiapkan pesanan untuk dikirim.'],
        $kedaluwarsa => ['Waktu pembayaran habis', 'Jika kamu sudah membayar, hubungi toko agar kami bisa memeriksa transaksimu.'],
        $bayar === 'failed' => ['Pembayaran gagal', 'Kamu bisa membuka halaman pembayaran untuk mencoba lagi selama batas pembayaran masih berlaku.'],
        default => ['Menunggu pembayaran', 'Buka halaman pembayaran untuk melanjutkan atau memeriksa status terbaru.'],
    };

    $butuhBantuan = $perluTinjau || in_array($status, ['perlu_tindakan', 'dibatalkan'], true)
        || $bayar === 'refunded' || (! $proses && $kedaluwarsa);
    $bisaBayar = $pesanan->masihBelumDibayar() && ! $butuhBantuan;
@endphp
<section class="mb-5 rounded-xl border border-brand-200 bg-brand-50 p-4 sm:p-6" aria-labelledby="status-pesanan-utama">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0 flex-1 basis-56">
            <h2 id="status-pesanan-utama" class="text-lg font-semibold text-brand-900">{{ $judul }}</h2>
            <p class="mt-1 max-w-2xl text-sm leading-relaxed text-gray-700">{{ $pesan }}</p>
        </div>
        @if ($butuhBantuan)
            <x-button :href="route('kontak')" varian="brand-outline">Hubungi Toko</x-button>
        @elseif ($bisaBayar)
            <x-button :href="route('payment.show', ['tipe' => $tipe, 'pesanan' => $pesanan->id])">
                {{ $bayar === 'failed' ? 'Coba Bayar Ulang' : 'Lihat Pembayaran' }}
            </x-button>
        @endif
    </div>

    @can('batalkan', $pesanan)
        @if ($bisaBayar)
            <form method="POST" action="{{ route($jasa ? 'pesanan-jasa.batalkan' : 'pesanan.batalkan', $pesanan) }}" class="mt-4"
                onsubmit="return confirm('Batalkan pesanan ini?')">
                @csrf
                <x-button varian="danger" ukuran="sm">Batalkan Pesanan</x-button>
            </form>
        @endif
    @endcan
</section>
