<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ulasan', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('akun_id')->index();
            $table->unsignedBigInteger('produk_id')->nullable();
            $table->unsignedBigInteger('jasa_id')->nullable();
            $table->unsignedBigInteger('pesanan_produk_id')->nullable();
            $table->unsignedBigInteger('pesanan_jasa_id')->nullable();
            $table->unsignedTinyInteger('rating');
            $table->text('komentar')->nullable();
            $table->string('status', 15)->default('pending')->index();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['pesanan_produk_id', 'produk_id']);
            $table->unique(['pesanan_jasa_id', 'jasa_id']);
            $table->index(['produk_id', 'status']);
            $table->index(['jasa_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ulasan');
    }
};
