<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['pesanan_produk', 'pesanan_jasa'] as $tabel) {
            if (! Schema::hasTable($tabel)) {
                continue;
            }

            Schema::table($tabel, function (Blueprint $kolom) use ($tabel): void {
                if (! Schema::hasColumn($tabel, 'payment_provider')) {
                    $kolom->string('payment_provider', 30)->nullable();
                }
                if (! Schema::hasColumn($tabel, 'va_number')) {
                    $kolom->string('va_number', 100)->nullable();
                }
                if (! Schema::hasColumn($tabel, 'qr_url')) {
                    $kolom->text('qr_url')->nullable();
                }
                if (! Schema::hasColumn($tabel, 'midtrans_response')) {
                    $kolom->json('midtrans_response')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['pesanan_produk', 'pesanan_jasa'] as $tabel) {
            if (! Schema::hasTable($tabel)) {
                continue;
            }

            Schema::table($tabel, function (Blueprint $kolom) use ($tabel): void {
                $hapus = array_values(array_filter(
                    ['payment_provider', 'va_number', 'qr_url', 'midtrans_response'],
                    fn (string $nama) => Schema::hasColumn($tabel, $nama)
                ));

                if ($hapus !== []) {
                    $kolom->dropColumn($hapus);
                }
            });
        }
    }
};
