<?php

namespace App\Http\Controllers;

use App\Exceptions\StokTidakCukup;
use App\Models\Akun;
use App\Models\Customer;
use App\Models\DetailPesananProduk;
use App\Models\PesananProduk;
use App\Models\Produk;
use App\Services\MidtransCoreService;
use App\Services\MidtransService;
use App\Services\PembayaranService;
use App\Services\ReservasiStokService;
use App\Support\CatatanPesanan;
use App\Support\PemberitahuanPesanan;
use App\Support\Toko;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    // Mengubah isi keranjang (session) menjadi baris + subtotal. Harga SELALU dari database.
    private function hitungKeranjang(?array $terpilih = null): array
    {
        $cart = session('cart', []);

        if ($terpilih !== null) {
            $izin = array_flip($terpilih);
            $cart = array_filter(
                $cart,
                fn ($qty, $id) => isset($izin[(int) $id]),
                ARRAY_FILTER_USE_BOTH
            );
        }

        $produk = Produk::whereIn('id', array_keys($cart))->get()->keyBy('id');

        $baris    = [];
        $subtotal = 0;

        foreach ($cart as $id => $qty) {
            $p = $produk->get($id);
            if (! $p) {
                continue;
            }
            $qty      = (int) $qty;
            $sub      = $p->harga * $qty;
            $baris[]  = ['produk' => $p, 'qty' => $qty, 'subtotal' => $sub];
            $subtotal += $sub;
        }

        return [$baris, $subtotal];
    }

    /** @return list<int>|null */
    private function ambilTerpilih(Request $request): ?array
    {
        if (! $request->has('produk_ids') && ! $request->boolean('pilihan')) {
            return null;
        }

        $data = $request->validate([
            'produk_ids' => ['sometimes', 'array'],
            'produk_ids.*' => ['required', 'integer', 'min:1'],
        ]);

        return array_values(array_unique(array_map('intval', $data['produk_ids'] ?? [])));
    }

    private function customerAtauTolak(): Customer
    {
        /** @var Akun $akun */
        $akun     = Auth::user();
        $customer = $akun->customer;
        abort_if(! $customer, 403, 'Checkout hanya untuk akun customer.');

        return $customer;
    }

    public function index(Request $request): View|RedirectResponse
    {
        $customer = $this->customerAtauTolak();
        $terpilih = $this->ambilTerpilih($request);
        [$baris, $subtotal] = $this->hitungKeranjang($terpilih);

        if (empty($baris)) {
            $pesan = $terpilih !== null
                ? 'Pilih minimal satu produk di keranjang untuk checkout.'
                : 'Keranjang Anda masih kosong.';

            return redirect()->route('keranjang.index')->with('error', $pesan);
        }

        if (count($baris) !== count($terpilih ?? session('cart', []))
            || collect($baris)->contains(fn (array $item): bool => $item['produk']->stok < $item['qty'])) {
            return redirect()->route('keranjang.index')->with('error', 'Keranjang berubah. Periksa kembali pilihan produk.');
        }

        $ongkir = Toko::ongkir();

        return view('checkout.index', [
            'baris'          => $baris,
            'subtotal'       => $subtotal,
            'ongkir'         => $ongkir,
            'total'          => $subtotal + $ongkir,
            'alamat'         => $customer->alamat,
            'produkTerpilih' => $terpilih,
            'ringkasan'      => $this->tandaRingkasan($customer, $baris, $ongkir),
        ]);
    }

    public function langsung(Request $request, Produk $produk): View|RedirectResponse
    {
        $customer = $this->customerAtauTolak();

        $data = $request->validate(['qty' => ['sometimes', 'required', 'integer', 'min:1', 'max:1000']]);
        $qty = (int) ($data['qty'] ?? 1);

        if ($produk->stok < 1 || $produk->stok < $qty) {
            return redirect()->route('produk.show', $produk)
                ->with('error', "Stok {$produk->nama} tidak mencukupi.");
        }

        $subtotal = $produk->harga * $qty;
        $ongkir   = Toko::ongkir();
        $baris    = [['produk' => $produk, 'qty' => $qty, 'subtotal' => $subtotal]];

        return view('checkout.index', [
            'baris'        => $baris,
            'subtotal'     => $subtotal,
            'ongkir'       => $ongkir,
            'total'        => $subtotal + $ongkir,
            'alamat'       => $customer->alamat,
            'langsung'     => true,
            'qtyLangsung'  => $qty,
            'formAction'   => route('checkout.langsung.store', $produk),
            'ringkasan'    => $this->tandaRingkasan($customer, $baris, $ongkir),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = $this->customerAtauTolak();

        $data = $request->validate([
            'alamat_pengiriman' => ['required', 'string', 'max:500'],
            'payment_provider'  => ['nullable', 'string', 'in:' . implode(',', MidtransCoreService::PROVIDERS)],
        ], [
            'alamat_pengiriman.required' => 'Alamat pengiriman wajib diisi.',
            'payment_provider.in'        => 'Metode pembayaran yang dipilih tidak valid.',
        ]);

        $terpilih = $this->ambilTerpilih($request);
        [$baris, $subtotal] = $this->hitungKeranjang($terpilih);

        if (empty($baris)) {
            $pesan = $terpilih !== null
                ? 'Pilih minimal satu produk di keranjang untuk checkout.'
                : 'Keranjang Anda masih kosong.';

            return redirect()->route('keranjang.index')->with('error', $pesan);
        }

        if (count($baris) !== count($terpilih ?? session('cart', []))) {
            return redirect()->route('keranjang.index')->with('error', 'Keranjang berubah. Periksa kembali pilihan produk.');
        }

        // Cek stok terakhir sebelum pesanan dibuat
        foreach ($baris as $b) {
            if ($b['produk']->stok < $b['qty']) {
                return redirect()->route('keranjang.index')
                    ->with('error', "Stok {$b['produk']->nama} tidak mencukupi.");
            }
        }

        $ongkir = Toko::ongkir();
        if (! $this->ringkasanSesuai($request, $customer, $baris, $ongkir)) {
            return redirect()->route('checkout.index', $terpilih === null ? [] : ['produk_ids' => $terpilih])
                ->with('error', 'Ringkasan pesanan perlu dikonfirmasi ulang. Periksa jumlah, harga, dan ongkir sebelum melanjutkan.')
                ->withInput(['alamat_pengiriman' => $data['alamat_pengiriman']]);
        }

        $idsDibeli = array_map(fn ($b) => (int) $b['produk']->id, $baris);

        return $this->prosesCheckout($customer, $data['alamat_pengiriman'], $baris, $subtotal, $ongkir, $idsDibeli, $data['payment_provider'] ?? null);
    }

    public function storeLangsung(Request $request, Produk $produk): RedirectResponse
    {
        $customer = $this->customerAtauTolak();

        $data = $request->validate([
            'alamat_pengiriman' => ['required', 'string', 'max:500'],
            'qty'               => ['required', 'integer', 'min:1', 'max:1000'],
            'payment_provider'  => ['nullable', 'string', 'in:' . implode(',', MidtransCoreService::PROVIDERS)],
        ], [
            'alamat_pengiriman.required' => 'Alamat pengiriman wajib diisi.',
            'qty.required'               => 'Jumlah pembelian wajib diisi.',
            'qty.min'                    => 'Jumlah pembelian minimal 1.',
            'payment_provider.in'        => 'Metode pembayaran yang dipilih tidak valid.',
        ]);

        $qty = (int) $data['qty'];

        if ($produk->stok < $qty) {
            return redirect()->route('produk.show', $produk)
                ->with('error', "Stok {$produk->nama} tidak mencukupi.");
        }

        $subtotal = $produk->harga * $qty;
        $baris    = [['produk' => $produk, 'qty' => $qty, 'subtotal' => $subtotal]];
        $ongkir   = Toko::ongkir();
        if (! $this->ringkasanSesuai($request, $customer, $baris, $ongkir)) {
            return redirect()->route('checkout.langsung', ['produk' => $produk, 'qty' => $qty])
                ->with('error', 'Ringkasan pesanan perlu dikonfirmasi ulang. Periksa jumlah, harga, dan ongkir sebelum melanjutkan.')
                ->withInput(['alamat_pengiriman' => $data['alamat_pengiriman']]);
        }

        // Checkout langsung tidak menghapus isi keranjang yang sudah ada.
        return $this->prosesCheckout($customer, $data['alamat_pengiriman'], $baris, $subtotal, $ongkir, [], $data['payment_provider'] ?? null);
    }

    /** @param list<array{produk: Produk, qty: int, subtotal: int}> $baris */
    private function tandaRingkasan(Customer $customer, array $baris, int $ongkir): string
    {
        $rincian = [];
        foreach ($baris as $item) {
            $rincian[$item['produk']->getKey()] = [$item['qty'], (int) $item['produk']->harga];
        }
        ksort($rincian);

        return hash_hmac('sha256', json_encode([$customer->getKey(), $ongkir, $rincian], JSON_THROW_ON_ERROR), (string) config('app.key'));
    }

    /** @param list<array{produk: Produk, qty: int, subtotal: int}> $baris */
    private function ringkasanSesuai(Request $request, Customer $customer, array $baris, int $ongkir): bool
    {
        $ringkasan = $request->input('ringkasan');

        return is_string($ringkasan) && hash_equals($this->tandaRingkasan($customer, $baris, $ongkir), $ringkasan);
    }

    /**
     * @param list<array{produk: Produk, qty: int, subtotal: int}> $baris
     * @param list<int> $hapusDariKeranjang
     */
    private function prosesCheckout(Customer $customer, string $alamatPengiriman, array $baris, int $subtotal, int $ongkir, array $hapusDariKeranjang, ?string $paymentProvider = null): RedirectResponse
    {
        // Satu record pesanan (status unpaid) + Snap token; stok fisik dipotong setelah
        // Midtrans sukses, tetapi stok sudah direservasi di sini agar tidak overselling.
        try {
            $pesanan = DB::transaction(function () use ($customer, $alamatPengiriman, $baris, $subtotal, $ongkir): PesananProduk {
                $punyaStatusPesanan = Schema::hasColumn('pesanan_produk', 'status_pesanan');

                $pesanan = new PesananProduk([
                    'kode'              => 'PRD-' . now()->format('ymd') . '-' . strtoupper(Str::random(4)),
                    'customer_id'       => $customer->id,
                    'tanggal_pesan'     => now('Asia/Jakarta')->toDateString(),
                    'alamat_pengiriman' => $alamatPengiriman,
                ]);
                $pesanan->invoice_number = $pesanan->buatInvoiceNumber();
                $pesanan->ongkir         = $ongkir;
                $pesanan->total_bayar    = $subtotal + $ongkir;
                $pesanan->status_pembayaran = PesananProduk::STATUS_UNPAID;
                $pesanan->aturBatasPembayaran();

                if ($punyaStatusPesanan) {
                    $pesanan->status_pesanan = 'menunggu_pembayaran';
                }

                $pesanan->save();

                foreach ($baris as $b) {
                    DetailPesananProduk::create([
                        'pesanan_produk_id' => $pesanan->id,
                        'produk_id'         => $b['produk']->id,
                        'qty'               => $b['qty'],
                        'harga'             => $b['produk']->harga,   // harga saat transaksi
                        'subtotal'          => $b['subtotal'],
                    ]);
                }

                // Tahan stok selama menunggu pembayaran. Bila stok sudah diambil
                // pembeli lain, transaksi di-rollback dan keranjang tidak dikosongkan.
                app(ReservasiStokService::class)->pesan($pesanan, $baris);

                return $pesanan;
            });
        } catch (StokTidakCukup $e) {
            return ($hapusDariKeranjang === []
                ? redirect()->route('produk.show', $baris[0]['produk'])
                : redirect()->route('keranjang.index'))
                ->with('error', $e->getMessage());
        }

        // Order sudah sah tersimpan: hapus hanya produk yang di-checkout dari keranjang.
        if (! empty($hapusDariKeranjang)) {
            $cart = session('cart', []);
            foreach ($hapusDariKeranjang as $idHapus) {
                unset($cart[$idHapus]);
            }

            if (empty($cart)) {
                session()->forget('cart');
            } else {
                session(['cart' => $cart]);
            }
        }

        /** @var Akun $akun */
        $akun = Auth::user();

        CatatanPesanan::catat($pesanan, 'dibuat', 'Pesanan dibuat, menunggu pembayaran.');
        PemberitahuanPesanan::kirim($pesanan, 'dibuat', 'produk');

        $itemDetails = MidtransService::itemDetails(
            collect($baris)->map(fn ($b) => [
                'id'    => 'produk-' . $b['produk']->id,
                'nama'  => $b['produk']->nama,
                'harga' => $b['produk']->harga,
                'qty'   => $b['qty'],
            ]),
            $ongkir
        );
        $infoPelanggan = [
            'nama'  => $akun->nama,
            'email' => $akun->email,
            'no_hp' => $akun->no_hp,
        ];

        try {
            $orderId = $pesanan->invoice_number;   // order_id awal = invoice_number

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

            return redirect()->route('payment.show', ['tipe' => 'produk', 'pesanan' => $pesanan->id])
                ->with('error', $this->pesanError($e));
        }

        $pesanSukses = $paymentProvider !== null
            ? 'Pesanan berhasil dibuat. Silakan selesaikan pembayaran sesuai instruksi di bawah ini.'
            : 'Pesanan berhasil dibuat. Tekan "Bayar Sekarang" untuk membuka jendela pembayaran Midtrans.';

        return redirect()->route('payment.show', ['tipe' => 'produk', 'pesanan' => $pesanan->id])
            ->with('status', $pesanSukses);
    }

    private function pesanError(\Throwable $e): string
    {
        return $e instanceof \RuntimeException
            ? $e->getMessage()
            : 'Gagal membuat token pembayaran Midtrans. Silakan coba "Coba Bayar Ulang".';
    }
}
