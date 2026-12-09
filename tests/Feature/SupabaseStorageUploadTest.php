<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\Jasa;
use App\Models\Produk;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SupabaseStorageUploadTest extends TestCase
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

        Schema::create('detail_pesanan_produk', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('produk_id');
        });

        Schema::create('jasa', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('kategori_id')->nullable();
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('harga');
            $table->string('satuan');
            $table->string('foto')->nullable();
        });

        Schema::create('detail_pesanan_jasa', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('jasa_id');
        });
    }

    public function test_admin_upload_foto_produk_ke_supabase_storage_saat_aktif(): void
    {
        $this->aktifkanSupabase();
        Http::fake([
            'https://demo.supabase.co/storage/v1/object/produk/products/*' => Http::response(['Key' => 'ok'], 200),
        ]);

        $admin = $this->buatAdmin();
        $kategoriId = DB::table('kategori')->insertGetId(['nama' => 'Tanaman Hias', 'tipe' => 'produk']);
        $foto = UploadedFile::fake()->image('monstera.jpg');

        $this->actingAs($admin)
            ->post(route('admin.produk.store'), [
                'nama' => 'Monstera Deliciosa',
                'kategori_id' => $kategoriId,
                'harga' => 125000,
                'stok' => 10,
                'foto' => $foto,
            ])
            ->assertRedirect(route('admin.produk.index'));

        $produk = Produk::query()->firstOrFail();
        $this->assertStringStartsWith(
            'https://demo.supabase.co/storage/v1/object/public/produk/products/',
            (string) $produk->foto
        );

        Http::assertSent(function (HttpClientRequest $request): bool {
            return $request->method() === 'POST'
                && str_starts_with($request->url(), 'https://demo.supabase.co/storage/v1/object/produk/products/')
                && $request->hasHeader('Authorization', 'Bearer secret-role-key')
                && $request->hasHeader('apikey', 'secret-role-key');
        });
    }

    public function test_admin_hapus_produk_ikut_menghapus_foto_di_supabase_storage(): void
    {
        $this->aktifkanSupabase();
        Http::fake([
            'https://demo.supabase.co/storage/v1/object/produk/products/lama.jpg' => Http::response(['message' => 'deleted'], 200),
        ]);

        $admin = $this->buatAdmin();
        $produk = Produk::create([
            'nama' => 'Kaktus Mini',
            'harga' => 35000,
            'stok' => 5,
            'foto' => 'https://demo.supabase.co/storage/v1/object/public/produk/products/lama.jpg',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.produk.destroy', $produk))
            ->assertRedirect(route('admin.produk.index'));

        Http::assertSent(function (HttpClientRequest $request): bool {
            return $request->method() === 'DELETE'
                && $request->url() === 'https://demo.supabase.co/storage/v1/object/produk/products/lama.jpg';
        });
    }

    public function test_admin_upload_foto_jasa_ke_supabase_storage_saat_aktif(): void
    {
        $this->aktifkanSupabase();
        Http::fake([
            'https://demo.supabase.co/storage/v1/object/produk/services/*' => Http::response(['Key' => 'ok'], 200),
        ]);

        $admin = $this->buatAdmin();
        $kategoriId = DB::table('kategori')->insertGetId(['nama' => 'Perawatan', 'tipe' => 'jasa']);
        $foto = UploadedFile::fake()->image('taman.png');

        $this->actingAs($admin)
            ->post(route('admin.jasa.store'), [
                'nama' => 'Perawatan Taman',
                'kategori_id' => $kategoriId,
                'harga' => 250000,
                'satuan' => 'paket',
                'foto' => $foto,
            ])
            ->assertRedirect(route('admin.jasa.index'));

        $jasa = Jasa::query()->firstOrFail();
        $this->assertStringStartsWith(
            'https://demo.supabase.co/storage/v1/object/public/produk/services/',
            (string) $jasa->foto
        );
    }

    public function test_admin_mendapat_error_validasi_jika_supabase_storage_gagal(): void
    {
        $this->aktifkanSupabase();
        Http::fake([
            'https://demo.supabase.co/storage/v1/object/produk/products/*' => Http::response(['error' => 'Unauthorized'], 403),
        ]);

        $admin = $this->buatAdmin();
        $foto = UploadedFile::fake()->image('monstera.jpg');

        $this->actingAs($admin)
            ->from(route('admin.produk.create'))
            ->post(route('admin.produk.store'), [
                'nama' => 'Monstera Gagal',
                'harga' => 100000,
                'stok' => 3,
                'foto' => $foto,
            ])
            ->assertRedirect(route('admin.produk.create'))
            ->assertSessionHasErrors('foto');

        $this->assertSame(0, Produk::query()->count());
    }

    private function aktifkanSupabase(): void
    {
        config()->set('services.supabase.url', 'https://demo.supabase.co');
        config()->set('services.supabase.service_role_key', 'secret-role-key');
        config()->set('services.supabase.bucket', 'produk');
    }

    private function buatAdmin(): Akun
    {
        $id = DB::table('akun')->insertGetId([
            'nama' => 'Admin Test',
            'email' => 'admin-storage@greenplant.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        return Akun::query()->findOrFail($id);
    }
}
