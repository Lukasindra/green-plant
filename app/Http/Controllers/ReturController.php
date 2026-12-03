<?php

namespace App\Http\Controllers;

use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Models\Retur;
use App\Support\CatatanPesanan;
use App\Support\PemberitahuanRetur;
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
        abort_unless(SkemaCache::adaTabel('retur') && SkemaCache::adaTabel('retur_detail'), 503);
        $data = $request->validate([
            'alasan_retur' => ['required', 'string', 'max:1500'],
            'lampiran_retur' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'item_retur' => ['required', 'array'],
            'item_retur.*' => ['nullable', 'integer', 'min:0'],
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

                $tersedia = Retur::itemTersedia($pesanan);
                $rincian = [];
                foreach ($data['item_retur'] as $id => $qty) {
                    $qty = (int) $qty;
                    if ($qty === 0) {
                        continue;
                    }
                    $item = $tersedia->get($id);
                    if ($item === null || $qty > $item['qty']) {
                        throw ValidationException::withMessages(['item_retur' => 'Jumlah retur melebihi sisa unit yang tersedia.']);
                    }
                    $rincian[] = [$tipe.'_id' => $id, 'qty' => $qty, 'nominal' => $qty * $item['harga']];
                }
                if ($rincian === []) {
                    throw ValidationException::withMessages(['item_retur' => 'Pilih minimal satu unit untuk diretur.']);
                }

                $retur = Retur::create([
                    'tipe_pesanan' => $tipe, 'pesanan_id' => $pesanan->id, 'akun_id' => $akun->id,
                    'alasan' => $data['alasan_retur'], 'foto' => $foto,
                    'nominal' => min(array_sum(array_column($rincian, 'nominal')), Retur::sisaNominal($pesanan)),
                ]);
                $retur->detail()->createMany($rincian);
                CatatanPesanan::catat($pesanan, 'retur_diminta');
                DB::afterCommit(fn () => PemberitahuanRetur::kirimAdmin($retur, $pesanan));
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
