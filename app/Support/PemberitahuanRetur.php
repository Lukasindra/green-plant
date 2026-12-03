<?php

namespace App\Support;

use App\Mail\StatusReturMail;
use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Models\Retur;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PemberitahuanRetur
{
    public static function kirim(Retur $retur, PesananProduk|PesananJasa $pesanan): void
    {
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
}
