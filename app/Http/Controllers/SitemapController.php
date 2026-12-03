<?php

namespace App\Http\Controllers;

use App\Models\Jasa;
use App\Models\Produk;
use App\Support\SeoPublik;
use App\Support\SkemaCache;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SitemapController extends Controller
{
    public function __invoke(): StreamedResponse
    {
        return response()->stream(function (): void {
            echo '<?xml version="1.0" encoding="UTF-8"?>';
            echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">';

            foreach (array_keys(SeoPublik::HALAMAN) as $rute) {
                $this->tulisUrl(SeoPublik::url($rute));
            }

            foreach (['produk' => Produk::class, 'jasa' => Jasa::class] as $tipe => $model) {
                $tabel = (new $model)->getTable();
                if (SkemaCache::adaTabel($tabel)) {
                    $kolom = ['id'];
                    foreach (['foto', 'updated_at'] as $nama) {
                        if (SkemaCache::adaKolom($tabel, $nama)) {
                            $kolom[] = $nama;
                        }
                    }
                    foreach ($model::query()->select($kolom)->lazyById() as $item) {
                        $pembaruan = $item->getAttribute('updated_at');
                        $this->tulisUrl(
                            SeoPublik::url($tipe.'.show', [$item]),
                            $pembaruan ? Carbon::parse($pembaruan)->toAtomString() : null,
                            SeoPublik::gambarKatalog($tipe, $item->getAttribute('foto')),
                        );
                    }
                }
            }

            echo '</urlset>';
        }, headers: ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function tulisUrl(string $url, ?string $pembaruan = null, ?string $gambar = null): void
    {
        echo '<url><loc>'.$this->xml($url).'</loc>';
        if ($pembaruan !== null) {
            echo '<lastmod>'.$this->xml($pembaruan).'</lastmod>';
        }
        if ($gambar !== null) {
            echo '<image:image><image:loc>'.$this->xml($gambar).'</image:loc></image:image>';
        }
        echo '</url>';
    }

    private function xml(string $nilai): string
    {
        return htmlspecialchars($nilai, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
