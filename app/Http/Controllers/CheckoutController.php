<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\DetailPesananProduk;
use App\Models\PesananProduk;
use App\Models\Produk;
use App\Services\MidtransService;
use App\Services\PembayaranService;
use App\Support\Toko;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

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

    /** Ambil daftar ID produk terpilih dari request (null = semua isi keranjang). */
    private function ambilTerpilih(Request $request): ?array
    {
        if (! $request->has('produk_ids')) {
            return null;
        }

        return array_values(array_unique(array_filter(
            array_map('intval', (array) $request->input('produk_ids', [])),
            fn (int $id) => $id > 0
        )));
    }

    private function customerAtauTolak()
    {
        /** @var Akun $akun */
        $akun     = Auth::user();
        $customer = $akun->customer;
        abort_if(! $customer, 403, 'Checkout hanya untuk akun customer.');

        return $customer;
    }

    public function index(Request $request)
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

        $ongkir = Toko::ongkir();

        return view('checkout.index', [
            'baris'          => $baris,
            'subtotal'       => $subtotal,
            'ongkir'         => $ongkir,
            'total'          => $subtotal + $ongkir,
            'alamat'         => $customer->alamat,
            'produkTerpilih' => $terpilih,
        ]);
    }

    public function langsung(Request $request, Produk $produk)
    {
        $customer = $this->customerAtauTolak();

        $qty = max(1, min(1000, (int) $request->query('qty', 1)));

        if ($produk->stok < 1 || $produk->stok < $qty) {
            return redirect()->route('produk.show', $produk)
                ->with('error', "Stok {$produk->nama} tidak mencukupi.");
        }

        $subtotal = $produk->harga * $qty;
        $ongkir   = Toko::ongkir();

        return view('checkout.index', [
            'baris'        => [['produk' => $produk, 'qty' => $qty, 'subtotal' => $subtotal]],
            'subtotal'     => $subtotal,
            'ongkir'       => $ongkir,
            'total'        => $subtotal + $ongkir,
            'alamat'       => $customer->alamat,
            'langsung'     => true,
            'qtyLangsung'  => $qty,
            'formAction'   => route('checkout.langsung.store', $produk),
        ]);
    }

    public function store(Request $request)
    {
        $customer = $this->customerAtauTolak();

        $data = $request->validate([
            'alamat_pengiriman' => ['required', 'string', 'max:500'],
            'produk_ids'        => ['nullable', 'array'],
            'produk_ids.*'      => ['integer'],
        ], [
            'alamat_pengiriman.required' => 'Alamat pengiriman wajib diisi.',
        ]);

        $terpilih = $this->ambilTerpilih($request);
        [$baris, $subtotal] = $this->hitungKeranjang($terpilih);

        if (empty($baris)) {
            $pesan = $terpilih !== null
                ? 'Pilih minimal satu produk di keranjang untuk checkout.'
                : 'Keranjang Anda masih kosong.';

            return redirect()->route('keranjang.index')->with('error', $pesan);
        }

        // Cek stok terakhir sebelum pesanan dibuat
        foreach ($baris as $b) {
            if ($b['produk']->stok < $b['qty']) {
                return redirect()->route('keranjang.index')
                    ->with('error', "Stok {$b['produk']->nama} tidak mencukupi.");
            }
        }

        $idsDibeli = array_map(fn ($b) => (int) $b['produk']->id, $baris);

        return $this->prosesCheckout($customer, $data['alamat_pengiriman'], $baris, $subtotal, $idsDibeli);
    }

    public function storeLangsung(Request $request, Produk $produk)
    {
        $customer = $this->customerAtauTolak();

        $data = $request->validate([
            'alamat_pengiriman' => ['required', 'string', 'max:500'],
            'qty'               => ['required', 'integer', 'min:1', 'max:1000'],
        ], [
            'alamat_pengiriman.required' => 'Alamat pengiriman wajib diisi.',
            'qty.required'               => 'Jumlah pembelian wajib diisi.',
            'qty.min'                    => 'Jumlah pembelian minimal 1.',
        ]);

        $qty = (int) $data['qty'];

        if ($produk->stok < $qty) {
            return redirect()->route('produk.show', $produk)
                ->with('error', "Stok {$produk->nama} tidak mencukupi.");
        }

        $subtotal = $produk->harga * $qty;
        $baris    = [['produk' => $produk, 'qty' => $qty, 'subtotal' => $subtotal]];

        // Checkout langsung tidak menghapus isi keranjang yang sudah ada.
        return $this->prosesCheckout($customer, $data['alamat_pengiriman'], $baris, $subtotal, []);
    }

    private function prosesCheckout($customer, string $alamatPengiriman, array $baris, int $subtotal, array $hapusDariKeranjang)
    {
        $ongkir = Toko::ongkir();

        // Satu record pesanan (status unpaid) + Snap token; stok dipotong setelah Midtrans sukses.
        $pesanan = DB::transaction(function () use ($customer, $alamatPengiriman, $baris, $subtotal, $ongkir) {
            $punyaStatusPesanan = Schema::hasColumn('pesanan_produk', 'status_pesanan');

            $pesanan = new PesananProduk([
                'kode'              => 'PRD-' . now()->format('ymd') . '-' . strtoupper(Str::random(4)),
                'customer_id'       => $customer->id,
                'tanggal_pesan'     => now()->toDateString(),
                'alamat_pengiriman' => $alamatPengiriman,
            ]);
            $pesanan->invoice_number = $pesanan->buatInvoiceNumber();
            $pesanan->ongkir         = $ongkir;
            $pesanan->total_bayar    = $subtotal + $ongkir;
            $pesanan->status_pembayaran = PesananProduk::STATUS_UNPAID;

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

            return $pesanan;
        });

        // Order sudah sah tersimpan: hapus hanya produk yang di-checkout dari keranjang.
        if (! empty($hapusDariKeranjang)) {
            $cart = session('cart', []);
            foreach ($hapusDariKeranjang as $idHapus) {
                unset($cart[$idHapus], $cart[(string) $idHapus]);
            }

            if (empty($cart)) {
                session()->forget('cart');
            } else {
                session(['cart' => $cart]);
            }
        }

        /** @var Akun $akun */
        $akun = Auth::user();

        try {
            $orderId = $pesanan->invoice_number;   // order_id awal = invoice_number
            $token   = app(MidtransService::class)->snapToken(
                $orderId,
                (int) $pesanan->total_bayar,
                MidtransService::itemDetails(
                    collect($baris)->map(fn($b) => [
                        'id'    => 'produk-' . $b['produk']->id,
                        'nama'  => $b['produk']->nama,
                        'harga' => $b['produk']->harga,
                        'qty'   => $b['qty'],
                    ]),
                    $ongkir
                ),
                [
                    'nama'  => $akun->nama,
                    'email' => $akun->email,
                    'no_hp' => $akun->no_hp,
                ]
            );

            // Simpan token + order_id Midtrans (dipakai untuk cek status/webhook).
            app(PembayaranService::class)->simpanToken($pesanan, $orderId, $token);
        } catch (\Throwable $e) {
            // Pesanan tetap tersimpan (unpaid, token kosong); user bisa memakai "Coba Bayar Ulang".
            report($e);

            return redirect()->route('payment.show', ['tipe' => 'produk', 'pesanan' => $pesanan->id])
                ->with('error', $this->pesanError($e));
        }

        return redirect()->route('payment.show', ['tipe' => 'produk', 'pesanan' => $pesanan->id])
            ->with('status', 'Pesanan berhasil dibuat. Selesaikan pembayaran pada jendela yang terbuka.');
    }

    private function pesanError(\Throwable $e): string
    {
        return $e instanceof \RuntimeException
            ? $e->getMessage()
            : 'Gagal membuat token pembayaran Midtrans. Silakan coba "Coba Bayar Ulang".';
    }
}
