<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPesananProduk;
use App\Models\Kategori;
use App\Models\MutasiStok;
use App\Models\Produk;
use App\Support\FotoKatalog;
use App\Support\PencarianKatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProdukController extends Controller
{
    use PencarianKatalog;

    public function index(Request $request): View
    {
        $kata = $request->query('q');
        $kata = is_string($kata) ? mb_substr(trim($kata), 0, 100) : '';
        $kategoriAktif = $request->integer('kategori');
        $query = $this->terapkanPencarian(Produk::query()->with('kategori'), $kata);
        $query->when($kategoriAktif > 0, fn ($query) => $query->where('kategori_id', $kategoriAktif));

        $stok = in_array($request->query('stok'), ['tersedia', 'habis', 'rendah'], true) ? $request->query('stok') : null;
        match ($stok) {
            'tersedia' => $query->where('stok', '>', 0),
            'habis' => $query->where('stok', 0),
            'rendah' => $query->where('stok', '<=', Produk::BATAS_STOK_RENDAH),
            default => null,
        };

        return view('admin.produk.index', [
            'produk' => $query->orderByDesc('id')->paginate(15)->withQueryString(),
            'kategori' => Kategori::query()->where('tipe', 'produk')->orderBy('nama')->get(),
            'kategoriAktif' => $kategoriAktif,
            'kata' => $kata,
            'stok' => $stok,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.produk.create', [
            'produk' => null,
            'kategori' => Kategori::query()
                ->where('tipe', 'produk')
                ->orderBy('nama')
                ->get(),
        ]);
    }

    public function edit(Request $request, Produk $produk): View
    {
        return view('admin.produk.create', [
            'produk' => $produk,
            'kategori' => Kategori::query()
                ->where('tipe', 'produk')
                ->orderBy('nama')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedProductData($request);
        $data['foto'] = $this->storePhoto($request);

        DB::transaction(function () use ($data): void {
            $produk = Produk::create($data);
            MutasiStok::catat($produk, 0, 'masuk', referensiTipe: 'saldo_awal', catatan: 'Stok awal produk baru.');
        });

        return redirect()
            ->route('admin.produk.index')
            ->with('status', 'Produk berhasil ditambahkan.');
    }

    public function update(Request $request, Produk $produk): RedirectResponse
    {
        $data = $this->validatedProductData($request, true);
        $newPhoto = $this->storePhoto($request);
        $oldPhoto = $produk->foto;

        $data['foto'] = $newPhoto
            ?? ($request->boolean('hapus_foto') ? null : $oldPhoto);

        DB::transaction(function () use ($produk, $data): void {
            $segar = Produk::lockForUpdate()->findOrFail($produk->id);
            $stokSebelum = $segar->stok;
            $segar->update($data);
            MutasiStok::catat($segar, $stokSebelum, 'penyesuaian', catatan: 'Stok diperbarui admin.');
        });

        if ($newPhoto !== null || $request->boolean('hapus_foto')) {
            $this->deletePhoto($oldPhoto);
        }

        return redirect()
            ->route('admin.produk.index')
            ->with('status', 'Produk berhasil diperbarui.');
    }

    public function destroy(Request $request, Produk $produk): RedirectResponse
    {
        $dihapus = DB::transaction(function () use ($produk): ?Produk {
            $segar = Produk::lockForUpdate()->findOrFail($produk->id);
            if (DetailPesananProduk::where('produk_id', $segar->id)->exists()) {
                return null;
            }

            $stokSebelum = $segar->stok;
            $segar->stok = 0;
            MutasiStok::catat($segar, $stokSebelum, 'penyesuaian', catatan: 'Saldo ditutup karena produk dihapus.');
            $segar->delete();

            return $segar;
        });
        if (! $dihapus) {
            return redirect()
                ->route('admin.produk.index')
                ->with('error', 'Produk tidak dapat dihapus karena sudah tercatat dalam pesanan.');
        }

        $this->deletePhoto($dihapus->foto);

        return redirect()
            ->route('admin.produk.index')
            ->with('status', 'Produk berhasil dihapus.');
    }

    private function validatedProductData(Request $request, bool $updating = false): array
    {
        $rules = [
            'nama' => ['required', 'string', 'max:100'],
            'kategori_id' => [
                'nullable',
                'integer',
                Rule::exists('kategori', 'id')->where('tipe', 'produk'),
            ],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'harga' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'stok' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if ($updating) {
            $rules['hapus_foto'] = ['nullable', 'boolean'];
        }

        return $request->validate($rules, [
            'kategori_id.exists' => 'Kategori yang dipilih bukan kategori produk.',
            'foto.image' => 'File foto harus berupa gambar.',
            'foto.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);
    }

    private function storePhoto(Request $request): ?string
    {
        if (! $request->hasFile('foto')) {
            return null;
        }

        $directory = public_path('images/produk');
        File::ensureDirectoryExists($directory);

        $image = $request->file('foto');
        $photo = $image->hashName();
        if (File::put($directory.'/'.$photo, $image->get()) === false) {
            throw ValidationException::withMessages([
                'foto' => 'Foto gagal disimpan. Silakan coba lagi.',
            ]);
        }

        FotoKatalog::buatVarian('images/produk/'.$photo);

        return $photo;
    }

    private function deletePhoto(?string $photo): void
    {
        if ($photo === null || basename($photo) !== $photo) {
            return;
        }

        $path = public_path('images/produk/'.$photo);

        if (File::isFile($path)) {
            File::delete($path);
        }
        FotoKatalog::hapusVarian('images/produk/'.$photo);
    }
}
