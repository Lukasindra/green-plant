<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_midtrans', function (Blueprint $tabel): void {
            $tabel->id();
            $tabel->string('order_id')->unique();
            $tabel->string('tipe', 10);
            $tabel->unsignedBigInteger('pesanan_id');
            $tabel->string('status', 30);
            $tabel->boolean('perlu_tinjau')->default(false)->index();
            $tabel->timestamps();
            $tabel->index(['tipe', 'pesanan_id']);
        });

        foreach (['pesanan_produk', 'pesanan_jasa'] as $tabel) {
            Schema::table($tabel, function (Blueprint $kolom): void {
                $kolom->timestamp('pembayaran_kedaluwarsa_pada')->nullable()->index();
            });
            $this->batasiStatus($tabel, "'unpaid', 'paid', 'failed', 'refunded'");
        }
    }

    public function down(): void
    {
        if (DB::table('transaksi_midtrans')->exists()) {
            throw new RuntimeException('Riwayat transaksi sudah berisi data. Pulihkan cadangan database untuk melakukan rollback.');
        }

        foreach (['pesanan_produk', 'pesanan_jasa'] as $tabel) {
            $this->batasiStatus($tabel, "'unpaid', 'paid', 'failed'");
            Schema::table($tabel, function (Blueprint $kolom): void {
                $kolom->dropIndex(['pembayaran_kedaluwarsa_pada']);
                $kolom->dropColumn('pembayaran_kedaluwarsa_pada');
            });
        }

        Schema::dropIfExists('transaksi_midtrans');
    }

    private function batasiStatus(string $tabel, string $daftarStatus): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE {$tabel} DROP CONSTRAINT IF EXISTS {$tabel}_status_pembayaran_check");
            DB::statement("ALTER TABLE {$tabel} ADD CONSTRAINT {$tabel}_status_pembayaran_check CHECK (status_pembayaran IN ({$daftarStatus}))");
        }
    }
};
