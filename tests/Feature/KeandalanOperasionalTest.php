<?php

namespace Tests\Feature;

use App\Mail\PesananMail;
use App\Models\Akun;
use App\Models\Jasa;
use App\Models\PesananProduk;
use App\Models\Produk;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class KeandalanOperasionalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_pending_payment_keeps_its_token_and_cancellation_requires_provider_confirmation(): void
    {
        [$pelanggan, $pesanan] = $this->checkoutProduk();
        $token = $pesanan->snap_token;
        $orderId = $pesanan->midtrans_order_id;

        $this->partialMock(MidtransService::class, function ($mock) use ($orderId): void {
            $mock->shouldReceive('status')->with($orderId)->andReturn(
                ['transaction_status' => 'pending'],
                ['transaction_status' => 'pending'],
                ['transaction_status' => 'cancel'],
            );
            $mock->shouldReceive('snapToken')->never();
            $mock->shouldReceive('batalkan')->once()->with($orderId);
        });

        $this->actingAs($pelanggan)->post(route('payment.retry', ['produk', $pesanan]))->assertSessionHas('error');
        $this->assertSame($token, $pesanan->fresh()->snap_token);
        $this->assertDatabaseHas('transaksi_midtrans', ['order_id' => $orderId, 'status' => 'pending']);
        $this->assertDatabaseCount('transaksi_midtrans', 1);

        $this->post(route('pesanan.batalkan', $pesanan))->assertSessionHas('status');
        $this->assertDatabaseHas('pesanan_produk', ['id' => $pesanan->id, 'status_pesanan' => 'dibatalkan']);
        $this->assertDatabaseCount('reservasi_stok', 0);
    }

    public function test_email_checkout_masuk_antrean_database(): void
    {
        config(['queue.default' => 'database']);
        $this->checkoutProduk();

        $this->assertDatabaseCount('jobs', 1);
        $payload = json_decode(DB::table('jobs')->sole()->payload, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(PesananMail::class, $payload['displayName']);
    }

    public function test_late_payment_is_flagged_and_refund_clears_review_without_decrementing_stock(): void
    {
        [$pelanggan, $pesanan, $produk] = $this->checkoutProduk();
        $this->partialMock(MidtransService::class, function ($mock): void {
            $mock->shouldReceive('status')->once()->andReturn(['transaction_status' => 'belum_ada']);
            $mock->shouldReceive('batalkanSesiSnap')->once()->andReturnTrue();
        });
        $this->actingAs($pelanggan)->post(route('pesanan.batalkan', $pesanan))->assertSessionHas('status');

        config(['midtrans.server_key' => 'test']);
        $this->notifikasi($pesanan, 'settlement')->assertOk();
        $this->assertDatabaseHas('transaksi_midtrans', ['order_id' => $pesanan->midtrans_order_id, 'status' => 'lunas', 'perlu_tinjau' => true]);
        $this->assertDatabaseHas('pesanan_produk', ['id' => $pesanan->id, 'status_pesanan' => 'dibatalkan', 'status_pembayaran' => 'unpaid']);
        $this->actingAs(Akun::where('role', 'admin')->firstOrFail())->get(route('admin.pesanan.index', ['tinjau' => 1]))
            ->assertOk()->assertSee($pesanan->kode);

        $this->notifikasi($pesanan, 'refund')->assertOk();
        $this->assertDatabaseHas('transaksi_midtrans', ['order_id' => $pesanan->midtrans_order_id, 'status' => 'refund', 'perlu_tinjau' => false]);
        $this->assertDatabaseHas('pesanan_produk', ['id' => $pesanan->id, 'status_pembayaran' => 'refunded']);
        $this->assertSame($produk->stok, $produk->fresh()->stok);

        $this->notifikasi($pesanan, 'settlement')->assertOk();
        $this->assertDatabaseHas('transaksi_midtrans', ['order_id' => $pesanan->midtrans_order_id, 'status' => 'refund', 'perlu_tinjau' => false]);
    }

    public function test_unused_snap_session_must_close_before_cancellation_releases_stock(): void
    {
        [$pelanggan, $pesanan] = $this->checkoutProduk();
        config(['midtrans.server_key' => 'test', 'midtrans.is_production' => false]);
        $urlSnap = 'https://app.sandbox.midtrans.com/snap/v1/transactions/'.$pesanan->snap_token.'/cancel';
        Http::preventStrayRequests();
        Http::fake([
            $urlSnap => Http::sequence()
                ->push(['error_messages' => ['Transaction is on progress']], 409)
                ->push(['canceled_at' => now()->toIso8601String()]),
        ]);
        $this->partialMock(MidtransService::class, function ($mock) use ($pesanan): void {
            $mock->shouldReceive('status')->twice()->with($pesanan->midtrans_order_id)
                ->andReturn(['transaction_status' => 'belum_ada']);
        });

        $this->actingAs($pelanggan)->post(route('pesanan.batalkan', $pesanan))->assertSessionHas('error');
        $this->assertSame('menunggu_pembayaran', $pesanan->fresh()->status_pesanan);
        $this->assertDatabaseCount('reservasi_stok', 1);

        $this->post(route('pesanan.batalkan', $pesanan))->assertSessionHas('status');
        $this->assertSame('dibatalkan', $pesanan->fresh()->status_pesanan);
        $this->assertDatabaseCount('reservasi_stok', 0);
        Http::assertSentCount(2);
    }

    public function test_paid_product_order_without_details_requires_stock_review(): void
    {
        [, $pesanan, $produk] = $this->checkoutProduk();
        $pesanan->detail()->delete();

        $this->get(route('payment.success', ['produk', $pesanan]))
            ->assertRedirect(route('pesanan.show', $pesanan))
            ->assertSessionHas('peringatan');

        $this->assertDatabaseHas('pesanan_produk', [
            'id' => $pesanan->id,
            'status_pembayaran' => 'paid',
            'status_pesanan' => 'perlu_tindakan',
        ]);
        $this->assertSame($produk->stok, $produk->fresh()->stok);
        $this->assertDatabaseCount('reservasi_stok', 0);
    }

    public function test_retry_cannot_extend_payment_deadline_and_expiry_command_uses_exact_deadline(): void
    {
        [$pelanggan, $pesanan] = $this->checkoutProduk();
        $this->assertNotNull($pesanan->pembayaran_kedaluwarsa_pada);
        $this->travel(25)->hours();

        $this->actingAs($pelanggan)->post(route('payment.retry', ['produk', $pesanan]))->assertSessionHas('error');
        $this->assertDatabaseCount('transaksi_midtrans', 1);
        $this->partialMock(MidtransService::class, function ($mock): void {
            $mock->shouldReceive('status')->once()->andReturn(['transaction_status' => 'expire']);
        });

        $this->artisan('pesanan:batalkan-kedaluwarsa')->assertSuccessful();
        $this->assertDatabaseHas('pesanan_produk', ['id' => $pesanan->id, 'status_pesanan' => 'dibatalkan']);
    }

    public function test_retry_rechecks_inventory_before_issuing_a_new_token(): void
    {
        [$pelanggan, $pesanan, $produk] = $this->checkoutProduk();
        $produk->update(['stok' => 0]);
        $this->partialMock(MidtransService::class, function ($mock): void {
            $mock->shouldReceive('status')->once()->andReturn(['transaction_status' => 'expire']);
            $mock->shouldReceive('snapToken')->never();
        });

        $this->actingAs($pelanggan)->post(route('payment.retry', ['produk', $pesanan]))->assertSessionHas('error');
        $this->assertSame($pesanan->snap_token, $pesanan->fresh()->snap_token);
        $this->assertDatabaseCount('transaksi_midtrans', 1);
    }

    public function test_jasa_rejects_past_time_today_and_a_conflicting_slot(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setTime(10, 0));
        $jasa = Jasa::firstOrFail();
        $pelanggan = Akun::where('role', 'customer')->firstOrFail();
        $this->actingAs($pelanggan);

        $data = ['qty' => 1, 'alamat_lokasi' => 'Jl. Contoh No. 5'];
        $url = route('jasa.pesan', $jasa);
        $this->post($url, $data + ['jadwal' => now('Asia/Jakarta')->subHour()->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors('jadwal');
        $this->post($url, $data + ['jadwal' => now('Asia/Jakarta')->addHour()->format('Y-m-d\TH:i')])->assertRedirect();
        $this->post($url, $data + ['jadwal' => now('Asia/Jakarta')->addMinutes(90)->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors('jadwal');
        $this->assertDatabaseCount('pesanan_jasa', 1);

        $tanggal = now('Asia/Jakarta')->toDateString();
        $this->getJson(route('jasa.jadwal', ['jasa' => $jasa, 'tanggal' => $tanggal]))
            ->assertOk()
            ->assertJsonPath('jam', fn (array $jam): bool => ! in_array($tanggal.'T10:00', $jam, true)
                && ! in_array($tanggal.'T11:00', $jam, true)
                && ! in_array($tanggal.'T11:30', $jam, true)
                && in_array($tanggal.'T12:00', $jam, true));
    }

    public function test_admin_cannot_assign_employee_without_courier_role(): void
    {
        [, $pesanan] = $this->checkoutProduk();
        DB::table('pesanan_produk')->where('id', $pesanan->id)->update([
            'status_pembayaran' => 'paid',
            'status_pesanan' => 'dibayar',
        ]);
        $admin = Akun::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.pengiriman.aksi', $pesanan), [
            'aksi' => 'kirim',
            'kurir_id' => $admin->karyawan->id,
        ])->assertSessionHasErrors('kurir_id');
        $this->assertNull($pesanan->fresh()->kurir_id);
    }

    public function test_report_separates_order_and_payment_dates(): void
    {
        [, $pesanan] = $this->checkoutProduk();
        DB::table('pesanan_produk')->where('id', $pesanan->id)->update([
            'tanggal_pesan' => '2026-11-30',
            'tanggal_bayar' => '2026-12-01',
            'status_pembayaran' => 'paid',
        ]);
        $this->actingAs(Akun::where('role', 'admin')->firstOrFail());

        $periode = ['awal' => '2026-11-01', 'akhir' => '2026-11-30'];
        $this->get(route('admin.laporan.index', $periode + ['mode' => 'pembayaran']))
            ->assertOk()->assertViewHas('total', fn ($total) => $total->jumlah_produk === 0);
        $this->get(route('admin.laporan.index', $periode + ['mode' => 'masuk']))
            ->assertOk()->assertViewHas('total', fn ($total) => $total->jumlah_produk === 1);
    }

    public function test_product_catalog_combines_minimum_price_maximum_price_and_stock(): void
    {
        $produk = Produk::where('nama', 'Monstera Deliciosa')->firstOrFail();
        $produk->update(['stok' => 0]);

        $this->get(route('produk.index', ['min_harga' => 100000, 'maks' => 200000, 'stok' => 'habis']))
            ->assertOk()->assertSee('Monstera Deliciosa')->assertDontSee('Pot Keramik Putih')
            ->assertSee('noindex,follow');
        $this->get(route('produk.index', ['min_harga' => 100000, 'maks' => 200000, 'stok' => 'tersedia']))
            ->assertOk()->assertDontSee('Monstera Deliciosa');
    }

    public function test_checkout_shows_current_step_and_payment_can_be_checked_with_a_link(): void
    {
        $pelanggan = Akun::where('role', 'customer')->firstOrFail();
        $produk = Produk::firstOrFail();
        $this->actingAs($pelanggan)->withSession(['cart' => [$produk->id => 1]])
            ->get(route('checkout.index'))
            ->assertOk()->assertSee('aria-current="step"', false)
            ->assertSee('Bayar Sekarang');

        [, $pesanan] = $this->checkoutProduk();
        $this->get(route('payment.show', ['tipe' => 'produk', 'pesanan' => $pesanan, 'menunggu' => 1]))
            ->assertOk()->assertSee('Menunggu konfirmasi')
            ->assertSee('Cek Status')
            ->assertSee(route('payment.success', ['produk', $pesanan]));
    }

    public function test_login_from_cart_continues_to_checkout(): void
    {
        $pelanggan = Akun::where('role', 'customer')->firstOrFail();
        $pelanggan->update(['password' => 'password-uji']);
        $produk = Produk::firstOrFail();

        $this->withSession(['cart' => [$produk->id => 1]])->get(route('keranjang.index'))
            ->assertSee('action="'.route('checkout.index').'"', false)
            ->assertSee('Login untuk Checkout');
        $this->get(route('checkout.index'))->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $pelanggan->email, 'password' => 'password-uji'])
            ->assertRedirect(route('checkout.index'));
        $this->get(route('checkout.index'))->assertOk()->assertSee($produk->nama);
    }

    public function test_registration_from_checkout_preserves_cart_and_destination(): void
    {
        $produk = Produk::firstOrFail();

        $tujuan = route('checkout.index', ['pilihan' => 1, 'produk_ids' => [$produk->id]]);
        $this->withSession(['cart' => [$produk->id => 1]])->get($tujuan)
            ->assertRedirect(route('login'));
        $this->get(route('daftar'))->assertOk();
        $this->post(route('daftar'), [
            'nama' => 'Pelanggan Baru',
            'email' => 'pelanggan-baru@example.test',
            'alamat' => 'Jl. Contoh No. 5',
            'password' => 'password-uji',
            'password_confirmation' => 'password-uji',
        ])->assertRedirect($tujuan)->assertSessionHas('cart', [$produk->id => 1]);
    }

    public function test_paid_order_with_stock_issue_explains_next_action_without_shipping_progress(): void
    {
        [, $pesanan] = $this->checkoutProduk();
        DB::table('pesanan_produk')->where('id', $pesanan->id)->update([
            'status_pembayaran' => 'paid',
            'status_pesanan' => 'perlu_tindakan',
        ]);

        $this->get(route('pesanan.show', $pesanan))
            ->assertOk()->assertSee('Stok sedang ditangani')
            ->assertSee('Hubungi Toko')
            ->assertDontSee('Progres pesanan')
            ->assertDontSee('Lihat Pembayaran');
    }

    private function checkoutProduk(): array
    {
        $pelanggan = Akun::where('role', 'customer')->firstOrFail();
        $produk = Produk::firstOrFail();
        $this->actingAs($pelanggan)->withSession(['cart' => [$produk->id => 1]])
            ->kirimCheckoutProduk('Jl. Contoh No. 5')
            ->assertRedirect();

        return [$pelanggan, PesananProduk::firstOrFail(), $produk];
    }

    private function notifikasi(PesananProduk $pesanan, string $status): TestResponse
    {
        $orderId = $pesanan->midtrans_order_id;
        $gross = $pesanan->total_bayar.'.00';

        return $this->postJson(route('midtrans.notifikasi'), [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => $status,
            'signature_key' => hash('sha512', $orderId.'200'.$gross.config('midtrans.server_key')),
        ]);
    }
}
