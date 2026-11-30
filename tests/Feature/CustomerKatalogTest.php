<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerKatalogTest extends TestCase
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

        Schema::create('jasa', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('kategori_id')->nullable();
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('harga');
            $table->string('satuan');
            $table->string('foto')->nullable();
        });

        DB::table('kategori')->insert([
            ['nama' => 'Tanaman Hias', 'tipe' => 'produk'],
            ['nama' => 'Tanaman Obat', 'tipe' => 'produk'],
            ['nama' => 'Dekorasi Acara', 'tipe' => 'jasa'],
        ]);

        DB::table('produk')->insert([
            ['kategori_id' => 1, 'nama' => 'Monstera Deliciosa', 'deskripsi' => 'Tanaman daun besar khas tropis', 'harga' => 120000, 'stok' => 10, 'foto' => null],
            ['kategori_id' => 1, 'nama' => 'Palem Ekor Tupai', 'deskripsi' => 'Palem indah untuk pekarangan', 'harga' => 250000, 'stok' => 5, 'foto' => null],
            ['kategori_id' => 2, 'nama' => 'Lidah Buaya', 'deskripsi' => 'Tanaman herbal untuk pekarangan', 'harga' => 30000, 'stok' => 7, 'foto' => null],
        ]);

        DB::table('jasa')->insert([
            ['kategori_id' => null, 'nama' => 'Perawatan Rutin', 'deskripsi' => 'Kunjungan penyiraman dan pemangkasan', 'harga' => 150000, 'satuan' => 'kunjungan', 'foto' => null],
            ['kategori_id' => null, 'nama' => 'Pembuatan Taman', 'deskripsi' => 'Taman baru dari nol', 'harga' => 2000000, 'satuan' => 'proyek', 'foto' => null],
            ['kategori_id' => 3, 'nama' => 'Dekorasi Panggung', 'deskripsi' => 'Dekorasi acara pernikahan', 'harga' => 1500000, 'satuan' => 'acara', 'foto' => null],
        ]);
    }

    public function test_pencarian_produk_dengan_kata_kunci(): void
    {
        $this->get('/produk?q=monstera')
            ->assertOk()
            ->assertSee('Monstera Deliciosa')
            ->assertDontSee('Palem Ekor Tupai');
    }

    public function test_pencarian_produk_cocok_dengan_deskripsi(): void
    {
        $this->get('/produk?q=tropis')
            ->assertOk()
            ->assertSee('Monstera Deliciosa')
            ->assertDontSee('Palem Ekor Tupai');
    }

    public function test_pencarian_jasa_dengan_kata_kunci(): void
    {
        $this->get('/jasa?q=perawatan')
            ->assertOk()
            ->assertSee('Perawatan Rutin')
            ->assertDontSee('Pembuatan Taman');
    }

    public function test_pencarian_produk_cocok_dengan_nama_kategori(): void
    {
        $this->get('/produk?q=obat')
            ->assertOk()
            ->assertSee('Lidah Buaya')
            ->assertDontSee('Monstera Deliciosa')
            ->assertDontSee('Palem Ekor Tupai');
    }

    public function test_pencarian_jasa_cocok_dengan_nama_kategori(): void
    {
        $this->get('/jasa?q=dekorasi')
            ->assertOk()
            ->assertSee('Dekorasi Panggung')
            ->assertDontSee('Perawatan Rutin')
            ->assertDontSee('Pembuatan Taman');
    }

    public function test_pencarian_tidak_peka_huruf_besar_kecil(): void
    {
        $this->get('/produk?q=MONSTERA')
            ->assertOk()
            ->assertSee('Monstera Deliciosa');

        $this->get('/jasa?q=PERAWATAN')
            ->assertOk()
            ->assertSee('Perawatan Rutin');
    }

    public function test_produk_di_atas_satu_juta_tetap_tampil_tanpa_filter_harga(): void
    {
        DB::table('produk')->insert([
            'kategori_id' => 1,
            'nama' => 'Bonsai Premium',
            'deskripsi' => 'Bonsai koleksi berukuran besar',
            'harga' => 2500000,
            'stok' => 2,
            'foto' => null,
        ]);

        $this->get('/produk')
            ->assertOk()
            ->assertSee('Bonsai Premium');

        $this->get('/produk?maks=100000')
            ->assertOk()
            ->assertDontSee('Bonsai Premium');
    }

    public function test_navigasi_produk_membawa_filter_dan_halaman_katalog(): void
    {
        $filter = ['q' => 'monstera', 'min_harga' => 100000, 'maks' => 200000, 'stok' => 'tersedia', 'urut' => 'termurah'];
        $this->get(route('produk.index', $filter))
            ->assertOk()
            ->assertSee('id="q-katalog"', false)
            ->assertSee('type="hidden" name="stok" value="tersedia"', false)
            ->assertSee('href="'.e(route('produk.show', ['produk' => 1, ...$filter])).'"', false);

        $halaman = ['q' => 'monstera', 'page' => 2, ...$filter];
        $this->get(route('produk.show', ['produk' => 1, ...$halaman]))
            ->assertOk()
            ->assertSee('href="'.e(route('produk.index', $halaman)).'#produk-1"', false)
            ->assertDontSee('type="hidden" name="page"', false);
    }
}
