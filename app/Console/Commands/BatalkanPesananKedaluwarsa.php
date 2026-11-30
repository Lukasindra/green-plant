<?php

namespace App\Console\Commands;

use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Services\PembayaranService;
use App\Services\ReservasiStokService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class BatalkanPesananKedaluwarsa extends Command
{
    protected $signature = 'pesanan:batalkan-kedaluwarsa
                            {--hari=2 : Batalkan pesanan yang dibuat sekian hari kalender lalu atau lebih}
                            {--dry-run : Hanya hitung, tanpa mengubah data}';

    protected $description = 'Membatalkan pesanan (produk dan jasa) yang belum dibayar dan sudah kedaluwarsa';

    // Kolom tanggal_pesan hanya berisi tanggal (tanpa jam), jadi batasnya dihitung per hari kalender.
    // Dengan --hari=2, pesanan baru dibatalkan setelah lewat lebih dari 24 jam (paling lama sekitar 48 jam).
    public function handle(PembayaranService $pembayaran): int
    {
        $hari = (int) $this->option('hari');

        if ($hari < 1) {
            $this->error('Nilai --hari minimal 1.');

            return self::INVALID;
        }

        $batas = now()->subDays($hari)->toDateString();
        $dryRun = (bool) $this->option('dry-run');

        if (! $dryRun) {
            // Reservasi yang sudah lewat masa berlaku tidak lagi menahan stok.
            app(ReservasiStokService::class)->bersihkanKedaluwarsa();
        }

        foreach (['produk' => PesananProduk::class, 'jasa' => PesananJasa::class] as $nama => $model) {
            $tabel = (new $model)->getTable();

            if (! Schema::hasColumn($tabel, 'status_pesanan')) {
                $this->warn("Pesanan {$nama}: kolom status_pesanan tidak ada, dilewati.");

                continue;
            }

            $punyaBatas = Schema::hasColumn($tabel, 'pembayaran_kedaluwarsa_pada');
            $query = $model::query()
                ->whereIn('status_pembayaran', ['unpaid', 'failed'])
                ->whereNotIn('status_pesanan', ['dibatalkan', 'selesai', 'dikirim', 'dijadwalkan', 'dikerjakan'])
                ->where(function ($query) use ($punyaBatas, $batas): void {
                    if ($punyaBatas) {
                        $query->where('pembayaran_kedaluwarsa_pada', '<=', now())
                            ->orWhere(fn ($lama) => $lama->whereNull('pembayaran_kedaluwarsa_pada')
                                ->where('status_pembayaran', 'unpaid')->where('tanggal_pesan', '<=', $batas));
                    } else {
                        $query->where('status_pembayaran', 'unpaid')->where('tanggal_pesan', '<=', $batas);
                    }
                });

            if ($dryRun) {
                $this->line("Pesanan {$nama} yang akan dibatalkan: ".$query->count());

                continue;
            }

            $dibatalkan = 0;
            $ditahan = 0;
            $query->chunkById(100, function ($daftar) use ($pembayaran, $nama, &$dibatalkan, &$ditahan): void {
                foreach ($daftar as $pesanan) {
                    if ($pembayaran->batalkanPesanan($pesanan, $nama, 'Dibatalkan otomatis karena pembayaran kedaluwarsa.', $pesanan->pembayaranKedaluwarsa())) {
                        $dibatalkan++;
                    } else {
                        $ditahan++;
                    }
                }
            });

            // Stok produk baru berkurang saat Midtrans sukses, jadi tidak ada stok yang perlu dikembalikan.
            $this->info("Pesanan {$nama} dibatalkan: {$dibatalkan}");

            if ($ditahan > 0) {
                $this->line("Pesanan {$nama} ditahan karena status Midtrans belum final: {$ditahan}");
            }
        }

        return self::SUCCESS;
    }

}
