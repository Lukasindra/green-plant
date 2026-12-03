<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\Pengaturan;
use App\Models\PesananProduk;
use App\Models\Produk;
use App\Models\Voucher;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VoucherTest extends TestCase
{
    use RefreshDatabase;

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
