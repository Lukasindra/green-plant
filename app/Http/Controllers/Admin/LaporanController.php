<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PesananJasa;
use App\Models\PesananProduk;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request): View|StreamedResponse
    {
        $mode = $request->query('mode') === 'masuk' ? 'masuk' : 'pembayaran';
        $awal = $this->tanggalValid($request->input('awal')) ?? now('Asia/Jakarta')->startOfMonth()->toDateString();
        $akhir = $this->tanggalValid($request->input('akhir')) ?? now('Asia/Jakarta')->toDateString();

        if ($akhir < $awal) {
            [$awal, $akhir] = [$akhir, $awal];
        }

        $produk = $this->rekap(PesananProduk::class, $mode, $awal, $akhir);
        $jasa = $this->rekap(PesananJasa::class, $mode, $awal, $akhir);

        $baris = $produk->keys()->merge($jasa->keys())->unique()->sort()->values()
            ->map(function (string $tanggal) use ($produk, $jasa): object {
                $barisProduk = $produk->get($tanggal);
                $barisJasa = $jasa->get($tanggal);
                $nilaiProduk = (int) ($barisProduk->nilai ?? 0);
                $nilaiJasa = (int) ($barisJasa->nilai ?? 0);

                return (object) [
                    'tanggal' => $tanggal,
                    'jumlah_produk' => (int) ($barisProduk->jumlah ?? 0),
                    'nilai_produk' => $nilaiProduk,
                    'jumlah_jasa' => (int) ($barisJasa->jumlah ?? 0),
                    'nilai_jasa' => $nilaiJasa,
                    'total_nilai' => $nilaiProduk + $nilaiJasa,
                ];
            });

        if ($request->query('format') === 'csv') {
            return response()->streamDownload(function () use ($baris): void {
                $file = fopen('php://output', 'wb');
                fwrite($file, "\xEF\xBB\xBF");
                fputcsv($file, ['Tanggal', 'Pesanan Produk', 'Nilai Produk', 'Pesanan Jasa', 'Nilai Jasa', 'Total Nilai'], escape: '');
                foreach ($baris as $item) {
                    fputcsv($file, (array) $item, escape: '');
                }
                fclose($file);
            }, "laporan-{$mode}-{$awal}-{$akhir}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $total = (object) [
            'jumlah_produk' => $baris->sum('jumlah_produk'),
            'nilai_produk' => $baris->sum('nilai_produk'),
            'jumlah_jasa' => $baris->sum('jumlah_jasa'),
            'nilai_jasa' => $baris->sum('nilai_jasa'),
            'total_nilai' => $baris->sum('total_nilai'),
        ];

        return view('admin.laporan.index', [
            'baris' => $baris,
            'total' => $total,
            'awal' => $awal,
            'akhir' => $akhir,
            'mode' => $mode,
        ]);
    }

    private function rekap(string $model, string $mode, string $awal, string $akhir): Collection
    {
        $query = $model::query();
        $tabel = $query->getModel()->getTable();
        $tanggal = 'tanggal_pesan';

        if ($mode === 'pembayaran') {
            if (Schema::hasColumn($tabel, 'status_pembayaran')) {
                $query->where('status_pembayaran', 'paid');
            }
            if (Schema::hasColumn($tabel, 'tanggal_bayar')) {
                $tanggal = 'COALESCE(tanggal_bayar, tanggal_pesan)';
            }
        }

        return $query->whereRaw("{$tanggal} BETWEEN ? AND ?", [$awal, $akhir])
            ->selectRaw("{$tanggal} AS tanggal, COUNT(*) AS jumlah, SUM(total_bayar) AS nilai")
            ->groupByRaw($tanggal)->toBase()->get()->keyBy('tanggal');
    }

    private function tanggalValid(mixed $tanggal): ?string
    {
        if (! is_string($tanggal)) {
            return null;
        }

        try {
            $d = Carbon::createFromFormat('Y-m-d', $tanggal);
        } catch (\Throwable) {
            return null;
        }

        return $tanggal === $d?->format('Y-m-d') ? $tanggal : null;
    }
}
