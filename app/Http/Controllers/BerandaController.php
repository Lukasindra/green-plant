<?php

namespace App\Http\Controllers;

use App\Models\Jasa;
use App\Models\Produk;
use Illuminate\Database\QueryException;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function __invoke(): View
    {
        try {
            $produk = Produk::with('kategori')->orderByDesc('id')->limit(12)->get();
            $jasa = Jasa::with('kategori')->orderByDesc('id')->limit(6)->get();
        } catch (QueryException $e) {
            if (! in_array((string) $e->getCode(), ['42P01', '42S02'], true)
                && ! str_contains($e->getPrevious()?->getMessage() ?? '', 'no such table:')) {
                throw $e;
            }

            $produk = collect();
            $jasa = collect();
        }

        return view('beranda.index', compact('produk', 'jasa'));
    }
}
