<?php

namespace App\Http\Controllers;

use App\Exceptions\StokTidakCukup;
use App\Models\Akun;
use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Services\MidtransCoreService;
use App\Services\MidtransService;
use App\Services\PembayaranService;
use App\Services\ReservasiStokService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Pembayaran terpusat via Midtrans Snap.
 *
 * Alur:
 *  - show    : halaman pembayaran yang membuka popup Snap memakai snap_token tersimpan.
 *  - success : callback onSuccess Snap -> verifikasi ke API Midtrans; pesanan
 *              hanya ditandai lunas bila Midtrans benar-benar mengonfirmasi.
 *  - status  : polling JSON untuk pembayaran yang selesai belakangan (VA/e-wallet).
 *  - retry   : "Coba Bayar Ulang" -> token BARU dengan order_id invoice_number dengan sufiks acak,
 *              tetap satu record order (invoice_number tidak berubah).
 *
 * Perubahan status sebenarnya ditangani PembayaranService supaya callback,
 * webhook, dan polling memakai aturan yang sama.
 */
class PaymentController extends Controller
{
    private const MODEL_TIPE = [
        'produk' => PesananProduk::class,
        'jasa'   => PesananJasa::class,
    ];

    public function __construct(private PembayaranService $pembayaran)
    {
    }

    // ---------------------------------------------------------------- show

    public function show(Request $request, string $tipe, int $pesanan): View|RedirectResponse
    {
        $pesanan = $this->temukan($tipe, $pesanan);
        $this->otorisasi($request, $pesanan);

        if ($pesanan->sudahLunas() || $pesanan->status_pembayaran === $pesanan::STATUS_REFUNDED || $pesanan->pembayaranKedaluwarsa()) {
            return $this->keSukses($tipe, $pesanan);
        }

        return view('payment', [
            'tipe'    => $tipe,
            'pesanan' => $pesanan,
        ]);
    }

    // ------------------------------------------------------------- success

    /** Dipanggil dari callback onSuccess Snap (redirect GET). Hanya pemilik pesanan boleh. */
    public function success(Request $request, string $tipe, int $pesanan): RedirectResponse
    {
        $pesanan = $this->temukan($tipe, $pesanan);
        $this->otorisasi($request, $pesanan);

        if ($this->pembayaran->dibatalkan($pesanan)) {
            return $this->keSukses($tipe, $pesanan)
                ->with('error', 'Pesanan ini sudah dibatalkan, jadi pembayaran tidak dapat dikonfirmasi.');
        }

        // Refresh/klik ganda: jangan potong stok dua kali dan jangan ubah tanggal bayar.
        if ($pesanan->sudahLunas()) {
            return $this->keSukses($tipe, $pesanan)
                ->with('info', 'Pesanan ini sudah lunas.');
        }

        $hasil = $this->pembayaran->sinkronkan($pesanan, $tipe);

        if ($hasil['status'] === 'failed') {
            return $this->keSukses($tipe, $pesanan)
                ->with('error', 'Pembayaran gagal atau kedaluwarsa. Buka halaman pembayaran dan tekan "Coba Bayar Ulang".');
        }

        if ($hasil['status'] === 'dibatalkan') {
            return $this->keSukses($tipe, $pesanan)
                ->with('error', 'Pesanan ini sudah dibatalkan, jadi pembayaran tidak dapat dikonfirmasi.');
        }

        if ($hasil['status'] !== 'paid') {
            // Jangan pernah menandai lunas tanpa konfirmasi Midtrans. Status pending
            // atau API yang sedang tidak dapat dihubungi akan diselesaikan oleh
            // webhook, polling halaman pembayaran, atau rekonsiliasi latar belakang.
            return redirect()
                ->route('payment.show', [
                    'tipe'     => $tipe,
                    'pesanan'  => $pesanan->id,
                    'menunggu' => 1,
                ])
                ->with('info', 'Pembayaran belum dikonfirmasi Midtrans. Status pesanan akan diperbarui otomatis setelah pembayaran diterima.');
        }

        if (filled($hasil['peringatan'] ?? null)) {
            // Pembayaran sudah diterima Midtrans; hanya stok yang tidak bisa dipotong penuh.
            return $this->keSukses($tipe, $pesanan)->with('peringatan', $hasil['peringatan']);
        }

        return $this->keSukses($tipe, $pesanan)
            ->with('status', 'Pembayaran berhasil dikonfirmasi Midtrans. Pesanan Anda lunas!');
    }

    // -------------------------------------------------------------- status

    /**
     * Polling dari payment.blade.php. Dipakai untuk pembayaran yang selesai
     * belakangan (VA/e-wallet) tanpa harus menutup halaman.
     */
    public function status(Request $request, string $tipe, int $pesanan): JsonResponse
    {
        $pesanan = $this->temukan($tipe, $pesanan);
        $this->otorisasi($request, $pesanan);

        if ($pesanan->sudahLunas()) {
            return response()->json(['status' => 'paid', 'peringatan' => null]);
        }

        return response()->json($this->pembayaran->sinkronkan($pesanan, $tipe));
    }

    // --------------------------------------------------------------- retry

    /** "Coba Bayar Ulang": token baru untuk order yang sama (anti order_id taken). */
    public function retry(Request $request, string $tipe, int $pesanan): RedirectResponse
    {
        $pesanan = $this->temukan($tipe, $pesanan);
        $this->otorisasi($request, $pesanan);

        $data = $request->validate([
            'payment_provider' => ['nullable', 'string', 'in:' . implode(',', MidtransCoreService::PROVIDERS)],
        ], [
            'payment_provider.in' => 'Metode pembayaran yang dipilih tidak valid.',
        ]);
        $providerDipilih = $data['payment_provider'] ?? null;

        return DB::transaction(function () use ($pesanan, $tipe, $providerDipilih): RedirectResponse {
            $segar = $pesanan->newQuery()->lockForUpdate()->findOrFail($pesanan->getKey());
            if ($this->pembayaran->dibatalkan($segar)) {
                return $this->keShow($tipe, $segar)->with('error', 'Pesanan ini sudah dibatalkan.');
            }
            if (! $segar->masihBelumDibayar() || $segar->pembayaranKedaluwarsa()) {
                return $this->keSukses($tipe, $segar)->with('error', 'Pembayaran pesanan ini sudah ditutup.');
            }

            $gantiMetode = $providerDipilih !== null;

            if (filled($segar->getAttribute('midtrans_order_id')) || filled($segar->snap_token)) {
                $hasil = $this->pembayaran->sinkronkan($segar, $tipe);
                if ($hasil['status'] === 'paid' || $hasil['status'] === 'refunded') {
                    return $this->keSukses($tipe, $segar)->with('info', 'Status pembayaran sudah diperbarui.');
                }

                if (! $gantiMetode) {
                    if (($hasil['belum_ada'] ?? false) && filled($segar->snap_token)) {
                        return $this->keShow($tipe, $segar)->with('info', 'Gunakan tombol Bayar Sekarang untuk membuka sesi pembayaran yang tersedia.');
                    }

                    if ($hasil['status'] !== 'failed' && ! ($hasil['belum_ada'] ?? false)) {
                        return $this->keShow($tipe, $segar)->with('error', 'Pembayaran sebelumnya masih aktif atau belum bisa dipastikan. Tunggu konfirmasi Midtrans.');
                    }
                }

                $segar->refresh();
            }

            $providerAkhir = $providerDipilih ?? $segar->getAttribute('payment_provider');

            try {
                if ($segar instanceof PesananProduk) {
                    app(ReservasiStokService::class)->pastikanUntukBayarUlang($segar);
                }
                $orderId = $this->invoiceUntukMidtrans($segar).'-'.Str::lower(Str::random(12));

                if (filled($providerAkhir)) {
                    $hasilCharge = $this->chargeCore($tipe, $segar, $orderId, (string) $providerAkhir);
                    $this->pembayaran->simpanChargeCore($segar, $orderId, $hasilCharge);

                    return $this->keShow($tipe, $segar)
                        ->with('status', 'Instruksi pembayaran ' . MidtransCoreService::labelProvider((string) $providerAkhir) . ' berhasil dibuat.');
                }

                $token = $this->mintaToken($tipe, $segar, $orderId);
            } catch (StokTidakCukup $e) {
                return $this->keShow($tipe, $segar)->with('error', $e->getMessage());
            } catch (\RuntimeException $e) {
                Log::warning('Bayar ulang Midtrans gagal.', ['pesanan_id' => $segar->id]);

                return $this->keShow($tipe, $segar)->with('error', $this->pesanError($e));
            }

            $this->pembayaran->simpanToken($segar, $orderId, $token);

            return $this->keShow($tipe, $segar)
                ->with('status', 'Token pembayaran baru berhasil dibuat. Lanjutkan pembayaran.');
        });
    }

    // ------------------------------------------------------------ internals

    /** Invoice dasar untuk order_id Midtrans; invoice lama diisi otomatis bila kosong. */
    private function invoiceUntukMidtrans($pesanan): string
    {
        if (! $pesanan->invoice_number) {
            $pesanan->invoice_number = $pesanan->buatInvoiceNumber();
            $pesanan->save();
        }

        return $pesanan->invoice_number;
    }

    private function chargeCore(string $tipe, $pesanan, string $orderId, string $provider): array
    {
        /** @var Akun $akun */
        $akun = Auth::user();
        $core = app(MidtransCoreService::class);

        if ($tipe === 'jasa') {
            $baris = $pesanan->detail()->with('jasa')->get()->map(fn ($d) => [
                'id'    => 'jasa-' . $d->jasa_id,
                'nama'  => $d->jasa?->nama ?? 'Jasa',
                'harga' => (int) $d->harga,
                'qty'   => (int) $d->qty,
            ]);
            $itemDetails = MidtransService::itemDetails($baris);
        } else {
            $baris = $pesanan->detail()->with('produk')->get()->map(fn ($d) => [
                'id'    => 'produk-' . $d->produk_id,
                'nama'  => $d->produk?->nama ?? 'Produk',
                'harga' => (int) $d->harga,
                'qty'   => (int) $d->qty,
            ]);
            $itemDetails = MidtransService::itemDetails($baris, (int) $pesanan->ongkir);
        }

        return $core->charge(
            $orderId,
            (int) $pesanan->total_bayar,
            $provider,
            $itemDetails,
            ['nama' => $akun->nama, 'email' => $akun->email, 'no_hp' => $akun->no_hp],
            $pesanan->pembayaran_kedaluwarsa_pada
        );
    }

    private function mintaToken(string $tipe, $pesanan, string $orderId): string
    {
        /** @var Akun $akun */
        $akun    = Auth::user();
        $layanan = app(MidtransService::class);

        if ($tipe === 'jasa') {
            $baris = $pesanan->detail()
                ->with('jasa')
                ->get()
                ->map(fn ($d) => [
                    'id'    => 'jasa-' . $d->jasa_id,
                    'nama'  => $d->jasa?->nama ?? 'Jasa',
                    'harga' => (int) $d->harga,
                    'qty'   => (int) $d->qty,
                ]);

            return $layanan->snapToken(
                $orderId,
                (int) $pesanan->total_bayar,
                MidtransService::itemDetails($baris),
                ['nama' => $akun->nama, 'email' => $akun->email, 'no_hp' => $akun->no_hp],
                $pesanan->pembayaran_kedaluwarsa_pada
            );
        }

        $baris = $pesanan->detail()
            ->with('produk')
            ->get()
            ->map(fn ($d) => [
                'id'    => 'produk-' . $d->produk_id,
                'nama'  => $d->produk?->nama ?? 'Produk',
                'harga' => (int) $d->harga,
                'qty'   => (int) $d->qty,
            ]);

        return $layanan->snapToken(
            $orderId,
            (int) $pesanan->total_bayar,
            MidtransService::itemDetails($baris, (int) $pesanan->ongkir),
            ['nama' => $akun->nama, 'email' => $akun->email, 'no_hp' => $akun->no_hp],
                $pesanan->pembayaran_kedaluwarsa_pada
        );
    }

    private function temukan(string $tipe, int $id)
    {
        $model = self::MODEL_TIPE[$tipe] ?? abort(404);

        try {
            return $model::query()->findOrFail($id);
        } catch (QueryException) {
            abort(404);   // tabel belum ada (mis. katalog kosong)
        }
    }

    /** Pesan error yang aman ditampilkan: detail SDK hanya untuk RuntimeException milik kita. */
    private function pesanError(\Throwable $e): string
    {
        return $e instanceof \RuntimeException
            ? $e->getMessage()
            : 'Gagal membuat token pembayaran Midtrans. Silakan coba lagi.';
    }

    /** Proteksi: halaman pembayaran hanya untuk pemilik pesanan (akun customer sendiri). */
    private function otorisasi(Request $request, $pesanan): void
    {
        $customer = $request->user()?->customer;

        abort_if(! $customer || $pesanan->customer?->akun_id !== $customer->akun_id, 403,
            'Halaman pembayaran hanya untuk pemilik pesanan.');
    }

    private function keShow(string $tipe, $pesanan): RedirectResponse
    {
        return redirect()->route('payment.show', ['tipe' => $tipe, 'pesanan' => $pesanan->id]);
    }

    private function keSukses(string $tipe, $pesanan): RedirectResponse
    {
        return redirect()->route($tipe === 'jasa' ? 'pesanan-jasa.show' : 'pesanan.show', $pesanan->id);
    }
}
