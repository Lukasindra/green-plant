<?php

namespace App\Support;

use App\Jobs\KirimWhatsAppPesanan;
use App\Mail\PesananMail;
use App\Models\PesananJasa;
use App\Models\PesananProduk;
use Illuminate\Support\Facades\Mail;

/**
 * Pengirim email transaksional pesanan.
 *
 * Kegagalan email (SMTP belum dikonfigurasi, alamat kosong) tidak boleh
 * menggagalkan checkout atau perubahan status pembayaran.
 */
class PemberitahuanPesanan
{
    public static function kirim($pesanan, string $jenis, string $tipe = 'produk'): void
    {
        self::kirimWhatsApp($pesanan, $jenis, $tipe);

        try {
            $email = $pesanan->customer?->akun?->email;

            if (blank($email)) {
                return;
            }

            Mail::to($email)->queue((new PesananMail($pesanan, $jenis, $tipe))->afterCommit());
        } catch (\Throwable $e) {
            if (! app()->runningUnitTests()) {
                report($e);
            }
        }
    }

    public static function kirimWhatsApp(PesananProduk|PesananJasa $pesanan, string $jenis, string $tipe = 'produk'): void
    {
        try {
            if ($pesanan->customer?->whatsapp_opt_in) {
                KirimWhatsAppPesanan::dispatch($tipe, $pesanan->id, $jenis)->afterCommit();
            }
        } catch (\Throwable $e) {
            if (! app()->runningUnitTests()) {
                report($e);
            }
        }
    }
}
