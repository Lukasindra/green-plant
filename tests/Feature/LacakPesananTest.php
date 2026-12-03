<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\PesananJasa;
use App\Support\CatatanPesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LacakPesananTest extends TestCase
{
    use RefreshDatabase;

    public function test_pelacakan_memerlukan_pasangan_yang_tepat_dan_menyembunyikan_data_pribadi(): void
    {
        $this->seed();
        $akun = Akun::where('role', 'customer')->sole();
        $pesanan = PesananJasa::forceCreate([
            'kode' => 'J-LACAK', 'invoice_number' => 'INV-LACAK-TEST',
            'customer_id' => $akun->customer->id, 'tanggal_pesan' => today(),
            'alamat_lokasi' => 'Alamat pribadi pelanggan', 'status_pembayaran' => 'paid',
            'status_pesanan' => 'dijadwalkan', 'jadwal_pengerjaan' => '2026-12-05 02:00:00',
        ]);
        CatatanPesanan::catat($pesanan, 'dijadwalkan', 'Nomor telepon internal');
        $url = route('lacak.cari');

        $this->get(route('lacak'))->assertOk();
        $salahEmail = $this->post($url, ['invoice' => $pesanan->invoice_number, 'email' => 'orang@example.test'])
            ->assertOk()->assertSee('Pesanan tidak ditemukan.')->assertDontSee($pesanan->invoice_number);
        $salahInvoice = $this->post($url, ['invoice' => 'INV-SALAH', 'email' => $akun->email])
            ->assertOk()->assertSee('Pesanan tidak ditemukan.')->assertDontSee($akun->email);
        $this->assertSame($salahEmail->getContent(), $salahInvoice->getContent());

        $respons = $this->post($url, ['invoice' => $pesanan->invoice_number, 'email' => strtoupper($akun->email)])
            ->assertOk()->assertSee('Dijadwalkan')->assertSee('09:00 WIB')->assertSee('Jadwal pengerjaan ditetapkan')
            ->assertDontSee('Alamat pribadi pelanggan')->assertDontSee('Nomor telepon internal')->assertDontSee($akun->email);
        $this->assertStringContainsString('no-store', $respons->headers->get('Cache-Control'));
    }
}
