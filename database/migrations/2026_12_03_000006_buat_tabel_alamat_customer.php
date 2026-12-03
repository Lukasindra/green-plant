<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alamat_customer', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customer')->cascadeOnDelete();
            $table->string('label', 50);
            $table->string('nama_penerima', 100);
            $table->string('no_hp', 30)->nullable();
            $table->string('alamat', 250);
            $table->string('kota', 100)->nullable();
            $table->string('kode_pos', 10)->nullable();
            $table->boolean('utama')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alamat_customer');
    }
};
