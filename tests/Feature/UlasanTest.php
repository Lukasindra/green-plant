<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\Jasa;
use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Models\Produk;
use App\Models\Ulasan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UlasanTest extends TestCase
{
    use RefreshDatabase;

    public function test_action_moderasi_memberi_503_jika_tabel_belum_ada(): void
    {
        $this->seed();
        Schema::dropIfExists('ulasan');
        $this->actingAs(Akun::where('role', 'admin')->sole());
        $this->put(route('admin.ulasan.update', 1), ['status' => 'published'])->assertStatus(503);
        $this->delete(route('admin.ulasan.destroy', 1))->assertStatus(503);
    }

    public function test_ulasan_produk_hanya_dari_pembeli_dan_tampil_setelah_moderasi(): void
    {
        $this->seed();
        $customer = Akun::where('role', 'customer')->sole();
        $admin = Akun::where('role', 'admin')->sole();
        $produk = Produk::query()->firstOrFail();
        $pesanan = PesananProduk::forceCreate([
            'kode' => 'P-ULASAN', 'customer_id' => $customer->customer->id,
            'tanggal_pesan' => today(), 'alamat_pengiriman' => 'Alamat pribadi',
            'status_pembayaran' => 'paid', 'status_pesanan' => 'diproses',
        ]);
        $pesanan->detail()->create(['produk_id' => $produk->id, 'qty' => 1, 'harga' => $produk->harga]);
        $url = route('pesanan.ulasan', $pesanan);
        $data = ['item' => $produk->id, 'rating' => 4, 'komentar' => 'Tanaman tiba dengan baik'];

        $this->actingAs($admin)->post($url, $data)->assertForbidden();
        $this->actingAs($customer)->post($url, $data)->assertForbidden();
        $pesanan->forceFill(['status_pesanan' => 'selesai'])->save();
        $this->get(route('pesanan.show', $pesanan))->assertOk()->assertSee('Kirim ulasan');
        $this->post($url, [...$data, 'item' => $produk->id + 999])->assertNotFound();
        $this->post($url, $data)->assertRedirect()->assertSessionHas('status');
        $this->post($url, $data)->assertSessionHasErrors('rating');
        $this->get(route('produk.show', $produk))->assertDontSee('Tanaman tiba dengan baik')->assertDontSee('aggregateRating');

        $ulasan = Ulasan::query()->sole();
        $this->put(route('admin.ulasan.update', $ulasan), ['status' => 'published'])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.ulasan.index'))->assertOk()->assertSee('Tanaman tiba dengan baik');
        $this->put(route('admin.ulasan.update', $ulasan), ['status' => 'published'])->assertRedirect();
        $this->get(route('produk.show', $produk))
            ->assertSee('Tanaman tiba dengan baik')->assertSee('4,0/5')->assertSee('"reviewCount":1', false);
        $this->put(route('admin.ulasan.update', $ulasan), ['status' => 'hidden'])->assertRedirect();
        $this->get(route('produk.show', $produk))->assertDontSee('aggregateRating');
        $this->delete(route('admin.ulasan.destroy', $ulasan))->assertRedirect();
        $this->actingAs($customer)->post($url, $data)->assertSessionHasErrors('rating');
    }

    public function test_ulasan_jasa_menampilkan_rata_rata_hanya_dari_ulasan_terbit(): void
    {
        $this->seed();
        $customer = Akun::where('role', 'customer')->sole();
        $jasa = Jasa::query()->firstOrFail();
        foreach ([3, 4, 1] as $rating) {
            $pesanan = PesananJasa::forceCreate([
                'kode' => 'J-ULASAN-'.$rating, 'customer_id' => $customer->customer->id,
                'tanggal_pesan' => today(), 'alamat_lokasi' => 'Alamat pribadi',
                'status_pembayaran' => 'paid', 'status_pesanan' => 'selesai',
            ]);
            $pesanan->detail()->create(['jasa_id' => $jasa->id, 'qty' => 1, 'harga' => $jasa->harga]);
            $this->actingAs($customer)->post(route('pesanan-jasa.ulasan', $pesanan), [
                'item' => $jasa->id, 'rating' => $rating,
            ])->assertRedirect()->assertSessionHas('status');
        }

        Ulasan::where('rating', '>', 1)->update(['status' => 'published']);
        $this->get(route('jasa.show', $jasa))->assertOk()->assertSee('3,5/5')->assertSee('"reviewCount":2', false);
    }
}
