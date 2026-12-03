<?php

namespace App\Services;

use App\Exceptions\StokTidakCukup;
use App\Models\MutasiStok;
use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Models\Produk;
use App\Models\ReservasiStok;
use App\Models\TransaksiMidtrans;
use App\Support\CatatanPesanan;
use App\Support\PemberitahuanPesanan;
use App\Support\SkemaCache;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Satu tempat untuk semua perubahan status pembayaran pesanan.
 *
 * Dipakai oleh:
 *  - PaymentController (callback onSuccess Snap, halaman bayar, polling status)
 *  - MidtransNotificationController (webhook/notifikasi Midtrans)
 *
 * Status Midtrans yang dianggap lunas: settlement, atau capture + fraud accept.
 */
class PembayaranService
{
    private const MODEL_TIPE = [
        'produk' => PesananProduk::class,
        'jasa' => PesananJasa::class,
    ];

    public function __construct(
        private MidtransService $midtrans,
        private ReservasiStokService $reservasi,
    ) {}

    public function denganKunciPercobaan(PesananProduk|PesananJasa $pesanan, Closure $operasi): mixed
    {
        return Cache::lock('pembayaran:'.$pesanan->getTable().':'.$pesanan->getKey(), 120)->get($operasi);
    }

    public function buatAwal(PesananProduk|PesananJasa $pesanan, ?string $provider, array $item, array $pelanggan): void
    {
        $dibuat = $this->denganKunciPercobaan($pesanan, function () use ($pesanan, $provider, $item, $pelanggan): bool {
            $pesanan->refresh();
            if (filled($pesanan->getAttribute('midtrans_order_id'))) {
                return false;
            }

            $this->buatInstruksi($pesanan, $pesanan->invoice_number, $provider, $item, $pelanggan);

            return true;
        });
        if (! $dibuat) {
            throw new \RuntimeException('Pembayaran sedang diproses. Periksa status sebelum mencoba lagi.');
        }
    }

    public function buatInstruksi(PesananProduk|PesananJasa $pesanan, string $orderId, ?string $provider, array $item, array $pelanggan): void
    {
        if (! $pesanan->masihBelumDibayar() || $this->dibatalkan($pesanan) || $pesanan->pembayaranKedaluwarsa()) {
            throw new \RuntimeException('Pembayaran pesanan ini sudah ditutup.');
        }

        if ($provider === null) {
            $token = $this->midtrans->snapToken($orderId, (int) $pesanan->total_bayar, $item, $pelanggan, $pesanan->pembayaran_kedaluwarsa_pada?->toDateTimeString());
            $this->simpanToken($pesanan, $orderId, $token);

            return;
        }

        $this->siapkanChargeCore($pesanan, $orderId, $provider);
        $hasil = app(MidtransCoreService::class)->charge(
            $orderId, (int) $pesanan->total_bayar, $provider, $item, $pelanggan, $pesanan->pembayaran_kedaluwarsa_pada
        );
        $this->simpanChargeCore($pesanan, $orderId, $hasil);
    }

    private function siapkanChargeCore(PesananProduk|PesananJasa $pesanan, string $orderId, string $provider): void
    {
        DB::transaction(function () use ($pesanan, $orderId, $provider): void {
            $segar = $pesanan->newQuery()->lockForUpdate()->findOrFail($pesanan->getKey());
            if (! $segar->masihBelumDibayar() || $this->dibatalkan($segar) || $segar->pembayaranKedaluwarsa()
                || $segar->getAttribute('midtrans_order_id') !== $pesanan->getAttribute('midtrans_order_id')) {
                throw new \RuntimeException('Instruksi pembayaran sudah berubah. Periksa statusnya dahulu.');
            }

            $tabel = $segar->getTable();
            if (! SkemaCache::adaKolom($tabel, 'payment_provider') || ! SkemaCache::adaKolom($tabel, 'midtrans_order_id')) {
                throw new \RuntimeException('Metode pembayaran ini belum tersedia.');
            }

            $segar->midtrans_order_id = $orderId;
            $segar->payment_provider = $provider;
            $segar->snap_token = null;
            $segar->status_pembayaran = $segar::STATUS_UNPAID;
            foreach (['midtrans_transaction_id', 'midtrans_payment_type', 'va_number', 'qr_url', 'midtrans_response'] as $kolom) {
                if (SkemaCache::adaKolom($tabel, $kolom)) {
                    $segar->setAttribute($kolom, null);
                }
            }
            $segar->save();
            $this->catatPercobaan($segar, $segar instanceof PesananProduk ? 'produk' : 'jasa', $orderId, 'menyiapkan');
        });

        $pesanan->refresh();
    }

    /**
     * Simpan token Snap yang baru dibuat (checkout awal maupun bayar ulang).
     * order_id Midtrans ikut disimpan supaya status transaksi bisa dicek lagi nanti.
     */
    public function simpanToken($pesanan, string $orderId, string $token): void
    {
        DB::transaction(function () use ($pesanan, $orderId, $token): void {
            $segar = $pesanan->newQuery()->lockForUpdate()->findOrFail($pesanan->getKey());
            if (! $segar->masihBelumDibayar()
                || $this->dibatalkan($segar)
                || $segar->getAttribute('midtrans_order_id') !== $pesanan->getAttribute('midtrans_order_id')) {
                return;
            }

            $this->terapkanToken($segar, $orderId, $token);
        });
    }

    private function terapkanToken($pesanan, string $orderId, string $token): void
    {
        $tabel = $pesanan->getTable();

        $pesanan->snap_token = $token;
        $pesanan->status_pembayaran = $pesanan::STATUS_UNPAID;

        if (SkemaCache::adaKolom($tabel, 'midtrans_order_id')) {
            $pesanan->midtrans_order_id = $orderId;
        }

        // Detail transaksi lama tidak berlaku lagi untuk token yang baru.
        if (SkemaCache::adaKolom($tabel, 'midtrans_transaction_id')) {
            $pesanan->midtrans_transaction_id = null;
        }

        if (SkemaCache::adaKolom($tabel, 'midtrans_payment_type')) {
            $pesanan->midtrans_payment_type = null;
        }

        foreach (['payment_provider', 'va_number', 'qr_url', 'midtrans_response'] as $kolom) {
            if (SkemaCache::adaKolom($tabel, $kolom)) {
                $pesanan->setAttribute($kolom, null);
            }
        }

        $pesanan->save();
        $this->catatPercobaan($pesanan, $pesanan instanceof PesananProduk ? 'produk' : 'jasa', $orderId, 'token_dibuat');
    }

    /**
     * Simpan hasil charge Midtrans Core API (VA / Mandiri Bill / QRIS).
     *
     * @param  array{
     *     payment_type: string,
     *     payment_provider: string,
     *     transaction_id: ?string,
     *     va_number: ?string,
     *     qr_url: ?string,
     *     expiry_time: ?CarbonInterface,
     *     raw: array<string, mixed>
     * }  $hasil
     */
    public function simpanChargeCore($pesanan, string $orderId, array $hasil): void
    {
        DB::transaction(function () use ($pesanan, $orderId, $hasil): void {
            $segar = $pesanan->newQuery()->lockForUpdate()->findOrFail($pesanan->getKey());
            if (! $segar->masihBelumDibayar() || $this->dibatalkan($segar)
                || $segar->getAttribute('midtrans_order_id') !== $pesanan->getAttribute('midtrans_order_id')) {
                return;
            }

            $tabel = $segar->getTable();
            $segar->status_pembayaran = $segar::STATUS_UNPAID;
            $segar->snap_token = null;

            if (SkemaCache::adaKolom($tabel, 'midtrans_order_id')) {
                $segar->midtrans_order_id = $orderId;
            }
            if (SkemaCache::adaKolom($tabel, 'midtrans_transaction_id')) {
                $segar->midtrans_transaction_id = $hasil['transaction_id'] ?? null;
            }
            if (SkemaCache::adaKolom($tabel, 'midtrans_payment_type')) {
                $segar->midtrans_payment_type = $hasil['payment_type'] ?? null;
            }
            if (SkemaCache::adaKolom($tabel, 'payment_provider')) {
                $segar->payment_provider = $hasil['payment_provider'] ?? null;
            }
            if (SkemaCache::adaKolom($tabel, 'va_number')) {
                $segar->va_number = $hasil['va_number'] ?? null;
            }
            if (SkemaCache::adaKolom($tabel, 'qr_url')) {
                $segar->qr_url = $hasil['qr_url'] ?? null;
            }
            if (SkemaCache::adaKolom($tabel, 'midtrans_response')) {
                $segar->midtrans_response = json_encode($hasil['raw'] ?? [], JSON_UNESCAPED_SLASHES);
            }
            if (! empty($hasil['expiry_time']) && SkemaCache::adaKolom($tabel, 'pembayaran_kedaluwarsa_pada')) {
                $batas = $hasil['expiry_time']->copy()->utc();
                if ($segar->pembayaran_kedaluwarsa_pada === null || $batas->lt($segar->pembayaran_kedaluwarsa_pada)) {
                    $segar->pembayaran_kedaluwarsa_pada = $batas;
                }
            }

            $segar->save();
            $this->catatPercobaan($segar, $segar instanceof PesananProduk ? 'produk' : 'jasa', $orderId, 'pending');
        });
    }

    /**
     * Pulihkan instruksi setelah charge Core gagal di jaringan.
     *
     * Charge bisa saja sudah dibuat Midtrans walaupun responsnya hilang.
     * Bila transaksi ditemukan masih pending, VA/QRIS diadopsi agar halaman
     * pembayaran tidak menyuruh user membuat transaksi kedua. Bila transaksi
     * belum ada, biarkan order_id tetap tersimpan supaya percobaan ulang
     * memakai order_id yang sama (idempoten).
     *
     * @return bool true bila instruksi pembayaran kini tersedia atau pesanan sudah lunas
     */
    public function rekonsiliasiSetelahGagal(PesananProduk|PesananJasa $pesanan): bool
    {
        try {
            $pesanan->refresh();
            $orderId = (string) $pesanan->getAttribute('midtrans_order_id');
            $provider = $pesanan->getAttribute('payment_provider');

            if ($orderId === '' || ! is_string($provider) || $provider === '') {
                return false;
            }

            $body = app(MidtransCoreService::class)->status($orderId);
            $status = strtolower((string) ($body['transaction_status'] ?? ''));

            if ($status === 'pending') {
                $hasil = app(MidtransCoreService::class)->instruksiDariStatus($provider, $body);
                $this->simpanChargeCore($pesanan, $orderId, $hasil);

                $pesanan->refresh();

                return filled($pesanan->getAttribute('va_number'))
                    || filled($pesanan->getAttribute('qr_url'));
            }

            if (in_array($status, ['capture', 'settlement'], true)) {
                $this->sinkronkan($pesanan, $pesanan instanceof PesananProduk ? 'produk' : 'jasa');

                return $pesanan->fresh()?->sudahLunas() === true;
            }
        } catch (\Throwable $e) {
            Log::warning('Rekonsiliasi setelah charge Midtrans gagal.', [
                'pesanan_id' => $pesanan->id,
                'pesan' => $e->getMessage(),
            ]);
        }

        return false;
    }

    /**
     * Cari pesanan berdasarkan order_id Midtrans.
     *
     * order_id bisa berupa invoice_number (transaksi awal) atau
     * invoice_number.'-'.time() (bayar ulang).
     *
     * @return array{0: object, 1: string}|null [pesanan, tipe]
     */
    public function temukan(string $orderId): ?array
    {
        if ($orderId === '') {
            return null;
        }

        if (SkemaCache::adaTabel('transaksi_midtrans')) {
            $transaksi = TransaksiMidtrans::query()->where('order_id', $orderId)->first();
            if ($transaksi && isset(self::MODEL_TIPE[$transaksi->tipe])) {
                $pesanan = self::MODEL_TIPE[$transaksi->tipe]::query()->find($transaksi->pesanan_id);

                return $pesanan ? [$pesanan, $transaksi->tipe] : null;
            }
        }

        foreach (self::MODEL_TIPE as $tipe => $model) {
            $tabel = (new $model)->getTable();

            if (! SkemaCache::adaTabel($tabel)) {
                continue;
            }

            if (SkemaCache::adaKolom($tabel, 'midtrans_order_id')) {
                $pesanan = $model::query()->where('midtrans_order_id', $orderId)->first();

                if ($pesanan) {
                    return [$pesanan, $tipe];
                }
            }

            // Data lama: order_id belum tersimpan di kolom midtrans_order_id.
            $kandidat = array_unique([$orderId, Str::beforeLast($orderId, '-')]);

            foreach ($kandidat as $invoice) {
                $pesanan = $model::query()->where('invoice_number', $invoice)->first();

                if ($pesanan) {
                    return [$pesanan, $tipe];
                }
            }
        }

        return null;
    }

    /**
     * Terapkan isi notifikasi Midtrans (signature sudah diverifikasi pemanggil).
     *
     * @return array{status: string, pesan?: string}
     */
    public function dariNotifikasi(array $payload): array
    {
        $orderId = $payload['order_id'] ?? null;
        $status = $payload['transaction_status'] ?? null;

        if (! is_string($orderId) || blank($orderId) || ! is_string($status) || blank($status)) {
            return ['status' => 'diabaikan', 'pesan' => 'Payload notifikasi tidak lengkap.'];
        }

        $temuan = $this->temukan($orderId);

        if (! $temuan) {
            Log::info('Notifikasi Midtrans untuk pesanan yang tidak dikenal: '.$orderId);

            return ['status' => 'diabaikan', 'pesan' => 'Pesanan tidak ditemukan.'];
        }

        [$pesanan, $tipe] = $temuan;

        return $this->terimaStatus($pesanan, $tipe, $orderId, $payload);
    }

    private function terimaStatus($pesanan, string $tipe, string $orderId, array $payload): array
    {
        if (array_key_exists('gross_amount', $payload)
            && (! is_numeric($payload['gross_amount']) || (float) $payload['gross_amount'] !== (float) $pesanan->total_bayar)) {
            Log::warning('Nominal transaksi Midtrans tidak cocok.', ['order_id' => $orderId]);

            return ['status' => 'ditolak', 'pesan' => 'gross_amount tidak cocok dengan total pesanan.'];
        }

        return DB::transaction(function () use ($pesanan, $tipe, $orderId, $payload): array {
            $segar = $pesanan->newQuery()->lockForUpdate()->findOrFail($pesanan->getKey());
            $status = strtolower((string) ($payload['transaction_status'] ?? ''));
            if (! in_array($status, ['authorize', 'pending', 'capture', 'settlement', 'deny', 'cancel', 'expire', 'failure', 'refund', 'partial_refund'], true)) {
                return ['status' => 'tidak_diketahui', 'peringatan' => null];
            }
            $fraud = strtolower((string) ($payload['fraud_status'] ?? ''));
            $lunas = $status === 'settlement' || ($status === 'capture' && $fraud === 'accept');
            $aktif = $segar->getAttribute('midtrans_order_id') ?: $segar->invoice_number;
            $lama = filled($aktif) && $aktif !== $orderId;
            $dibatalkan = $this->dibatalkan($segar);
            $statusTercatat = $lunas ? 'lunas' : ($status === 'capture' && $fraud === 'deny' ? 'deny' : $status);
            $catatan = $this->catatPercobaan($segar, $tipe, $orderId, $statusTercatat, $lunas && ($lama || $dibatalkan));

            if ($lunas && ($lama || $dibatalkan)) {
                if ($catatan?->wasRecentlyCreated || $catatan?->wasChanged('perlu_tinjau')) {
                    CatatanPesanan::catat($segar, 'pembayaran_perlu_ditinjau', 'Midtrans menerima pembayaran untuk transaksi yang sudah ditutup. Admin perlu memeriksa pengembalian dana.');
                }
                Log::warning('Pembayaran diterima untuk transaksi Midtrans yang sudah ditutup.', ['order_id' => $orderId]);
            }

            if ($status === 'refund' || $status === 'partial_refund') {
                if ($status === 'refund' && ! $lama && $segar->status_pembayaran !== $segar::STATUS_REFUNDED) {
                    $segar->status_pembayaran = $segar::STATUS_REFUNDED;
                    $segar->save();
                    if ($segar instanceof PesananProduk) {
                        $this->reservasi->lepas($segar);
                    }
                }
                if ($catatan?->wasRecentlyCreated || $catatan?->wasChanged('status')) {
                    CatatanPesanan::catat($segar, $status, 'Pengembalian dana dikonfirmasi oleh Midtrans.');
                }

                return ['status' => $status === 'refund' && ! $lama ? 'refunded' : $segar->status_pembayaran, 'peringatan' => null];
            }

            if ($lama) {
                return ['status' => 'diabaikan', 'pesan' => 'Transaksi lama, bukan transaksi aktif.'];
            }

            if ($dibatalkan || $segar->status_pembayaran === $segar::STATUS_REFUNDED) {
                return ['status' => $dibatalkan ? 'dibatalkan' : 'refunded', 'peringatan' => null];
            }

            $this->catatTransaksi($segar, $orderId, $payload);

            return $this->terapkan($segar, $tipe, $status, $fraud);
        });
    }

    private function catatPercobaan($pesanan, string $tipe, string $orderId, string $status, bool $perluTinjau = false): ?TransaksiMidtrans
    {
        if ($status === '' || ! SkemaCache::adaTabel('transaksi_midtrans')) {
            return null;
        }

        $transaksi = TransaksiMidtrans::query()->firstOrNew(['order_id' => $orderId]);
        if ($transaksi->exists && ($transaksi->tipe !== $tipe || (int) $transaksi->pesanan_id !== (int) $pesanan->id)) {
            throw new \LogicException('Order ID Midtrans sudah terhubung dengan pesanan lain.');
        }

        $sebelumnya = $transaksi->status;
        $sudahDibayar = in_array($sebelumnya, ['lunas', 'partial_refund', 'refund'], true);
        $diabaikan = $sebelumnya === 'refund' || ($sudahDibayar && ! in_array($status, ['partial_refund', 'refund'], true));
        if (! $diabaikan) {
            $transaksi->fill([
                'tipe' => $tipe,
                'pesanan_id' => $pesanan->id,
                'status' => $status,
                'perlu_tinjau' => $status !== 'refund' && ($perluTinjau || $transaksi->perlu_tinjau),
            ])->save();
        }

        return $transaksi;
    }

    /**
     * Tanya status terakhir ke API Midtrans (dipakai polling, callback sukses,
     * rekonsiliasi, dan pengaman pembatalan pesanan).
     *
     * @return array{status: string, peringatan: ?string, belum_ada?: bool}
     */
    public function sinkronkan($pesanan, string $tipe): array
    {
        if ($this->dibatalkan($pesanan)) {
            return ['status' => 'dibatalkan', 'peringatan' => null];
        }

        if ($pesanan->status_pembayaran === $pesanan::STATUS_REFUNDED) {
            return ['status' => 'refunded', 'peringatan' => null];
        }

        if ($pesanan->sudahLunas()) {
            return ['status' => 'paid', 'peringatan' => null];
        }

        $orderId = $pesanan->getAttribute('midtrans_order_id') ?: $pesanan->invoice_number;

        if (! filled($orderId)) {
            return ['status' => 'pending', 'peringatan' => null];
        }

        try {
            $status = filled($pesanan->getAttribute('payment_provider'))
                ? app(MidtransCoreService::class)->status($orderId)
                : $this->midtrans->status($orderId);
        } catch (\RuntimeException $e) {
            Log::warning('Gagal memeriksa status Midtrans.', ['order_id' => $orderId, 'pesanan_id' => $pesanan->id]);

            return ['status' => 'tidak_diketahui', 'peringatan' => null];
        }

        // Transaksi belum pernah dibuat di Midtrans (mis. token belum dipakai).
        if (($status['transaction_status'] ?? null) === 'belum_ada') {
            return ['status' => 'pending', 'peringatan' => null, 'belum_ada' => true];
        }

        return $this->terimaStatus($pesanan, $tipe, $orderId, $status);
    }

    /** @return array{status: string, peringatan?: ?string, belum_ada?: bool} */
    public function tutupTransaksiAktif(PesananProduk|PesananJasa $pesanan, string $tipe, string $orderId): array
    {
        try {
            if (filled($pesanan->getAttribute('payment_provider'))) {
                if (app(MidtransCoreService::class)->batalkan($orderId)) {
                    return $this->terimaStatus($pesanan, $tipe, $orderId, ['transaction_status' => 'cancel']);
                }
            } else {
                $this->midtrans->batalkan($orderId);
            }
        } catch (\RuntimeException) {
            Log::warning('Pembatalan Midtrans belum dikonfirmasi.', ['order_id' => $orderId, 'pesanan_id' => $pesanan->id]);
        }

        return $this->sinkronkan($pesanan, $tipe);
    }

    public function tutupSesiSnap(string $token): bool
    {
        return $this->midtrans->batalkanSesiSnap($token);
    }

    public function batalkanPesanan(PesananProduk|PesananJasa $pesanan, string $tipe, string $alasan, bool $bolehBatalkanPending = false): bool
    {
        return $this->denganKunciPercobaan(
            $pesanan,
            fn (): bool => $this->batalkanPesananTerkunci($pesanan, $tipe, $alasan, $bolehBatalkanPending)
        ) === true;
    }

    private function batalkanPesananTerkunci(PesananProduk|PesananJasa $pesanan, string $tipe, string $alasan, bool $bolehBatalkanPending): bool
    {
        $segar = $pesanan->refresh();
        if (! $this->masihBolehDibatalkan($segar)) {
            return false;
        }

        $token = $segar->snap_token;
        $orderId = $segar->getAttribute('midtrans_order_id') ?: ($token ? $segar->invoice_number : null);
        $hasil = filled($orderId)
            ? $this->sinkronkan($segar, $tipe)
            : ['status' => 'pending', 'belum_ada' => true];

        if ($bolehBatalkanPending && $hasil['status'] === 'pending' && ! ($hasil['belum_ada'] ?? false)) {
            $hasil = $this->tutupTransaksiAktif($segar, $tipe, $orderId);
        }

        $transaksiBelumAda = $hasil['belum_ada'] ?? false;
        if ($transaksiBelumAda && filled($segar->getAttribute('payment_provider'))
            && (! $segar->pembayaranKedaluwarsa()
                || filled($segar->getAttribute('va_number')) || filled($segar->getAttribute('qr_url')))) {
            return false;
        }
        if (! $transaksiBelumAda && $hasil['status'] !== 'failed') {
            return false;
        }

        if ($transaksiBelumAda && filled($token) && ! $this->midtrans->batalkanSesiSnap($token)) {
            Log::warning('Pembatalan sesi Snap belum dapat dikonfirmasi.', ['order_id' => $orderId]);

            return false;
        }

        return DB::transaction(function () use ($pesanan, $tipe, $alasan, $orderId, $token): bool {
            $segar = $pesanan->newQuery()->lockForUpdate()->findOrFail($pesanan->getKey());
            $idAktif = $segar->getAttribute('midtrans_order_id') ?: ($segar->snap_token ? $segar->invoice_number : null);
            if (! $this->masihBolehDibatalkan($segar) || $idAktif !== $orderId || $segar->snap_token !== $token) {
                return false;
            }

            $segar->status_pesanan = 'dibatalkan';
            $segar->save();
            if ($segar instanceof PesananProduk) {
                $this->reservasi->lepas($segar);
                app(VoucherService::class)->kembalikan($segar);
            }
            CatatanPesanan::catat($segar, 'dibatalkan', $alasan);
            DB::afterCommit(fn () => PemberitahuanPesanan::kirim($segar, 'dibatalkan', $tipe));

            return true;
        });
    }

    private function masihBolehDibatalkan(PesananProduk|PesananJasa $pesanan): bool
    {
        return $pesanan->masihBelumDibayar()
            && ! in_array($pesanan->status_pesanan, ['dibatalkan', 'dikirim', 'selesai', 'dijadwalkan', 'dikerjakan'], true);
    }

    public function periksaTransaksi($pesanan, string $tipe, string $orderId): bool
    {
        $aktif = $pesanan->getAttribute('midtrans_order_id') ?: ($pesanan->snap_token ? $pesanan->invoice_number : null);
        if ($aktif !== $orderId && (! SkemaCache::adaTabel('transaksi_midtrans') || ! $pesanan->transaksiMidtrans()->where('order_id', $orderId)->exists())) {
            return false;
        }

        try {
            $payload = $this->midtrans->status($orderId);
        } catch (\RuntimeException $e) {
            Log::warning('Pemeriksaan transaksi Midtrans gagal.', ['order_id' => $orderId]);

            return false;
        }

        if (blank($payload['transaction_status'] ?? null) || $payload['transaction_status'] === 'belum_ada') {
            return false;
        }

        $hasil = $this->terimaStatus($pesanan, $tipe, $orderId, $payload);

        return $hasil['status'] !== 'ditolak';
    }

    /** Pesanan yang sudah dibatalkan tidak boleh dibayar / ditandai lunas. */
    public function dibatalkan($pesanan): bool
    {
        return SkemaCache::adaKolom($pesanan->getTable(), 'status_pesanan')
            && $pesanan->status_pesanan === 'dibatalkan';
    }

    /**
     * Tandai lunas + potong stok. Aman dipanggil berulang (idempotent).
     *
     * @return string|null Peringatan bila stok tidak cukup (pesanan tetap lunas)
     */
    public function tandaiLunas($pesanan, string $tipe, string $keterangan = 'Pembayaran dikonfirmasi Midtrans.'): ?string
    {
        $peringatan = null;
        $segar = null;

        DB::transaction(function () use ($pesanan, $tipe, &$peringatan, &$segar): void {
            $tabel = $pesanan->getTable();

            // Kunci baris pesanan: dua callback/notifikasi bersamaan tidak boleh
            // sama-sama menandai lunas lalu memotong stok dua kali.
            $segar = $pesanan->newQuery()->whereKey($pesanan->getKey())->lockForUpdate()->first();

            if (! $segar || ! $segar->masihBelumDibayar() || $this->dibatalkan($segar)) {
                $segar = null;

                return;
            }

            $segar->status_pembayaran = $segar::STATUS_PAID;

            if (SkemaCache::adaKolom($tabel, 'tanggal_bayar')) {
                $segar->tanggal_bayar = now('Asia/Jakarta')->toDateString();
            }

            // Pesanan produk yang baru lunas dipindah ke antrean "siap kirim" admin.
            if (
                $tipe === 'produk'
                && SkemaCache::adaKolom($tabel, 'status_pesanan')
                && in_array($segar->status_pesanan, ['menunggu_pembayaran', 'diproses'], true)
            ) {
                $segar->status_pesanan = 'dibayar';
            }

            $segar->save();

            // Stok produk berkurang saat pembayaran terkonfirmasi Midtrans (bukan saat checkout).
            if ($tipe === 'produk' && SkemaCache::adaTabel('produk')) {
                try {
                    $this->kurangiStok($segar);
                    $this->reservasi->konfirmasi($segar);
                } catch (StokTidakCukup $e) {
                    // Uang sudah masuk lewat Midtrans: pesanan tetap lunas, tetapi
                    // admin harus menindaklanjuti (refund/penyesuaian) lewat notifikasi.
                    Log::error('Stok tidak cukup untuk pesanan '.$segar->invoice_number.': '.$e->getMessage());
                    $peringatan = $e->getMessage();

                    if (SkemaCache::adaKolom($tabel, 'status_pesanan')) {
                        $segar->status_pesanan = 'perlu_tindakan';
                        $segar->save();
                    }

                    $this->reservasi->lepas($segar);
                }
            }
        });

        if ($segar) {
            CatatanPesanan::catat($segar, 'lunas', $keterangan);

            if ($peringatan) {
                CatatanPesanan::catat($segar, 'perlu_tindakan', $peringatan);
            }

            DB::afterCommit(fn () => PemberitahuanPesanan::kirim($segar, 'lunas', $tipe));
        }

        return $peringatan;
    }

    /** @return array{status: string, peringatan: ?string} */
    private function terapkan($pesanan, string $tipe, string $status, ?string $fraud): array
    {
        $fraud = $fraud === null ? null : strtolower($fraud);

        if ($this->dibatalkan($pesanan)) {
            Log::warning('Pembayaran Midtrans masuk untuk pesanan yang sudah dibatalkan: '
                .($pesanan->invoice_number ?? $pesanan->kode));

            return ['status' => 'dibatalkan', 'peringatan' => null];
        }

        if ($pesanan->sudahLunas()) {
            return ['status' => 'paid', 'peringatan' => null];
        }

        $lunas = $status === 'settlement'
            || ($status === 'capture' && $fraud === 'accept');

        if ($lunas) {
            return ['status' => 'paid', 'peringatan' => $this->tandaiLunas($pesanan, $tipe)];
        }

        if (in_array($status, ['deny', 'cancel', 'expire', 'failure'], true)
            || ($status === 'capture' && $fraud === 'deny')) {
            $this->tandaiGagal($pesanan);

            return ['status' => 'failed', 'peringatan' => null];
        }

        // pending, capture + challenge, refund, dan status lain: biarkan apa adanya.
        return ['status' => 'pending', 'peringatan' => null];
    }

    private function tandaiGagal($pesanan): void
    {
        if ($pesanan->sudahLunas() || $pesanan->status_pembayaran === $pesanan::STATUS_FAILED) {
            return;
        }

        $pesanan->status_pembayaran = $pesanan::STATUS_FAILED;
        $pesanan->save();

        CatatanPesanan::catat($pesanan, 'gagal', 'Pembayaran gagal atau kedaluwarsa di Midtrans.');
    }

    /** Simpan ID transaksi & jenis pembayaran Midtrans bila kolomnya tersedia. */
    private function catatTransaksi($pesanan, string $orderId, array $status): void
    {
        $tabel = $pesanan->getTable();
        $berubah = false;

        if (SkemaCache::adaKolom($tabel, 'midtrans_order_id') && $pesanan->midtrans_order_id !== $orderId) {
            $pesanan->midtrans_order_id = $orderId;
            $berubah = true;
        }

        foreach (['midtrans_transaction_id' => 'transaction_id', 'midtrans_payment_type' => 'payment_type'] as $kolom => $kunci) {
            $nilai = $status[$kunci] ?? null;

            if (SkemaCache::adaKolom($tabel, $kolom) && filled($nilai) && $pesanan->{$kolom} !== (string) $nilai) {
                $pesanan->{$kolom} = (string) $nilai;
                $berubah = true;
            }
        }

        if ($berubah) {
            $pesanan->save();
        }
    }

    public function konfirmasiStokPesanan(PesananProduk $pesanan): bool
    {
        return DB::transaction(function () use ($pesanan): bool {
            $terkunci = PesananProduk::query()->lockForUpdate()->findOrFail($pesanan->getKey());

            if (! $terkunci->sudahLunas() || $terkunci->status_pesanan !== 'perlu_tindakan') {
                return false;
            }

            $this->kurangiStok($terkunci);
            $this->reservasi->konfirmasi($terkunci);
            $terkunci->status_pesanan = 'dibayar';
            $terkunci->save();

            CatatanPesanan::catat($terkunci, 'dibayar', 'Stok dikonfirmasi oleh admin. Pesanan siap dikirim.');

            return true;
        }, 3);
    }

    /** Potong stok dengan kunci baris agar dua proses bersamaan tidak sama-sama lolos. */
    private function kurangiStok(PesananProduk $pesanan): void
    {
        $produkTerkunci = [];

        // Validasi SEMUA baris lebih dulu; kalau satu kurang, jangan potong sebagian.
        $detailPerProduk = $pesanan->detail()->orderBy('produk_id')->get()->groupBy('produk_id');
        if ($detailPerProduk->isEmpty()) {
            throw new StokTidakCukup('Detail produk pesanan tidak tersedia.');
        }

        $adaReservasi = $this->reservasi->tersedia();

        foreach ($detailPerProduk as $produkId => $detail) {
            $produk = $produkId ? Produk::lockForUpdate()->find($produkId) : null;
            $qty = (int) $detail->sum('qty');
            $reservasiLain = $adaReservasi && $produk
                ? (int) ReservasiStok::query()->where('produk_id', $produk->id)
                    ->where('pesanan_produk_id', '!=', $pesanan->id)
                    ->where('kedaluwarsa_pada', '>', now())->sum('qty')
                : 0;

            if (! $produk || $produk->stok - $reservasiLain < $qty) {
                throw new StokTidakCukup(
                    'Stok '.($produk?->nama ?? 'produk').' tidak mencukupi. Admin akan menyesuaikan pesanan ini.'
                );
            }

            $produkTerkunci[] = [$produk, $qty];
        }

        foreach ($produkTerkunci as [$produk, $qty]) {
            $stokSebelum = $produk->stok;
            $produk->decrement('stok', $qty);
            MutasiStok::catat($produk, $stokSebelum, 'keluar', 'pesanan_produk', $pesanan->id, 'Pesanan lunas.');
        }
    }
}
