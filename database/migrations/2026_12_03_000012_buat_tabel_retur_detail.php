<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('retur')) {
            return;
        }

        Schema::create('retur_detail', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('retur_id')->constrained('retur')->cascadeOnDelete();
            $table->unsignedBigInteger('produk_id')->nullable()->index();
            $table->unsignedBigInteger('jasa_id')->nullable()->index();
            $table->unsignedInteger('qty');
            $table->unsignedBigInteger('nominal');
            $table->timestamp('created_at');
        });

        foreach (['produk', 'jasa'] as $tipe) {
            $tabel = 'detail_pesanan_'.$tipe;
            if (! Schema::hasTable($tabel)) {
                continue;
            }
            $kolom = $tipe.'_id';
            $kolomPesanan = 'pesanan_'.$tipe.'_id';
            DB::table('retur')->where('tipe_pesanan', $tipe)->chunkById(200, function ($retur) use ($tabel, $kolom, $kolomPesanan): void {
                $detail = DB::table($tabel)->whereIn($kolomPesanan, $retur->pluck('pesanan_id'))
                    ->whereNotNull($kolom)->get()->groupBy($kolomPesanan);
                foreach ($retur as $pengajuan) {
                    foreach ($detail->get($pengajuan->pesanan_id, collect())->groupBy($kolom) as $id => $baris) {
                        DB::table('retur_detail')->insert([
                            'retur_id' => $pengajuan->id,
                            $kolom => $id,
                            'qty' => $baris->sum('qty'),
                            'nominal' => $baris->sum(fn ($item) => $item->harga * $item->qty),
                            'created_at' => $pengajuan->created_at ?? now(),
                        ]);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('retur_detail');
    }
};
