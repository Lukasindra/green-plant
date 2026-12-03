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
        'jasa' => PesananJasa::class,
    ];

    public function __construct(private PembayaranService $pembayaran) {}

    // ---------------------------------------------------------------- show

    public function show(Request $request, string $tipe, int $pesanan): View|RedirectResponse
    {
        $pesanan = $this->temukan($tipe, $pesanan);
        $this->otorisasi($request, $pesanan);

        if ($pesanan->sudahLunas() || $pesanan->status_pembayaran === $pesanan::STATUS_REFUNDED || $pesanan->pembayaranKedaluwarsa()) {
            return $this->keSukses($tipe, $pesanan);
        }

        return view('payment', [
            'tipe' => $tipe,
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
                    'tipe' => $tipe,
                    'pesanan' => $pesanan->id,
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

    public function retry(Request $request, string $tipe, int $pesanan): RedirectResponse
    {
        $pesanan = $this->temukan($tipe, $pesanan);
        $this->otorisasi($request, $pesanan);

        $data = $request->validate([
            'payment_provider' => ['nullable', 'string', 'in:'.implode(',', [...MidtransCoreService::PROVIDERS, 'snap'])],
        ], [
            'payment_provider.in' => 'Metode pembayaran yang dipilih tidak valid.',
        ]);

        return $this->pembayaran->denganKunciPercobaan(
            $pesanan,
            fn (): RedirectResponse => $this->ulangPembayaran($pesanan->refresh(), $tipe, $data['payment_provider'] ?? null, $request->user())
        ) ?: $this->keShow($tipe, $pesanan)->with('info', 'Pembayaran sedang diproses. Periksa statusnya sebentar lagi.');
    }

    private function ulangPembayaran(PesananProduk|PesananJasa $pesanan, string $tipe, ?string $pilihan, Akun $akun): RedirectResponse
    {
        if ($this->pembayaran->dibatalkan($pesanan)) {
            return $this->keShow($tipe, $pesanan)->with('error', 'Pesanan ini sudah dibatalkan.');
        }
        if (! $pesanan->masihBelumDibayar() || $pesanan->pembayaranKedaluwarsa()) {
            return $this->keSukses($tipe, $pesanan)->with('error', 'Pembayaran pesanan ini sudah ditutup.');
        }

        $providerLama = $pesanan->getAttribute('payment_provider');
        $provider = $pilihan === 'snap' ? null : ($pilihan ?? $providerLama);
        $gantiMetode = $provider !== $providerLama;
        $aktif = $pesanan->getAttribute('midtrans_order_id') ?: ($pesanan->snap_token ? $pesanan->invoice_number : null);
        $gunakanIdLama = false;

        if (filled($aktif)) {
            $hasil = $this->pembayaran->sinkronkan($pesanan, $tipe);
            $belumAda = $hasil['belum_ada'] ?? false;
            $adaInstruksi = filled($pesanan->getAttribute('va_number')) || filled($pesanan->getAttribute('qr_url'));

            if ($belumAda && $providerLama !== null && ! $adaInstruksi && ! $gantiMetode) {
                $gunakanIdLama = true;
            } elseif ($belumAda && $providerLama === null && $pesanan->snap_token) {
                if (! $gantiMetode) {
                    return $this->keShow($tipe, $pesanan)->with('info', 'Gunakan tombol Bayar Sekarang untuk membuka sesi pembayaran yang tersedia.');
                }
                if ($this->pembayaran->tutupSesiSnap($pesanan->snap_token)) {
                    $hasil = $this->pembayaran->sinkronkan($pesanan, $tipe);
                    if ($hasil['belum_ada'] ?? false) {
                        $hasil = $this->pembayaran->terimaStatus($pesanan, $tipe, $aktif, ['transaction_status' => 'cancel']);
                    }
                } else {
                    Log::warning('Pembatalan sesi Snap belum dapat dikonfirmasi saat bayar ulang.', [
                        'pesanan_id' => $pesanan->id,
                    ]);
                }
            } elseif ($hasil['status'] === 'pending' && ! $belumAda) {
                if ($providerLama !== null && $adaInstruksi && ! $gantiMetode) {
                    return $this->keShow($tipe, $pesanan)->with('info', 'Instruksi pembayaran yang tersedia masih berlaku.');
                }
                if ($gantiMetode || ($providerLama !== null && ! $adaInstruksi)) {
                    $hasil = $this->pembayaran->tutupTransaksiAktif($pesanan, $tipe, $aktif);
                }
            }

            if (in_array($hasil['status'], ['paid', 'refunded'], true)) {
                return $this->keSukses($tipe, $pesanan)->with('info', 'Status pembayaran sudah diperbarui.');
            }
            if (! $gunakanIdLama && $hasil['status'] !== 'failed') {
                return $this->keShow($tipe, $pesanan)->with('error', 'Pembayaran sebelumnya masih aktif atau belum bisa dipastikan. Tunggu konfirmasi Midtrans.');
            }

            $pesanan->refresh();
        }

        try {
            if ($pesanan instanceof PesananProduk) {
                app(ReservasiStokService::class)->pastikanUntukBayarUlang($pesanan);
            }

            $orderId = $gunakanIdLama ? $aktif : $this->invoiceUntukMidtrans($pesanan).'-'.Str::lower(Str::random(12));
            $baris = $pesanan->detail()->with($tipe)->get()->map(fn ($detail): array => [
                'id' => $tipe.'-'.$detail->getAttribute($tipe.'_id'),
                'nama' => $detail->getRelation($tipe)?->nama ?? ucfirst($tipe),
                'harga' => (int) $detail->harga,
                'qty' => (int) $detail->qty,
            ]);
            $item = MidtransService::itemDetails(
                $baris,
                $pesanan instanceof PesananProduk ? (int) $pesanan->ongkir : 0,
                $pesanan instanceof PesananProduk ? (int) $pesanan->diskon_voucher : 0,
            );

            $this->pembayaran->buatInstruksi($pesanan, $orderId, $provider, $item, [
                'nama' => $akun->nama,
                'email' => $akun->email,
                'no_hp' => $akun->no_hp,
            ]);
        } catch (StokTidakCukup $e) {
            return $this->keShow($tipe, $pesanan)->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::warning('Bayar ulang Midtrans gagal.', ['pesanan_id' => $pesanan->id]);

            $dipulihkan = $this->pembayaran->rekonsiliasiSetelahGagal($pesanan);

            return $this->keShow($tipe, $pesanan)->with(
                $dipulihkan ? 'status' : 'error',
                $dipulihkan
                    ? 'Pembayaran sudah dibuat di Midtrans. Instruksi ditampilkan di bawah ini.'
                    : ($e instanceof \RuntimeException
                        ? $e->getMessage()
                        : 'Gagal membuat pembayaran Midtrans. Silakan coba lagi.')
            );
        }

        return $this->keShow($tipe, $pesanan)->with('status', $provider === null
            ? 'Token pembayaran baru berhasil dibuat. Lanjutkan pembayaran.'
            : 'Instruksi pembayaran '.MidtransCoreService::labelProvider($provider).' berhasil dibuat.');
    }

    private function invoiceUntukMidtrans(PesananProduk|PesananJasa $pesanan): string
    {
        if (! $pesanan->invoice_number) {
            $pesanan->invoice_number = $pesanan->buatInvoiceNumber();
            $pesanan->save();
        }

        return $pesanan->invoice_number;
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
