<?php

namespace Tests\Feature;

use App\Jobs\KirimWhatsAppPesanan;
use App\Mail\PesanKontakMail;
use App\Models\Akun;
use App\Models\LogAdmin;
use App\Models\PesananProduk;
use App\Models\Produk;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NotifikasiDanAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_whatsapp_memeriksa_persetujuan_lagi_saat_job_dijalankan(): void
    {
        $this->seed();
        Queue::fake();
        Http::fake(['graph.facebook.com/*' => Http::response([], 503)]);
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
}
