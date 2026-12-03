<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_stok', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('produk_id');
            $table->string('nama_produk', 100);
            $table->string('tipe', 15);
            $table->bigInteger('qty');
            $table->unsignedBigInteger('stok_sebelum');
            $table->unsignedBigInteger('stok_sesudah');
            $table->string('referensi_tipe', 30)->nullable();
            $table->unsignedBigInteger('referensi_id')->nullable();
            $table->string('catatan', 255)->nullable();
            $table->unsignedBigInteger('akun_id')->nullable();
            $table->timestamp('created_at')->index();
            $table->index(['produk_id', 'created_at']);
        });

        if (Schema::hasColumns('produk', ['id', 'nama', 'stok'])) {
            DB::table('produk')->where('stok', '>', 0)->select('id', 'nama', 'stok')->chunkById(500, function ($produk): void {
                $waktu = now();
                DB::table('mutasi_stok')->insert($produk->map(fn ($item): array => [
                    'produk_id' => $item->id, 'nama_produk' => $item->nama, 'tipe' => 'masuk',
                    'qty' => $item->stok, 'stok_sebelum' => 0, 'stok_sesudah' => $item->stok,
                    'catatan' => 'Saldo awal kartu stok.', 'created_at' => $waktu,
                ])->all());
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_stok');
    }
};
