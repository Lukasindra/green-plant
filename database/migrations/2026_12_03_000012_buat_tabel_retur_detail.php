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

        if (! Schema::hasTable('retur_detail')) {
            Schema::create('retur_detail', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('retur_id')->constrained('retur')->cascadeOnDelete();
                $table->unsignedBigInteger('produk_id')->nullable()->index();
                $table->unsignedBigInteger('jasa_id')->nullable()->index();
                $table->unsignedInteger('qty');
                $table->unsignedBigInteger('nominal');
                $table->timestamp('created_at');
            });
        }

        foreach (['produk', 'jasa'] as $tipe) {
            $tabel = 'detail_pesanan_'.$tipe;
            $kolom = $tipe.'_id';
            $kolomPesanan = 'pesanan_'.$tipe.'_id';
            if (! Schema::hasColumns($tabel, [$kolom, $kolomPesanan, 'qty', 'harga'])) {
                continue;
            }
            DB::table('retur')->where('tipe_pesanan', $tipe)
                ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('retur_detail')->whereColumn('retur_detail.retur_id', 'retur.id'))
                ->chunkById(200, function ($retur) use ($tabel, $kolom, $kolomPesanan): void {
                    DB::transaction(function () use ($retur, $tabel, $kolom, $kolomPesanan): void {
                        $detail = DB::table($tabel)->whereIn($kolomPesanan, $retur->pluck('pesanan_id'))
                            ->whereNotNull($kolom)->get([$kolomPesanan, $kolom, 'qty', 'harga'])->groupBy($kolomPesanan);
                        foreach ($retur as $pengajuan) {
                            $rincian = $detail->get($pengajuan->pesanan_id, collect())->groupBy($kolom)
                                ->map(fn ($baris, $id): array => [
                                    'retur_id' => $pengajuan->id,
                                    $kolom => $id,
                                    'qty' => $baris->sum('qty'),
                                    'nominal' => $baris->sum(fn ($item) => $item->harga * $item->qty),
                                    'created_at' => $pengajuan->created_at ?? now(),
                                ])->values();
                            if ($rincian->isNotEmpty()) {
                                DB::table('retur_detail')->insert($rincian->all());
                            }
                        }
                    });
                });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('retur_detail');
    }
};
