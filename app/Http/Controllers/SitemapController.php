<?php

namespace App\Http\Controllers;

use App\Models\Jasa;
use App\Models\Produk;
use App\Support\SeoPublik;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SitemapController extends Controller
{
    public function __invoke(): StreamedResponse
    {
        return response()->stream(function (): void {
            echo '<?xml version="1.0" encoding="UTF-8"?>';
            echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

            foreach (array_keys(SeoPublik::HALAMAN) as $rute) {
                $this->tulisUrl(SeoPublik::url($rute));
            }

            foreach (['produk' => Produk::class, 'jasa' => Jasa::class] as $tipe => $model) {
                if (Schema::hasTable((new $model)->getTable())) {
                    foreach ($model::query()->select('id')->lazyById() as $item) {
                        $this->tulisUrl(SeoPublik::url($tipe.'.show', [$item]));
                    }
                }
            }

            echo '</urlset>';
        }, headers: ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function tulisUrl(string $url): void
    {
        echo '<url><loc>'.htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc></url>';
    }
}
