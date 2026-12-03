<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BerandaTest extends TestCase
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

        DB::table('kategori')->insert(['nama' => 'Tanaman Hias', 'tipe' => 'produk']);

        DB::table('produk')->insert([
            'kategori_id' => 1, 'nama' => 'Monstera Deliciosa', 'deskripsi' => 'Daun lebar cantik',
            'harga' => 120000, 'stok' => 10, 'foto' => null,
        ]);

        DB::table('jasa')->insert([
            'kategori_id' => null, 'nama' => 'Perawatan Taman', 'deskripsi' => 'Kunjungan berkala',
            'harga' => 150000, 'satuan' => 'kunjungan', 'foto' => null,
        ]);
    }

    public function test_beranda_menampilkan_produk_dan_jasa_terbaru(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Monstera Deliciosa')
            ->assertSee('Tersedia 10 unit')
            ->assertSee('Perawatan Taman');
    }

    public function test_public_pages_publish_canonical_open_graph_and_structured_data(): void
    {
        config(['app.url' => 'https://toko.example.test', 'toko.email_kontak' => 'toko@example.test']);

        $this->get('/produk/1')->assertOk()
            ->assertSee('<link rel="canonical" href="https://toko.example.test/produk/1">', false)
            ->assertSee('<meta property="og:type" content="product">', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"priceCurrency":"IDR"', false)
            ->assertSee('https:\/\/schema.org\/InStock', false);

        $this->get('/produk?q=monstera')->assertOk()->assertSee('noindex,follow');
        $this->get('/produk?page=2')->assertOk()
            ->assertSee('<link rel="canonical" href="https://toko.example.test/produk?page=2">', false);
        $this->get('/jasa/1')->assertOk()->assertSee('"@type":"Service"', false);
        $this->get('/kontak')->assertOk()->assertSee('mailto:toko@example.test');
        $this->get('/privasi')->assertOk()->assertSee('Kebijakan Privasi');
        $this->get('/syarat')->assertOk()->assertSee('Syarat dan Ketentuan');
        $this->get('/faq')->assertOk()->assertSee('<summary', false);
    }

    public function test_sitemap_lists_public_pages_and_current_catalog_only(): void
    {
        config(['app.url' => 'https://toko.example.test']);

        $respons = $this->get('/sitemap.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = simplexml_load_string($respons->streamedContent());
        $url = array_map('strval', $xml->xpath('//*[local-name()="loc"]'));

        $this->assertContains('https://toko.example.test/produk/1', $url);
        $this->assertContains('https://toko.example.test/jasa/1', $url);
        $this->assertContains('https://toko.example.test/faq', $url);
        $this->assertNotContains('https://toko.example.test/keranjang', $url);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: https://toko.example.test/sitemap.xml');
    }

    public function test_sitemap_menerbitkan_foto_dan_waktu_pembaruan_yang_tersedia(): void
    {
        Schema::table('produk', function (Blueprint $table): void {
            $table->timestamp('updated_at')->nullable();
        });
        $foto = 'https://gambar.example.test/tanaman.webp?lebar=640&tinggi=480';
        DB::table('produk')->where('id', 1)->update(['foto' => $foto, 'updated_at' => '2026-12-03 00:00:00']);

        $xml = simplexml_load_string($this->get(route('sitemap'))->assertOk()->streamedContent());
        $xml->registerXPathNamespace('peta', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $xml->registerXPathNamespace('image', 'http://www.google.com/schemas/sitemap-image/1.1');
        $this->assertSame([$foto], array_map('strval', $xml->xpath('//image:image/image:loc')));
        $this->assertSame(['2026-12-03T00:00:00+00:00'], array_map('strval', $xml->xpath('//peta:lastmod')));
    }

    public function test_beranda_tetap_tampil_bila_tabel_katalog_belum_ada(): void
    {
        Schema::drop('produk');
        Schema::drop('jasa');

        $this->get('/')->assertOk();
    }
}
