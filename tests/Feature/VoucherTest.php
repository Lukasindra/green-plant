<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\Jasa;
use App\Models\Pengaturan;
use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Models\Produk;
use App\Models\Voucher;
use App\Services\JadwalJasa;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VoucherTest extends TestCase
{
    use RefreshDatabase;

    public function test_item_midtrans_voucher_menjumlahkan_produk_ongkir_dan_diskon(): void
    {
        $item = MidtransService::itemDetails([
            ['id' => 'produk-1', 'nama' => str_repeat('a', 75), 'harga' => 45000, 'qty' => 2],
        ], ongkir: 15000, diskon: 10000);
        $this->assertSame(95000, array_sum(array_map(fn ($baris) => $baris['price'] * $baris['quantity'], $item)));
        $this->assertSame(-10000, collect($item)->firstWhere('id', 'voucher')['price']);
        $this->assertLessThanOrEqual(50, mb_strlen($item[0]['name']));
    }

    public function test_admin_voucher_mendapat_503_saat_tabel_belum_tersedia(): void
    {
        $this->seed();
        Schema::dropIfExists('voucher_pemakaian');
        $this->actingAs(Akun::where('role', 'admin')->sole())->get(route('admin.voucher.index'))->assertStatus(503);
        Schema::dropIfExists('voucher');
        $this->put(route('admin.voucher.update', 1), [])->assertStatus(503);
        $this->delete(route('admin.voucher.destroy', 1))->assertStatus(503);
    }

    public function test_voucher_jasa_mengurangi_tagihan_dan_kuota_kembali_saat_batal(): void
    {
        $this->seed();
        $akun = Akun::where('role', 'customer')->sole();
        $jasa = Jasa::query()->firstOrFail();
        $voucher = Voucher::create(['kode' => 'JASAHEMAT', 'tipe' => 'nominal', 'nilai' => 10000, 'kuota' => 1]);
        $this->partialMock(MidtransService::class, function ($mock) use ($jasa): void {
            $mock->shouldReceive('snapToken')->once()->withArgs(fn ($id, $total, $item): bool => $total === $jasa->harga - 10000
                && collect($item)->sum(fn ($baris) => $baris['price'] * $baris['quantity']) === $total)
                ->andReturn('snapshot-token-uji');
            $mock->shouldReceive('status')->once()->andReturn(['transaction_status' => 'expire']);
        });
        $this->actingAs($akun)->post(route('jasa.pesan', $jasa), [
            'qty' => 1, 'jadwal' => now(JadwalJasa::ZONA)->addDay()->setTime(10, 0)->format('Y-m-d\TH:i'),
            'alamat_lokasi' => 'Jl. Hijau', 'voucher' => 'JASAHEMAT',
        ])->assertSessionHas('status');
        $pesanan = PesananJasa::query()->sole();
        $this->assertSame(10000, $pesanan->diskon_voucher);
        $this->assertSame($jasa->harga - 10000, $pesanan->total_bayar);
        $this->assertDatabaseHas('voucher_pemakaian', ['voucher_id' => $voucher->id, 'tipe_pesanan' => 'jasa', 'pesanan_id' => $pesanan->id]);
        $this->post(route('pesanan-jasa.batalkan', $pesanan))->assertSessionHas('status');
        $this->assertSame(0, (int) $voucher->fresh()->terpakai);
        $this->assertNotNull($voucher->pemakaian()->sole()->dibatalkan_pada);
    }

    public function test_voucher_jasa_nol_rupiah_tidak_memanggil_midtrans(): void
    {
        $this->seed();
        $jasa = Jasa::query()->firstOrFail();
        Voucher::create(['kode' => 'GRATISJASA', 'tipe' => 'persen', 'nilai' => 100]);
        $this->partialMock(MidtransService::class, fn ($mock) => $mock->shouldNotReceive('snapToken'));
        Http::fake();
        $this->actingAs(Akun::where('role', 'customer')->sole())->post(route('jasa.pesan', $jasa), [
            'qty' => 1, 'jadwal' => now(JadwalJasa::ZONA)->addDay()->setTime(10, 0)->format('Y-m-d\TH:i'),
            'alamat_lokasi' => 'Jl. Hijau', 'voucher' => 'GRATISJASA', 'payment_provider' => 'bca',
        ])->assertSessionHas('status');
        $pesanan = PesananJasa::query()->sole();
        $this->assertSame(0, $pesanan->total_bayar);
        $this->assertTrue($pesanan->sudahLunas());
        Http::assertNothingSent();
    }

    public function test_dua_ringkasan_untuk_kuota_terakhir_hanya_mengizinkan_satu_pesanan(): void
    {
        $this->seed();
        $akun = Akun::where('role', 'customer')->sole();
        $admin = Akun::where('role', 'admin')->sole();
        $pembeliLain = Akun::forceCreate(['role' => 'customer', 'nama' => 'Pembeli kedua', 'email' => 'kedua@example.test', 'password' => 'password']);
        $pembeliLain->customer()->create();
        $produk = Produk::query()->firstOrFail();
        $this->actingAs($admin)->post(route('admin.voucher.store'), [
            'kode' => 'terakhir', 'tipe' => 'persen', 'nilai' => 10,
            'kuota' => 1, 'min_belanja' => 50000, 'aktif' => 1, 'sekali_per_akun' => 0,
        ])->assertRedirect()->assertSessionHas('status');
        $voucher = Voucher::where('kode', 'TERAKHIR')->sole();
        $this->get(route('admin.voucher.index', ['edit' => $voucher->id]))->assertOk()->assertSee('Edit voucher');

        $get = route('checkout.langsung', ['produk' => $produk, 'voucher' => 'TERAKHIR']);
        $post = route('checkout.langsung.store', $produk);
        $ringkasanPertama = $this->actingAs($akun)->get($get)->assertOk()->viewData('ringkasan');
        $ringkasanKedua = $this->actingAs($pembeliLain)->get($get)->assertOk()->viewData('ringkasan');
        $data = ['alamat_pengiriman' => 'Jl. Hijau', 'qty' => 1, 'voucher' => 'TERAKHIR'];

        $this->actingAs($akun)->post($post, [...$data, 'ringkasan' => $ringkasanPertama])->assertRedirect()->assertSessionHas('status');
        $this->actingAs($pembeliLain)->post($post, [...$data, 'ringkasan' => $ringkasanKedua])->assertSessionHasErrors('voucher');
        $this->assertDatabaseCount('voucher_pemakaian', 1);
        $this->assertDatabaseCount('pesanan_produk', 1);
        $this->actingAs($admin)->delete(route('admin.voucher.destroy', $voucher))->assertSessionHas('error');
    }

    public function test_checkout_memvalidasi_ringkasan_kuota_dan_mengembalikan_kuota_saat_dibatalkan(): void
    {
        $this->seed();
        $akun = Akun::where('role', 'customer')->sole();
        $produk = Produk::query()->firstOrFail();
        $voucher = Voucher::create(['kode' => 'HEMAT', 'tipe' => 'nominal', 'nilai' => 10000, 'kuota' => 1]);
        $this->actingAs($akun)->withSession(['cart' => [$produk->id => 1]]);
        $ringkasan = $this->get(route('checkout.index', ['voucher' => 'hemat']))->assertOk()->assertSee('Rp 10.000')->viewData('ringkasan');
        $data = ['alamat_pengiriman' => 'Jl. Hijau', 'voucher' => 'HEMAT', 'ringkasan' => $ringkasan];

        $voucher->update(['nilai' => 15000]);
        $this->post(route('checkout.store'), $data)->assertSessionHas('error');
        $this->assertDatabaseCount('pesanan_produk', 0);

        $voucher->update(['nilai' => 10000]);
        $this->post(route('checkout.store'), $data)->assertRedirect()->assertSessionHas('status');
        $pesanan = PesananProduk::query()->sole();
        $this->assertSame(10000, (int) $pesanan->diskon_voucher);
        $this->assertSame($produk->harga + $pesanan->ongkir - 10000, $pesanan->total_bayar);
        $this->assertSame(1, (int) $voucher->fresh()->terpakai);
        $this->get(route('pesanan.invoice', $pesanan))->assertOk()->assertSee('Potongan voucher');
        $this->get(route('checkout.langsung', ['produk' => $produk, 'voucher' => 'HEMAT']))->assertSee('Kuota voucher sudah habis.');

        $this->partialMock(MidtransService::class, function ($mock): void {
            $mock->shouldReceive('status')->once()->andReturn(['transaction_status' => 'expire']);
        });
        $this->post(route('pesanan.batalkan', $pesanan))->assertRedirect()->assertSessionHas('status');
        $this->assertSame(0, (int) $voucher->fresh()->terpakai);
        $this->assertNotNull($voucher->pemakaian()->sole()->dibatalkan_pada);
    }

    public function test_checkout_langsung_nol_rupiah_menyelesaikan_pesanan_tanpa_memanggil_midtrans(): void
    {
        $this->seed();
        $akun = Akun::where('role', 'customer')->sole();
        $produk = Produk::query()->firstOrFail();
        Pengaturan::updateOrCreate(['kunci' => 'ongkir'], ['nilai' => '0']);
        Voucher::create(['kode' => 'GRATIS', 'tipe' => 'persen', 'nilai' => 100]);
        Http::preventStrayRequests();
        Http::fake();

        $this->actingAs($akun)->kirimCheckoutProduk('Jl. Hijau', ['voucher' => 'GRATIS', 'qty' => 1, 'payment_provider' => 'bca'], $produk->id)->assertRedirect();
        $pesanan = PesananProduk::query()->sole();
        $this->assertSame(0, $pesanan->total_bayar);
        $this->assertSame('paid', $pesanan->status_pembayaran);
        $this->assertSame($produk->stok - 1, $produk->fresh()->stok);
        Http::assertNothingSent();
    }
}
