<?php

namespace App\Support;

use App\Models\PesananJasa;
use App\Models\PesananProduk;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class DaftarPesanan
{
    public const MODEL = ['produk' => PesananProduk::class, 'jasa' => PesananJasa::class];

    public static function konteksAdmin(Request $request, ?string $asal = null): array
    {
        $asal ??= $request->query('asal');
        $filter = match ($asal) {
            'pesanan' => ['tipe', 'status', 'tinjau', 'q', 'page'],
            'pembayaran' => ['tipe', 'jenis', 'q', 'page'],
            'pengiriman' => ['status', 'q', 'page'],
            default => [],
        };

        return $filter === [] ? [] : [
            'asal' => $asal,
            ...array_filter(array_intersect_key($request->query(), array_flip($filter)), fn ($nilai): bool => is_scalar($nilai) && filled($nilai)),
        ];
    }

    public static function paginasi(Builder $gabungan): LengthAwarePaginator
    {
        $modelTipe = self::MODEL;
        $halaman = DB::query()->fromSub($gabungan, 'daftar_pesanan')
            ->orderByRaw('CASE WHEN tanggal_pesan IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('tanggal_pesan')
            ->orderByDesc('id')
            ->orderBy('jenis')
            ->paginate(15)
            ->withQueryString();

        $pesanan = $halaman->getCollection()->groupBy('jenis')->map(
            fn ($baris, $jenis) => $modelTipe[$jenis]::with(['customer.akun', 'detail'])
                ->whereKey($baris->pluck('id')->all())->get()->keyBy('id')
        );

        return $halaman->setCollection($halaman->getCollection()
            ->map(fn ($baris) => $pesanan[$baris->jenis]->get($baris->id))
            ->filter()->values());
    }
}
