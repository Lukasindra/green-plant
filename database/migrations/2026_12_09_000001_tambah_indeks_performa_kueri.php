<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<string, array<string, list<string>>> */
    private const INDEKS = [
        'produk' => [
            'produk_kategori_id_index' => ['kategori_id'],
        ],
        'jasa' => [
            'jasa_kategori_id_index' => ['kategori_id'],
        ],
        'pesanan_produk' => [
            'pesanan_produk_customer_id_index' => ['customer_id'],
            'pesanan_produk_kurir_id_index' => ['kurir_id'],
            'pesanan_produk_status_index' => ['status_pembayaran', 'status_pesanan'],
            'pesanan_produk_midtrans_order_id_index' => ['midtrans_order_id'],
        ],
        'pesanan_jasa' => [
            'pesanan_jasa_customer_id_index' => ['customer_id'],
            'pesanan_jasa_status_index' => ['status_pembayaran', 'status_pesanan'],
            'pesanan_jasa_midtrans_order_id_index' => ['midtrans_order_id'],
        ],
        'detail_pesanan_produk' => [
            'detail_pesanan_produk_pesanan_id_index' => ['pesanan_produk_id'],
            'detail_pesanan_produk_produk_id_index' => ['produk_id'],
        ],
        'detail_pesanan_jasa' => [
            'detail_pesanan_jasa_pesanan_id_index' => ['pesanan_jasa_id'],
            'detail_pesanan_jasa_jasa_id_index' => ['jasa_id'],
        ],
    ];

    public function up(): void
    {
        foreach (self::INDEKS as $tabel => $daftarIndeks) {
            if (! Schema::hasTable($tabel)) {
                continue;
            }

            foreach ($daftarIndeks as $nama => $kolom) {
                if (! $this->semuaKolomAda($tabel, $kolom) || Schema::hasIndex($tabel, $nama)) {
                    continue;
                }

                Schema::table($tabel, function (Blueprint $table) use ($kolom, $nama): void {
                    $table->index($kolom, $nama);
                });
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEKS as $tabel => $daftarIndeks) {
            if (! Schema::hasTable($tabel)) {
                continue;
            }

            foreach (array_keys($daftarIndeks) as $nama) {
                if (! Schema::hasIndex($tabel, $nama)) {
                    continue;
                }

                Schema::table($tabel, function (Blueprint $table) use ($nama): void {
                    $table->dropIndex($nama);
                });
            }
        }
    }

    /** @param list<string> $kolom */
    private function semuaKolomAda(string $tabel, array $kolom): bool
    {
        foreach ($kolom as $item) {
            if (! Schema::hasColumn($tabel, $item)) {
                return false;
            }
        }

        return true;
    }
};
