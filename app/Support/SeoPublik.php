<?php

namespace App\Support;

use App\Models\Jasa;
use App\Models\Produk;
use Illuminate\Support\Str;

class SeoPublik
{
    public const HALAMAN = [
        'beranda' => 'Temukan tanaman hias dan pesan jasa pembuatan atau perawatan taman Green Plant.',
        'produk.index' => 'Jelajahi katalog tanaman hias Green Plant. Cari tanaman, cek harga, dan lihat ketersediaan stok.',
        'jasa.index' => 'Lihat pilihan jasa pembuatan dan perawatan taman Green Plant serta cara memesan jadwal.',
        'tentang' => 'Kenali Green Plant, toko tanaman hias dan penyedia jasa taman.',
        'kontak' => 'Temukan cara menghubungi Green Plant untuk pertanyaan tentang produk, jasa, dan pesanan.',
        'privasi' => 'Pelajari bagaimana Green Plant menggunakan data akun, pesanan, dan pembayaran.',
        'syarat' => 'Baca syarat pemesanan produk dan jasa taman di Green Plant.',
        'faq' => 'Temukan jawaban tentang pemesanan, pembayaran, pengiriman, dan jadwal jasa Green Plant.',
    ];

    public static function url(string $rute, array $parameter = []): string
    {
        return rtrim(config('app.url'), '/').route($rute, $parameter, false);
    }

    public static function gambarKatalog(string $tipe, ?string $foto): ?string
    {
        if ($foto && preg_match('#^https?://#i', $foto) && filter_var($foto, FILTER_VALIDATE_URL)) {
            return $foto;
        }

        $path = FotoKatalog::path($tipe, $foto);

        return $path ? rtrim(config('app.url'), '/').'/'.$path : null;
    }

    public static function metadata(string $judul): ?array
    {
        $rute = request()->route()?->getName();
        $produk = $rute === 'produk.show' ? request()->route('produk') : null;
        $jasa = $rute === 'jasa.show' ? request()->route('jasa') : null;
        $item = $produk instanceof Produk ? $produk : ($jasa instanceof Jasa ? $jasa : null);

        if (! isset(self::HALAMAN[$rute]) && ! $item) {
            return null;
        }

        $parameter = $item ? [$item] : [];
        $katalog = in_array($rute, ['produk.index', 'jasa.index'], true);
        $difilter = $katalog && request()->anyFilled(['q', 'kategori', 'urut', 'maks', 'min_harga', 'stok']);
        if ($katalog && ! $difilter && request()->integer('page') > 1) {
            $parameter['page'] = request()->integer('page');
        }

        $url = self::url($rute, $parameter);
        $deskripsi = self::HALAMAN[$rute] ?? Str::limit(Str::squish(strip_tags($item->deskripsi ?? '')), 155);
        $deskripsi = $deskripsi ?: $item->nama.' tersedia di katalog Green Plant.';
        $gambar = rtrim(config('app.url'), '/').'/images/brand/green-plant-share.jpg';

        $data = ['@context' => 'https://schema.org', '@type' => 'WebPage', 'name' => $judul, 'url' => $url, 'description' => $deskripsi];
        if ($rute === 'beranda') {
            $data = [
                '@context' => 'https://schema.org',
                '@graph' => [
                    ['@type' => 'WebSite', 'name' => 'Green Plant', 'url' => $url, 'inLanguage' => 'id'],
                    ['@type' => 'Organization', 'name' => 'Green Plant', 'url' => $url],
                ],
            ];
        }

        if ($item) {
            $tipe = $item instanceof Produk ? 'produk' : 'jasa';
            $foto = self::gambarKatalog($tipe, $item->foto);
            if ($foto) {
                $gambar = $foto;
                $data['image'] = $foto;
            }
            $data['@type'] = $item instanceof Produk ? 'Product' : 'Service';
            if ($item->ringkasan_ulasan) {
                $data['aggregateRating'] = ['@type' => 'AggregateRating', ...$item->ringkasan_ulasan];
            }
            $data['offers'] = [
                '@type' => 'Offer',
                'url' => $url,
                'price' => $item->harga,
                'priceCurrency' => 'IDR',
            ];
            if ($item instanceof Produk) {
                $data['offers']['availability'] = 'https://schema.org/'.($item->stok > 0 ? 'InStock' : 'OutOfStock');
            } else {
                $data['provider'] = ['@type' => 'Organization', 'name' => 'Green Plant'];
            }
        }

        return [
            'url' => $url,
            'deskripsi' => $deskripsi,
            'gambar' => $gambar,
            'tipe' => $item instanceof Produk ? 'product' : 'website',
            'robots' => $difilter ? 'noindex,follow' : 'index,follow',
            'data' => json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE),
        ];
    }
}
