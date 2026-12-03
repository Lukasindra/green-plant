<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pesanan_jasa') && ! Schema::hasColumn('pesanan_jasa', 'diskon_voucher')) {
            Schema::table('pesanan_jasa', function (Blueprint $table): void {
                $table->unsignedBigInteger('diskon_voucher')->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pesanan_jasa', 'diskon_voucher')) {
            Schema::table('pesanan_jasa', fn (Blueprint $table) => $table->dropColumn('diskon_voucher'));
        }
    }
};
