<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\PesananProduk;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MidtransCoreApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.server_key'    => 'SB-Mid-server-test-key',
            'services.midtrans.client_key'    => 'SB-Mid-client-test-key',
            'services.midtrans.is_production' => false,
            'midtrans.server_key'             => 'SB-Mid-server-test-key',
            'midtrans.client_key'             => 'SB-Mid-client-test-key',
            'midtrans.is_production'          => false,
        ]);

        Schema::create('akun', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('no_hp')->nullable();
            $table->string('role');
            $table->string('remember_token')->nullable();
        });

        Schema::create('customer', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('akun_id');
            $table->string('alamat')->nullable();
        });

        Schema::create('produk', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('kategori_id')->nullable();
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('harga');
            $table->unsignedInteger('stok');
            $table->string('foto')->nullable();
        });

        Schema::create('pesanan_produk', function (Blueprint $table): void {
            $table->id();
            $table->string('kode')->unique();
            $table->string('invoice_number')->nullable()->unique();
            $table->string('midtrans_order_id')->nullable();
            $table->string('midtrans_transaction_id')->nullable();
            $table->string('midtrans_payment_type')->nullable();
            $table->string('payment_provider', 30)->nullable();
            $table->string('va_number', 100)->nullable();
            $table->text('qr_url')->nullable();
            $table->json('midtrans_response')->nullable();
            $table->string('snap_token')->nullable();
            $table->timestamp('pembayaran_kedaluwarsa_pada')->nullable();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->unsignedBigInteger('kurir_id')->nullable();
            $table->date('tanggal_pesan');
            $table->date('tanggal_bayar')->nullable();
            $table->date('tanggal_kirim')->nullable();
            $table->string('metode_pembayaran')->nullable();
            $table->string('alamat_pengiriman');
            $table->unsignedInteger('total_bayar')->default(0);
            $table->unsignedInteger('ongkir')->default(0);
            $table->string('status_pembayaran')->default('unpaid');
            $table->string('status_pesanan')->default('menunggu_pembayaran');
            $table->string('bukti_bayar')->nullable();
        });

        Schema::create('detail_pesanan_produk', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pesanan_produk_id');
            $table->unsignedBigInteger('produk_id')->nullable();
            $table->unsignedInteger('qty')->default(1);
            $table->unsignedInteger('harga')->default(0);
            $table->unsignedInteger('subtotal')->default(0);
        });

        Schema::create('transaksi_midtrans', function (Blueprint $table): void {
            $table->id();
            $table->string('order_id')->unique();
            $table->string('tipe', 10);
            $table->unsignedBigInteger('pesanan_id');
            $table->string('status', 30);
            $table->boolean('perlu_tinjau')->default(false);
            $table->timestamps();
        });
    }

    public function test_checkout_bca_va_menyimpan_va_number_dan_tampil_di_halaman_bayar(): void
    {
        [$customerId, $akun] = $this->buatCustomer('Budi Core');
        $produkId = DB::table('produk')->insertGetId([
            'nama'  => 'Monstera Core',
            'harga' => 100000,
            'stok'  => 5,
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code'        => '201',
                'transaction_id'     => 'trx-bca-001',
                'payment_type'       => 'bank_transfer',
                'transaction_status' => 'pending',
                'va_numbers'         => [['bank' => 'bca', 'va_number' => '12345678901234']],
                'expiry_time'        => now('Asia/Jakarta')->addHours(24)->format('Y-m-d H:i:s'),
            ], 200),
        ]);

        $ringkasan = $this->ambilRingkasan($akun, $produkId);

        $response = $this->withSession(['cart' => [$produkId => 1]])
            ->actingAs($akun)
            ->post(route('checkout.store'), [
                'alamat_pengiriman' => 'Jl. Taman Core No. 1',
                'payment_provider'  => 'bca',
                'ringkasan'         => $ringkasan,
            ]);

        $pesanan = PesananProduk::query()->firstOrFail();

        $response->assertRedirect(route('payment.show', ['tipe' => 'produk', 'pesanan' => $pesanan->id]));
        $this->assertSame('bca', $pesanan->payment_provider);
        $this->assertSame('12345678901234', $pesanan->va_number);
        $this->assertSame('bank_transfer', $pesanan->midtrans_payment_type);

        $this->actingAs($akun)
            ->get(route('payment.show', ['tipe' => 'produk', 'pesanan' => $pesanan->id]))
            ->assertOk()
            ->assertSee('BCA Virtual Account')
            ->assertSee('12345678901234')
            ->assertSee('Cek Status Pembayaran');
    }

    public function test_checkout_qris_menyimpan_qr_url_dan_tampil_di_halaman_bayar(): void
    {
        [, $akun] = $this->buatCustomer('Sari QRIS');
        $produkId = DB::table('produk')->insertGetId([
            'nama'  => 'Sansevieria QRIS',
            'harga' => 60000,
            'stok'  => 5,
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code'        => '201',
                'transaction_id'     => 'trx-qris-001',
                'payment_type'       => 'qris',
                'transaction_status' => 'pending',
                'actions'            => [
                    ['name' => 'generate-qr-code', 'method' => 'GET', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-qris-001/qr-code'],
                ],
                'expiry_time'        => now('Asia/Jakarta')->addMinutes(15)->format('Y-m-d H:i:s'),
            ], 200),
        ]);

        $ringkasan = $this->ambilRingkasan($akun, $produkId);

        $this->withSession(['cart' => [$produkId => 1]])
            ->actingAs($akun)
            ->post(route('checkout.store'), [
                'alamat_pengiriman' => 'Jl. QRIS No. 2',
                'payment_provider'  => 'qris',
                'ringkasan'         => $ringkasan,
            ])
            ->assertRedirect();

        $pesanan = PesananProduk::query()->firstOrFail();

        $this->assertSame('qris', $pesanan->payment_provider);
        $this->assertSame('https://api.sandbox.midtrans.com/v2/qris/trx-qris-001/qr-code', $pesanan->qr_url);

        $this->actingAs($akun)
            ->get(route('payment.show', ['tipe' => 'produk', 'pesanan' => $pesanan->id]))
            ->assertOk()
            ->assertSee('Scan QRIS')
            ->assertSee('Download QR')
            ->assertSee('https://api.sandbox.midtrans.com/v2/qris/trx-qris-001/qr-code', false);
    }

    public function test_webhook_api_midtrans_notification_memverifikasi_signature_dan_melunasi(): void
    {
        [$customerId] = $this->buatCustomer('Dina Webhook');
        $id = DB::table('pesanan_produk')->insertGetId([
            'kode'              => 'PRD-261201-WH01',
            'invoice_number'    => 'INV-20261201-WH01',
            'midtrans_order_id' => 'INV-20261201-WH01',
            'payment_provider'  => 'mandiri',
            'va_number'         => '70012|991234567890',
            'customer_id'       => $customerId,
            'tanggal_pesan'     => now()->toDateString(),
            'alamat_pengiriman' => 'Jl. Webhook No. 5',
            'total_bayar'       => 115000,
            'ongkir'            => 15000,
            'status_pembayaran' => 'unpaid',
            'status_pesanan'    => 'menunggu_pembayaran',
        ]);

        // Signature salah ditolak (403)
        $this->postJson('/api/midtrans/notification', [
            'order_id'           => 'INV-20261201-WH01',
            'status_code'        => '200',
            'gross_amount'       => '115000.00',
            'transaction_status' => 'settlement',
            'signature_key'      => 'invalid-signature',
        ])->assertForbidden();

        // Signature benar melunasi pesanan
        $sig = hash('sha512', 'INV-20261201-WH01200115000.00SB-Mid-server-test-key');
        $this->postJson('/api/midtrans/notification', [
            'order_id'           => 'INV-20261201-WH01',
            'status_code'        => '200',
            'gross_amount'       => '115000.00',
            'transaction_status' => 'settlement',
            'fraud_status'       => 'accept',
            'transaction_id'     => 'trx-wh-001',
            'payment_type'       => 'echannel',
            'signature_key'      => $sig,
        ])->assertOk();

        $this->assertSame('paid', PesananProduk::findOrFail($id)->status_pembayaran);
    }

    private function ambilRingkasan(Akun $akun, int $produkId): string
    {
        $html = $this->withSession(['cart' => [$produkId => 1]])
            ->actingAs($akun)
            ->get(route('checkout.index'))
            ->assertOk()
            ->getContent();

        preg_match('/name="ringkasan" value="([^"]+)"/', $html, $cocok);

        return $cocok[1] ?? '';
    }

    private function buatCustomer(string $nama): array
    {
        $akun = new Akun([
            'nama'     => $nama,
            'email'    => strtolower(str_replace(' ', '.', $nama)) . '.' . uniqid() . '@example.test',
            'password' => Hash::make('password'),
        ]);
        $akun->role = 'customer';
        $akun->save();

        $customerId = DB::table('customer')->insertGetId([
            'akun_id' => $akun->id,
            'alamat'  => 'Jl. Kebun No. 1',
        ]);

        return [$customerId, $akun];
    }
}
