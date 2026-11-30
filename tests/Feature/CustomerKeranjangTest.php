<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerKeranjangTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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
    }

    public function test_set_qty_langsung_lewat_aksi_atur(): void
    {
        $id = DB::table('produk')->insertGetId([
            'kategori_id' => null, 'nama' => 'Monstera', 'deskripsi' => null,
            'harga' => 100000, 'stok' => 10, 'foto' => null,
        ]);

        $this->withSession(['cart' => [$id => 1]])
            ->post(route('keranjang.ubah'), ['produk_id' => $id, 'aksi' => 'atur', 'qty' => 3])
            ->assertSessionHas('cart', [$id => 3])
            ->assertSessionHas('status', 'Jumlah Monstera disimpan menjadi 3.');
    }

    public function test_atur_menolak_qty_melebihi_stok(): void
    {
        $id = DB::table('produk')->insertGetId([
            'kategori_id' => null, 'nama' => 'Palem', 'deskripsi' => null,
            'harga' => 250000, 'stok' => 2, 'foto' => null,
        ]);

        $this->withSession(['cart' => [$id => 1]])
            ->post(route('keranjang.ubah'), ['produk_id' => $id, 'aksi' => 'atur', 'qty' => 5])
            ->assertSessionHas('error')
            ->assertSessionHas('cart', [$id => 1]);
    }

    public function test_cart_shows_available_stock_and_disables_increment_at_the_stock_limit(): void
    {
        $atLimitId = DB::table('produk')->insertGetId([
            'kategori_id' => null, 'nama' => 'Monstera', 'deskripsi' => null,
            'harga' => 100000, 'stok' => 2, 'foto' => null,
        ]);
        $belowLimitId = DB::table('produk')->insertGetId([
            'kategori_id' => null, 'nama' => 'Palem', 'deskripsi' => null,
            'harga' => 250000, 'stok' => 4, 'foto' => null,
        ]);

        $response = $this->withSession(['cart' => [$atLimitId => 2, $belowLimitId => 1]])
            ->get(route('keranjang.index'));

        $response->assertOk()
            ->assertSee('Stok tersedia: 2 unit')
            ->assertSee('Stok tersedia: 4 unit');

        $halaman = new \DOMDocument();
        $halaman->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($halaman);

        $this->assertSame(1, $xpath->query('//button[@aria-label="Tambah jumlah Monstera" and @disabled]')->length);
        $this->assertSame(1, $xpath->query('//button[@aria-label="Tambah jumlah Palem" and not(@disabled)]')->length);
    }

    public function test_atur_qty_nol_ditolak_validasi(): void
    {
        $id = DB::table('produk')->insertGetId([
            'kategori_id' => null, 'nama' => 'Suku-suku', 'deskripsi' => null,
            'harga' => 50000, 'stok' => 8, 'foto' => null,
        ]);

        $this->withSession(['cart' => [$id => 1]])
            ->from(route('keranjang.index'))
            ->post(route('keranjang.ubah'), ['produk_id' => $id, 'aksi' => 'atur', 'qty' => 0])
            ->assertRedirect(route('keranjang.index'))
            ->assertSessionHasErrors('qty');

        $this->withCookie(config('session.cookie'), session()->getId())
            ->get(route('keranjang.index'))
            ->assertOk()
            ->assertSee('form="ubah-qty-'.$id.'"', false)
            ->assertSee('aria-describedby="galat-qty-'.$id.'"', false)
            ->assertSee('Jumlah produk minimal 1.')
            ->assertDontSee('onchange="this.submit()"', false);
    }

    public function test_atur_mewajibkan_jumlah_tanpa_mengubah_keranjang(): void
    {
        $id = DB::table('produk')->insertGetId(['nama' => 'Monstera', 'harga' => 100000, 'stok' => 2]);

        $this->withSession(['cart' => [$id => 1]])
            ->post(route('keranjang.ubah'), ['produk_id' => $id, 'aksi' => 'atur'])
            ->assertSessionHasErrors(['qty' => 'Masukkan jumlah produk.'])
            ->assertSessionHas('cart', [$id => 1]);
    }

    public function test_keranjang_menjelaskan_perubahan_stok_dan_total(): void
    {
        $monstera = DB::table('produk')->insertGetId(['nama' => 'Monstera', 'harga' => 100000, 'stok' => 2]);
        $palem = DB::table('produk')->insertGetId(['nama' => 'Palem', 'harga' => 75000, 'stok' => 0]);

        $this->withSession(['cart' => [$monstera => 3, $palem => 1]])
            ->get(route('keranjang.index'))
            ->assertOk()
            ->assertSee('Jumlah Monstera berubah dari 3 menjadi 2 sesuai stok.')
            ->assertSee('Palem dihapus dari keranjang karena stok habis.')
            ->assertSee('Total terbaru Rp 200.000')
            ->assertSessionHas('cart', [$monstera => 2]);
    }
}
