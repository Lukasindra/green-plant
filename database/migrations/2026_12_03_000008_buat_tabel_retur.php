<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retur', function (Blueprint $table): void {
            $table->id();
            $table->string('tipe_pesanan', 10);
            $table->unsignedBigInteger('pesanan_id');
            $table->unsignedBigInteger('akun_id');
            $table->text('alasan');
            $table->string('foto')->nullable();
            $table->string('status', 15)->default('diminta')->index();
            $table->unsignedBigInteger('nominal')->nullable();
            $table->text('catatan_admin')->nullable();
            $table->timestamps();
            $table->index(['tipe_pesanan', 'pesanan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retur');
    }
};
