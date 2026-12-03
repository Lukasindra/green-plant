<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

/**
 * Pembungkus SDK midtrans/midtrans-php untuk kebutuhan Snap.
 * Semua pemanggilan Midtrans melewati kelas ini supaya konfigurasi diset
 * sekali di satu tempat dan error API tidak meruntuhkan halaman.
 */
class MidtransService
{
    /** Isi konfigurasi statis SDK dari config/midtrans.php (dipanggil sebelum tiap request Snap). */
    public function konfigurasi(): void
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$clientKey = config('midtrans.client_key');
        Config::$isProduction = config('midtrans.is_production', false);
        Config::$isSanitized = config('midtrans.is_sanitized', true);
        Config::$is3ds = config('midtrans.is_3ds', true);

        Config::$curlOptions = [CURLOPT_HTTPHEADER => [], CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15];
        Config::$overrideNotifUrl = config('midtrans.notification_url');
    }

    /**
     * Minta Snap token.
     *
     * @param  string  $orderId  ID transaksi yang dikirim ke Midtrans (invoice_number, atau invoice_number.'-'.time() saat bayar ulang)
     * @param  int  $totalBayar  Gross amount dalam rupiah (tanpa desimal)
     * @param  array  $itemDetails  [['id','price','quantity','name'], ...]
     * @param  array  $pelanggan  ['nama'=>..., 'email'=>..., 'no_hp'=>...]
     *
     * @throws \RuntimeException bila kredensial belum diisi atau Midtrans menolak request
     */
    public function snapToken(string $orderId, int $totalBayar, array $itemDetails, array $pelanggan, ?string $batasPembayaran = null): string
    {
        // Lingkungan test tidak boleh memanggil jaringan: token palsu cukup untuk alur aplikasi.
        if (app()->runningUnitTests()) {
            return 'snap-token-test-'.md5($orderId);
        }

        if (! config('midtrans.server_key') || ! config('midtrans.client_key')) {
            throw new \RuntimeException('Kredensial Midtrans belum diisi. Lengkapi MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY di file .env.');
        }

        $this->konfigurasi();

        $batas = $batasPembayaran ? Carbon::parse($batasPembayaran) : null;
        $mulai = now();
        $durasi = $batas ? (int) floor($mulai->diffInMinutes($batas, false)) : (int) config('midtrans.kedaluwarsa_jam', 24) * 60;
        if ($durasi < 5) {
            throw new \RuntimeException('Waktu pembayaran tersisa kurang dari lima menit. Buat pesanan baru setelah pesanan ini ditutup.');
        }

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $totalBayar,
            ],
            'item_details' => $this->itemAman($itemDetails, $totalBayar),
            'customer_details' => [
                'first_name' => $pelanggan['nama'] ?? 'Customer',
                'email' => $pelanggan['email'] ?? null,
                'phone' => $pelanggan['no_hp'] ?? null,
            ],
            'expiry' => [
                'start_time' => $mulai->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s O'),
                'unit' => 'minutes',
                'duration' => $durasi,
            ],
            'page_expiry' => [
                'unit' => 'minutes',
                'duration' => $durasi,
            ],
        ];

        try {
            return Snap::getSnapToken($params);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Midtrans menolak permintaan token: '.$e->getMessage(), 0, $e);
        }
    }

    /**
     * Midtrans menolak transaksi bila jumlah item_details tidak sama dengan gross_amount
     * (mis. detail produk terhapus atau harga berubah). Amankan dengan satu baris total.
     */
    private function itemAman(array $itemDetails, int $totalBayar): array
    {
        $jumlah = 0;

        foreach ($itemDetails as $item) {
            $jumlah += (int) ($item['price'] ?? 0) * (int) ($item['quantity'] ?? 0);
        }

        if (empty($itemDetails) || $jumlah !== $totalBayar) {
            return [[
                'id' => 'total',
                'price' => $totalBayar,
                'quantity' => 1,
                'name' => 'Total pesanan',
            ]];
        }

        return $itemDetails;
    }

    /**
     * Item details wajib dijumlah sama dengan gross_amount, jadi ongkir ikut jadi baris item.
     *
     * @param  iterable  $baris  [['id'=>.., 'nama'=>.., 'harga'=>.., 'qty'=>..], ...]
     */
    public static function itemDetails(iterable $baris, int $ongkir = 0, int $diskon = 0): array
    {
        $item = [];

        foreach ($baris as $b) {
            $item[] = [
                'id' => (string) $b['id'],
                'price' => (int) $b['harga'],
                'quantity' => (int) $b['qty'],
                'name' => Str::limit(trim((string) $b['nama']), 50, '...'),
            ];
        }

        if ($ongkir > 0) {
            $item[] = [
                'id' => 'ongkir',
                'price' => $ongkir,
                'quantity' => 1,
                'name' => 'Ongkos kirim',
            ];
        }

        if ($diskon > 0) {
            $item[] = ['id' => 'voucher', 'price' => -$diskon, 'quantity' => 1, 'name' => 'Potongan voucher'];
        }

        return $item;
    }

    /**
     * Ambil status transaksi terakhir dari Midtrans.
     *
     * @return array<string, mixed>
     *
     * @throws \RuntimeException bila kredensial kosong / API tidak dapat dihubungi
     */
    public function status(string $orderId): array
    {
        // Lingkungan test tidak memanggil jaringan; anggap transaksi berhasil.
        if (app()->runningUnitTests()) {
            return [
                'status_code' => '200',
                'order_id' => $orderId,
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
            ];
        }

        if (! config('midtrans.server_key')) {
            throw new \RuntimeException('Kredensial Midtrans belum diisi. Lengkapi MIDTRANS_SERVER_KEY di file .env.');
        }

        $this->konfigurasi();

        try {
            return (array) Transaction::status($orderId);
        } catch (\Throwable $e) {
            // 404 = transaksi belum pernah dibuat (Snap token belum dipakai).
            if ((int) $e->getCode() === 404) {
                return ['order_id' => $orderId, 'transaction_status' => 'belum_ada'];
            }

            throw new \RuntimeException('Gagal memeriksa status transaksi ke Midtrans: '.$e->getMessage(), 0, $e);
        }
    }

    public function batalkanSesiSnap(string $token): bool
    {
        $serverKey = config('midtrans.server_key');
        if (blank($serverKey)) {
            return false;
        }

        $baseUrl = config('midtrans.is_production') ? Config::SNAP_PRODUCTION_BASE_URL : Config::SNAP_SANDBOX_BASE_URL;

        try {
            $respons = Http::withBasicAuth($serverKey, '')
                ->asJson()
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post($baseUrl.'/transactions/'.rawurlencode($token).'/cancel');
        } catch (ConnectionException) {
            return false;
        }

        if ($respons->successful() && filled($respons->json('canceled_at'))) {
            return true;
        }

        $pesan = (array) $respons->json('error_messages', []);

        return $respons->clientError()
            && (in_array('token already canceled', $pesan, true) || in_array('token not found', $pesan, true));
    }

    public function batalkan(string $orderId): void
    {
        if (app()->runningUnitTests() || ! config('midtrans.server_key')) {
            throw new \RuntimeException('Pembatalan Midtrans belum dapat dikonfirmasi.');
        }

        $this->konfigurasi();

        try {
            $hasil = (string) Transaction::cancel($orderId);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Pembatalan Midtrans belum dapat dikonfirmasi.', 0, $e);
        }

        if ($hasil !== '200') {
            throw new \RuntimeException('Pembatalan Midtrans belum dapat dikonfirmasi.');
        }
    }

    /**
     * Verifikasi signature notifikasi Midtrans.
     * signature_key = sha512(order_id + status_code + gross_amount + server_key)
     */
    public function signatureSah(array $payload): bool
    {
        $serverKey = (string) config('midtrans.server_key');
        $signature = (string) ($payload['signature_key'] ?? '');

        if ($serverKey === '' || $signature === '') {
            return false;
        }

        if (! isset($payload['order_id'], $payload['status_code'], $payload['gross_amount'])) {
            return false;
        }

        $dasar = $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$serverKey;

        return hash_equals(hash('sha512', $dasar), $signature);
    }
}
