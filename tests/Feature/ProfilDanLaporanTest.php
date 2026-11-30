<?php

namespace Tests\Feature;

use App\Models\Akun;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProfilDanLaporanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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

        Schema::create('kategori', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
            $table->string('tipe');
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

        Schema::create('produk_favorit', function (Blueprint $table): void {
            $table->unsignedBigInteger('akun_id');
            $table->unsignedBigInteger('produk_id');
            $table->timestamps();
        });

        Schema::create('pesanan_produk', function (Blueprint $table): void {
            $table->id();
            $table->string('kode')->unique();
            $table->unsignedBigInteger('customer_id');
            $table->date('tanggal_pesan');
            $table->string('alamat_pengiriman');
            $table->unsignedInteger('total_bayar')->default(0);
            $table->string('status_pembayaran')->default('unpaid');
        });

        Schema::create('pesanan_jasa', function (Blueprint $table): void {
            $table->id();
            $table->string('kode')->unique();
            $table->unsignedBigInteger('customer_id');
            $table->date('tanggal_pesan');
            $table->string('alamat_lokasi');
            $table->unsignedInteger('total_bayar')->default(0);
            $table->string('status_pembayaran')->default('unpaid');
        });
    }

    public function test_customer_dapat_memperbarui_profil_dan_alamat(): void
    {
        $akun = new Akun([
            'nama' => 'Rina Lama',
            'email' => 'rina@example.test',
            'password' => 'password123',
            'no_hp' => '081200001111',
        ]);
        $akun->role = 'customer';
        $akun->save();

        DB::table('customer')->insert([
            'akun_id' => $akun->id,
            'alamat' => 'Alamat Lama',
        ]);

        $this->actingAs($akun)
            ->get(route('profil.index'))
            ->assertOk()
            ->assertSee('Profil Saya')
            ->assertSee('Alamat Lama');

        $this->actingAs($akun)
            ->put(route('profil.update'), [
                'nama' => 'Rina Baru',
                'no_hp' => '081299998888',
                'alamat' => 'Jl. Baru No. 88',
            ])
            ->assertRedirect(route('profil.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('akun', [
            'id' => $akun->id,
            'nama' => 'Rina Baru',
            'no_hp' => '081299998888',
        ]);

        $this->assertDatabaseHas('customer', [
            'akun_id' => $akun->id,
            'alamat' => 'Jl. Baru No. 88',
        ]);
    }

    public function test_customer_dapat_mengubah_password_dengan_password_lama_benar(): void
    {
        $akun = new Akun([
            'nama' => 'Siti',
            'email' => 'siti@example.test',
            'password' => 'rahasialama',
        ]);
        $akun->role = 'customer';
        $akun->save();

        // Password lama salah ditolak
        $this->actingAs($akun)
            ->put(route('profil.password'), [
                'password_lama' => 'salah123',
                'password' => 'rahasiabaru',
                'password_confirmation' => 'rahasiabaru',
            ])
            ->assertSessionHasErrors('password_lama');

        // Password lama benar berhasil
        $this->actingAs($akun)
            ->put(route('profil.password'), [
                'password_lama' => 'rahasialama',
                'password' => 'rahasiabaru',
                'password_confirmation' => 'rahasiabaru',
            ])
            ->assertRedirect(route('profil.index'))
            ->assertSessionHas('status');

        $akun->refresh();
        $this->assertTrue(Hash::check('rahasiabaru', $akun->password));
    }

    public function test_komponen_gambar_produk_mendukung_url_eksternal_supabase(): void
    {
        $url = 'https://qeclbyqdxlbwxwvolnkq.supabase.co/storage/v1/object/public/produk/products/contoh.jpg';

        DB::table('produk')->insert([
            'nama' => 'Monstera Supabase',
            'harga' => 85000,
            'stok' => 10,
            'foto' => $url,
        ]);

        $this->get('/produk')
            ->assertOk()
            ->assertSee($url, false);
    }

    public function test_admin_dapat_mengunduh_laporan_csv(): void
    {
        $admin = new Akun([
            'nama' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'password123',
        ]);
        $admin->role = 'admin';
        $admin->save();

        DB::table('pesanan_produk')->insert([
            'kode' => 'PRD-261130-CSV1',
            'customer_id' => 1,
            'tanggal_pesan' => '2026-11-20',
            'alamat_pengiriman' => 'Jl. Kebun No. 1',
            'total_bayar' => 150000,
            'status_pembayaran' => 'paid',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.laporan.ekspor', ['awal' => '2026-11-01', 'akhir' => '2026-11-30']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));

        $konten = $response->streamedContent();
        $this->assertStringContainsString('2026-11-20,1,150000,0,0,150000', $konten);
        $this->assertStringContainsString('TOTAL,1,150000,0,0,150000', $konten);
    }
}
