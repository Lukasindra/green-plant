<?php

namespace App\Http\Controllers;

use App\Exceptions\StokTidakCukup;
use App\Models\Akun;
use App\Models\AlamatCustomer;
use App\Models\Customer;
use App\Models\DetailPesananProduk;
use App\Models\PesananProduk;
use App\Models\Produk;
use App\Services\MidtransCoreService;
use App\Services\MidtransService;
use App\Services\PembayaranService;
use App\Services\ReservasiStokService;
use App\Services\VoucherService;
use App\Support\CatatanPesanan;
use App\Support\PemberitahuanPesanan;
use App\Support\SkemaCache;
use App\Support\Toko;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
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

        $baris = [];
        $subtotal = 0;

        foreach ($cart as $id => $qty) {
            $p = $produk->get($id);
            if (! $p) {
                continue;
            }
            $qty = (int) $qty;
            $sub = $p->harga * $qty;
            $baris[] = ['produk' => $p, 'qty' => $qty, 'subtotal' => $sub];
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
        $akun = Auth::user();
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
        $tawaran = $this->tawaranUntukTampilan($request, $customer, $subtotal);

        return view('checkout.index', [
            ...$tawaran,
            'baris' => $baris,
            'subtotal' => $subtotal,
            'ongkir' => $ongkir,
            'total' => $subtotal + $ongkir - $tawaran['diskon'],
            'alamat' => $customer->alamat,
            'alamatTersimpan' => AlamatCustomer::daftar($customer),
            'produkTerpilih' => $terpilih,
            'ringkasan' => $this->tandaRingkasan($customer, $baris, $ongkir, $tawaran['voucher']?->id, $tawaran['diskon']),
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
        $ongkir = Toko::ongkir();
        $baris = [['produk' => $produk, 'qty' => $qty, 'subtotal' => $subtotal]];
        $tawaran = $this->tawaranUntukTampilan($request, $customer, $subtotal);

        return view('checkout.index', [
            ...$tawaran,
            'baris' => $baris,
            'subtotal' => $subtotal,
            'ongkir' => $ongkir,
            'total' => $subtotal + $ongkir - $tawaran['diskon'],
            'alamat' => $customer->alamat,
            'alamatTersimpan' => AlamatCustomer::daftar($customer),
            'langsung' => true,
            'qtyLangsung' => $qty,
            'formAction' => route('checkout.langsung.store', $produk),
            'ringkasan' => $this->tandaRingkasan($customer, $baris, $ongkir, $tawaran['voucher']?->id, $tawaran['diskon']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = $this->customerAtauTolak();

        $data = $request->validate([
            'alamat_pengiriman' => ['nullable', 'required_without:alamat_id', 'string', 'max:500'],
            'alamat_id' => ['nullable', 'integer', 'min:1'],
            'simpan_alamat' => ['nullable', 'boolean'],
            'label_alamat' => ['nullable', 'string', 'max:50'],
            'voucher' => ['nullable', 'string', 'max:40'],
            'payment_provider' => ['nullable', 'string', 'in:'.implode(',', MidtransCoreService::PROVIDERS)],
        ], [
            'alamat_pengiriman.required' => 'Alamat pengiriman wajib diisi.',
            'alamat_pengiriman.required_without' => 'Alamat pengiriman wajib diisi.',
            'payment_provider.in' => 'Metode pembayaran yang dipilih tidak valid.',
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
        $kodeVoucher = $data['voucher'] ?? null;
        $tawaran = app(VoucherService::class)->tawaran($customer, $kodeVoucher, $subtotal);
        if (! $this->ringkasanSesuai($request, $customer, $baris, $ongkir, $tawaran['voucher']?->id, $tawaran['diskon'])) {
            return redirect()->route('checkout.index', array_filter(['produk_ids' => $terpilih, 'voucher' => $kodeVoucher]))
                ->with('error', 'Ringkasan pesanan perlu dikonfirmasi ulang. Periksa jumlah, harga, dan ongkir sebelum melanjutkan.')
                ->withInput($request->only(['alamat_pengiriman', 'alamat_id', 'simpan_alamat', 'label_alamat']));
        }

        $idsDibeli = array_map(fn ($b) => (int) $b['produk']->id, $baris);

        [$alamat, $alamatBaru] = $this->pilihAlamat($customer, $data);

        return $this->prosesCheckout($customer, $alamat, $alamatBaru, $baris, $subtotal, $ongkir, $idsDibeli, $data['payment_provider'] ?? null, $kodeVoucher, $request->input('ringkasan'));
    }

    public function storeLangsung(Request $request, Produk $produk): RedirectResponse
    {
        $customer = $this->customerAtauTolak();

        $data = $request->validate([
            'alamat_pengiriman' => ['nullable', 'required_without:alamat_id', 'string', 'max:500'],
            'alamat_id' => ['nullable', 'integer', 'min:1'],
            'simpan_alamat' => ['nullable', 'boolean'],
            'label_alamat' => ['nullable', 'string', 'max:50'],
            'voucher' => ['nullable', 'string', 'max:40'],
            'qty' => ['required', 'integer', 'min:1', 'max:1000'],
            'payment_provider' => ['nullable', 'string', 'in:'.implode(',', MidtransCoreService::PROVIDERS)],
        ], [
            'alamat_pengiriman.required' => 'Alamat pengiriman wajib diisi.',
            'alamat_pengiriman.required_without' => 'Alamat pengiriman wajib diisi.',
            'qty.required' => 'Jumlah pembelian wajib diisi.',
            'qty.min' => 'Jumlah pembelian minimal 1.',
            'payment_provider.in' => 'Metode pembayaran yang dipilih tidak valid.',
        ]);

        $qty = (int) $data['qty'];

        if ($produk->stok < $qty) {
            return redirect()->route('produk.show', $produk)
                ->with('error', "Stok {$produk->nama} tidak mencukupi.");
        }

        $subtotal = $produk->harga * $qty;
        $baris = [['produk' => $produk, 'qty' => $qty, 'subtotal' => $subtotal]];
        $ongkir = Toko::ongkir();
        $kodeVoucher = $data['voucher'] ?? null;
        $tawaran = app(VoucherService::class)->tawaran($customer, $kodeVoucher, $subtotal);
        if (! $this->ringkasanSesuai($request, $customer, $baris, $ongkir, $tawaran['voucher']?->id, $tawaran['diskon'])) {
            return redirect()->route('checkout.langsung', array_filter(['produk' => $produk, 'qty' => $qty, 'voucher' => $kodeVoucher]))
                ->with('error', 'Ringkasan pesanan perlu dikonfirmasi ulang. Periksa jumlah, harga, dan ongkir sebelum melanjutkan.')
                ->withInput($request->only(['alamat_pengiriman', 'alamat_id', 'simpan_alamat', 'label_alamat']));
        }

        // Checkout langsung tidak menghapus isi keranjang yang sudah ada.
        [$alamat, $alamatBaru] = $this->pilihAlamat($customer, $data);

        return $this->prosesCheckout($customer, $alamat, $alamatBaru, $baris, $subtotal, $ongkir, [], $data['payment_provider'] ?? null, $kodeVoucher, $request->input('ringkasan'));
    }

    /** @return array{string, ?array} */
    private function pilihAlamat(Customer $customer, array $data): array
    {
        if (filled($data['alamat_id'] ?? null)) {
            abort_unless(SkemaCache::adaTabel('alamat_customer'), 404);
            $alamat = $customer->alamatTersimpan()->findOrFail($data['alamat_id']);

            return [$alamat->ekspedisi(), null];
        }

        $alamat = $data['alamat_pengiriman'];
        if (empty($data['simpan_alamat'])) {
            return [$alamat, null];
        }

        if (! SkemaCache::adaTabel('alamat_customer') || mb_strlen($alamat) > 250) {
            throw ValidationException::withMessages(['alamat_pengiriman' => 'Alamat tersimpan dapat memuat hingga 250 karakter.']);
        }

        $dataAlamat = [
            'label' => $data['label_alamat'] ?? 'Alamat pengiriman',
            'nama_penerima' => $customer->akun->nama,
            'no_hp' => $customer->akun->no_hp,
            'alamat' => $alamat,
        ];

        return [(new AlamatCustomer($dataAlamat))->ekspedisi(), $dataAlamat];
    }

    private function tawaranUntukTampilan(Request $request, Customer $customer, int $subtotal): array
    {
        $input = $request->query('voucher');
        $kode = is_string($input) ? trim($input) : null;
        if ($kode !== null && mb_strlen($kode) > 40) {
            return ['voucher' => null, 'diskon' => 0, 'kodeVoucher' => mb_substr($kode, 0, 40), 'galatVoucher' => 'Kode voucher maksimal 40 karakter.'];
        }

        try {
            return [...app(VoucherService::class)->tawaran($customer, $kode, $subtotal), 'kodeVoucher' => $kode, 'galatVoucher' => null];
        } catch (ValidationException $e) {
            return ['voucher' => null, 'diskon' => 0, 'kodeVoucher' => $kode, 'galatVoucher' => $e->errors()['voucher'][0]];
        }
    }

    /** @param list<array{produk: Produk, qty: int, subtotal: int}> $baris */
    private function tandaRingkasan(Customer $customer, array $baris, int $ongkir, ?int $voucherId, int $diskon): string
    {
        $rincian = [];
        foreach ($baris as $item) {
            $rincian[$item['produk']->getKey()] = [$item['qty'], (int) $item['produk']->harga];
        }
        ksort($rincian);

        return hash_hmac('sha256', json_encode([$customer->getKey(), $ongkir, $rincian, $voucherId, $diskon], JSON_THROW_ON_ERROR), (string) config('app.key'));
    }

    /** @param list<array{produk: Produk, qty: int, subtotal: int}> $baris */
    private function ringkasanSesuai(Request $request, Customer $customer, array $baris, int $ongkir, ?int $voucherId, int $diskon): bool
    {
        $ringkasan = $request->input('ringkasan');

        return is_string($ringkasan) && hash_equals($this->tandaRingkasan($customer, $baris, $ongkir, $voucherId, $diskon), $ringkasan);
    }

    /**
     * @param  list<array{produk: Produk, qty: int, subtotal: int}>  $baris
     * @param  list<int>  $hapusDariKeranjang
     */
    private function prosesCheckout(Customer $customer, string $alamatPengiriman, ?array $alamatBaru, array $baris, int $subtotal, int $ongkir, array $hapusDariKeranjang, ?string $paymentProvider, ?string $kodeVoucher, string $ringkasan): RedirectResponse
    {
        // Satu record pesanan (status unpaid) + Snap token; stok fisik dipotong setelah
        // Midtrans sukses, tetapi stok sudah direservasi di sini agar tidak overselling.
        try {
            $pesanan = DB::transaction(function () use ($customer, $alamatPengiriman, $alamatBaru, $baris, $subtotal, $ongkir, $kodeVoucher, $ringkasan): PesananProduk {
                $layananVoucher = app(VoucherService::class);
                $tawaran = $layananVoucher->tawaran($customer, $kodeVoucher, $subtotal, kunci: true);
                $voucher = $tawaran['voucher'];
                $diskon = $tawaran['diskon'];
                if (! hash_equals($this->tandaRingkasan($customer, $baris, $ongkir, $voucher?->id, $diskon), $ringkasan)) {
                    throw ValidationException::withMessages(['voucher' => 'Potongan berubah. Terapkan ulang kode voucher.']);
                }
                $punyaStatusPesanan = Schema::hasColumn('pesanan_produk', 'status_pesanan');

                $pesanan = new PesananProduk([
                    'kode' => 'PRD-'.now()->format('ymd').'-'.strtoupper(Str::random(4)),
                    'customer_id' => $customer->id,
                    'tanggal_pesan' => now('Asia/Jakarta')->toDateString(),
                    'alamat_pengiriman' => $alamatPengiriman,
                ]);
                $pesanan->invoice_number = $pesanan->buatInvoiceNumber();
                $pesanan->ongkir = $ongkir;
                $pesanan->total_bayar = $subtotal + $ongkir - $diskon;
                if ($voucher !== null) {
                    $pesanan->diskon_voucher = $diskon;
                }
                $pesanan->status_pembayaran = PesananProduk::STATUS_UNPAID;
                $pesanan->aturBatasPembayaran();

                if ($punyaStatusPesanan) {
                    $pesanan->status_pesanan = 'menunggu_pembayaran';
                }

                $pesanan->save();

                if ($alamatBaru !== null) {
                    AlamatCustomer::simpan($customer, $alamatBaru);
                }

                foreach ($baris as $b) {
                    DetailPesananProduk::create([
                        'pesanan_produk_id' => $pesanan->id,
                        'produk_id' => $b['produk']->id,
                        'qty' => $b['qty'],
                        'harga' => $b['produk']->harga,   // harga saat transaksi
                        'subtotal' => $b['subtotal'],
                    ]);
                }

                // Tahan stok selama menunggu pembayaran. Bila stok sudah diambil
                // pembeli lain, transaksi di-rollback dan keranjang tidak dikosongkan.
                app(ReservasiStokService::class)->pesan($pesanan, $baris);
                if ($voucher !== null) {
                    $layananVoucher->pakai($voucher, $pesanan, $customer, $diskon);
                }
                if ($pesanan->total_bayar === 0) {
                    CatatanPesanan::catat($pesanan, 'dibuat', 'Pesanan dibuat dengan total Rp 0.');
                    DB::afterCommit(fn () => PemberitahuanPesanan::kirim($pesanan, 'dibuat', 'produk'));
                    app(PembayaranService::class)->tandaiLunas($pesanan, 'produk', 'Pesanan selesai dibayar dengan total Rp 0.');
                }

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

        if ($pesanan->total_bayar === 0) {
            return redirect()->route('pesanan.show', $pesanan)->with('status', 'Pesanan berhasil dibuat dengan total Rp 0.');
        }

        /** @var Akun $akun */
        $akun = Auth::user();

        CatatanPesanan::catat($pesanan, 'dibuat', 'Pesanan dibuat, menunggu pembayaran.');
        PemberitahuanPesanan::kirim($pesanan, 'dibuat', 'produk');

        $itemDetails = MidtransService::itemDetails(
            collect($baris)->map(fn ($b) => [
                'id' => 'produk-'.$b['produk']->id,
                'nama' => $b['produk']->nama,
                'harga' => $b['produk']->harga,
                'qty' => $b['qty'],
            ]),
            $ongkir,
            (int) $pesanan->diskon_voucher
        );
        $infoPelanggan = [
            'nama' => $akun->nama,
            'email' => $akun->email,
            'no_hp' => $akun->no_hp,
        ];

        try {
            app(PembayaranService::class)->buatAwal($pesanan, $paymentProvider, $itemDetails, $infoPelanggan);
        } catch (\Throwable $e) {
            // Pesanan tetap tersimpan (unpaid); user bisa memakai "Coba Bayar Ulang".
            report($e);

            $dipulihkan = app(PembayaranService::class)->rekonsiliasiSetelahGagal($pesanan);

            return redirect()->route('payment.show', ['tipe' => 'produk', 'pesanan' => $pesanan->id])
                ->with(
                    $dipulihkan ? 'status' : 'error',
                    $dipulihkan
                        ? 'Pembayaran sudah dibuat di Midtrans. Instruksi ditampilkan di bawah ini.'
                        : $this->pesanError($e)
                );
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
