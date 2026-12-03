<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['produk', 'jasa'] as $tabel) {
            if (Schema::hasTable($tabel) && ! Schema::hasColumn($tabel, 'updated_at')) {
                Schema::table($tabel, function (Blueprint $kolom): void {
                    $kolom->timestamp('updated_at')->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        // Database yang sudah memiliki updated_at sebelum migrasi tetap kompatibel.
    }
};
