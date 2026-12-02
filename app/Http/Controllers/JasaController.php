<?php

namespace App\Http\Controllers;

use App\Models\Jasa;
use App\Models\Kategori;
use App\Models\PesananJasa;
use App\Services\JadwalJasa;
use App\Services\MidtransCoreService;
use App\Services\MidtransService;
use App\Services\PembayaranService;
use App\Support\CatatanPesanan;
use App\Support\PencarianKatalog;
use App\Support\PemberitahuanPesanan;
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
            'q'        => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'integer'],
        ]);

        $kategoriAktif = $data['kategori'] ?? null;
        $q             = trim((string) ($data['q'] ?? ''));

        $query = Jasa::with('kategori')->orderByDesc('id');

        $this->terapkanPencarian($query, $q);

        if ($kategoriAktif) {
            $query->where('kategori_id', $kategoriAktif);
        }

        return view('jasa.index', [
            'jasa'          => $query->paginate(12)->withQueryString(),
            'kategori'      => Kategori::where('tipe', 'jasa')->orderBy('nama')->get(),
            'kategoriAktif' => $kategoriAktif,
            'q'             => $q,
            'parameterKatalog' => $this->parameterKatalog($request),
        ]);
    }

    public function show(Request $request, Jasa $jasa, JadwalJasa $jadwal): View
    {
        $customer = Auth::user()?->customer;

        return view('jasa.show', [
            'jasa'     => $jasa->load('kategori'),
            'alamat'   => $customer?->alamat,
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
            'qty'           => ['required', 'integer', 'min:1', 'max:10'],
            'jadwal'        => ['required', 'date_format:Y-m-d\TH:i,Y-m-d\TH:i:s,Y-m-d H:i:s'],
            'alamat_lokasi'    => ['required', 'string', 'max:500'],
            'catatan'          => ['nullable', 'string', 'max:500'],
            'payment_provider' => ['nullable', 'string', 'in:' . implode(',', MidtransCoreService::PROVIDERS)],
        ], [
            'qty.required'           => 'Jumlah pengerjaan wajib diisi.',
            'qty.min'                => 'Jumlah pengerjaan minimal 1.',
            'qty.max'                => 'Jumlah pengerjaan maksimal 10.',
            'jadwal.required'        => 'Jadwal pengerjaan wajib dipilih.',
            'jadwal.date_format'     => 'Gunakan tanggal dan jam pengerjaan dalam WIB.',
            'alamat_lokasi.required' => 'Alamat lokasi pengerjaan wajib diisi.',
            'payment_provider.in'    => 'Metode pembayaran yang dipilih tidak valid.',
        ]);

        $total = $jasa->harga * $data['qty'];

        // Satu record pesanan (status unpaid) + Snap token; admin menjadwalkan setelah lunas.
        $pesanan = DB::transaction(function () use ($jasa, $customer, $data, $total) {
            $punyaStatusPesanan = Schema::hasColumn('pesanan_jasa', 'status_pesanan');
            $jadwal = app(JadwalJasa::class)->pastikanTersedia($data['jadwal'], [(int) $jasa->id]);
            $batasJadwal = Carbon::parse($jadwal, JadwalJasa::ZONA);
            if ($batasJadwal->lessThan(JadwalJasa::waktuMinimum())) {
                throw ValidationException::withMessages(['jadwal' => 'Pilih jadwal sedikitnya enam menit dari sekarang agar ada waktu untuk membayar.']);
            }

            $pesanan = new PesananJasa([
                'kode'          => 'JSA-' . now()->format('ymd') . '-' . strtoupper(Str::random(4)),
                'customer_id'   => $customer->id,
                'tanggal_pesan' => now(JadwalJasa::ZONA)->toDateString(),
                'alamat_lokasi' => $data['alamat_lokasi'],
                'catatan'       => $data['catatan'] ?? null,
            ]);
            $pesanan->invoice_number    = $pesanan->buatInvoiceNumber();
            $pesanan->total_bayar       = $total;
            $pesanan->jadwal_pengerjaan = $jadwal;
            $pesanan->status_pembayaran = PesananJasa::STATUS_UNPAID;
            $pesanan->aturBatasPembayaran($batasJadwal);

            if ($punyaStatusPesanan) {
                $pesanan->status_pesanan = 'menunggu_pembayaran';
            }

            $pesanan->save();

            $pesanan->detail()->create([
                'jasa_id'  => $jasa->id,
                'qty'      => $data['qty'],
                'harga'    => $jasa->harga,   // harga saat transaksi
                'subtotal' => $total,
            ]);

            return $pesanan;
        });

        CatatanPesanan::catat($pesanan, 'dibuat', 'Pemesanan jasa dibuat, menunggu pembayaran.');
        PemberitahuanPesanan::kirim($pesanan, 'dibuat', 'jasa');

        $paymentProvider = $data['payment_provider'] ?? null;
        $itemDetails = MidtransService::itemDetails([[
            'id'    => 'jasa-' . $jasa->id,
            'nama'  => $jasa->nama,
            'harga' => $jasa->harga,
            'qty'   => $data['qty'],
        ]]);
        $infoPelanggan = [
            'nama'  => Auth::user()->nama,
            'email' => Auth::user()->email,
            'no_hp' => Auth::user()->no_hp,
        ];

        try {
            $orderId = $pesanan->invoice_number;         // order_id awal = invoice_number

            if ($paymentProvider !== null) {
                $hasil = app(MidtransCoreService::class)->charge(
                    $orderId,
                    (int) $pesanan->total_bayar,
                    $paymentProvider,
                    $itemDetails,
                    $infoPelanggan,
                    $pesanan->pembayaran_kedaluwarsa_pada
                );
                app(PembayaranService::class)->simpanChargeCore($pesanan, $orderId, $hasil);
            } else {
                $token = app(MidtransService::class)->snapToken(
                    $orderId,
                    (int) $pesanan->total_bayar,
                    $itemDetails,
                    $infoPelanggan,
                    $pesanan->pembayaran_kedaluwarsa_pada
                );
                app(PembayaranService::class)->simpanToken($pesanan, $orderId, $token);
            }
        } catch (\Throwable $e) {
            // Pesanan tetap tersimpan (unpaid); user bisa memakai "Coba Bayar Ulang".
            report($e);

            return redirect()->route('payment.show', ['tipe' => 'jasa', 'pesanan' => $pesanan->id])
                ->with('error', $e instanceof \RuntimeException
                    ? $e->getMessage()
                    : 'Gagal membuat pembayaran Midtrans. Silakan coba "Coba Bayar Ulang".');
        }

        $pesanSukses = $paymentProvider !== null
            ? 'Pemesanan jasa berhasil dibuat. Silakan selesaikan pembayaran sesuai instruksi di bawah ini.'
            : 'Pemesanan jasa berhasil dibuat. Tekan "Bayar Sekarang" untuk membuka jendela pembayaran Midtrans.';

        return redirect()->route('payment.show', ['tipe' => 'jasa', 'pesanan' => $pesanan->id])
            ->with('status', $pesanSukses);
    }
}
