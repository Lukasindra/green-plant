<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\Jasa;
use App\Models\Produk;
use App\Support\SeoPublik;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Memastikan repo baru bisa langsung `php artisan migrate --seed` tanpa
 * bergantung pada database Supabase yang dibuat manual.
 */
class DatabaseSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_create_all_core_tables(): void
    {
        foreach ([
            'akun', 'customer', 'karyawan', 'kategori', 'produk', 'jasa',
            'pesanan_produk', 'detail_pesanan_produk',
            'pesanan_jasa', 'detail_pesanan_jasa',
            'pengaturan', 'password_reset_tokens', 'riwayat_pesanan', 'reservasi_stok',
            'jobs', 'failed_jobs', 'cache', 'cache_locks',
        ] as $tabel) {
            $this->assertTrue(Schema::hasTable($tabel), "Tabel {$tabel} tidak dibuat oleh migration.");
        }
    }

    public function test_seeder_creates_demo_accounts_and_catalog(): void
    {
        $this->seed();

        $this->assertDatabaseHas('akun', ['email' => 'admin@greenplant.test', 'role' => 'admin']);
        $this->assertDatabaseHas('akun', ['email' => 'kurir@greenplant.test', 'role' => 'kurir']);
        $this->assertDatabaseHas('akun', ['email' => 'customer@greenplant.test', 'role' => 'customer']);

        $this->assertGreaterThan(0, Produk::query()->count());
        $this->assertGreaterThan(0, Jasa::query()->count());

        // Password default bisa dipakai untuk login pertama.
        $admin = Akun::query()->where('email', 'admin@greenplant.test')->firstOrFail();
        $this->assertTrue(Hash::check('password', $admin->password));
    }

    public function test_perubahan_katalog_mengisi_lastmod_di_sitemap(): void
    {
        $this->travelTo(Carbon::parse('2026-12-03 03:00:00', 'UTC'));
        $this->seed();
        $produk = Produk::query()->firstOrFail();
        $jasa = Jasa::query()->firstOrFail();
        $produk->update(['nama' => 'Tanaman baru']);
        $jasa->update(['nama' => 'Jasa baru']);

        $this->assertSame('2026-12-03 03:00:00', $produk->fresh()->getRawOriginal('updated_at'));
        $this->assertSame('2026-12-03 03:00:00', $jasa->fresh()->getRawOriginal('updated_at'));
        $this->assertStringContainsString(
            '<loc>'.SeoPublik::url('produk.show', [$produk]).'</loc><lastmod>2026-12-03T03:00:00+00:00</lastmod>',
            $this->get(route('sitemap'))->assertOk()->streamedContent()
        );
    }

    public function test_migrasi_mengubah_waktu_lama_wib_dan_mempertahankan_deadline_utc(): void
    {
        $this->seed();
        $customer = DB::table('customer')->value('id');
        $jadwalWib = '2026-12-03 09:30:00';
        $batasWib = '2026-12-03 09:00:00';
        DB::table('pesanan_jasa')->insert([
            'kode' => 'JASA-LEGACY',
            'customer_id' => $customer,
            'tanggal_pesan' => '2026-12-01',
            'alamat_lokasi' => 'Jl. Taman',
            'jadwal_pengerjaan' => $jadwalWib,
            'payment_provider' => 'bca',
            'pembayaran_kedaluwarsa_pada' => $batasWib,
            'midtrans_response' => json_encode(['expiry_time' => $batasWib]),
        ]);
        DB::table('pesanan_produk')->insert([
            'kode' => 'PRODUK-UTC',
            'customer_id' => $customer,
            'tanggal_pesan' => '2026-12-01',
            'alamat_pengiriman' => 'Jl. Taman',
            'payment_provider' => 'bca',
            'pembayaran_kedaluwarsa_pada' => '2026-12-03 02:00:00',
            'midtrans_response' => '{}',
        ]);

        $migrasi = require database_path('migrations/2026_12_03_000001_normalisasi_waktu_pesanan_ke_utc.php');
        $migrasi->up();

        $this->assertDatabaseHas('pesanan_jasa', [
            'kode' => 'JASA-LEGACY',
            'jadwal_pengerjaan' => '2026-12-03 02:30:00',
            'pembayaran_kedaluwarsa_pada' => '2026-12-03 02:00:00',
        ]);
        $this->assertDatabaseHas('pesanan_produk', [
            'kode' => 'PRODUK-UTC',
            'pembayaran_kedaluwarsa_pada' => '2026-12-03 02:00:00',
        ]);
    }
}
