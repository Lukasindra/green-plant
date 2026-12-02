<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Integrasi Midtrans Core API (tanpa Snap popup) menggunakan Laravel Http Facade.
 *
 * Mendukung:
 * - Virtual Account: BCA, Mandiri Bill (echannel), BNI, BRI, Permata
 * - Pembayaran Instan: QRIS (GoPay, OVO, DANA, ShopeePay, Mobile Banking)
 */
class MidtransCoreService
{
    /** @var list<string> */
    public const PROVIDERS = ['bca', 'mandiri', 'bni', 'bri', 'permata', 'qris'];

    public const MANDIRI_BILLER_CODE = '70012';

    /** @return array<string, array{nama: string, grup: string, keterangan: string, kode: string}> */
    public static function daftarMetode(): array
    {
        return [
            'bca' => [
                'nama'       => 'BCA Virtual Account',
                'grup'       => 'va',
                'keterangan' => 'Transfer lewat m-BCA, KlikBCA, atau ATM BCA',
                'kode'       => 'BCA',
            ],
            'mandiri' => [
                'nama'       => 'Mandiri Virtual Account',
                'grup'       => 'va',
                'keterangan' => 'Bayar lewat Livin\' by Mandiri, Mandiri Online, atau ATM Mandiri',
                'kode'       => 'MDR',
            ],
            'bni' => [
                'nama'       => 'BNI Virtual Account',
                'grup'       => 'va',
                'keterangan' => 'Transfer lewat BNI Mobile Banking, Internet Banking, atau ATM BNI',
                'kode'       => 'BNI',
            ],
            'bri' => [
                'nama'       => 'BRI Virtual Account',
                'grup'       => 'va',
                'keterangan' => 'Transfer lewat BRImo, Internet Banking BRI, atau ATM BRI',
                'kode'       => 'BRI',
            ],
            'permata' => [
                'nama'       => 'Permata Virtual Account',
                'grup'       => 'va',
                'keterangan' => 'Transfer lewat PermataMobile X, PermataNet, atau ATM Permata',
                'kode'       => 'PMT',
            ],
            'qris' => [
                'nama'       => 'QRIS',
                'grup'       => 'instan',
                'keterangan' => 'Scan dengan GoPay, OVO, DANA, ShopeePay, atau Mobile Banking',
                'kode'       => 'QRIS',
            ],
        ];
    }

    public static function labelProvider(?string $provider): string
    {
        $daftar = self::daftarMetode();

        return $daftar[strtolower((string) $provider)]['nama'] ?? strtoupper((string) $provider);
    }

    /**
     * Memecah va_number Mandiri ('70012|1234567890') menjadi [biller_code, bill_key].
     *
     * @return array{biller_code: string, bill_key: string}|null
     */
    public static function pecahMandiri(?string $vaNumber): ?array
    {
        if (! filled($vaNumber)) {
            return null;
        }

        if (str_contains((string) $vaNumber, '|')) {
            [$kode, $kunci] = explode('|', (string) $vaNumber, 2);

            return ['biller_code' => $kode, 'bill_key' => $kunci];
        }

        return ['biller_code' => self::MANDIRI_BILLER_CODE, 'bill_key' => (string) $vaNumber];
    }

    /**
     * Buat transaksi Core API (`POST /v2/charge`).
     *
     * @param  array<int, array<string, mixed>>  $itemDetails
     * @param  array{nama?: ?string, email?: ?string, no_hp?: ?string}  $pelanggan
     * @return array{
     *     payment_type: string,
     *     payment_provider: string,
     *     transaction_id: ?string,
     *     va_number: ?string,
     *     qr_url: ?string,
     *     expiry_time: ?Carbon,
     *     raw: array<string, mixed>
     * }
     */
    public function charge(
        string $orderId,
        int $grossAmount,
        string $provider,
        array $itemDetails,
        array $pelanggan,
        CarbonInterface|string|null $kedaluwarsaPada = null
    ): array {
        $provider = strtolower($provider);

        if (! in_array($provider, self::PROVIDERS, true)) {
            throw new \InvalidArgumentException("Metode pembayaran {$provider} tidak didukung.");
        }

        $serverKey = $this->serverKey();
        $payload   = $this->susunPayload($orderId, $grossAmount, $provider, $itemDetails, $pelanggan, $kedaluwarsaPada);
        $headers   = [
            'Authorization' => 'Basic ' . base64_encode($serverKey . ':'),
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
        ];

        if (filled(config('midtrans.notification_url'))) {
            $headers['X-Override-Notification'] = (string) config('midtrans.notification_url');
        }

        $response = Http::withHeaders($headers)
            ->timeout(20)
            ->post($this->baseUrl() . '/v2/charge', $payload);

        $body = $response->json();

        if (! is_array($body)) {
            throw new \RuntimeException('Midtrans Core API mengembalikan respons tidak valid (HTTP ' . $response->status() . ').');
        }

        $statusCode = (string) ($body['status_code'] ?? '');
        if (! $response->successful() || ! in_array($statusCode, ['200', '201'], true)) {
            $pesan = $body['status_message'] ?? ('HTTP ' . $response->status());

            throw new \RuntimeException('Midtrans menolak transaksi: ' . $pesan);
        }

        return $this->parseResponse($provider, $body);
    }

    /**
     * Cek status transaksi langsung ke Core API (`GET /v2/{order_id}/status`).
     *
     * @return array<string, mixed>
     */
    public function status(string $orderId): array
    {
        $serverKey = $this->serverKey();

        $response = Http::withHeaders([
            'Authorization' => 'Basic ' . base64_encode($serverKey . ':'),
            'Accept'        => 'application/json',
        ])->timeout(15)->get($this->baseUrl() . '/v2/' . urlencode($orderId) . '/status');

        if ($response->status() === 404) {
            return ['order_id' => $orderId, 'transaction_status' => 'belum_ada'];
        }

        $body = $response->json();
        if (! $response->successful() || ! is_array($body)) {
            throw new \RuntimeException('Gagal memeriksa status Midtrans (HTTP ' . $response->status() . ').');
        }

        return $body;
    }

    /** Validasi signature webhook: sha512(order_id + status_code + gross_amount + server_key). */
    public function signatureSah(array $payload): bool
    {
        $serverKey = (string) (config('services.midtrans.server_key') ?: config('midtrans.server_key'));
        $signature = (string) ($payload['signature_key'] ?? '');

        if ($serverKey === '' || $signature === '') {
            return false;
        }

        if (! isset($payload['order_id'], $payload['status_code'], $payload['gross_amount'])) {
            return false;
        }

        $dasar = $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . $serverKey;

        return hash_equals(hash('sha512', $dasar), $signature);
    }

    /**
     * Panduan cara pembayaran dinamis per bank / QRIS.
     *
     * @return list<array{kanal: string, langkah: list<string>}>
     */
    public static function panduan(?string $provider): array
    {
        return match (strtolower((string) $provider)) {
            'bca' => [
                ['kanal' => 'm-BCA (BCA Mobile)', 'langkah' => [
                    'Buka aplikasi BCA Mobile lalu pilih m-BCA dan masukkan kode akses.',
                    'Pilih menu m-Transfer > BCA Virtual Account.',
                    'Tempel nomor Virtual Account yang tertera di atas.',
                    'Pastikan nama merchant Green Plant dan total tagihan sesuai, lalu masukkan PIN m-BCA.',
                ]],
                ['kanal' => 'KlikBCA (Internet Banking)', 'langkah' => [
                    'Login ke KlikBCA Individual lalu pilih menu Transfer Dana > Transfer ke BCA Virtual Account.',
                    'Masukkan nomor Virtual Account, klik Lanjutkan, lalu konfirmasi dengan KeyBCA.',
                ]],
                ['kanal' => 'ATM BCA', 'langkah' => [
                    'Masukkan kartu ATM dan PIN BCA, pilih Transaksi Lainnya > Transfer > Ke Rek BCA Virtual Account.',
                    'Masukkan nomor Virtual Account, periksa nominal, lalu pilih Ya untuk menyelesaikan.',
                ]],
            ],
            'mandiri' => [
                ['kanal' => 'Livin\' by Mandiri (Mobile Banking)', 'langkah' => [
                    'Login ke aplikasi Livin\' by Mandiri lalu pilih menu Bayar (Multipayment).',
                    'Cari penyedia jasa dengan kode perusahaan 70012 (Midtrans).',
                    'Masukkan Kode Bayar (Bill Key) yang tertera di atas lalu klik Lanjutkan.',
                    'Periksa nominal tagihan dan konfirmasi dengan PIN Livin\'.',
                ]],
                ['kanal' => 'ATM Mandiri', 'langkah' => [
                    'Masukkan kartu & PIN, pilih menu Bayar/Beli > Lainnya > Lainnya > Multi Payment.',
                    'Masukkan Kode Perusahaan 70012 lalu tekan Benar.',
                    'Masukkan Kode Bayar (Bill Key), periksa nominal, lalu tekan Ya.',
                ]],
            ],
            'bni' => [
                ['kanal' => 'BNI Mobile Banking / wondr by BNI', 'langkah' => [
                    'Login ke aplikasi BNI Mobile lalu pilih menu Transfer > Virtual Account Billing.',
                    'Pilih rekening debet dan masukkan nomor Virtual Account pada tab Input Baru.',
                    'Periksa detail tagihan lalu masukkan password transaksi untuk menyelesaikan.',
                ]],
                ['kanal' => 'ATM BNI', 'langkah' => [
                    'Pilih Menu Lain > Transfer > Dari Rekening Tabungan > Ke Rekening BNI / Virtual Account Billing.',
                    'Masukkan nomor Virtual Account, periksa nominal, lalu konfirmasi pembayaran.',
                ]],
            ],
            'bri' => [
                ['kanal' => 'BRImo (Mobile Banking)', 'langkah' => [
                    'Login ke aplikasi BRImo lalu pilih menu BRIVA.',
                    'Pilih Pembayaran Baru, lalu tempel nomor Virtual Account BRIVA.',
                    'Periksa rincian tagihan, klik Bayar, dan masukkan PIN BRImo.',
                ]],
                ['kanal' => 'ATM BRI', 'langkah' => [
                    'Pilih Transaksi Lain > Pembayaran > Lainnya > BRIVA.',
                    'Masukkan nomor BRIVA, pastikan nominal sesuai, lalu pilih Ya.',
                ]],
            ],
            'permata' => [
                ['kanal' => 'PermataMobile X', 'langkah' => [
                    'Login ke PermataMobile X lalu pilih menu Bayar Tagihan > Virtual Account.',
                    'Masukkan nomor Permata Virtual Account, periksa nominal, dan konfirmasi dengan Response Code.',
                ]],
                ['kanal' => 'ATM Permata / Jaringan ATM Bersama', 'langkah' => [
                    'Pilih Transaksi Lainnya > Pembayaran > Pembayaran Lainnya > Virtual Account.',
                    'Masukkan nomor Permata Virtual Account, periksa detail tagihan, lalu konfirmasi.',
                ]],
            ],
            'qris' => [
                ['kanal' => 'GoPay / OVO / DANA / ShopeePay / Mobile Banking', 'langkah' => [
                    'Buka aplikasi e-wallet atau mobile banking yang mendukung QRIS.',
                    'Pilih menu Scan / Bayar QR lalu arahkan kamera ke kode QR di atas (atau unggah gambar dari tombol Download QR).',
                    'Pastikan nama merchant dan total pembayaran sesuai, lalu masukkan PIN Anda.',
                    'Setelah berhasil, klik tombol "Cek Status Pembayaran" atau tunggu status diperbarui otomatis.',
                ]],
            ],
            default => [],
        };
    }

    // ------------------------------------------------------------ internals

    private function baseUrl(): string
    {
        $isProduction = (bool) (config('services.midtrans.is_production') ?? config('midtrans.is_production', false));

        return $isProduction
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    private function serverKey(): string
    {
        $key = (string) (config('services.midtrans.server_key') ?: config('midtrans.server_key'));

        if ($key === '') {
            throw new \RuntimeException('Kredensial Midtrans belum diisi. Lengkapi MIDTRANS_SERVER_KEY di file .env.');
        }

        return $key;
    }

    /**
     * @param  array<int, array<string, mixed>>  $itemDetails
     * @param  array{nama?: ?string, email?: ?string, no_hp?: ?string}  $pelanggan
     * @return array<string, mixed>
     */
    private function susunPayload(
        string $orderId,
        int $grossAmount,
        string $provider,
        array $itemDetails,
        array $pelanggan,
        CarbonInterface|string|null $kedaluwarsaPada
    ): array {
        $payload = [
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => $this->itemAman($itemDetails, $grossAmount),
            'customer_details' => [
                'first_name' => $pelanggan['nama'] ?? 'Customer',
                'email'      => $pelanggan['email'] ?? null,
                'phone'      => $pelanggan['no_hp'] ?? null,
            ],
            'custom_expiry' => $this->susunExpiry($kedaluwarsaPada),
        ];

        if (in_array($provider, ['bca', 'bni', 'bri'], true)) {
            $payload['payment_type']  = 'bank_transfer';
            $payload['bank_transfer'] = ['bank' => $provider];
        } elseif ($provider === 'permata') {
            $payload['payment_type'] = 'permata';
        } elseif ($provider === 'mandiri') {
            $payload['payment_type'] = 'echannel';
            $payload['echannel']     = [
                'bill_info1' => 'Payment:',
                'bill_info2' => 'Green Plant Order',
            ];
        } elseif ($provider === 'qris') {
            $payload['payment_type'] = 'qris';
            $payload['qris']         = ['acquirer' => 'gopay'];
        }

        return $payload;
    }

    /** @return array{expiry_duration: int, unit: string} */
    private function susunExpiry(CarbonInterface|string|null $kedaluwarsaPada): array
    {
        if (! filled($kedaluwarsaPada)) {
            return [
                'expiry_duration' => max(1, (int) config('midtrans.kedaluwarsa_jam', 24)),
                'unit'            => 'hour',
            ];
        }

        $target    = $kedaluwarsaPada instanceof CarbonInterface ? $kedaluwarsaPada : Carbon::parse((string) $kedaluwarsaPada);
        $sisaMenit = max(1, (int) ceil(now()->diffInSeconds($target, false) / 60));

        return [
            'expiry_duration' => $sisaMenit,
            'unit'            => 'minute',
        ];
    }

    /** @param array<int, array<string, mixed>> $itemDetails */
    private function itemAman(array $itemDetails, int $grossAmount): array
    {
        $jumlah = 0;
        foreach ($itemDetails as $item) {
            $jumlah += (int) ($item['price'] ?? 0) * (int) ($item['quantity'] ?? 0);
        }

        if ($itemDetails === [] || $jumlah !== $grossAmount) {
            return [[
                'id'       => 'total',
                'price'    => $grossAmount,
                'quantity' => 1,
                'name'     => 'Total pesanan',
            ]];
        }

        return $itemDetails;
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array{
     *     payment_type: string,
     *     payment_provider: string,
     *     transaction_id: ?string,
     *     va_number: ?string,
     *     qr_url: ?string,
     *     expiry_time: ?Carbon,
     *     raw: array<string, mixed>
     * }
     */
    private function parseResponse(string $provider, array $body): array
    {
        $paymentType = (string) ($body['payment_type'] ?? ($provider === 'mandiri' ? 'echannel' : ($provider === 'qris' ? 'qris' : 'bank_transfer')));
        $vaNumber    = null;
        $qrUrl       = null;

        if ($provider === 'mandiri') {
            $billerCode = (string) ($body['biller_code'] ?? self::MANDIRI_BILLER_CODE);
            $billKey    = (string) ($body['bill_key'] ?? '');
            $vaNumber   = $billKey !== '' ? ($billerCode . '|' . $billKey) : null;
        } elseif ($provider === 'permata') {
            $vaNumber = isset($body['permata_va_number']) ? (string) $body['permata_va_number'] : null;
        } elseif (in_array($provider, ['bca', 'bni', 'bri'], true)) {
            $vaNumber = isset($body['va_numbers'][0]['va_number']) ? (string) $body['va_numbers'][0]['va_number'] : null;
        } elseif ($provider === 'qris') {
            foreach ((array) ($body['actions'] ?? []) as $aksi) {
                if (($aksi['name'] ?? '') === 'generate-qr-code' && ! empty($aksi['url'])) {
                    $qrUrl = (string) $aksi['url'];
                    break;
                }
            }
        }

        $expiryTime = null;
        if (! empty($body['expiry_time'])) {
            try {
                $expiryTime = Carbon::parse((string) $body['expiry_time'], 'Asia/Jakarta');
            } catch (\Throwable) {
                $expiryTime = null;
            }
        }

        return [
            'payment_type'     => $paymentType,
            'payment_provider' => $provider,
            'transaction_id'   => isset($body['transaction_id']) ? (string) $body['transaction_id'] : null,
            'va_number'        => $vaNumber,
            'qr_url'           => $qrUrl,
            'expiry_time'      => $expiryTime,
            'raw'              => $body,
        ];
    }

    /**
     * Simulasi response Core API khusus unit test agar tidak memanggil jaringan.
     *
     * @return array{
     *     payment_type: string,
     *     payment_provider: string,
     *     transaction_id: string,
     *     va_number: ?string,
     *     qr_url: ?string,
     *     expiry_time: Carbon,
     *     raw: array<string, mixed>
     * }
     */
    private function responSimulasiTest(string $orderId, int $grossAmount, string $provider, ?CarbonInterface $kedaluwarsaPada): array
    {
        $expiry = $kedaluwarsaPada
            ? Carbon::instance($kedaluwarsaPada)
            : now('Asia/Jakarta')->addHours((int) config('midtrans.kedaluwarsa_jam', 24));
        $trxId  = 'core-test-' . substr(md5($orderId), 0, 12);

        $vaNumber    = null;
        $qrUrl       = null;
        $paymentType = 'bank_transfer';

        if ($provider === 'mandiri') {
            $paymentType = 'echannel';
            $vaNumber    = self::MANDIRI_BILLER_CODE . '|991234567890';
        } elseif ($provider === 'permata') {
            $paymentType = 'permata';
            $vaNumber    = '8562000012345678';
        } elseif ($provider === 'qris') {
            $paymentType = 'qris';
            $qrUrl       = 'https://api.sandbox.midtrans.com/v2/qris/' . $trxId . '/qr-code';
        } else {
            $vaNumber = '1122334455667788';
        }

        return [
            'payment_type'     => $paymentType,
            'payment_provider' => $provider,
            'transaction_id'   => $trxId,
            'va_number'        => $vaNumber,
            'qr_url'           => $qrUrl,
            'expiry_time'      => $expiry,
            'raw'              => [
                'status_code'        => '201',
                'transaction_id'     => $trxId,
                'order_id'           => $orderId,
                'gross_amount'       => (string) $grossAmount,
                'payment_type'       => $paymentType,
                'transaction_status' => 'pending',
            ],
        ];
    }
}
