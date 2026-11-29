<?php

namespace App\Http\Controllers;

use App\Models\Jasa;
use App\Models\Produk;
use Illuminate\Support\Facades\Schema;

class BerandaController extends Controller
{
    public function __invoke()
    {
        // Guard defensif: bila tabel katalog belum ada, tampilkan beranda kosong
        if (! Schema::hasTable('produk') || ! Schema::hasTable('jasa')) {
            return view('beranda.index', [
                'produk' => collect(),
                'jasa' => collect(),
<<<<<<< HEAD
                'favoritProdukIds' => [],
=======
>>>>>>> d5468e22aa9736c2c1b64b95162c64999ca9805f
            ]);
        }

        $akun = auth()->user();
        $favoritProdukIds = $akun?->isCustomer()
            ? $akun->favoritProduk()->pluck('produk.id')->all()
            : [];

        return view('beranda.index', [
            // Katalog terbaru untuk section unggulan beranda
<<<<<<< HEAD
            'produk' => Produk::with('kategori')->orderByDesc('id')->limit(8)->get(),
            'jasa' => Jasa::with('kategori')->orderByDesc('id')->limit(4)->get(),
            'favoritProdukIds' => $favoritProdukIds,
=======
            'produk' => Produk::with('kategori')->orderByDesc('id')->limit(12)->get(),
            'jasa' => Jasa::with('kategori')->orderByDesc('id')->limit(6)->get(),
>>>>>>> d5468e22aa9736c2c1b64b95162c64999ca9805f
        ]);
    }
}
