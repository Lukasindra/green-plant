<?php

namespace App\Http\Controllers;

use App\Models\PesananProduk;
use App\Models\Retur;
use App\Models\Ulasan;
use App\Services\PembayaranService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class PesananController extends Controller
{
    public function index()
    {
        $customer = Auth::user()->customer;
        abort_if(! $customer, 403, 'Halaman ini hanya untuk akun customer.');

        $pesanan = PesananProduk::where('customer_id', $customer->id)
            ->orderByDesc('id')
            ->paginate(10);

        return view('pesanan.index', compact('pesanan'));
    }

    public function show(PesananProduk $pesanan)
    {
        Gate::authorize('view', $pesanan);

        $pesanan->load('detail.produk');

        if (Schema::hasTable('riwayat_pesanan')) {
            $pesanan->load('riwayat');
        }

        return view('pesanan.show', ['pesanan' => $pesanan, 'ulasan' => Ulasan::untukPesanan($pesanan), 'riwayatRetur' => Retur::riwayat($pesanan)]);
    }

    public function invoice(PesananProduk $pesanan)
    {
        Gate::authorize('view', $pesanan);

        $pesanan->load('detail.produk', 'customer.akun');

        return view('invoice', [
            'pesanan' => $pesanan,
            'tipe' => 'produk',
        ]);
    }

    // Customer membatalkan pesanannya sendiri selama pembayaran belum dikonfirmasi Midtrans.
    // Stok produk baru berkurang saat lunas, jadi tidak ada stok yang perlu dikembalikan.
    public function batalkan(PesananProduk $pesanan)
    {
        Gate::authorize('batalkan', $pesanan);

        if (! app(PembayaranService::class)->batalkanPesanan($pesanan, 'produk', 'Dibatalkan oleh pelanggan.', true)) {
            return redirect()->route('pesanan.show', $pesanan)
                ->with('error', 'Pesanan belum dapat dibatalkan. Periksa status pembayaran terbaru.');
        }

        return redirect()
            ->route('pesanan.show', $pesanan)
            ->with('status', "Pesanan {$pesanan->kode} berhasil dibatalkan.");
    }
}
