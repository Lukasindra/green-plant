<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\DaftarPesanan;
use App\Support\PencarianPesanan;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pemantauan status pembayaran Midtrans (unpaid/paid/failed).
 * Tidak ada lagi aksi verifikasi: status ditetapkan oleh Midtrans Snap.
 */
class PembayaranController extends Controller
{
    public function index(Request $request): View
    {
        $tipe = in_array($request->query('tipe'), ['produk', 'jasa'], true)
            ? $request->query('tipe')
            : 'semua';

        $jenis = in_array($request->query('jenis'), ['unpaid', 'paid', 'failed', 'refunded'], true)
            ? $request->query('jenis')
            : 'unpaid';

        $kata = PencarianPesanan::kata($request);
        $gabungan = null;
        $ringkasan = array_fill_keys(['unpaid', 'paid', 'failed', 'refunded'], ['jumlah' => 0, 'nilai' => 0]);

        foreach (DaftarPesanan::MODEL as $kunci => $model) {
            if ($tipe !== 'semua' && $tipe !== $kunci) {
                continue;
            }

            $basis = PencarianPesanan::terapkan($model::query(), $kata);
            $ringkasanTipe = (clone $basis)->select('status_pembayaran')
                ->selectRaw('COUNT(*) AS jumlah, SUM(total_bayar) AS nilai')
                ->whereIn('status_pembayaran', array_keys($ringkasan))
                ->groupBy('status_pembayaran')->toBase()->get();

            foreach ($ringkasanTipe as $baris) {
                $ringkasan[$baris->status_pembayaran]['jumlah'] += (int) $baris->jumlah;
                $ringkasan[$baris->status_pembayaran]['nilai'] += (int) $baris->nilai;
            }

            $query = $basis->where('status_pembayaran', $jenis)->select('id', 'tanggal_pesan')
                ->selectRaw('CAST(? AS VARCHAR(10)) AS jenis', [$kunci])->toBase();
            $gabungan = $gabungan ? $gabungan->unionAll($query) : $query;
        }

        return view('admin.pembayaran.index', [
            'pesanan' => DaftarPesanan::paginasi($gabungan),
            'tipe' => $tipe,
            'jenis' => $jenis,
            'kata' => $kata,
            'ringkasan' => $ringkasan,
        ]);
    }
}
