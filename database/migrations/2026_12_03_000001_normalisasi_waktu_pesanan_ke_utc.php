<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('pesanan_jasa', 'jadwal_pengerjaan')) {
            DB::table('pesanan_jasa')->whereNotNull('jadwal_pengerjaan')
                ->select('id', 'jadwal_pengerjaan')->chunkById(500, function ($pesanan): void {
                    foreach ($pesanan as $item) {
                        $utc = Carbon::parse($item->jadwal_pengerjaan, 'Asia/Jakarta')->utc();
                        DB::table('pesanan_jasa')->where('id', $item->id)->update(['jadwal_pengerjaan' => $utc->toDateTimeString()]);
                    }
                });
        }

        foreach (['pesanan_produk', 'pesanan_jasa'] as $tabel) {
            if (! Schema::hasColumns($tabel, ['payment_provider', 'pembayaran_kedaluwarsa_pada', 'midtrans_response'])) {
                continue;
            }

            DB::table($tabel)->whereNotNull('payment_provider')->whereNotNull('pembayaran_kedaluwarsa_pada')
                ->select('id', 'pembayaran_kedaluwarsa_pada', 'midtrans_response')
                ->chunkById(500, function ($pesanan) use ($tabel): void {
                    foreach ($pesanan as $item) {
                        $respons = json_decode((string) $item->midtrans_response, true);
                        $asal = $respons['expiry_time'] ?? null;
                        if (! is_string($asal) || $asal === '') {
                            continue;
                        }

                        try {
                            $wib = Carbon::parse($asal, 'Asia/Jakarta')->setTimezone('Asia/Jakarta');
                        } catch (InvalidArgumentException) {
                            continue;
                        }
                        // Deadline cadangan yang sudah UTC tidak boleh ikut bergeser.
                        if (substr($item->pembayaran_kedaluwarsa_pada, 0, 19) === $wib->toDateTimeString()) {
                            DB::table($tabel)->where('id', $item->id)->update([
                                'pembayaran_kedaluwarsa_pada' => $wib->utc()->toDateTimeString(),
                            ]);
                        }
                    }
                });
        }
    }

    public function down(): void
    {
        throw new LogicException('Pulihkan backup sebelum normalisasi waktu untuk membalikkan migrasi ini.');
    }
};
