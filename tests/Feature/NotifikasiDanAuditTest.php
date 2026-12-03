<?php

namespace Tests\Feature;

use App\Jobs\KirimWhatsAppPesanan;
use App\Mail\BalasanKontakMail;
use App\Mail\PesanKontakMail;
use App\Models\Akun;
use App\Models\LogAdmin;
use App\Models\PesananProduk;
use App\Models\PesanKontak;
use App\Models\Produk;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class NotifikasiDanAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_whatsapp_memeriksa_persetujuan_lagi_saat_job_dijalankan(): void
    {
        $this->seed();
        Queue::fake();
        Http::fake(['graph.facebook.com/*' => Http::response([], 400)]);
        Log::spy();
        config(['services.whatsapp' => [
            'driver' => 'http', 'api_version' => 'v23.0', 'phone_number_id' => '1234',
            'token' => 'token-uji', 'template' => 'status_pesanan', 'language' => 'id',
        ]]);
        $akun = Akun::where('role', 'customer')->sole();
        $produk = Produk::query()->firstOrFail();
        $this->actingAs($akun)->kirimCheckoutProduk('Jl. Hijau', ['qty' => 1], $produk->id)->assertRedirect();
        Queue::assertNotPushed(KirimWhatsAppPesanan::class);
        $this->put(route('profil.update'), ['nama' => $akun->nama, 'no_hp' => '081234567890', 'whatsapp_opt_in' => 1])->assertRedirect();
        $this->kirimCheckoutProduk('Jl. Hijau', ['qty' => 1], $produk->id)->assertRedirect();
        $id = PesananProduk::latest('id')->value('id');
        Queue::assertPushed(KirimWhatsAppPesanan::class, fn ($job): bool => $job->pesananId === $id && $job->jenis === 'dibuat');
        $job = new KirimWhatsAppPesanan('produk', $id, 'dibuat');
        $job->handle(app(WhatsAppService::class));
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer token-uji') && $request['to'] === '6281234567890');
        Log::shouldHaveReceived('warning')->withArgs(fn (string $pesan): bool => str_contains($pesan, 'Provider menolak'))->once();
        $this->put(route('profil.update'), ['nama' => $akun->nama, 'no_hp' => '081234567890', 'whatsapp_opt_in' => 0])->assertRedirect();
        $job->handle(app(WhatsAppService::class));
        Http::assertSentCount(1);
    }

    public function test_whatsapp_memicu_retry_untuk_error_sementara_dan_parameter_bisa_dikonfigurasi(): void
    {
        $this->seed();
        $akun = Akun::where('role', 'customer')->sole();
        $akun->forceFill(['no_hp' => '081234567890'])->save();
        $akun->customer->forceFill(['whatsapp_opt_in' => true])->save();
        $produk = Produk::query()->firstOrFail();
        $this->actingAs($akun)->kirimCheckoutProduk('Jl. Hijau', ['qty' => 1], $produk->id)->assertRedirect();
        $pesanan = PesananProduk::query()->sole();
        $job = new KirimWhatsAppPesanan('produk', $pesanan->id, 'dibuat');
        config(['services.whatsapp' => [
            'driver' => 'http', 'api_version' => 'v23.0', 'phone_number_id' => '1234',
            'token' => 'token-uji', 'template' => 'satu_parameter', 'language' => 'id', 'parameters' => ['kode'],
        ]]);
        Http::fake(['graph.facebook.com/*' => Http::sequence()->push([], 503)->push([], 429)->push([], 200)]);

        foreach ([503, 429] as $status) {
            try {
                $job->handle(app(WhatsAppService::class));
                $this->fail('Job seharusnya gagal sementara agar worker mencoba ulang.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString((string) $status, $e->getMessage());
            }
        }
        $job->handle(app(WhatsAppService::class));
        $this->assertSame(3, $job->tries);
        $this->assertSame([30, 120, 600], $job->backoff);
        Http::assertSentCount(3);
        Http::assertSent(fn (Request $request): bool => $request['template']['components'][0]['parameters']
            === [['type' => 'text', 'text' => $pesanan->kode]]);
    }

    public function test_form_kontak_menyimpan_pesan_meneruskan_email_dan_mendeteksi_honeypot(): void
    {
        $this->seed();
        Mail::fake();
        config(['toko.email_kontak' => 'bantuan@example.test']);
        $data = ['nama' => 'Pelanggan', 'email' => 'pengirim@example.test', 'subjek' => 'Jadwal', 'pesan' => 'Apakah ada slot besok?'];
        $this->get(route('kontak'))->assertOk()->assertSee('Kirim pesan');
        $this->post(route('kontak.store'), [...$data, 'situs_web' => 'spam'])->assertRedirect()->assertSessionHas('status');
        $this->assertDatabaseCount('pesan_kontak', 0);
        $this->post(route('kontak.store'), $data)->assertRedirect()->assertSessionHas('status');
        $this->assertDatabaseHas('pesan_kontak', $data);
        Mail::assertQueued(PesanKontakMail::class, fn (PesanKontakMail $mail): bool => $mail->hasTo('bantuan@example.test'));
        $this->get(route('admin.pesan-kontak.index'))->assertRedirect(route('login'));
        $this->actingAs(Akun::where('role', 'admin')->sole())->get(route('admin.pesan-kontak.index'))->assertOk()->assertSee('Apakah ada slot besok?');
    }

    public function test_log_admin_menyimpan_perubahan_tanpa_nilai_sensitif(): void
    {
        $this->seed();
        $admin = Akun::where('role', 'admin')->sole();
        $this->actingAs($admin)->put(route('admin.pengaturan.simpan'), ['ongkir' => 22000])->assertRedirect();
        $this->assertDatabaseHas('log_admin', ['akun_id' => $admin->id, 'model' => 'pengaturan']);
        $log = LogAdmin::where('model', 'pengaturan')->latest('id')->firstOrFail();
        $this->assertSame(['tercatat' => true], $log->perubahan['nilai']);
        $this->get(route('admin.log-audit.index', ['model' => 'pengaturan']))->assertOk()->assertSee('Nilai dilindungi');
        $this->actingAs(Akun::where('role', 'customer')->sole())->get(route('admin.log-audit.index'))->assertForbidden();
    }

    public function test_inbox_bisa_dibaca_dan_hanya_mengantrikan_satu_balasan(): void
    {
        $this->seed();
        Mail::fake();
        $pesan = PesanKontak::create(['nama' => 'Ayu', 'email' => 'ayu@example.test', 'subjek' => 'Jadwal uji', 'pesan' => 'Ada jadwal?']);
        $admin = Akun::where('role', 'admin')->sole();
        $this->actingAs($admin)->get(route('admin.pesan-kontak.index', ['status' => 'belum']))->assertOk()->assertSee('Jadwal uji');
        $this->patch(route('admin.pesan-kontak.baca', $pesan))->assertSessionHas('status');
        $dibaca = $pesan->fresh()->dibaca_pada;
        $this->travel(1)->minutes();
        $this->patch(route('admin.pesan-kontak.baca', $pesan))->assertSessionHas('status');
        $this->assertTrue($dibaca->eq($pesan->fresh()->dibaca_pada));
        $this->get(route('admin.pesan-kontak.index', ['status' => 'belum']))->assertOk()->assertDontSee('Jadwal uji');

        $url = route('admin.pesan-kontak.balas', $pesan);
        $this->post($url, ['balasan' => 'Jadwal sore tersedia.'])->assertSessionHas('status');
        $this->post($url, ['balasan' => 'Balasan duplikat.'])->assertSessionHasErrors('balasan');
        $this->assertSame('Jadwal sore tersedia.', $pesan->fresh()->balasan);
        Mail::assertQueuedCount(1);
        Mail::assertQueued(BalasanKontakMail::class, fn (BalasanKontakMail $mail): bool => $mail->hasTo('ayu@example.test'));
    }

    public function test_login_logout_admin_tercatat_tanpa_mencatat_sesi_customer(): void
    {
        $this->seed();
        $admin = Akun::where('role', 'admin')->sole();
        $customer = Akun::where('role', 'customer')->sole();
        foreach ([$admin, $customer] as $akun) {
            $akun->forceFill(['password' => 'kata-sandi-uji'])->save();
            $this->post(route('login'), ['email' => $akun->email, 'password' => 'kata-sandi-uji'])->assertRedirect();
            $this->post(route('logout'))->assertRedirect();
        }

        $this->assertDatabaseHas('log_admin', ['aksi' => 'login', 'model' => 'akun', 'akun_id' => $admin->id]);
        $this->assertDatabaseHas('log_admin', ['aksi' => 'logout', 'model' => 'akun', 'akun_id' => $admin->id]);
        $this->assertDatabaseMissing('log_admin', ['akun_id' => $customer->id]);
    }

    public function test_filter_audit_csv_mengikuti_tanggal_wib_dan_menyaring_nilai_sensitif(): void
    {
        $this->seed();
        $admin = Akun::where('role', 'admin')->sole();
        foreach (['2026-12-03 16:59:59' => 'UA-dalam', '2026-12-03 17:00:00' => 'UA-luar', '2026-12-03 12:00:00' => 'Lain'] as $tanggal => $agent) {
            LogAdmin::forceCreate([
                'akun_id' => $admin->id, 'aksi' => 'ubah', 'model' => 'akun', 'model_id' => $admin->id, 'user_agent' => $agent,
                'created_at' => $tanggal, 'perubahan' => ['password' => ['sebelum' => 'rahasia-mentah'], 'remember_token' => ['sesudah' => 'token-mentah']],
            ]);
        }
        $filter = ['dari' => '2026-12-03', 'sampai' => '2026-12-03', 'q' => 'ua-'];
        $this->actingAs($admin)->get(route('admin.log-audit.index', $filter))->assertOk()->assertSee('UA-dalam')->assertDontSee('UA-luar');
        $csv = $this->get(route('admin.log-audit.csv', $filter))->assertOk()->streamedContent();
        $this->assertStringContainsString('UA-dalam', $csv);
        $this->assertStringContainsString('2026-12-03 23:59:59', $csv);
        $this->assertStringNotContainsString('UA-luar', $csv);
        $this->assertStringNotContainsString('rahasia-mentah', $csv);
        $this->assertStringNotContainsString('token-mentah', $csv);
    }
}
