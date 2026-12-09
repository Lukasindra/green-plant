<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPesananJasa;
use App\Models\Jasa;
use App\Models\Kategori;
use App\Services\SupabaseStorageService;
use App\Support\FotoKatalog;
use App\Support\PencarianKatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JasaController extends Controller
{
    use PencarianKatalog;

    public function __construct(private SupabaseStorageService $storage) {}

    public function index(Request $request): View
    {
        $kata = $request->query('q');
        $kata = is_string($kata) ? mb_substr(trim($kata), 0, 100) : '';
        $kategoriAktif = $request->integer('kategori');
        $query = $this->terapkanPencarian(Jasa::query()->with('kategori'), $kata);
        $query->when($kategoriAktif > 0, fn ($query) => $query->where('kategori_id', $kategoriAktif));

        return view('admin.jasa.index', [
            'jasa' => $query->orderByDesc('id')->paginate(15)->withQueryString(),
            'kategori' => Kategori::query()->where('tipe', 'jasa')->orderBy('nama')->get(),
            'kategoriAktif' => $kategoriAktif,
            'kata' => $kata,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.jasa.create', [
            'jasa' => null,
            'kategori' => Kategori::query()
                ->where('tipe', 'jasa')
                ->orderBy('nama')
                ->get(),
        ]);
    }

    public function edit(Request $request, Jasa $jasa): View
    {
        return view('admin.jasa.create', [
            'jasa' => $jasa,
            'kategori' => Kategori::query()
                ->where('tipe', 'jasa')
                ->orderBy('nama')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedServiceData($request);
        $data['foto'] = $this->storePhoto($request);

        Jasa::create($data);

        return redirect()
            ->route('admin.jasa.index')
            ->with('status', 'Jasa berhasil ditambahkan.');
    }

    public function update(Request $request, Jasa $jasa): RedirectResponse
    {
        $data = $this->validatedServiceData($request, true);
        $newPhoto = $this->storePhoto($request);
        $oldPhoto = $jasa->foto;

        $data['foto'] = $newPhoto
            ?? ($request->boolean('hapus_foto') ? null : $oldPhoto);

        $jasa->update($data);

        if ($newPhoto !== null || $request->boolean('hapus_foto')) {
            $this->deletePhoto($oldPhoto);
        }

        return redirect()
            ->route('admin.jasa.index')
            ->with('status', 'Jasa berhasil diperbarui.');
    }

    public function destroy(Request $request, Jasa $jasa): RedirectResponse
    {
        if (DetailPesananJasa::query()->where('jasa_id', $jasa->id)->exists()) {
            return redirect()
                ->route('admin.jasa.index')
                ->with('error', 'Jasa tidak dapat dihapus karena sudah tercatat dalam pesanan.');
        }

        $foto = $jasa->foto;
        $jasa->delete();
        $this->deletePhoto($foto);

        return redirect()
            ->route('admin.jasa.index')
            ->with('status', 'Jasa berhasil dihapus.');
    }

    private function validatedServiceData(Request $request, bool $updating = false): array
    {
        $rules = [
            'nama' => ['required', 'string', 'max:100'],
            'kategori_id' => [
                'nullable',
                'integer',
                Rule::exists('kategori', 'id')->where('tipe', 'jasa'),
            ],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'harga' => ['required', 'integer', 'min:0', 'max:4294967295'],
            // Nilai harus sesuai dengan constraint jasa_satuan_check dari basis data Supabase
            'satuan' => ['required', 'string', Rule::in(['paket', 'm2', 'kunjungan'])],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if ($updating) {
            $rules['hapus_foto'] = ['nullable', 'boolean'];
        }

        return $request->validate($rules, [
            'kategori_id.exists' => 'Kategori yang dipilih bukan kategori jasa.',
            'satuan.required' => 'Satuan wajib dipilih.',
            'satuan.in' => 'Satuan harus salah satu dari: paket, m2, atau kunjungan.',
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

        $image = $request->file('foto');

        if ($this->storage->aktif()) {
            return $this->storage->unggah($image, 'services');
        }

        $directory = public_path('images/jasa');
        File::ensureDirectoryExists($directory);

        $photo = $image->hashName();
        if (File::put($directory.'/'.$photo, $image->get()) === false) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'foto' => 'Foto gagal disimpan. Silakan coba lagi.',
            ]);
        }

        FotoKatalog::buatVarian('images/jasa/'.$photo);

        return $photo;
    }

    private function deletePhoto(?string $photo): void
    {
        if ($photo === null) {
            return;
        }

        if (preg_match('#^https?://#i', $photo)) {
            $this->storage->hapus($photo);

            return;
        }

        if (basename($photo) !== $photo) {
            return;
        }

        $path = public_path('images/jasa/'.$photo);

        if (File::isFile($path)) {
            File::delete($path);
        }
        FotoKatalog::hapusVarian('images/jasa/'.$photo);
    }
}
