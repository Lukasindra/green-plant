<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MutasiStok;
use App\Models\PesananProduk;
use App\Models\Produk;
use App\Models\Retur;
use App\Support\CatatanPesanan;
use App\Support\PemberitahuanRetur;
use App\Support\SkemaCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReturController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(SkemaCache::adaTabel('retur'), 503);
        $status = $request->query('status', 'diminta');
        $status = is_string($status) && isset(Retur::STATUS[$status]) ? $status : '';
        $query = Retur::query()->when($status !== '', fn ($query) => $query->where('status', $status));
        if (SkemaCache::adaTabel('retur_detail')) {
            $query->with('detail.produk:id,nama', 'detail.jasa:id,nama');
        }
        $retur = $query->latest('id')->paginate(20)->withQueryString();

        return view('admin.retur', compact('retur', 'status'));
    }

    public function update(Request $request, Retur $retur): RedirectResponse
    {
        $data = $request->validate([
            'status_retur' => ['required', Rule::in(array_keys(Retur::STATUS))],
            'nominal' => ['required_if:status_retur,disetujui', 'nullable', 'integer', 'min:0'],
            'catatan_admin' => ['nullable', 'string', 'max:1500'],
        ]);

        DB::transaction(function () use ($retur, $data): void {
            $pesanan = $retur->pesanan()->lockForUpdate()->firstOrFail();
            $retur = Retur::lockForUpdate()->findOrFail($retur->id);
            if (! in_array($data['status_retur'], $retur->aksiBerikutnya(), true)) {
                throw ValidationException::withMessages(['status_retur' => 'Tindakan tidak sesuai dengan status retur terkini.']);
            }

            if ($data['status_retur'] === 'disetujui') {
                abort_unless(SkemaCache::adaTabel('retur_detail'), 503);
                if ($data['nominal'] > Retur::sisaNominal($pesanan, $retur->id)) {
                    throw ValidationException::withMessages(['nominal' => 'Nominal retur tidak boleh melebihi sisa total pembayaran.']);
                }
                $detail = $retur->detail()->get()->groupBy($retur->tipe_pesanan.'_id');
                $tersedia = Retur::itemTersedia($pesanan, $retur->id);
                if ($detail->isEmpty() || $detail->contains(fn ($baris, $id) => $baris->sum('qty') > ($tersedia->get($id)['qty'] ?? 0))) {
                    throw ValidationException::withMessages(['status_retur' => 'Jumlah retur melebihi sisa unit yang tersedia.']);
                }

                if ($pesanan instanceof PesananProduk) {
                    $this->kembalikanStok($retur, $detail);
                }
                $retur->nominal = $data['nominal'];
            } elseif ($data['status_retur'] === 'ditolak') {
                $retur->nominal = null;
            }

            $retur->status = $data['status_retur'];
            $retur->catatan_admin = $data['catatan_admin'] ?? $retur->catatan_admin;
            $retur->save();

            CatatanPesanan::catat($pesanan, 'retur_'.$retur->status);
            DB::afterCommit(fn () => PemberitahuanRetur::kirim($retur, $pesanan));
        });

        return back()->with('status', 'Status retur diperbarui.');
    }

    public function lampiran(Retur $retur): StreamedResponse
    {
        abort_unless($retur->foto && Storage::disk('local')->exists($retur->foto), 404);

        return Storage::disk('local')->download(
            $retur->foto,
            'lampiran-retur-'.$retur->id.'.'.pathinfo($retur->foto, PATHINFO_EXTENSION),
            ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']
        );
    }

    private function kembalikanStok(Retur $retur, Collection $detail): void
    {
        abort_unless(SkemaCache::adaTabel('mutasi_stok'), 503);

        foreach ($detail->sortKeys() as $id => $baris) {
            $produk = Produk::lockForUpdate()->find($id);
            if (! $produk) {
                throw ValidationException::withMessages(['status_retur' => 'Produk dalam pesanan sudah tidak tersedia.']);
            }
            $stokSebelum = $produk->stok;
            $produk->increment('stok', (int) $baris->sum('qty'));
            MutasiStok::catat($produk, $stokSebelum, 'masuk', 'retur', $retur->id, 'Stok dikembalikan saat retur disetujui.');
        }
    }
}
