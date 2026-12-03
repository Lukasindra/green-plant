<?php

namespace App\Http\Controllers;

use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Models\Retur;
use App\Support\SkemaCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReturController extends Controller
{
    public function produk(Request $request, PesananProduk $pesanan): RedirectResponse
    {
        return $this->ajukan($request, $pesanan, 'produk');
    }

    public function jasa(Request $request, PesananJasa $pesanan): RedirectResponse
    {
        return $this->ajukan($request, $pesanan, 'jasa');
    }

    private function ajukan(Request $request, PesananProduk|PesananJasa $pesanan, string $tipe): RedirectResponse
    {
        $akun = $request->user();
        abort_unless($akun->isCustomer() && $pesanan->customer?->akun_id === $akun->id, 403);
        abort_unless(SkemaCache::adaTabel('retur'), 503);
        $data = $request->validate([
            'alasan_retur' => ['required', 'string', 'max:1500'],
            'lampiran_retur' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        $foto = $request->file('lampiran_retur')?->store('retur', 'local');
        if ($foto === false) {
            throw ValidationException::withMessages(['lampiran_retur' => 'Lampiran belum berhasil disimpan.']);
        }

        try {
            DB::transaction(function () use ($pesanan, $tipe, $data, $akun, $foto): void {
                $pesanan = $pesanan->newQuery()->lockForUpdate()->findOrFail($pesanan->id);
                if (! Retur::dapatDiajukan($pesanan, Retur::terakhir($pesanan))) {
                    throw ValidationException::withMessages(['alasan_retur' => 'Pesanan ini belum dapat diajukan untuk retur.']);
                }

                Retur::create([
                    'tipe_pesanan' => $tipe, 'pesanan_id' => $pesanan->id, 'akun_id' => $akun->id,
                    'alasan' => $data['alasan_retur'], 'foto' => $foto,
                ]);
            });
        } catch (Throwable $e) {
            if ($foto) {
                Storage::disk('local')->delete($foto);
            }
            throw $e;
        }

        return redirect()->route($tipe === 'produk' ? 'pesanan.show' : 'pesanan-jasa.show', $pesanan)
            ->with('status', 'Pengajuan retur diterima.');
    }
}
