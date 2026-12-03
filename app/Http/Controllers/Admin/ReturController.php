<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MutasiStok;
use App\Models\PesananProduk;
use App\Models\Produk;
use App\Models\Retur;
use App\Support\SkemaCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $retur = Retur::query()->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest('id')->paginate(20)->withQueryString();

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
                if ($data['nominal'] > $pesanan->total_bayar) {
                    throw ValidationException::withMessages(['nominal' => 'Nominal retur tidak boleh melebihi total pembayaran.']);
                }
                if ($pesanan instanceof PesananProduk) {
                    $this->kembalikanStok($retur, $pesanan);
                }
                $retur->nominal = $data['nominal'];
            }

            $retur->status = $data['status_retur'];
            $retur->catatan_admin = $data['catatan_admin'] ?? $retur->catatan_admin;
            $retur->save();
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

    private function kembalikanStok(Retur $retur, PesananProduk $pesanan): void
    {
        abort_unless(SkemaCache::adaTabel('mutasi_stok'), 503);
        $detail = $pesanan->detail()->orderBy('produk_id')->get()->groupBy('produk_id');
        if ($detail->isEmpty()) {
            throw ValidationException::withMessages(['status_retur' => 'Detail produk pesanan tidak tersedia.']);
        }

        foreach ($detail as $id => $baris) {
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
