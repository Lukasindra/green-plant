<?php

namespace App\Http\Controllers;

use App\Models\Jasa;
use App\Models\Kategori;
use App\Models\PesananJasa;
use App\Models\Ulasan;
use App\Services\JadwalJasa;
use App\Services\MidtransCoreService;
use App\Services\MidtransService;
use App\Services\PembayaranService;
use App\Services\VoucherService;
use App\Support\CatatanPesanan;
use App\Support\PemberitahuanPesanan;
use App\Support\PencarianKatalog;
use App\Support\SkemaCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class JasaController extends Controller
{
    use PencarianKatalog;

    public function index(Request $request): View
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'integer'],
        ]);

        $kategoriAktif = $data['kategori'] ?? null;
        $q = trim((string) ($data['q'] ?? ''));

        $query = Jasa::with('kategori')->orderByDesc('id');

        $this->terapkanPencarian($query, $q);

        if ($kategoriAktif) {
            $query->where('kategori_id', $kategoriAktif);
        }

        return view('jasa.index', [
            'jasa' => $query->paginate(12)->withQueryString(),
            'kategori' => Kategori::where('tipe', 'jasa')->orderBy('nama')->get(),
            'kategoriAktif' => $kategoriAktif,
            'q' => $q,
            'parameterKatalog' => $this->parameterKatalog($request),
        ]);
    }

    public function show(Request $request, Jasa $jasa, JadwalJasa $jadwal): View
    {
        $customer = Auth::user()?->customer;

        return view('jasa.show', [
            ...Ulasan::siapkanPublik($jasa),
            'jasa' => $jasa->load('kategori'),
            'alamat' => $customer?->alamat,
            'parameterKatalog' => $this->parameterKatalog($request),
            'batasAwal' => JadwalJasa::waktuMinimum()->ceilMinute(),
            'jamOperasional' => $jadwal->jamOperasional(),
        ]);
    }

    public function jadwal(Request $request, Jasa $jasa, JadwalJasa $jadwal): JsonResponse
    {
        abort_unless($request->user()?->isCustomer(), 403);
        $data = $request->validate(['tanggal' => ['required', 'date_format:Y-m-d']]);

        return response()->json(['jam' => $jadwal->jamTersedia($jasa, $data['tanggal'])])
            ->header('Cache-Control', 'no-store');
    }

    public function pesan(Request $request, Jasa $jasa): RedirectResponse
    {
        $customer = Auth::user()?->customer;
        abort_if(! $customer, 403, 'Pemesanan jasa hanya untuk akun customer.');

        $data = $request->validate([
            'qty' => ['required', 'integer', 'min:1', 'max:10'],
            'jadwal' => ['required', 'date_format:Y-m-d\TH:i,Y-m-d\TH:i:s,Y-m-d H:i:s'],
            'alamat_lokasi' => ['required', 'string', 'max:500'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'voucher' => ['nullable', 'string', 'max:40'],
            'payment_provider' => ['nullable', 'string', 'in:'.implode(',', MidtransCoreService::PROVIDERS)],
        ], [
            'qty.required' => 'Jumlah pengerjaan wajib diisi.',
            'qty.min' => 'Jumlah pengerjaan minimal 1.',
            'qty.max' => 'Jumlah pengerjaan maksimal 10.',
            'jadwal.required' => 'Jadwal pengerjaan wajib dipilih.',
            'jadwal.date_format' => 'Gunakan tanggal dan jam pengerjaan dalam WIB.',
            'alamat_lokasi.required' => 'Alamat lokasi pengerjaan wajib diisi.',
            'payment_provider.in' => 'Metode pembayaran yang dipilih tidak valid.',
        ]);

        $total = $jasa->harga * $data['qty'];

        // Satu record pesanan (status unpaid) + Snap token; admin menjadwalkan setelah lunas.
        $pesanan = DB::transaction(function () use ($jasa, $customer, $data, $total): PesananJasa {
            $punyaStatusPesanan = Schema::hasColumn('pesanan_jasa', 'status_pesanan');
            $jadwal = app(JadwalJasa::class)->pastikanTersedia($data['jadwal'], [(int) $jasa->id]);
            $batasJadwal = Carbon::parse($jadwal, 'UTC');
            if ($batasJadwal->lessThan(JadwalJasa::waktuMinimum())) {
                throw ValidationException::withMessages(['jadwal' => 'Pilih jadwal sedikitnya enam menit dari sekarang agar ada waktu untuk membayar.']);
            }
            $kodeVoucher = $data['voucher'] ?? null;
            if (filled($kodeVoucher) && ! SkemaCache::adaKolom('pesanan_jasa', 'diskon_voucher')) {
                throw ValidationException::withMessages(['voucher' => 'Voucher jasa belum tersedia.']);
            }
            $voucherService = app(VoucherService::class);
            ['voucher' => $voucher, 'diskon' => $diskon] = $voucherService->tawaran($customer, $kodeVoucher, $total, kunci: true);

            $pesanan = new PesananJasa([
                'kode' => 'JSA-'.now()->format('ymd').'-'.strtoupper(Str::random(4)),
                'customer_id' => $customer->id,
                'tanggal_pesan' => now(JadwalJasa::ZONA)->toDateString(),
                'alamat_lokasi' => $data['alamat_lokasi'],
                'catatan' => $data['catatan'] ?? null,
            ]);
            $pesanan->invoice_number = $pesanan->buatInvoiceNumber();
            $pesanan->total_bayar = $total - $diskon;
            if ($voucher !== null) {
                $pesanan->diskon_voucher = $diskon;
            }
            $pesanan->jadwal_pengerjaan = $jadwal;
            $pesanan->status_pembayaran = PesananJasa::STATUS_UNPAID;
            $pesanan->aturBatasPembayaran($batasJadwal);

            if ($punyaStatusPesanan) {
                $pesanan->status_pesanan = 'menunggu_pembayaran';
            }

            $pesanan->save();

            $pesanan->detail()->create([
                'jasa_id' => $jasa->id,
                'qty' => $data['qty'],
                'harga' => $jasa->harga,   // harga saat transaksi
                'subtotal' => $total,
            ]);
            if ($voucher !== null) {
                $voucherService->pakai($voucher, $pesanan, $customer, $diskon);
            }
            if ($pesanan->total_bayar === 0) {
                CatatanPesanan::catat($pesanan, 'dibuat', 'Pemesanan jasa dibuat dengan total Rp 0.');
                DB::afterCommit(fn () => PemberitahuanPesanan::kirim($pesanan, 'dibuat', 'jasa'));
                app(PembayaranService::class)->tandaiLunas($pesanan, 'jasa', 'Pesanan selesai dibayar dengan total Rp 0.');
            }

            return $pesanan;
        });

        if ($pesanan->total_bayar === 0) {
            return redirect()->route('pesanan-jasa.show', $pesanan)->with('status', 'Pemesanan jasa berhasil dibuat dengan total Rp 0.');
        }

        CatatanPesanan::catat($pesanan, 'dibuat', 'Pemesanan jasa dibuat, menunggu pembayaran.');
        PemberitahuanPesanan::kirim($pesanan, 'dibuat', 'jasa');

        $paymentProvider = $data['payment_provider'] ?? null;
        $itemDetails = MidtransService::itemDetails([[
            'id' => 'jasa-'.$jasa->id,
            'nama' => $jasa->nama,
            'harga' => $jasa->harga,
            'qty' => $data['qty'],
        ]], diskon: (int) $pesanan->diskon_voucher);
        $infoPelanggan = [
            'nama' => Auth::user()->nama,
            'email' => Auth::user()->email,
            'no_hp' => Auth::user()->no_hp,
        ];

        try {
            app(PembayaranService::class)->buatAwal($pesanan, $paymentProvider, $itemDetails, $infoPelanggan);
        } catch (\Throwable $e) {
            // Pesanan tetap tersimpan (unpaid); user bisa memakai "Coba Bayar Ulang".
            report($e);

            $dipulihkan = app(PembayaranService::class)->rekonsiliasiSetelahGagal($pesanan);

            return redirect()->route('payment.show', ['tipe' => 'jasa', 'pesanan' => $pesanan->id])
                ->with(
                    $dipulihkan ? 'status' : 'error',
                    $dipulihkan
                        ? 'Pembayaran sudah dibuat di Midtrans. Instruksi ditampilkan di bawah ini.'
                        : ($e instanceof \RuntimeException
                            ? $e->getMessage()
                            : 'Gagal membuat pembayaran Midtrans. Silakan coba "Coba Bayar Ulang".')
                );
        }

        $pesanSukses = $paymentProvider !== null
            ? 'Pemesanan jasa berhasil dibuat. Silakan selesaikan pembayaran sesuai instruksi di bawah ini.'
            : 'Pemesanan jasa berhasil dibuat. Tekan "Bayar Sekarang" untuk membuka jendela pembayaran Midtrans.';

        return redirect()->route('payment.show', ['tipe' => 'jasa', 'pesanan' => $pesanan->id])
            ->with('status', $pesanSukses);
    }
}
