<?php

namespace Tests\Feature;

use App\Jobs\KirimWhatsAppPesanan;
use App\Mail\PengajuanReturMail;
use App\Mail\StatusReturMail;
use App\Models\Akun;
use App\Models\Jasa;
use App\Models\MutasiStok;
use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Models\Produk;
use App\Models\Retur;
use App\Services\PembayaranService;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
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
        $this->post($rute, ['alasan_retur' => 'Belum selesai', 'item_retur' => [$produk->id => 1]])->assertSessionHasErrors('alasan_retur');
        $pesanan->forceFill(['status_pesanan' => 'selesai'])->save();
        $this->get(route('pesanan.show', $pesanan))->assertOk()->assertSee('Ajukan retur');
        $this->post($rute, [
            'alasan_retur' => 'Barang perlu dikembalikan',
            'item_retur' => [$produk->id => 1],
            'lampiran_retur' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect()->assertSessionHas('status');
        $retur = Retur::query()->sole();
        Storage::disk('local')->assertExists($retur->foto);
        $this->post($rute, ['alasan_retur' => 'Duplikat', 'item_retur' => [$produk->id => 1]])->assertSessionHasErrors('alasan_retur');
        $this->get(route('admin.retur.lampiran', $retur))->assertForbidden();

        $url = route('admin.retur.update', $retur);
        $this->actingAs($admin)->get(route('admin.retur.index'))->assertOk()
            ->assertSee('Menunggu tinjauan')->assertSee('Barang perlu dikembalikan')->assertSee('1 × '.$produk->nama);
        $this->get(route('admin.retur.lampiran', $retur))->assertOk();
        $this->put($url, ['status_retur' => 'disetujui', 'nominal' => $pesanan->total_bayar + 1])->assertSessionHasErrors('nominal');
        Mail::fake();
        $this->put($url, ['status_retur' => 'disetujui', 'nominal' => $pesanan->total_bayar, 'catatan_admin' => 'Disetujui setelah pemeriksaan.'])->assertRedirect()->assertSessionHas('status');
        $this->put($url, ['status_retur' => 'disetujui', 'nominal' => $pesanan->total_bayar])->assertSessionHasErrors('status_retur');
        $this->assertSame($produk->stok, $produk->fresh()->stok);
        $this->assertSame($produk->stok, (int) MutasiStok::where('produk_id', $produk->id)->sum('qty'));
        $this->assertSame(1, MutasiStok::where('referensi_tipe', 'retur')->count());
        Mail::assertQueuedCount(1);
        Mail::assertQueued(StatusReturMail::class, fn (StatusReturMail $mail): bool => $mail->hasTo($akun->email)
            && $mail->status === 'Retur disetujui' && $mail->nominal === $pesanan->total_bayar);
        $this->assertDatabaseHas('riwayat_pesanan', ['pesanan_id' => $pesanan->id, 'status' => 'retur_disetujui']);
        $this->put($url, ['status_retur' => 'diproses'])->assertSessionHas('status');
        $this->put($url, ['status_retur' => 'selesai'])->assertSessionHas('status');
        $this->assertSame('selesai', $retur->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_retur_sebagian_membatasi_sisa_unit_dan_nominal(): void
    {
        $this->seed();
        Mail::fake();
        $produk = Produk::query()->firstOrFail();
        $akun = Akun::where('role', 'customer')->sole();
        $admin = Akun::where('role', 'admin')->sole();
        $this->actingAs($akun)->kirimCheckoutProduk('Jl. Hijau', ['qty' => 3], $produk->id)->assertRedirect();
        $pesanan = PesananProduk::query()->sole();
        app(PembayaranService::class)->tandaiLunas($pesanan, 'produk');
        $pesanan->forceFill(['status_pesanan' => 'selesai'])->save();
        $form = route('pesanan.retur', $pesanan);

        $this->post($form, ['alasan_retur' => 'Retur satu barang', 'item_retur' => [$produk->id => 1]])->assertSessionHas('status');
        $retur = Retur::query()->sole();
        $this->assertDatabaseHas('retur_detail', ['retur_id' => $retur->id, 'produk_id' => $produk->id, 'qty' => 1, 'nominal' => $produk->harga]);
        $url = route('admin.retur.update', $retur);
        $this->actingAs($admin)->put($url, ['status_retur' => 'disetujui', 'nominal' => $produk->harga])->assertSessionHas('status');
        $this->assertSame($produk->stok - 2, $produk->fresh()->stok);
        $this->put($url, ['status_retur' => 'diproses'])->assertSessionHas('status');
        $this->put($url, ['status_retur' => 'selesai'])->assertSessionHas('status');

        $this->actingAs($akun)->post($form, ['alasan_retur' => 'Melebihi sisa', 'item_retur' => [$produk->id => 3]])->assertSessionHasErrors('item_retur');
        $this->post($form, ['alasan_retur' => 'Retur sisa barang', 'item_retur' => [$produk->id => 2]])->assertSessionHas('status');
        $terakhir = Retur::terakhir($pesanan);
        $this->actingAs($admin)->put(route('admin.retur.update', $terakhir), ['status_retur' => 'disetujui', 'nominal' => $pesanan->total_bayar])
            ->assertSessionHasErrors('nominal');
        $this->assertSame($produk->stok - 2, $produk->fresh()->stok);
    }

    public function test_retur_jasa_mengirim_email_penolakan_dan_tidak_mengubah_stok(): void
    {
        $this->seed();
        Mail::fake();
        $akun = Akun::where('role', 'customer')->sole();
        $admin = Akun::where('role', 'admin')->sole();
        $jasa = Jasa::query()->firstOrFail();
        $pesanan = PesananJasa::forceCreate([
            'kode' => 'JASA-RETUR-UJI', 'customer_id' => $akun->customer->id, 'tanggal_pesan' => now(),
            'alamat_lokasi' => 'Jl. Hijau', 'total_bayar' => $jasa->harga,
            'status_pesanan' => 'selesai', 'status_pembayaran' => PesananJasa::STATUS_PAID,
        ]);
        $pesanan->detail()->create(['jasa_id' => $jasa->id, 'qty' => 1, 'harga' => $jasa->harga, 'subtotal' => $jasa->harga]);
        $form = route('pesanan-jasa.retur', $pesanan);
        $data = ['item_retur' => [$jasa->id => 1], 'alasan_retur' => 'Pengerjaan perlu ditinjau.'];
        $this->actingAs($akun)->post($form, $data)->assertSessionHas('status');
        $this->actingAs($admin)->put(route('admin.retur.update', Retur::terakhir($pesanan)), ['status_retur' => 'ditolak'])->assertSessionHas('status');
        Mail::assertQueued(StatusReturMail::class, fn (StatusReturMail $mail): bool => $mail->hasTo($akun->email)
            && ! $mail->hasTo($admin->email) && $mail->status === 'Retur ditolak');

        $this->actingAs($akun)->post($form, $data)->assertSessionHas('status');
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('Simulasi antrean gagal.'));
        $retur = Retur::terakhir($pesanan);
        $this->actingAs($admin)->put(route('admin.retur.update', $retur), ['status_retur' => 'disetujui', 'nominal' => 0])->assertSessionHas('status');
        $this->assertSame('disetujui', $retur->fresh()->status);
        $this->assertDatabaseMissing('mutasi_stok', ['referensi_tipe' => 'retur']);
    }

    public function test_pengajuan_retur_memberi_tahu_admin_dan_status_mematuhi_opt_in_whatsapp(): void
    {
        $this->seed();
        Mail::fake();
        Queue::fake();
        Http::preventStrayRequests();
        Http::fake(['https://graph.facebook.com/*' => Http::response(['messages' => []])]);
        config([
            'toko.email_kontak' => 'admin-notify@example.test',
            'services.whatsapp.driver' => 'http',
            'services.whatsapp.api_version' => 'v23.0',
            'services.whatsapp.phone_number_id' => '12345',
            'services.whatsapp.token' => 'token-uji',
            'services.whatsapp.template' => 'status_pesanan',
            'services.whatsapp.parameters' => ['invoice', 'status'],
        ]);
        $akun = Akun::where('role', 'customer')->sole();
        $akun->forceFill(['no_hp' => '081234567890'])->save();
        $akun->customer->forceFill(['whatsapp_opt_in' => true])->save();
        $admin = Akun::where('role', 'admin')->sole();
        $jasa = Jasa::query()->firstOrFail();
        $pesanan = PesananJasa::forceCreate([
            'kode' => 'JASA-NOTIF-RETUR', 'customer_id' => $akun->customer->id, 'tanggal_pesan' => now(),
            'alamat_lokasi' => 'Jl. Hijau', 'total_bayar' => $jasa->harga,
            'status_pesanan' => 'selesai', 'status_pembayaran' => PesananJasa::STATUS_PAID,
        ]);
        $pesanan->detail()->create(['jasa_id' => $jasa->id, 'qty' => 1, 'harga' => $jasa->harga, 'subtotal' => $jasa->harga]);
        $form = route('pesanan-jasa.retur', $pesanan);
        $data = ['item_retur' => [$jasa->id => 1], 'alasan_retur' => 'Mohon periksa pengerjaan.'];

        $this->actingAs($akun)->post($form, $data)->assertSessionHas('status');
        $this->post($form, $data)->assertSessionHasErrors('alasan_retur');
        Mail::assertQueued(PengajuanReturMail::class, 1);
        Mail::assertQueued(PengajuanReturMail::class, fn (PengajuanReturMail $mail): bool => $mail->hasTo('admin-notify@example.test')
            && $mail->referensi === $pesanan->kode && $mail->alasan === $data['alasan_retur']
            && $mail->item === [['nama' => $jasa->nama, 'qty' => 1]]
            && $mail->tautan === route('admin.pesanan.jasa.show', $pesanan).'#judul-retur');
        Queue::assertNotPushed(KirimWhatsAppPesanan::class);

        $this->actingAs($admin)->put(route('admin.retur.update', Retur::terakhir($pesanan)), ['status_retur' => 'ditolak'])
            ->assertSessionHas('status');
        $job = Queue::pushed(KirimWhatsAppPesanan::class)->sole();
        $layanan = app(WhatsAppService::class);
        $job->handle($layanan);
        Http::assertSent(fn ($request): bool => $request['to'] === '6281234567890'
            && $request['template']['components'][0]['parameters'][1]['text'] === 'Retur ditolak');

        $akun->customer->forceFill(['whatsapp_opt_in' => false])->save();
        $job->handle($layanan);
        Http::assertSentCount(1);
        $this->actingAs($akun)->post($form, $data)->assertSessionHas('status');
        $this->actingAs($admin)->put(route('admin.retur.update', Retur::terakhir($pesanan)), ['status_retur' => 'ditolak'])
            ->assertSessionHas('status');
        Queue::assertPushed(KirimWhatsAppPesanan::class, 1);
    }

    public function test_action_admin_retur_memberi_503_jika_tabel_belum_ada(): void
    {
        $this->seed();
        Schema::dropIfExists('retur_detail');
        $pesanan = new PesananProduk(['total_bayar' => 10000]);
        $this->assertTrue(Retur::itemTersedia($pesanan)->isEmpty());
        Schema::dropIfExists('retur');
        $this->assertSame(0, Retur::sisaNominal($pesanan));
        $this->actingAs(Akun::where('role', 'admin')->sole());
        $this->put(route('admin.retur.update', 1), ['status_retur' => 'ditolak'])->assertStatus(503);
        $this->get(route('admin.retur.lampiran', 1))->assertStatus(503);
    }

    public function test_migrasi_mempertahankan_cakupan_retur_lama(): void
    {
        $this->seed();
        $akun = Akun::where('role', 'customer')->sole();
        $produk = Produk::query()->firstOrFail();
        $this->actingAs($akun)->kirimCheckoutProduk('Jl. Hijau', ['qty' => 3], $produk->id)->assertRedirect();
        $pesanan = PesananProduk::query()->sole();
        Schema::dropIfExists('retur_detail');
        $retur = Retur::create([
            'tipe_pesanan' => 'produk', 'pesanan_id' => $pesanan->id, 'akun_id' => $akun->id,
            'alasan' => 'Retur lama', 'status' => 'selesai', 'nominal' => $pesanan->total_bayar,
        ]);

        $migrasi = require database_path('migrations/2026_12_03_000012_buat_tabel_retur_detail.php');
        $migrasi->up();
        $migrasi->up();

        $this->assertDatabaseHas('retur_detail', ['retur_id' => $retur->id, 'produk_id' => $produk->id, 'qty' => 3]);
        $this->assertDatabaseCount('retur_detail', 1);
        $this->assertSame(0, Retur::itemTersedia($pesanan)->get($produk->id)['qty']);
    }

    public function test_opname_mengubah_selisih_dan_hanya_membuat_satu_saldo_awal(): void
    {
        $this->seed();
        $produk = Produk::query()->firstOrFail();
        $produk->update(['stok' => 7]);
        $this->actingAs(Akun::where('role', 'admin')->sole());
        $form = route('admin.stok.opname');
        $data = ['produk_id' => $produk->id, 'stok_fisik' => 10];
        $this->post($form, $data)->assertSessionHas('status');
        $this->post($form, $data)->assertSessionHas('status');
        $this->post($form, [...$data, 'stok_fisik' => 9])->assertSessionHas('status');
        $this->assertSame(9, $produk->fresh()->stok);
        $this->assertDatabaseHas('mutasi_stok', ['produk_id' => $produk->id, 'tipe' => 'opname', 'qty' => 3]);
        $this->assertSame(1, MutasiStok::where('produk_id', $produk->id)->where('referensi_tipe', 'saldo_awal')->count());
        $this->assertSame(2, MutasiStok::where('produk_id', $produk->id)->where('tipe', 'opname')->count());
        $this->get(route('admin.stok.index', ['tipe' => 'opname']))->assertOk()->assertSee('Opname (+3)');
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
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('penyesuaian,3', $csv);
    }

    public function test_saldo_awal_batal_jika_mutasi_gagal_disimpan(): void
    {
        $this->seed();
        $produk = Produk::query()->firstOrFail();
        $stokSebelum = $produk->stok;
        $produk->stok++;
        MutasiStok::creating(function (MutasiStok $mutasi): void {
            if ($mutasi->tipe === 'opname') {
                throw new \RuntimeException('Simulasi mutasi gagal.');
            }
        });

        try {
            MutasiStok::catat($produk, $stokSebelum, 'opname');
            $this->fail('Mutasi seharusnya gagal.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulasi mutasi gagal.', $e->getMessage());
        }

        $this->assertDatabaseMissing('mutasi_stok', ['produk_id' => $produk->id]);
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
