<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\Kategori;
use App\Models\Produk;
use App\Support\PencarianKatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class ProdukController extends Controller
{
    use PencarianKatalog;

    private const FILTER = ['min_harga', 'maks', 'stok', 'urut'];

    public function index(Request $request): View
    {
        // Semua input dari URL divalidasi dulu
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'integer'],
            'maks'     => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'min_harga' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'stok' => ['nullable', 'in:tersedia,habis'],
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
        $minHarga = (int) ($data['min_harga'] ?? 0);
        $stok = $data['stok'] ?? null;

        $query = Produk::with('kategori')
            ->when(isset($data['min_harga']), fn ($query) => $query->where('harga', '>=', $minHarga))
            ->when(isset($data['maks']), fn ($query) => $query->where('harga', '<=', $maks))
            ->when($stok, fn ($query) => $query->where('stok', $stok === 'habis' ? '=' : '>', 0));

        $this->terapkanPencarian($query, $q);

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
        $produk = $query->paginate(12)->withQueryString();

        return view('produk.index', [
            'produk' => $produk,
            'kategori' => Kategori::where('tipe', 'produk')->orderBy('nama')->get(),
            'kategoriAktif' => $kategoriAktif,
            'maks'          => $maks,
            'batasHarga'    => $batasHarga,
            'urut'          => $urut,
            'q'             => $q,
            'minHarga'      => $minHarga,
            'stok'          => $stok,
            'parameterKatalog' => $this->parameterKatalog($request, self::FILTER),
            'favoritProdukIds' => $akun?->favoritTampil($produk->getCollection()->modelKeys()) ?? [],
        ]);
    }

    public function show(Request $request, Produk $produk): View
    {
        /** @var Akun|null $akun */
        $akun = Auth::user();
        $terkait = Produk::with('kategori')
            ->where('kategori_id', $produk->kategori_id)
            ->whereKeyNot($produk->id)
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('produk.show', [
            'produk'  => $produk->load('kategori'),
            'parameterKatalog' => $this->parameterKatalog($request, self::FILTER),
            'terkait' => $terkait,
            'favoritProdukIds' => $akun?->favoritTampil([$produk->getKey(), ...$terkait->modelKeys()]) ?? [],
        ]);
    }
}
