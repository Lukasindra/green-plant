<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\Kategori;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProdukController extends Controller
{
    public function index(Request $request)
    {
        // Semua input dari URL divalidasi dulu
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'integer'],
            'maks' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'urut' => ['nullable', 'in:terbaru,termurah,termahal'],
        ]);

        $kategoriAktif = $data['kategori'] ?? null;
        $hargaTertinggi = (int) Produk::query()->max('harga');
        $batasHarga = max(1000000, (int) ceil($hargaTertinggi / 50000) * 50000);
        $filterMaks = array_key_exists('maks', $data) && $data['maks'] !== null
            ? (int) $data['maks']
            : null;
        $maks = $filterMaks ?? $batasHarga;
        $urut = $data['urut'] ?? 'terbaru';
        $q = trim((string) ($data['q'] ?? ''));

        $query = Produk::with('kategori');

        if ($filterMaks !== null) {
            $query->where('harga', '<=', $filterMaks);
        }

        if ($q !== '') {
            $query->where(function ($cari) use ($q) {
                $cari->whereLike('nama', "%{$q}%", caseSensitive: false)
                    ->orWhereLike('deskripsi', "%{$q}%", caseSensitive: false);
            });
        }

        if ($kategoriAktif) {
            $query->where('kategori_id', $kategoriAktif);
        }

        match ($urut) {
            'termurah' => $query->orderBy('harga'),
            'termahal' => $query->orderByDesc('harga'),
            default => $query->orderByDesc('id'),   // tabel produk tidak punya tanggal, jadi "terbaru" = id terbesar
        };

        /** @var Akun|null $akun */
        $akun = Auth::user();
        $favoritProdukIds = $akun?->isCustomer()
            ? $akun->favoritProduk()->pluck('produk.id')->all()
            : [];

        return view('produk.index', [
            'produk' => $query->paginate(12)->withQueryString(),
            'kategori' => Kategori::where('tipe', 'produk')->orderBy('nama')->get(),
            'kategoriAktif' => $kategoriAktif,
            'maks' => $maks,
            'batasHarga' => $batasHarga,
            'urut' => $urut,
            'q' => $q,
            'favoritProdukIds' => $favoritProdukIds,
        ]);
    }

    public function show(Produk $produk)
    {
        /** @var Akun|null $akun */
        $akun = Auth::user();
        $favoritProdukIds = $akun?->isCustomer()
            ? $akun->favoritProduk()->pluck('produk.id')->all()
            : [];

        return view('produk.show', [
            'produk' => $produk->load('kategori'),
            'terkait' => Produk::with('kategori')
                ->where('kategori_id', $produk->kategori_id)
                ->whereKeyNot($produk->id)
                ->orderByDesc('id')
                ->limit(6)
                ->get(),
            'favoritProdukIds' => $favoritProdukIds,
        ]);
    }
}
