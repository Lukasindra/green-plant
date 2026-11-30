<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use App\Models\PesananProduk;
use App\Support\CatatanPesanan;
use App\Support\PemberitahuanPesanan;
use App\Support\PencarianPesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PengirimanController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), ['siap', 'dikirim', 'selesai'], true)
            ? $request->query('status')
            : 'siap';

        $punyaKolomStatus = Schema::hasColumn('pesanan_produk', 'status_pesanan');

        $query = PesananProduk::query()
            ->with(['customer.akun', 'detail', 'kurir.akun'])
            ->where('status_pembayaran', 'paid')
            ->orderByDesc('id');

        $query->when($punyaKolomStatus, function ($q) use ($status) {
            match ($status) {
                'dikirim' => $q->where('status_pesanan', 'dikirim'),
                'selesai' => $q->where('status_pesanan', 'selesai'),
                // 'dibayar' = status sah di database; 'diproses' dipertahankan untuk tes lama;
                // 'menunggu_pembayaran' + lunas = pesanan lunas sebelum status ini diselaraskan
                default => $q->whereIn('status_pesanan', ['dibayar', 'diproses', 'menunggu_pembayaran']),
            };
        }, function ($q) use ($status) {
            // Tanpa kolom status: siap = belum ada tanggal kirim; selesai = tak ada kolom, hasil kosong
            if ($status === 'siap') {
                $q->whereNull('tanggal_kirim');
            } else {
                $q->whereRaw('1 = 0');
            }
        });

        $kata = PencarianPesanan::kata($request);
        PencarianPesanan::terapkan($query, $kata);

        return view('admin.pengiriman.index', [
            'pesanan' => $query->paginate(15)->withQueryString(),
            'daftarKurir' => Karyawan::query()->with('akun')
                ->whereHas('akun', fn ($akun) => $akun->where('role', 'kurir'))
                ->orderBy('username')
                ->get(),
            'status' => $status,
            'kata' => $kata,
        ]);
    }

    public function aksi(Request $request, PesananProduk $pesanan): \Illuminate\Http\RedirectResponse
    {
        return DB::transaction(function () use ($request, $pesanan): \Illuminate\Http\RedirectResponse {
            $segar = PesananProduk::query()->lockForUpdate()->findOrFail($pesanan->getKey());

            return $this->ubahPengiriman($request, $segar);
        });
    }

    private function ubahPengiriman(Request $request, PesananProduk $pesanan): \Illuminate\Http\RedirectResponse
    {
        $punyaKolomStatus = Schema::hasColumn((new PesananProduk)->getTable(), 'status_pesanan');
        $statusPesanan = $punyaKolomStatus ? ($pesanan->status_pesanan ?? 'diproses') : 'diproses';
        $lunas = $pesanan->status_pembayaran === 'paid';

        $pesan = match ($request->input('aksi')) {
            'kirim' => $this->aksiKirim($request, $pesanan, $lunas, $punyaKolomStatus, $statusPesanan),
            'selesai' => $this->aksiSelesai($pesanan, $punyaKolomStatus, $statusPesanan),
            default => null,
        };

        if (! $pesan) {
            return redirect()
                ->route('admin.pengiriman.index')
                ->with('error', 'Aksi pengiriman tidak dapat diterapkan pada pesanan ini.');
        }

        $pesanan->save();

        $statusBaru = $request->input('aksi') === 'kirim' ? 'dikirim' : 'selesai';
        CatatanPesanan::catat($pesanan, $statusBaru, 'Diperbarui oleh admin pengiriman.');
        if ($statusBaru === 'dikirim') {
            DB::afterCommit(fn () => PemberitahuanPesanan::kirim($pesanan, 'dikirim'));
        }

        return redirect()
            ->route('admin.pengiriman.index')
            ->with('status', $pesan);
    }

    private function aksiKirim(Request $request, PesananProduk $pesanan, bool $lunas, bool $punyaKolomStatus, string $statusPesanan): ?string
    {
        if (! $lunas || in_array($statusPesanan, ['dikirim', 'selesai', 'dibatalkan', 'perlu_tindakan'], true)) {
            return null;
        }

        // Kurir opsional: bisa dikirim tanpa kurir tercatat
        $kurirId = $request->validate([
            'kurir_id' => ['nullable', 'integer', 'exists:karyawan,id'],
        ])['kurir_id'] ?? null;
        if ($kurirId !== null && ! Karyawan::query()->whereKey($kurirId)
            ->whereHas('akun', fn ($akun) => $akun->where('role', 'kurir'))->exists()) {
            throw ValidationException::withMessages(['kurir_id' => 'Pilih karyawan yang berperan sebagai kurir.']);
        }

        $pesanan->kurir_id = $kurirId;
        $pesanan->tanggal_kirim = now()->toDateString();

        if ($punyaKolomStatus) {
            $pesanan->status_pesanan = 'dikirim';
        }

        return "Pesanan {$pesanan->kode} ditandai sudah dikirim.";
    }

    private function aksiSelesai(PesananProduk $pesanan, bool $punyaKolomStatus, string $statusPesanan): ?string
    {
        if ($statusPesanan !== 'dikirim') {
            return null;
        }

        if ($punyaKolomStatus) {
            $pesanan->status_pesanan = 'selesai';
        }
        if (Schema::hasColumn((new PesananProduk)->getTable(), 'tanggal_selesai')) {
            $pesanan->tanggal_selesai = now();
        }

        return "Pesanan {$pesanan->kode} ditandai selesai.";
    }
}
