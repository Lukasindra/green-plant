<?php

namespace App\Models;

use App\Support\SkemaCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Retur extends Model
{
    public const STATUS = [
        'diminta' => 'Menunggu tinjauan', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak',
        'diproses' => 'Refund sedang diproses', 'selesai' => 'Selesai',
    ];

    protected $table = 'retur';

    protected $fillable = ['tipe_pesanan', 'pesanan_id', 'akun_id', 'alasan', 'foto', 'status', 'nominal', 'catatan_admin'];

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo($this->tipe_pesanan === 'produk' ? PesananProduk::class : PesananJasa::class, 'pesanan_id');
    }

    public static function terakhir(PesananProduk|PesananJasa $pesanan): ?self
    {
        if (! SkemaCache::adaTabel('retur')) {
            return null;
        }

        return self::where('tipe_pesanan', $pesanan instanceof PesananProduk ? 'produk' : 'jasa')
            ->where('pesanan_id', $pesanan->id)->latest('id')->first();
    }

    public static function dapatDiajukan(PesananProduk|PesananJasa $pesanan, ?self $terakhir): bool
    {
        return $pesanan->status_pesanan === 'selesai' && $pesanan->sudahLunas()
            && ($terakhir === null || $terakhir->status === 'ditolak');
    }

    /** @return list<string> */
    public function aksiBerikutnya(): array
    {
        return match ($this->status) {
            'diminta' => ['disetujui', 'ditolak'],
            'disetujui' => ['diproses'],
            'diproses' => ['selesai'],
            default => [],
        };
    }
}
