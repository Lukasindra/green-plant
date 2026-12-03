<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\PesananProduk;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CheckoutLangsungTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('akun', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('no_hp')->nullable();
            $table->string('role');
            $table->string('remember_token')->nullable();
        });

        Schema::create('customer', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('akun_id');
            $table->string('alamat')->nullable();
        });

        Schema::create('kategori', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
            $table->string('tipe');
        });

        Schema::create('produk', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('kategori_id')->nullable();
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('harga');
            $table->unsignedInteger('stok');
            $table->string('foto')->nullable();
        });

        Schema::create('produk_favorit', function (Blueprint $table): void {
            $table->unsignedBigInteger('akun_id');
            $table->unsignedBigInteger('produk_id');
            $table->timestamps();
        });

        Schema::create('pesanan_produk', function (Blueprint $table): void {
            $table->id();
            $table->string('kode')->unique();
            $table->string('invoice_number')->nullable()->unique();
            $table->string('midtrans_order_id')->nullable();
            $table->string('midtrans_transaction_id')->nullable();
            $table->string('midtrans_payment_type')->nullable();
            $table->string('snap_token')->nullable();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->unsignedBigInteger('kurir_id')->nullable();
            $table->date('tanggal_pesan');
            $table->date('tanggal_bayar')->nullable();
            $table->date('tanggal_kirim')->nullable();
            $table->string('metode_pembayaran')->nullable();
            $table->string('alamat_pengiriman');
            $table->unsignedInteger('total_bayar')->default(0);
            $table->unsignedInteger('ongkir')->default(0);
            $table->string('status_pembayaran')->default('unpaid');
            $table->string('status_pesanan')->default('menunggu_pembayaran');
            $table->string('bukti_bayar')->nullable();
        });

        Schema::create('detail_pesanan_produk', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pesanan_produk_id');
            $table->unsignedBigInteger('produk_id')->nullable();
            $table->unsignedInteger('qty')->default(1);
            $table->unsignedInteger('harga')->default(0);
            $table->unsignedInteger('subtotal')->default(0);
        });
    }

    public function test_tamu_diarahkan_ke_login_saat_checkout_langsung(): void
    {
        $produkId = $this->buatProduk('Monstera', 100000, 5);

        $this->get(route('checkout.langsung', ['produk' => $produkId, 'qty' => 2]))
            ->assertRedirect(route('login'));
    }

    public function test_halaman_detail_produk_menampilkan_tombol_beli_sekarang(): void
    {
        $produkId = $this->buatProduk('Monstera', 100000, 5);

        $this->get(route('produk.show', $produkId))
            ->assertOk()
            ->assertSee('Beli Sekarang')
            ->assertSee('Tambah ke Keranjang');
    }

    public function test_customer_dapat_membuka_halaman_checkout_langsung(): void
    {
        [, $akun] = $this->buatCustomer('Budi Santoso');
        $produkId = $this->buatProduk('Palem Kuning', 75000, 10);

        $this->actingAs($akun)
            ->get(route('checkout.langsung', ['produk' => $produkId, 'qty' => 2]))
            ->assertOk()
            ->assertSee('Checkout Langsung')
            ->assertSee('Palem Kuning')
            ->assertSee('×2')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('150.000');
    }

    public function test_checkout_langsung_menolak_jika_stok_tidak_cukup(): void
    {
        [, $akun] = $this->buatCustomer('Citra Dewi');
        $produkId = $this->buatProduk('Bonsai Mini', 200000, 2);

        $this->actingAs($akun)
            ->get(route('checkout.langsung', ['produk' => $produkId, 'qty' => 5]))
            ->assertRedirect(route('produk.show', $produkId))
            ->assertSessionHas('error');

        $this->actingAs($akun)
            ->post(route('checkout.langsung.store', $produkId), [
                'alamat_pengiriman' => 'Jl. Melati No. 10',
                'qty' => 5,
            ])
            ->assertRedirect(route('produk.show', $produkId))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('pesanan_produk', 0);
    }

    public function test_checkout_langsung_membuat_pesanan_midtrans_tanpa_menghapus_keranjang(): void
    {
        [, $akun] = $this->buatCustomer('Dina Rahma');
        $produkKeranjang = $this->buatProduk('Kaktus', 30000, 8);
        $produkLangsung = $this->buatProduk('Anggrek Bulan', 120000, 5);

        $response = $this->withSession(['cart' => [$produkKeranjang => 2]])
            ->actingAs($akun)
            ->kirimCheckoutProduk('Jl. Mawar No. 9', ['qty' => 2], $produkLangsung);

        $pesanan = PesananProduk::query()->firstOrFail();

        $response->assertRedirect(route('payment.show', ['tipe' => 'produk', 'pesanan' => $pesanan->id]))
            ->assertSessionHas('status');

        // Total = (120.000 * 2) + ongkir default (15.000) = 255.000
        $this->assertSame(255000, $pesanan->total_bayar);
        $this->assertSame('unpaid', $pesanan->status_pembayaran);
        $this->assertNotNull($pesanan->snap_token);

        // Detail hanya berisi produk yang di-checkout langsung
        $this->assertDatabaseCount('detail_pesanan_produk', 1);
        $this->assertDatabaseHas('detail_pesanan_produk', [
            'pesanan_produk_id' => $pesanan->id,
            'produk_id' => $produkLangsung,
            'qty' => 2,
            'harga' => 120000,
            'subtotal' => 240000,
        ]);

        // Isi keranjang lama tetap utuh
        $this->assertSame([$produkKeranjang => 2], session('cart'));
    }

    public function test_admin_tidak_boleh_melakukan_checkout_langsung(): void
    {
        $admin = new Akun([
            'nama' => 'Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('password'),
        ]);
        $admin->role = 'admin';
        $admin->save();

        $produkId = $this->buatProduk('Monstera', 100000, 5);

        $this->actingAs($admin)
            ->get(route('checkout.langsung', $produkId))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('info');

        $admin->forceFill(['role' => 'kurir'])->save();
        $this->actingAs($admin)->get(route('pesanan.index'))
            ->assertRedirect(route('kurir.index'))
            ->assertSessionHas('info');
    }

    public function test_checkout_sebagian_produk_dari_keranjang_menyisakan_produk_lain(): void
    {
        [, $akun] = $this->buatCustomer('Eko Prasetyo');
        $produkA = $this->buatProduk('Monstera', 100000, 5);
        $produkB = $this->buatProduk('Sansevieria', 45000, 8);

        // Buka halaman checkout hanya untuk produkA
        $this->withSession(['cart' => [$produkA => 1, $produkB => 3]])
            ->actingAs($akun)
            ->get(route('checkout.index', ['produk_ids' => [$produkA]]))
            ->assertOk()
            ->assertSee('Monstera')
            ->assertDontSee('Sansevieria');

        // Submit checkout hanya untuk produkA
        $response = $this->withSession(['cart' => [$produkA => 1, $produkB => 3]])
            ->actingAs($akun)
            ->kirimCheckoutProduk('Jl. Flamboyan No. 3', ['produk_ids' => [$produkA]]);

        $pesanan = PesananProduk::query()->firstOrFail();

        $response->assertRedirect(route('payment.show', ['tipe' => 'produk', 'pesanan' => $pesanan->id]));

        // Total = 100.000 + ongkir 15.000 = 115.000
        $this->assertSame(115000, $pesanan->total_bayar);
        $this->assertDatabaseCount('detail_pesanan_produk', 1);
        $this->assertDatabaseHas('detail_pesanan_produk', [
            'pesanan_produk_id' => $pesanan->id,
            'produk_id' => $produkA,
            'qty' => 1,
        ]);

        // Produk B tetap tersimpan di keranjang
        $this->assertSame([$produkB => 3], session('cart'));
    }

    public function test_checkout_keranjang_tanpa_produk_valid_terpilih_ditolak(): void
    {
        [, $akun] = $this->buatCustomer('Fani Lestari');
        $produkA = $this->buatProduk('Monstera', 100000, 5);

        $this->withSession(['cart' => [$produkA => 1]])
            ->actingAs($akun)
            ->get(route('checkout.index', ['produk_ids' => [99999]]))
            ->assertRedirect(route('keranjang.index'))
            ->assertSessionHas('error');
    }

    public function test_checkout_sebagian_meminta_konfirmasi_ulang_saat_rincian_berubah_dengan_total_sama(): void
    {
        [, $akun] = $this->buatCustomer('Eko Prasetyo');
        $produkA = $this->buatProduk('Monstera', 100000, 5);
        $produkB = $this->buatProduk('Sansevieria', 45000, 8);
        $pilihan = ['produk_ids' => [$produkA]];
        $alamat = 'Jl. Flamboyan No. 3';
        $url = route('checkout.index', $pilihan);
        $ringkasan = $this->actingAs($akun)->withSession(['cart' => [$produkA => 1, $produkB => 3]])
            ->get($url)->assertOk()->assertViewHas('total', 115000)->viewData('ringkasan');
        $this->withCookie(config('session.cookie'), session()->getId());

        DB::table('produk')->where('id', $produkA)->update(['harga' => 50000]);
        $this->post(route('keranjang.ubah'), ['produk_id' => $produkA, 'aksi' => 'tambah'])
            ->assertSessionHas('cart.'.$produkA, 2);
        $this->post(route('checkout.store'), $pilihan + [
            'alamat_pengiriman' => $alamat,
            'ringkasan' => $ringkasan,
        ])
            ->assertRedirect($url)->assertSessionHas('error')->assertSessionHasInput('alamat_pengiriman', $alamat);

        $this->assertDatabaseCount('pesanan_produk', 0);
        $halaman = $this->get($url)->assertOk()->assertViewHas('total', 115000);
        $this->assertSame(2, $halaman->viewData('baris')[0]['qty']);
        $halaman->assertSee($alamat)->assertDontSee('Sansevieria');
        $this->kirimCheckoutProduk($alamat, $pilihan)->assertRedirectContains('pembayaran/');
        $this->assertDatabaseHas('detail_pesanan_produk', ['produk_id' => $produkA, 'qty' => 2, 'harga' => 50000]);
        $this->assertSame([$produkB => 3], session('cart'));
    }

    public function test_checkout_langsung_meminta_konfirmasi_ulang_saat_ongkir_berubah(): void
    {
        [, $akun] = $this->buatCustomer('Fani Lestari');
        $produk = $this->buatProduk('Monstera', 100000, 5);
        $url = route('checkout.langsung', ['produk' => $produk, 'qty' => 2]);
        $alamat = 'Jl. Melati No. 10';
        $ringkasan = $this->actingAs($akun)->get($url)->assertOk()->viewData('ringkasan');

        config(['toko.ongkir' => 25000]);
        $this->post(route('checkout.langsung.store', $produk), [
            'alamat_pengiriman' => $alamat,
            'qty' => 2,
            'ringkasan' => $ringkasan,
        ])->assertRedirect($url)->assertSessionHas('error');

        $this->assertDatabaseCount('pesanan_produk', 0);
        $this->kirimCheckoutProduk($alamat, ['qty' => 2], $produk)->assertRedirectContains('pembayaran/');
        $this->assertDatabaseHas('pesanan_produk', ['ongkir' => 25000, 'total_bayar' => 225000]);
    }

    public function test_checkout_keranjang_tanpa_centang_tidak_membeli_semua_produk(): void
    {
        [, $akun] = $this->buatCustomer('Tamu Keranjang');
        $produk = $this->buatProduk('Monstera', 100000, 5);

        $this->withSession(['cart' => [$produk => 1]])->actingAs($akun)
            ->get(route('checkout.index', ['pilihan' => 1]))
            ->assertRedirect(route('keranjang.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('pesanan_produk', 0);
    }

    private function buatCustomer(string $nama): array
    {
        $akun = new Akun([
            'nama' => $nama,
            'email' => strtolower(str_replace(' ', '.', $nama)).'.'.uniqid().'@example.test',
            'password' => Hash::make('password'),
        ]);
        $akun->role = 'customer';
        $akun->save();

        $customerId = DB::table('customer')->insertGetId([
            'akun_id' => $akun->id,
            'alamat' => 'Jl. Anggrek No. 1',
        ]);

        return [$customerId, $akun];
    }

    private function buatProduk(string $nama, int $harga, int $stok): int
    {
        return DB::table('produk')->insertGetId([
            'nama' => $nama,
            'harga' => $harga,
            'stok' => $stok,
        ]);
    }
}
