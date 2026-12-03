<?php

namespace App\Support;

use App\Mail\PengajuanReturMail;
use App\Mail\StatusReturMail;
use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Models\Retur;
use App\Models\ReturDetail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PemberitahuanRetur
{
    public static function kirim(Retur $retur, PesananProduk|PesananJasa $pesanan): void
    {
        PemberitahuanPesanan::kirimWhatsApp($pesanan, 'retur_'.$retur->status, $retur->tipe_pesanan);

        try {
            $email = $pesanan->customer?->akun?->email;
            if (filled($email)) {
                Mail::to($email)->queue((new StatusReturMail(
                    $pesanan->invoice_number ?: $pesanan->kode,
                    CatatanPesanan::label('retur_'.$retur->status),
                    $retur->nominal === null ? null : (int) $retur->nominal,
                    $retur->catatan_admin,
                ))->afterCommit());
            }
        } catch (Throwable $e) {
            Log::warning('Notifikasi retur tidak dapat dimasukkan ke antrean.', [
                'retur_id' => $retur->id,
                'status' => $retur->status,
                'exception' => $e::class,
            ]);
        }
    }

    public static function kirimAdmin(Retur $retur, PesananProduk|PesananJasa $pesanan): void
    {
        try {
            $email = Toko::pengaturan(['email_kontak'])['email_kontak'];
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return;
            }

            $item = $retur->detail()->with('produk:id,nama', 'jasa:id,nama')->get()
                ->map(fn (ReturDetail $baris): array => ['nama' => $baris->nama(), 'qty' => $baris->qty])->all();
            Mail::to($email)->queue((new PengajuanReturMail(
                $pesanan->invoice_number ?: $pesanan->kode,
                $retur->alasan,
                $item,
                route('admin.pesanan.'.$retur->tipe_pesanan.'.show', $pesanan).'#judul-retur',
            ))->afterCommit());
        } catch (Throwable $e) {
            Log::warning('Notifikasi pengajuan retur untuk admin tidak dapat dimasukkan ke antrean.', [
                'retur_id' => $retur->id,
                'exception' => $e::class,
            ]);
        }
    }
}
