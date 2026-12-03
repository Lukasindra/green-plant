<?php

namespace App\Models;

use App\Support\SkemaCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class MutasiStok extends Model
{
    protected $table = 'mutasi_stok';

    public const UPDATED_AT = null;

    protected $fillable = [
        'produk_id', 'nama_produk', 'tipe', 'qty', 'stok_sebelum', 'stok_sesudah',
        'referensi_tipe', 'referensi_id', 'catatan', 'akun_id',
    ];

    /** Panggil dalam transaksi perubahan produk agar update stok dan ledger ikut di-commit bersama. */
    public static function catat(Produk $produk, int $stokSebelum, string $tipe, ?string $referensiTipe = null, ?int $referensiId = null, ?string $catatan = null): void
    {
        if ($produk->stok === $stokSebelum || ! SkemaCache::adaTabel('mutasi_stok')) {
            return;
        }

        DB::transaction(function () use ($produk, $stokSebelum, $tipe, $referensiTipe, $referensiId, $catatan): void {
            Produk::lockForUpdate()->findOrFail($produk->id, ['id']);
            $item = ['produk_id' => $produk->id, 'nama_produk' => $produk->nama];
            if ($stokSebelum > 0 && ! self::where('produk_id', $produk->id)->exists()) {
                self::create([
                    ...$item,
                    'tipe' => 'masuk',
                    'qty' => $stokSebelum,
                    'stok_sebelum' => 0,
                    'stok_sesudah' => $stokSebelum,
                    'referensi_tipe' => 'saldo_awal',
                    'catatan' => 'Saldo awal kartu stok.',
                ]);
            }
            self::create([
                ...$item,
                'tipe' => $tipe,
                'qty' => $produk->stok - $stokSebelum,
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $produk->stok,
                'referensi_tipe' => $referensiTipe,
                'referensi_id' => $referensiId,
                'catatan' => $catatan,
                'akun_id' => auth()->id(),
            ]);
        });
    }
}
