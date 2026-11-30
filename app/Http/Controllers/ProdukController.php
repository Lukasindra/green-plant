<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Produk;
use App\Support\PencarianKatalog;
use Illuminate\Http\Request;

class ProdukController extends Controller
{
    use PencarianKatalog;

    public function index(Request $request)
    {
        // Semua input dari URL divalidasi dulu
        $data = $request->validate([
            'q'        => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'integer'],
            'maks'     => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'urut'     => ['nullable', 'in:terbaru,termurah,termahal'],
        ]);

        $kategoriAktif = $data['kategori'] ?? null;
        $q             = trim((string) ($data['q'] ?? ''));
        $urut          = $data['urut'] ?? 'terbaru';

        // Batas slider mengikuti harga produk tertinggi supaya produk mahal
        // tidak otomatis tersaring keluar dari katalog.
        $hargaTertinggi = (int) (Produk::max('harga') ?? 0);
        $hargaMaksimum  = min(100000000, max(1000000, (int) (ceil($hargaTertinggi / 100000) * 100000)));
        $maks           = $data['maks'] ?? $hargaMaksimum;
        $batasHarga     = max($hargaMaksimum, (int) $maks);

        $query = Produk::with('kategori')->where('harga', '<=', $maks);

        $this->terapkanPencarian($query, $q);

        if ($kategoriAktif) {
            $query->where('kategori_id', $kategoriAktif);
        }

        match ($urut) {
            'termurah' => $query->orderBy('harga'),
            'termahal' => $query->orderByDesc('harga'),
            default    => $query->orderByDesc('id'),   // tabel produk tidak punya tanggal, jadi "terbaru" = id terbesar
        };

        return view('produk.index', [
            'produk'        => $query->paginate(12)->withQueryString(),
            'kategori'      => Kategori::where('tipe', 'produk')->orderBy('nama')->get(),
            'kategoriAktif' => $kategoriAktif,
            'maks'          => $maks,
            'batasHarga'    => $batasHarga,
            'urut'          => $urut,
            'q'             => $q,
        ]);
    }

    public function show(Produk $produk)
    {
        return view('produk.show', [
            'produk'  => $produk->load('kategori'),
            'terkait' => Produk::with('kategori')
                ->where('kategori_id', $produk->kategori_id)
                ->whereKeyNot($produk->id)
                ->orderByDesc('id')
                ->limit(6)
                ->get(),
        ]);
    }
}
