<?php

use App\Support\FotoKatalog;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('katalog:optimalkan-foto', function (): int {
    if (! function_exists('imagewebp')) {
        $this->error('Ekstensi GD dengan dukungan WebP diperlukan.');

        return 1;
    }

    $jumlah = 0;
    foreach (['produk', 'jasa'] as $tipe) {
        $folder = public_path("images/{$tipe}");
        if (File::isDirectory($folder)) {
            foreach (File::files($folder) as $file) {
                if (preg_match('/\.(jpe?g|png|webp)$/i', $file->getFilename()) && ! preg_match('/\.\d+\.webp$/', $file->getFilename())) {
                    $jumlah += FotoKatalog::buatVarian("images/{$tipe}/".$file->getFilename());
                }
            }
        }
    }

    $this->info("{$jumlah} varian WebP dibuat.");

    return 0;
})->purpose('Membuat gambar responsif WebP untuk foto katalog yang sudah ada');

// Rekonsiliasi pembayaran Midtrans: menangkap VA/e-wallet yang selesai setelah
// halaman pembayaran ditutup atau saat webhook tidak sampai ke server.
Schedule::command('pesanan:sinkronkan-pembayaran')->everyTenMinutes()->withoutOverlapping();

Schedule::command('pesanan:batalkan-kedaluwarsa')->everyTenMinutes()->withoutOverlapping();
