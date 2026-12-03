<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\StokTidakCukup;
use App\Http\Controllers\Controller;
use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Models\Retur;
use App\Models\TransaksiMidtrans;
use App\Services\JadwalJasa;
use App\Services\PembayaranService;
use App\Support\CatatanPesanan;
use App\Support\DaftarPesanan;
use App\Support\PemberitahuanPesanan;
use App\Support\PencarianPesanan;
use App\Support\SkemaCache;
use App\Support\Waktu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PesananController extends Controller
{
    public function index(Request $request): View
    {
        $tipe = in_array($request->query('tipe'), ['produk', 'jasa'], true)
            ? $request->query('tipe')
            : 'semua';

        $status = $request->query('status');
        $status = is_string($status) ? $status : null;
        $kata = PencarianPesanan::kata($request);
        $tinjau = $request->boolean('tinjau') && SkemaCache::adaTabel('transaksi_midtrans');
        $pesanan = $this->ambilPesanan($tipe, $status, $kata, $tinjau);

        return view('admin.pesanan.index', [
            'pesanan' => $pesanan,
            'tipe' => $tipe,
            'status' => $status,
            'kata' => $kata,
            'tinjau' => $tinjau,
        ]);
    }

    public function showProduk(Request $request, PesananProduk $pesanan): View
    {
        $pesanan->load('detail.produk', 'customer.akun');

        if (SkemaCache::adaTabel('riwayat_pesanan')) {
            $pesanan->load('riwayat');
        }

        return view('admin.pesanan.show', [
            'pesanan' => $pesanan,
            'tipe' => 'produk',
            'transaksi' => $this->transaksi($pesanan),
            'riwayatRetur' => Retur::riwayat($pesanan),
        ]);
    }

    public function showJasa(Request $request, PesananJasa $pesanan): View
    {
        $pesanan->load('detail.jasa', 'customer.akun');

        if (SkemaCache::adaTabel('riwayat_pesanan')) {
            $pesanan->load('riwayat');
        }

        return view('admin.pesanan.show', [
            'pesanan' => $pesanan,
            'tipe' => 'jasa',
            'transaksi' => $this->transaksi($pesanan),
            'riwayatRetur' => Retur::riwayat($pesanan),
            'batasAwal' => now(JadwalJasa::ZONA)->startOfMinute(),
            'jamOperasional' => app(JadwalJasa::class)->jamOperasional(),
        ]);
    }

    public function slotJasa(Request $request, PesananJasa $pesanan, JadwalJasa $jadwal): JsonResponse
    {
        $data = $request->validate(['tanggal' => ['required', 'date_format:Y-m-d']]);
        $jam = $jadwal->slotTersedia(
            $this->jenisJasaPesanan($pesanan),
            $data['tanggal'],
            now(JadwalJasa::ZONA)->startOfMinute(),
            $pesanan->id,
        );

        return response()->json(['jam' => $jam])->header('Cache-Control', 'no-store');
    }

    /** @return list<int> */
    private function jenisJasaPesanan(PesananJasa $pesanan): array
    {
        return $pesanan->detail()->whereNotNull('jasa_id')->pluck('jasa_id')->map(fn ($id): int => (int) $id)->all();
    }

    private function transaksi(PesananProduk|PesananJasa $pesanan): Collection
    {
        $transaksi = SkemaCache::adaTabel('transaksi_midtrans') ? $pesanan->transaksiMidtrans()->latest('id')->get() : collect();
        $aktif = $pesanan->getAttribute('midtrans_order_id') ?: ($pesanan->snap_token ? $pesanan->invoice_number : null);
        if ($aktif && ! $transaksi->contains('order_id', $aktif)) {
            $transaksi->prepend(new TransaksiMidtrans(['order_id' => $aktif, 'status' => $pesanan->status_pembayaran]));
        }

        return $transaksi;
    }

    public function invoiceProduk(PesananProduk $pesanan): View
    {
        $pesanan->load('detail.produk', 'customer.akun');

        return view('invoice', ['pesanan' => $pesanan, 'tipe' => 'produk']);
    }

    public function invoiceJasa(PesananJasa $pesanan): View
    {
        $pesanan->load('detail.jasa', 'customer.akun');

        return view('invoice', ['pesanan' => $pesanan, 'tipe' => 'jasa']);
    }

    public function aksiProduk(Request $request, PesananProduk $pesanan): RedirectResponse
    {
        return $this->terapkanAksi($request, $pesanan, 'produk');
    }

    public function aksiJasa(Request $request, PesananJasa $pesanan): RedirectResponse
    {
        return $this->terapkanAksi($request, $pesanan, 'jasa');
    }

    private function ambilPesanan(string $tipe, ?string $status, string $kata, bool $tinjau): LengthAwarePaginator
    {
        $status = in_array($status, ['unpaid', 'paid', 'failed', 'refunded', 'dijadwalkan', 'dikerjakan', 'dikirim', 'selesai', 'dibatalkan', 'perlu_tindakan'], true)
            ? $status
            : null;

        $modelTipe = DaftarPesanan::MODEL;

        $gabungan = null;

        foreach ($modelTipe as $k => $model) {
            if ($tipe !== 'semua' && $tipe !== $k) {
                continue;
            }

            $query = $model::query()->select('id', 'tanggal_pesan')
                ->selectRaw('CAST(? AS VARCHAR(10)) AS jenis', [$k]);
            PencarianPesanan::terapkan($query, $kata);
            if ($tinjau) {
                $tabel = $query->getModel()->getTable();
                $query->whereExists(fn ($sub) => $sub->selectRaw('1')->from('transaksi_midtrans')
                    ->whereColumn('pesanan_id', $tabel.'.id')->where('tipe', $k)->where('perlu_tinjau', true));
            }

            if (in_array($status, ['unpaid', 'paid', 'failed', 'refunded'], true)) {
                $query->where('status_pembayaran', $status);
            } elseif (in_array($status, ['dijadwalkan', 'dikerjakan', 'dikirim', 'selesai', 'dibatalkan', 'perlu_tindakan'], true)) {
                if (SkemaCache::adaKolom((new $model)->getTable(), 'status_pesanan')) {
                    $query->where('status_pesanan', $status);
                } else {
                    // Tabel tidak punya kolom status pesanan: hasil kosong
                    $query->whereRaw('1 = 0');
                }
            }

            $gabungan = $gabungan ? $gabungan->unionAll($query->toBase()) : $query->toBase();
        }

        return DaftarPesanan::paginasi($gabungan);
    }

    private function terapkanAksi(Request $request, $pesanan, string $tipe): RedirectResponse
    {
        $aksi = $request->input('aksi');
        if ($aksi === 'batalkan') {
            $berhasil = app(PembayaranService::class)->batalkanPesanan($pesanan, $tipe, 'Dibatalkan oleh admin.', true);

            return $berhasil
                ? $this->kembali($request, $tipe, $pesanan, 'Pesanan berhasil dibatalkan.', 'status')
                : $this->kembali($request, $tipe, $pesanan, 'Pesanan belum dapat dibatalkan. Periksa status pembayaran terbaru.', 'error');
        }

        if ($aksi === 'cek_transaksi') {
            $data = $request->validate(['order_id' => ['required', 'string', 'max:255']]);
            $hasil = app(PembayaranService::class)->periksaTransaksi($pesanan, $tipe, $data['order_id']);

            return $hasil
                ? $this->kembali($request, $tipe, $pesanan, 'Status transaksi diperiksa di Midtrans.', 'status')
                : $this->kembali($request, $tipe, $pesanan, 'Status transaksi belum dapat dikonfirmasi.', 'error');
        }

        if ($tipe === 'produk' && $aksi === 'konfirmasi_stok') {
            try {
                $berhasil = app(PembayaranService::class)->konfirmasiStokPesanan($pesanan);
            } catch (StokTidakCukup $e) {
                return $this->kembali($request, $tipe, $pesanan, $e->getMessage(), 'error');
            }

            return $berhasil
                ? $this->kembali($request, $tipe, $pesanan, 'Stok dipotong. Pesanan siap dikirim.', 'status')
                : $this->kembali($request, $tipe, $pesanan, 'Pesanan ini tidak menunggu konfirmasi stok.', 'error');
        }

        return DB::transaction(function () use ($request, $pesanan, $tipe, $aksi): RedirectResponse {
            $segar = $pesanan->newQuery()->lockForUpdate()->findOrFail($pesanan->getKey());

            return $this->terapkanStatus($request, $segar, $tipe, $aksi);
        });
    }

    private function terapkanStatus(Request $request, PesananProduk|PesananJasa $pesanan, string $tipe, mixed $aksi): RedirectResponse
    {
        $punyaStatusPesanan = SkemaCache::adaKolom($pesanan->getTable(), 'status_pesanan');
        $statusPesanan = $punyaStatusPesanan ? ($pesanan->status_pesanan ?? 'diproses') : 'diproses';
        $lunas = $pesanan->status_pembayaran === 'paid';
        $dibatalkan = $punyaStatusPesanan && $statusPesanan === 'dibatalkan';

        if ($dibatalkan) {
            return $this->kembali($request, $tipe, $pesanan, 'Pesanan sudah dibatalkan dan tidak dapat diproses lagi.', 'error');
        }

        // Pembayaran tidak lagi diverifikasi admin: Midtrans Snap yang menetapkan unpaid/paid/failed.
        $pesan = match ($aksi) {
            'dikirim' => $tipe === 'produk'
                ? $this->aksiDikirim($pesanan, $lunas, $punyaStatusPesanan, $statusPesanan)
                : null,
            'jadwalkan' => $this->aksiJadwalkan($request, $pesanan, $tipe, $lunas, $punyaStatusPesanan, $statusPesanan),
            'mulai_kerja' => $this->aksiMulaiKerja($pesanan, $tipe, $lunas, $punyaStatusPesanan, $statusPesanan),
            'selesai' => $this->aksiSelesai($pesanan, $tipe, $lunas, $punyaStatusPesanan, $statusPesanan),
            default => null,
        };

        if (! $pesan) {
            return $this->kembali($request, $tipe, $pesanan, 'Aksi tidak dapat diterapkan pada status pesanan ini.', 'error');
        }

        // Catat admin yang memproses bila struktur data mendukung
        if (SkemaCache::adaKolom($pesanan->getTable(), 'admin_id') && $request->user()?->karyawan) {
            $pesanan->admin_id = $request->user()->karyawan->id;
        }

        $pesanan->save();

        $this->catatAksi($pesanan, $aksi, $tipe);

        return $this->kembali($request, $tipe, $pesanan, $pesan, 'status');
    }

    /** Simpan jejak perubahan status + kirim email untuk aksi yang relevan. */
    private function catatAksi($pesanan, string $aksi, string $tipe): void
    {
        $status = match ($aksi) {
            'dikirim' => 'dikirim',
            'jadwalkan' => 'dijadwalkan',
            'mulai_kerja' => 'dikerjakan',
            'selesai' => 'selesai',
            default => null,
        };

        if ($status === null) {
            return;
        }

        CatatanPesanan::catat($pesanan, $status, 'Diperbarui oleh admin.');

        if ($aksi === 'dikirim') {
            DB::afterCommit(fn () => PemberitahuanPesanan::kirim($pesanan, 'dikirim', $tipe));
        } elseif ($aksi === 'selesai') {
            DB::afterCommit(fn () => PemberitahuanPesanan::kirimWhatsApp($pesanan, 'selesai', $tipe));
        }
    }

    private function aksiDikirim($pesanan, bool $lunas, bool $punyaStatusPesanan, string $statusPesanan): ?string
    {
        if (! $lunas || in_array($statusPesanan, ['dikirim', 'selesai', 'perlu_tindakan'], true)) {
            return null;
        }

        if ($punyaStatusPesanan) {
            $pesanan->status_pesanan = 'dikirim';
        }
        $pesanan->tanggal_kirim = now()->toDateString();

        return 'Pesanan ditandai sudah dikirim.';
    }

    // Khusus jasa: admin menetapkan jadwal pengerjaan (boleh sekaligus mengubah tanggalnya).
    private function aksiJadwalkan(Request $request, $pesanan, string $tipe, bool $lunas, bool $punyaStatusPesanan, string $statusPesanan): ?string
    {
        if ($tipe !== 'jasa' || ! $lunas || ! $punyaStatusPesanan
            || in_array($statusPesanan, ['dikerjakan', 'selesai', 'dibatalkan'], true)) {
            return null;
        }

        $data = $request->validate(['jadwal' => ['nullable', 'date_format:Y-m-d\TH:i,Y-m-d\TH:i:s,Y-m-d H:i:s']]);
        $jadwal = $data['jadwal'] ?? Waktu::wib($pesanan->jadwal_pengerjaan)?->toDateTimeString();
        if (! $jadwal) {
            return null;
        }

        $jasaIds = $this->jenisJasaPesanan($pesanan);
        $pesanan->jadwal_pengerjaan = app(JadwalJasa::class)->pastikanTersedia($jadwal, $jasaIds, $pesanan->id);

        $pesanan->status_pesanan = 'dijadwalkan';

        return 'Pesanan jasa dijadwalkan.';
    }

    // Khusus jasa: pengerjaan di lokasi dimulai.
    private function aksiMulaiKerja($pesanan, string $tipe, bool $lunas, bool $punyaStatusPesanan, string $statusPesanan): ?string
    {
        if ($tipe !== 'jasa' || ! $lunas || ! $punyaStatusPesanan || $statusPesanan !== 'dijadwalkan') {
            return null;
        }

        $pesanan->status_pesanan = 'dikerjakan';

        return 'Pengerjaan jasa dimulai.';
    }

    private function aksiSelesai($pesanan, string $tipe, bool $lunas, bool $punyaStatusPesanan, string $statusPesanan): ?string
    {
        $siap = $tipe === 'jasa'
            ? $lunas
            : $lunas && $statusPesanan === 'dikirim';

        if (! $siap || $statusPesanan === 'selesai') {
            return null;
        }

        if ($punyaStatusPesanan) {
            $pesanan->status_pesanan = 'selesai';
        }
        if (SkemaCache::adaKolom($pesanan->getTable(), 'tanggal_selesai')) {
            $pesanan->tanggal_selesai = now();
        }

        return 'Pesanan ditandai selesai.';
    }

    private function kembali(Request $request, string $tipe, $pesanan, string $pesan, string $header): RedirectResponse
    {
        // Form halaman detail mengirim dari=detail: kembali ke detail
        if ($request->input('dari') === 'detail') {
            return redirect()
                ->route('admin.pesanan.'.($tipe === 'jasa' ? 'jasa' : 'produk').'.show', [
                    'pesanan' => $pesanan,
                    ...DaftarPesanan::konteksAdmin($request),
                ])
                ->with($header, $pesan);
        }

        // Quick-action dari halaman Pembayaran: kembali ke daftar pembayaran
        if ($request->input('dari') === 'pembayaran') {
            return redirect()->route('admin.pembayaran.index')->with($header, $pesan);
        }

        // Selain itu: kembali ke daftar pesanan sesuai tipe
        return redirect()
            ->route('admin.pesanan.index', ['tipe' => $tipe])
            ->with($header, $pesan);
    }
}
