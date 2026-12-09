<?php

namespace App\Support;

use App\Models\Akun;
use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Models\Produk;
use App\Models\TransaksiMidtrans;
use Closure;
use Illuminate\Database\QueryException;

/**
 * Notifikasi lonceng, dihitung langsung dari data pesanan (tanpa tabel tambahan).
 * Isinya berupa "pekerjaan yang menunggu", jadi otomatis hilang setelah ditangani.
 */
class Notifikasi
{
    public const BATAS_STOK_RENDAH = 5;

    /**
     * @return array{total: int, item: list<array{judul: string, keterangan: string, jumlah: int, url: string}>}
     */
    public static function untuk(?Akun $akun): array
    {
        $item = match (true) {
            $akun === null => [],
            $akun->isAdmin() => self::untukAdmin(),
            $akun->isKurir() => self::untukKurir($akun),
            default => [],
        };

        return [
            'total' => array_sum(array_column($item, 'jumlah')),
            'item' => $item,
        ];
    }

    private static function untukAdmin(): array
    {
        [$gagalProduk, $siapKirim, $perluTindakan] = self::ringkasPesananProduk();
        [$gagalJasa, $perluJadwal] = self::ringkasPesananJasa();
        $gagal = $gagalProduk + $gagalJasa;

        $stokRendah = self::hitung(fn () => Produk::query()->where('stok', '<=', self::BATAS_STOK_RENDAH)->count());
        $perluTinjau = SkemaCache::adaTabel('transaksi_midtrans')
            ? self::hitung(fn () => TransaksiMidtrans::query()->where('perlu_tinjau', true)->count())
            : 0;

        return self::susun([
            ['Pembayaran perlu ditinjau', 'Pembayaran masuk untuk transaksi lama atau pesanan yang sudah dibatalkan.', $perluTinjau, route('admin.pesanan.index', ['tinjau' => 1])],
            ['Pesanan perlu tindakan', 'Sudah dibayar tetapi stok tidak mencukupi (perlu refund/penyesuaian)', $perluTindakan, route('admin.pesanan.index', ['tipe' => 'produk', 'status' => 'perlu_tindakan'])],
            ['Pembayaran gagal', 'Pesanan gagal/kedaluwarsa dibayar, periksa statusnya', $gagal, route('admin.pembayaran.index', ['jenis' => 'failed'])],
            ['Pesanan siap dikirim', 'Pilih kurir lalu tandai dikirim', $siapKirim, route('admin.pengiriman.index')],
            ['Jasa perlu dijadwalkan', 'Sudah dibayar, belum ada jadwal pengerjaan', $perluJadwal, route('admin.pesanan.index', ['tipe' => 'jasa', 'status' => 'paid'])],
            ['Produk stok menipis', 'Stok '.self::BATAS_STOK_RENDAH.' atau kurang', $stokRendah, route('admin.produk.index')],
        ]);
    }

    /** @return array{0: int, 1: int, 2: int} [gagal, siapKirim, perluTindakan] */
    private static function ringkasPesananProduk(): array
    {
        if (! SkemaCache::adaTabel('pesanan_produk')) {
            return [0, 0, 0];
        }

        $punyaStatus = SkemaCache::adaKolom('pesanan_produk', 'status_pesanan');

        try {
            if (! $punyaStatus) {
                $gagal = (int) PesananProduk::query()->where('status_pembayaran', 'failed')->count();

                return [$gagal, 0, 0];
            }

            $baris = PesananProduk::query()->toBase()
                ->selectRaw("COALESCE(SUM(CASE WHEN status_pembayaran = 'failed' THEN 1 ELSE 0 END), 0) AS gagal")
                ->selectRaw("COALESCE(SUM(CASE WHEN status_pembayaran = 'paid' AND status_pesanan IN ('dibayar', 'diproses', 'menunggu_pembayaran') THEN 1 ELSE 0 END), 0) AS siap_kirim")
                ->selectRaw("COALESCE(SUM(CASE WHEN status_pesanan = 'perlu_tindakan' AND status_pembayaran != 'refunded' THEN 1 ELSE 0 END), 0) AS perlu_tindakan")
                ->first();

            return [
                (int) ($baris->gagal ?? 0),
                (int) ($baris->siap_kirim ?? 0),
                (int) ($baris->perlu_tindakan ?? 0),
            ];
        } catch (QueryException $e) {
            if (! app()->runningUnitTests()) {
                report($e);
            }

            return [0, 0, 0];
        }
    }

    /** @return array{0: int, 1: int} [gagal, perluJadwal] */
    private static function ringkasPesananJasa(): array
    {
        if (! SkemaCache::adaTabel('pesanan_jasa')) {
            return [0, 0];
        }

        $punyaStatus = SkemaCache::adaKolom('pesanan_jasa', 'status_pesanan');

        try {
            if (! $punyaStatus) {
                $gagal = (int) PesananJasa::query()->where('status_pembayaran', 'failed')->count();

                return [$gagal, 0];
            }

            $baris = PesananJasa::query()->toBase()
                ->selectRaw("COALESCE(SUM(CASE WHEN status_pembayaran = 'failed' THEN 1 ELSE 0 END), 0) AS gagal")
                ->selectRaw("COALESCE(SUM(CASE WHEN status_pembayaran = 'paid' AND status_pesanan IS NOT NULL AND status_pesanan NOT IN ('dijadwalkan', 'dikerjakan', 'selesai', 'dibatalkan') THEN 1 ELSE 0 END), 0) AS perlu_jadwal")
                ->first();

            return [
                (int) ($baris->gagal ?? 0),
                (int) ($baris->perlu_jadwal ?? 0),
            ];
        } catch (QueryException $e) {
            if (! app()->runningUnitTests()) {
                report($e);
            }

            return [0, 0];
        }
    }

    private static function untukKurir(Akun $akun): array
    {
        $kurir = $akun->karyawan;

        if (! $kurir) {
            return [];
        }

        $diantar = self::hitung(fn () => PesananProduk::query()
            ->where('kurir_id', $kurir->id)
            ->where('status_pesanan', 'dikirim')
            ->count());

        return self::susun([
            ['Pesanan perlu diantar', 'Ditugaskan admin kepada Anda', $diantar, route('kurir.index')],
        ]);
    }

    /** Hanya simpan baris yang jumlahnya lebih dari nol. */
    private static function susun(array $baris): array
    {
        $item = [];

        foreach ($baris as [$judul, $keterangan, $jumlah, $url]) {
            if ($jumlah > 0) {
                $item[] = compact('judul', 'keterangan', 'jumlah', 'url');
            }
        }

        return $item;
    }

    // Lonceng hanya pelengkap: kalau satu hitungan gagal (misalnya tabel belum ada), halaman tetap tampil.
    private static function hitung(Closure $hitungan): int
    {
        try {
            return (int) $hitungan();
        } catch (QueryException $e) {
            if (! app()->runningUnitTests()) {
                report($e);
            }

            return 0;
        }
    }
}
