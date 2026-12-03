<?php

namespace App\Models;

use App\Support\SkemaCache;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Ulasan extends Model
{
    use SoftDeletes;

    public const STATUS = ['pending' => 'Menunggu moderasi', 'published' => 'Terbit', 'hidden' => 'Disembunyikan'];

    protected $table = 'ulasan';

    protected $fillable = ['akun_id', 'produk_id', 'jasa_id', 'pesanan_produk_id', 'pesanan_jasa_id', 'rating', 'komentar', 'status'];

    public function resolveRouteBinding($value, $field = null): ?self
    {
        abort_unless(SkemaCache::adaTabel('ulasan'), 503);

        return parent::resolveRouteBinding($value, $field);
    }

    public static function untukItem(Produk|Jasa $item): Builder
    {
        return self::query()
            ->where($item instanceof Produk ? 'produk_id' : 'jasa_id', $item->id)
            ->where('status', 'published');
    }

    /** @return array{ulasanPublik: Collection|LengthAwarePaginator, ringkasanUlasan: ?array{ratingValue: float, reviewCount: int}} */
    public static function siapkanPublik(Produk|Jasa $item): array
    {
        if (! SkemaCache::adaTabel('ulasan')) {
            return ['ulasanPublik' => collect(), 'ringkasanUlasan' => null];
        }

        $ulasan = self::untukItem($item);
        $ringkasan = (clone $ulasan)->selectRaw('COUNT(*) AS jumlah, AVG(rating) AS rerata')->toBase()->first();
        $item->ringkasan_ulasan = $ringkasan->jumlah > 0 ? [
            'ratingValue' => round((float) $ringkasan->rerata, 1),
            'reviewCount' => (int) $ringkasan->jumlah,
        ] : null;

        return [
            'ulasanPublik' => $ulasan->latest('id')->paginate(5, ['*'], 'ulasan'),
            'ringkasanUlasan' => $item->ringkasan_ulasan,
        ];
    }

    public static function untukPesanan(PesananProduk|PesananJasa $pesanan): Collection
    {
        if (! SkemaCache::adaTabel('ulasan')) {
            return collect();
        }

        $tipe = $pesanan instanceof PesananProduk ? 'produk' : 'jasa';

        return self::withTrashed()->where('pesanan_'.$tipe.'_id', $pesanan->id)->get()->keyBy($tipe.'_id');
    }
}
