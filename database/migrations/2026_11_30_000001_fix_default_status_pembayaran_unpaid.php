<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyamakan nilai bawaan kolom status_pembayaran dengan CHECK constraint Midtrans ('unpaid').
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['pesanan_produk', 'pesanan_jasa'] as $tabel) {
            if (! Schema::hasTable($tabel) || ! Schema::hasColumn($tabel, 'status_pembayaran')) {
                continue;
            }

            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::statement("ALTER TABLE \"{$tabel}\" ALTER COLUMN status_pembayaran SET DEFAULT 'unpaid'");
            } else {
                Schema::table($tabel, function (Blueprint $t) {
                    $t->string('status_pembayaran')->default('unpaid')->change();
                });
            }
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan ke 'menunggu_bayar' karena melanggar CHECK constraint.
    }
};
