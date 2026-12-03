<?php

namespace App\Models;

use App\Support\SkemaCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Retur extends Model
{
    public const STATUS = [
        'diminta' => 'Menunggu tinjauan', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak',
        'diproses' => 'Refund sedang diproses', 'selesai' => 'Selesai',
    ];

    protected $table = 'retur';

    protected $fillable = ['tipe_pesanan', 'pesanan_id', 'akun_id', 'alasan', 'foto', 'status', 'nominal', 'catatan_admin'];

    public function resolveRouteBinding($value, $field = null): ?self
    {
        abort_unless(SkemaCache::adaTabel('retur'), 503);

        return parent::resolveRouteBinding($value, $field);
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo($this->tipe_pesanan === 'produk' ? PesananProduk::class : PesananJasa::class, 'pesanan_id');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(ReturDetail::class);
    }

    public static function riwayat(PesananProduk|PesananJasa $pesanan): Collection
    {
        if (! SkemaCache::adaTabel('retur')) {
            return collect();
        }

        $query = self::untukPesanan($pesanan)->latest('id');
        if (SkemaCache::adaTabel('retur_detail')) {
            $query->with('detail');
        }

        return $query->get();
    }

    public static function terakhir(PesananProduk|PesananJasa $pesanan): ?self
    {
        if (! SkemaCache::adaTabel('retur')) {
            return null;
        }

        return self::untukPesanan($pesanan)->latest('id')->first();
    }

    public static function dapatDiajukan(PesananProduk|PesananJasa $pesanan, ?self $terakhir): bool
    {
        return $pesanan->status_pesanan === 'selesai' && $pesanan->sudahLunas()
            && ($terakhir === null || in_array($terakhir->status, ['ditolak', 'selesai'], true));
    }

    /** @return Collection<int, array{nama: string, qty: int, harga: int}> */
    public static function itemTersedia(PesananProduk|PesananJasa $pesanan, ?int $kecuali = null): Collection
    {
        if (! SkemaCache::adaTabel('retur') || ! SkemaCache::adaTabel('retur_detail')) {
            return collect();
        }

        $tipe = $pesanan instanceof PesananProduk ? 'produk' : 'jasa';
        $kolom = $tipe.'_id';
        $dipakai = ReturDetail::query()
            ->whereIn('retur_id', self::untukPesanan($pesanan)->where('status', '!=', 'ditolak')
                ->when($kecuali !== null, fn ($query) => $query->whereKeyNot($kecuali))->select('id'))
            ->groupBy($kolom)->selectRaw("$kolom, SUM(qty) AS jumlah")->pluck('jumlah', $kolom);

        return $pesanan->detail()->with($tipe)->orderBy('id')->get()->whereNotNull($kolom)->groupBy($kolom)
            ->map(function (Collection $baris, int $id) use ($dipakai, $tipe): array {
                $item = $baris->first();

                return [
                    'nama' => $item->{$tipe}?->nama ?? ucfirst($tipe).' #'.$id,
                    'qty' => max(0, (int) $baris->sum('qty') - (int) ($dipakai[$id] ?? 0)),
                    'harga' => (int) $item->harga,
                ];
            });
    }

    public static function sisaNominal(PesananProduk|PesananJasa $pesanan, ?int $kecuali = null): int
    {
        if (! SkemaCache::adaTabel('retur')) {
            return 0;
        }

        $terpakai = self::untukPesanan($pesanan)->whereIn('status', ['disetujui', 'diproses', 'selesai'])
            ->when($kecuali !== null, fn ($query) => $query->whereKeyNot($kecuali))->sum('nominal');

        return max(0, $pesanan->total_bayar - (int) $terpakai);
    }

    private static function untukPesanan(PesananProduk|PesananJasa $pesanan): Builder
    {
        return self::where('tipe_pesanan', $pesanan instanceof PesananProduk ? 'produk' : 'jasa')
            ->where('pesanan_id', $pesanan->id);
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
