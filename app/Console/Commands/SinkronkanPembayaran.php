<?php

namespace App\Console\Commands;

use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Services\PembayaranService;
use App\Support\SkemaCache;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Rekonsiliasi pembayaran Midtrans di latar belakang.
 *
 * Polling di halaman pembayaran hanya berjalan selama tab terbuka. Pesanan yang
 * dibayar lewat VA/e-wallet setelah tab ditutup (dan webhook tidak sampai ke
 * server, mis. saat pengembangan lokal) akan tetap "unpaid" tanpa command ini.
 */
class SinkronkanPembayaran extends Command
{
    protected $signature = 'pesanan:sinkronkan-pembayaran
                            {--hari=7 : Periksa pesanan yang dibuat sekian hari terakhir}';

    protected $description = 'Menyinkronkan status pembayaran Midtrans untuk pesanan yang masih belum dibayar';

    public function handle(PembayaranService $pembayaran): int
    {
        $hari = (int) $this->option('hari');

        if ($hari < 1) {
            $this->error('Nilai --hari minimal 1.');

            return self::INVALID;
        }

        $batas = now()->subDays($hari)->toDateString();

        foreach (['produk' => PesananProduk::class, 'jasa' => PesananJasa::class] as $nama => $model) {
            $tabel = (new $model)->getTable();

            if (! SkemaCache::adaTabel($tabel)
                || ! SkemaCache::adaKolom($tabel, 'status_pembayaran')
                || ! SkemaCache::adaKolom($tabel, 'midtrans_order_id')) {
                $this->warn("Pesanan {$nama}: kolom Midtrans belum tersedia, dilewati.");

                continue;
            }

            $ringkasan = ['diperiksa' => 0, 'paid' => 0, 'pending' => 0, 'failed' => 0, 'lainnya' => 0];

            $query = $model::query()
                ->where('status_pembayaran', 'unpaid')
                ->whereNotNull('midtrans_order_id')
                ->where('midtrans_order_id', '!=', '')
                ->whereDate('tanggal_pesan', '>=', $batas);

            if (SkemaCache::adaKolom($tabel, 'status_pesanan')) {
                $query->whereNotIn('status_pesanan', ['dibatalkan']);
            }

            $query->chunkById(100, function ($daftar) use ($pembayaran, $nama, &$ringkasan): void {
                foreach ($daftar as $pesanan) {
                    $ringkasan['diperiksa']++;

                    try {
                        $hasil = $pembayaran->sinkronkan($pesanan, $nama);
                    } catch (\Throwable $e) {
                        // Satu pesanan bermasalah tidak boleh menghentikan rekonsiliasi lainnya.
                        report($e);
                        $ringkasan['lainnya']++;

                        continue;
                    }

                    $kunci = in_array($hasil['status'], ['paid', 'pending', 'failed'], true)
                        ? $hasil['status']
                        : 'lainnya';

                    $ringkasan[$kunci]++;
                }
            });

            $this->info(
                "Pesanan {$nama} diperiksa: {$ringkasan['diperiksa']}, "
                . "lunas: {$ringkasan['paid']}, menunggu: {$ringkasan['pending']}, "
                . "gagal: {$ringkasan['failed']}, tidak diketahui: {$ringkasan['lainnya']}"
            );

            if ($ringkasan['lainnya'] > 0) {
                Log::warning('Rekonsiliasi menyisakan pembayaran yang belum terkonfirmasi.', ['tipe' => $nama, ...$ringkasan]);
            }
        }

        return self::SUCCESS;
    }
}
