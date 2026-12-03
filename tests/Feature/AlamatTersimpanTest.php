<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\AlamatCustomer;
use App\Models\PesananProduk;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlamatTersimpanTest extends TestCase
{
    use RefreshDatabase;

    public function test_alamat_utama_dipakai_di_checkout_dan_pesanan_menyimpan_snapshot(): void
    {
        $this->seed();
        $akun = Akun::where('role', 'customer')->sole();
        $produk = Produk::query()->firstOrFail();
        $data = [
            'label' => 'Rumah', 'nama_penerima' => 'Penerima Uji', 'no_hp' => '08123456789',
            'alamat_baru' => 'Jl. Hijau', 'kota' => 'Yogyakarta', 'kode_pos' => '55281',
        ];
        $this->actingAs($akun)->post(route('profil.alamat.store'), $data)->assertRedirect()->assertSessionHas('status');
        $this->post(route('profil.alamat.store'), [...$data, 'label' => 'Kantor', 'alamat_baru' => 'Jl. Kantor'])->assertRedirect();
        $rumah = AlamatCustomer::where('label', 'Rumah')->sole();
        $kantor = AlamatCustomer::where('label', 'Kantor')->sole();
        $this->assertTrue($rumah->utama);
        $this->assertFalse($kantor->utama);

        $this->put(route('profil.alamat.update', $rumah), [...$data, 'alamat_baru' => 'Jl. Hijau Baru'])->assertRedirect();
        $this->assertTrue($rumah->fresh()->utama);
        $this->get(route('checkout.langsung', $produk))->assertOk()->assertSee('Rumah');
        $this->kirimCheckoutProduk('Alamat manual', ['qty' => 1, 'alamat_id' => $rumah->id], $produk->id)->assertRedirect();
        $pesanan = PesananProduk::query()->sole();
        $this->assertSame("Penerima Uji\n08123456789\nJl. Hijau Baru\nYogyakarta 55281", $pesanan->alamat_pengiriman);

        $this->delete(route('profil.alamat.destroy', $rumah))->assertRedirect();
        $this->assertTrue($kantor->fresh()->utama);
        $this->assertStringContainsString('Jl. Hijau Baru', $pesanan->fresh()->alamat_pengiriman);
    }

    public function test_alamat_akun_lain_ditolak_dan_alamat_manual_bisa_disimpan(): void
    {
        $this->seed();
        $akun = Akun::where('role', 'customer')->sole();
        $lain = Akun::forceCreate(['role' => 'customer', 'nama' => 'Akun lain', 'email' => 'lain@example.test', 'password' => 'password']);
        $customerLain = $lain->customer()->create();
        $alamatLain = AlamatCustomer::simpan($customerLain, ['label' => 'Lain', 'alamat' => 'Pribadi', 'nama_penerima' => 'Akun lain']);
        $produk = Produk::query()->firstOrFail();

        $this->actingAs($akun)->delete(route('profil.alamat.destroy', $alamatLain))->assertNotFound();
        $this->kirimCheckoutProduk('Jl. Manual', ['qty' => 1, 'alamat_id' => $alamatLain->id], $produk->id)->assertNotFound();
        $this->assertDatabaseCount('pesanan_produk', 0);
        $this->kirimCheckoutProduk('Jl. Manual', ['qty' => 1, 'simpan_alamat' => 1, 'label_alamat' => 'Kebun'], $produk->id)->assertRedirect();
        $this->assertDatabaseHas('alamat_customer', ['customer_id' => $akun->customer->id, 'label' => 'Kebun', 'alamat' => 'Jl. Manual']);
    }
}
