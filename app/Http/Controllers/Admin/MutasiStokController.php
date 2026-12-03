<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MutasiStok;
use App\Models\Produk;
use App\Support\SkemaCache;
use App\Support\Waktu;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MutasiStokController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $this->filter($request);

        return view('admin.mutasi-stok', [
            'filter' => $filter,
            'produk' => Produk::query()->orderBy('nama')->get(['id', 'nama', 'stok']),
            'mutasi' => $this->query($filter)->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function csv(Request $request): StreamedResponse
    {
        $query = $this->query($this->filter($request));

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Waktu (WIB)', 'Produk', 'Tipe', 'Perubahan', 'Stok awal', 'Stok akhir', 'Jenis referensi', 'Nomor referensi', 'Catatan'], escape: '');
            foreach ($query->lazyById() as $baris) {
                fputcsv($output, [
                    Waktu::wib($baris->created_at)->format('Y-m-d H:i:s'),
                    $this->teksCsv($baris->nama_produk),
                    $baris->tipe, $baris->qty, $baris->stok_sebelum, $baris->stok_sesudah,
                    $baris->referensi_tipe, $baris->referensi_id, $this->teksCsv($baris->catatan ?? ''),
                ], escape: '');
            }
            fclose($output);
        }, 'kartu-stok-'.now(Waktu::WIB)->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function opname(Request $request): RedirectResponse
    {
        abort_unless(SkemaCache::adaTabel('mutasi_stok'), 503);
        $data = $request->validate([
            'produk_id' => ['required', 'integer', 'min:1', 'exists:produk,id'],
            'stok_fisik' => ['required', 'integer', 'between:0,2147483647'],
            'catatan_opname' => ['nullable', 'string', 'max:255'],
        ]);

        $berubah = DB::transaction(function () use ($data): bool {
            $produk = Produk::lockForUpdate()->findOrFail($data['produk_id']);
            $stokSebelum = $produk->stok;
            $stokFisik = (int) $data['stok_fisik'];
            if ($stokFisik === $stokSebelum) {
                return false;
            }

            $produk->stok = $stokFisik;
            $produk->save();
            MutasiStok::catat($produk, $stokSebelum, 'opname', catatan: $data['catatan_opname'] ?? 'Penyesuaian hasil hitung fisik.');

            return true;
        });

        return redirect()->route('admin.stok.index', ['produk' => $data['produk_id'], 'tipe' => 'opname'])
            ->with('status', $berubah ? 'Hasil stock opname dicatat.' : 'Stok fisik sudah sesuai dengan stok sistem.');
    }

    private function filter(Request $request): array
    {
        abort_unless(SkemaCache::adaTabel('mutasi_stok'), 503);

        return $request->validate([
            'produk' => ['nullable', 'integer', 'min:1'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'tipe' => ['nullable', 'in:masuk,keluar,penyesuaian,opname'],
        ]);
    }

    private function query(array $filter): Builder
    {
        $query = MutasiStok::query();
        if (! empty($filter['produk'])) {
            $query->where('produk_id', $filter['produk']);
        }
        if (! empty($filter['tipe'])) {
            $query->where('tipe', $filter['tipe']);
        }
        if (! empty($filter['dari'])) {
            $query->where('created_at', '>=', Carbon::parse($filter['dari'], Waktu::WIB)->utc());
        }
        if (! empty($filter['sampai'])) {
            $query->where('created_at', '<', Carbon::parse($filter['sampai'], Waktu::WIB)->addDay()->utc());
        }

        return $query;
    }

    private function teksCsv(string $nilai): string
    {
        return preg_match('/^[\p{Z}\s]*[=+@-]/u', $nilai) ? "'".$nilai : $nilai;
    }
}
