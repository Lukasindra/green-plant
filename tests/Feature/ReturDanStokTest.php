<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\MutasiStok;
use App\Models\PesananProduk;
use App\Models\Produk;
use App\Models\Retur;
use App\Services\PembayaranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReturDanStokTest extends TestCase
{
    use RefreshDatabase;

    public function test_retur_memerlukan_pesanan_selesai_dan_stok_kembali_tepat_sekali(): void
    {
        $this->seed();
        Storage::fake('local');
        Http::preventStrayRequests();
        Http::fake();
        $akun = Akun::where('role', 'customer')->sole();
        $admin = Akun::where('role', 'admin')->sole();
        $produk = Produk::query()->firstOrFail();
        $this->actingAs($akun)->kirimCheckoutProduk('Jl. Hijau', ['qty' => 1], $produk->id)->assertRedirect();
        $pesanan = PesananProduk::query()->sole();
        app(PembayaranService::class)->tandaiLunas($pesanan, 'produk');
        $this->assertSame($produk->stok - 1, $produk->fresh()->stok);
        $this->assertDatabaseHas('mutasi_stok', ['produk_id' => $produk->id, 'tipe' => 'keluar', 'qty' => -1]);

        $rute = route('pesanan.retur', $pesanan);
        $this->post($rute, ['alasan_retur' => 'Belum selesai'])->assertSessionHasErrors('alasan_retur');
        $pesanan->forceFill(['status_pesanan' => 'selesai'])->save();
        $this->get(route('pesanan.show', $pesanan))->assertOk()->assertSee('Ajukan retur');
        $this->post($rute, [
            'alasan_retur' => 'Barang perlu dikembalikan',
            'lampiran_retur' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect()->assertSessionHas('status');
        $retur = Retur::query()->sole();
        Storage::disk('local')->assertExists($retur->foto);
        $this->post($rute, ['alasan_retur' => 'Duplikat'])->assertSessionHasErrors('alasan_retur');
        $this->get(route('admin.retur.lampiran', $retur))->assertForbidden();

        $url = route('admin.retur.update', $retur);
        $this->actingAs($admin)->get(route('admin.retur.index'))->assertOk()->assertSee('Menunggu tinjauan');
        $this->get(route('admin.retur.lampiran', $retur))->assertOk();
        $this->put($url, ['status_retur' => 'disetujui', 'nominal' => $pesanan->total_bayar + 1])->assertSessionHasErrors('nominal');
        $this->put($url, ['status_retur' => 'disetujui', 'nominal' => $pesanan->total_bayar])->assertRedirect()->assertSessionHas('status');
        $this->put($url, ['status_retur' => 'disetujui', 'nominal' => $pesanan->total_bayar])->assertSessionHasErrors('status_retur');
        $this->assertSame($produk->stok, $produk->fresh()->stok);
        $this->assertSame($produk->stok, (int) MutasiStok::where('produk_id', $produk->id)->sum('qty'));
        $this->assertSame(1, MutasiStok::where('referensi_tipe', 'retur')->count());
        $this->put($url, ['status_retur' => 'diproses'])->assertSessionHas('status');
        $this->put($url, ['status_retur' => 'selesai'])->assertSessionHas('status');
        $this->assertSame('selesai', $retur->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_admin_dapat_mengaudit_penyesuaian_stok_dan_mengunduh_csv_terfilter(): void
    {
        $this->seed();
        $produk = Produk::query()->firstOrFail();
        $admin = Akun::where('role', 'admin')->sole();
        $this->actingAs($admin)->put(route('admin.produk.update', $produk), [
            'nama' => '=HYPERLINK("contoh")', 'harga' => $produk->harga, 'stok' => $produk->stok + 3,
        ])->assertRedirect();
        $this->assertDatabaseHas('mutasi_stok', ['produk_id' => $produk->id, 'tipe' => 'penyesuaian', 'qty' => 3]);
        $this->get(route('admin.stok.index', ['produk' => $produk->id]))->assertOk()->assertSee('Penyesuaian');
        $csv = $this->get(route('admin.stok.csv', ['produk' => $produk->id, 'dari' => today('Asia/Jakarta')->toDateString()]))
            ->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('penyesuaian,3', $csv);
    }

    public function test_kartu_stok_mencatat_penutupan_saldo_saat_produk_dihapus(): void
    {
        $this->seed();
        $produk = Produk::query()->firstOrFail();
        $this->actingAs(Akun::where('role', 'admin')->sole())->delete(route('admin.produk.destroy', $produk))
            ->assertRedirect()->assertSessionHas('status');
        $this->assertModelMissing($produk);
        $this->assertDatabaseHas('mutasi_stok', [
            'produk_id' => $produk->id, 'stok_sebelum' => $produk->stok, 'stok_sesudah' => 0,
            'qty' => -$produk->stok,
        ]);
        $this->assertSame(0, (int) MutasiStok::where('produk_id', $produk->id)->sum('qty'));
    }
}
