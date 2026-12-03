<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumns('mutasi_stok', ['referensi_tipe', 'catatan'])) {
            DB::table('mutasi_stok')->whereNull('referensi_tipe')
                ->whereIn('catatan', ['Saldo awal kartu stok.', 'Stok awal produk baru.'])
                ->update(['referensi_tipe' => 'saldo_awal']);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('mutasi_stok', 'referensi_tipe')) {
            DB::table('mutasi_stok')->where('referensi_tipe', 'saldo_awal')->update(['referensi_tipe' => null]);
        }
    }
};
