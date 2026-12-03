<?php

namespace App\Http\Controllers;

use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Models\Ulasan;
use App\Support\SkemaCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UlasanController extends Controller
{
    public function produk(Request $request, PesananProduk $pesanan): RedirectResponse
    {
        return $this->simpan($request, $pesanan, 'produk');
    }

    public function jasa(Request $request, PesananJasa $pesanan): RedirectResponse
    {
        return $this->simpan($request, $pesanan, 'jasa');
    }

    private function simpan(Request $request, PesananProduk|PesananJasa $pesanan, string $tipe): RedirectResponse
    {
        $akun = $request->user();
        abort_unless($akun->isCustomer() && $pesanan->customer?->akun_id === $akun->id, 403);
        abort_unless(SkemaCache::adaTabel('ulasan'), 503);

        $data = $request->validate([
            'item' => ['required', 'integer', 'min:1'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['nullable', 'string', 'max:1500'],
        ]);

        DB::transaction(function () use ($pesanan, $tipe, $data, $akun): void {
            $pesanan = $pesanan->newQuery()->lockForUpdate()->findOrFail($pesanan->id);
            abort_unless($pesanan->status_pesanan === 'selesai' && $pesanan->sudahLunas(), 403);
            abort_unless($pesanan->detail()->where($tipe.'_id', $data['item'])->whereHas($tipe)->exists(), 404);

            if (Ulasan::untukPesanan($pesanan)->has((int) $data['item'])) {
                throw ValidationException::withMessages(['rating' => 'Item ini sudah diulas untuk pesanan tersebut.']);
            }

            Ulasan::create([
                'akun_id' => $akun->id,
                $tipe.'_id' => $data['item'],
                'pesanan_'.$tipe.'_id' => $pesanan->id,
                'rating' => $data['rating'],
                'komentar' => $data['komentar'] ?? null,
            ]);
        });

        return redirect()->route($tipe === 'produk' ? 'pesanan.show' : 'pesanan-jasa.show', $pesanan)
            ->with('status', 'Ulasan diterima dan menunggu moderasi.');
    }
}
