<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pesan_kontak')) {
            return;
        }

        foreach (['dibaca_pada', 'dibalas_pada', 'balasan'] as $kolom) {
            if (! Schema::hasColumn('pesan_kontak', $kolom)) {
                Schema::table('pesan_kontak', function (Blueprint $table) use ($kolom): void {
                    if ($kolom === 'balasan') {
                        $table->text($kolom)->nullable();
                    } else {
                        $table->timestamp($kolom)->nullable();
                    }
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['balasan', 'dibalas_pada', 'dibaca_pada'] as $kolom) {
            if (Schema::hasColumn('pesan_kontak', $kolom)) {
                Schema::table('pesan_kontak', fn (Blueprint $table) => $table->dropColumn($kolom));
            }
        }
    }
};
