<?php

namespace App\Http\Controllers;

use App\Models\PesananJasa;
use App\Models\Retur;
use App\Models\Ulasan;
use App\Services\PembayaranService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class PesananJasaController extends Controller
{
    public function index()
    {
        $customer = Auth::user()->customer;
        abort_if(! $customer, 403, 'Halaman ini hanya untuk akun customer.');

        $pesanan = PesananJasa::where('customer_id', $customer->id)
            ->orderByDesc('id')
            ->paginate(10);

        return view('pesanan-jasa.index', compact('pesanan'));
    }

    public function show(PesananJasa $pesanan)
    {
        Gate::authorize('view', $pesanan);

        $pesanan->load('detail.jasa');

        if (Schema::hasTable('riwayat_pesanan')) {
            $pesanan->load('riwayat');
        }

        return view('pesanan-jasa.show', ['pesanan' => $pesanan, 'ulasan' => Ulasan::untukPesanan($pesanan), 'riwayatRetur' => Retur::riwayat($pesanan)]);
    }

    public function invoice(PesananJasa $pesanan)
    {
        Gate::authorize('view', $pesanan);

        $pesanan->load('detail.jasa', 'customer.akun');

        return view('invoice', [
            'pesanan' => $pesanan,
            'tipe' => 'jasa',
        ]);
    }

    // Customer membatalkan pesanannya sendiri selama pembayaran belum dikonfirmasi Midtrans.
    public function batalkan(PesananJasa $pesanan)
    {
        Gate::authorize('batalkan', $pesanan);

        if (! app(PembayaranService::class)->batalkanPesanan($pesanan, 'jasa', 'Dibatalkan oleh pelanggan.', true)) {
            return redirect()->route('pesanan-jasa.show', $pesanan)
                ->with('error', 'Pesanan belum dapat dibatalkan. Periksa status pembayaran terbaru.');
        }

        return redirect()
            ->route('pesanan-jasa.show', $pesanan)
            ->with('status', "Pesanan {$pesanan->kode} berhasil dibatalkan.");
    }
}
