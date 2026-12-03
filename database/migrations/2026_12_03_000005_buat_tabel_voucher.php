<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voucher', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->string('tipe', 10);
            $table->unsignedBigInteger('nilai');
            $table->unsignedBigInteger('min_belanja')->default(0);
            $table->unsignedBigInteger('maks_diskon')->nullable();
            $table->timestamp('mulai')->nullable();
            $table->timestamp('berakhir')->nullable();
            $table->unsignedInteger('kuota')->nullable();
            $table->unsignedInteger('terpakai')->default(0);
            $table->boolean('sekali_per_akun')->default(false);
            $table->boolean('aktif')->default(true);
        });

        Schema::create('voucher_pemakaian', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('voucher_id')->constrained('voucher')->restrictOnDelete();
            $table->unsignedBigInteger('akun_id');
            $table->string('tipe_pesanan', 10);
            $table->unsignedBigInteger('pesanan_id');
            $table->unsignedBigInteger('nominal');
            $table->timestamp('created_at');
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->unique(['tipe_pesanan', 'pesanan_id']);
            $table->index(['voucher_id', 'akun_id', 'dibatalkan_pada']);
        });

        Schema::table('pesanan_produk', function (Blueprint $table): void {
            $table->unsignedBigInteger('diskon_voucher')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('pesanan_produk', function (Blueprint $table): void {
            $table->dropColumn('diskon_voucher');
        });
        Schema::dropIfExists('voucher_pemakaian');
        Schema::dropIfExists('voucher');
    }
};
