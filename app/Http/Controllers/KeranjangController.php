<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KeranjangController extends Controller
{
    // Keranjang disimpan di session: [produk_id => jumlah]

    public function index(): View
    {
        $cart   = session('cart', []);
        $produk = Produk::with('kategori')->whereIn('id', array_keys($cart))->get()->keyBy('id');

        $baris  = [];
        $bersih = [];
        $total  = 0;
        $perubahanStok = [];

        foreach ($cart as $id => $qty) {
            $p = $produk->get($id);

            // Produk sudah dihapus atau stoknya habis: buang dari keranjang
            if (! $p || $p->stok < 1) {
                $perubahanStok[] = $p
                    ? "{$p->nama} dihapus dari keranjang karena stok habis."
                    : "Produk #{$id} dihapus dari keranjang karena sudah tidak tersedia.";

                continue;
            }

            $jumlahAwal = (int) $qty;
            $qty = min($jumlahAwal, $p->stok);
            if ($qty < $jumlahAwal) {
                $perubahanStok[] = "Jumlah {$p->nama} berubah dari {$jumlahAwal} menjadi {$qty} sesuai stok.";
            }
            $bersih[$id] = $qty;

            $subtotal = $p->harga * $qty;              // harga selalu dihitung dari database
            $total   += $subtotal;
            $baris[]  = ['produk' => $p, 'qty' => $qty, 'subtotal' => $subtotal];
        }

        if ($bersih !== $cart) {
            session(['cart' => $bersih]);
        }

        return view('keranjang.index', compact('baris', 'total', 'perubahanStok'));
    }

    public function tambah(Request $request)
    {
        $data = $request->validate([
            'produk_id' => ['required', 'integer', 'exists:produk,id'],
            'qty'       => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        $produk = Produk::findOrFail($data['produk_id']);
        $tambah = (int) ($data['qty'] ?? 1);
        $cart   = session('cart', []);
        $sudah  = $cart[$produk->id] ?? 0;

        if ($sudah + $tambah > $produk->stok) {
            return back()->with('error', "Stok {$produk->nama} tidak mencukupi.");
        }

        $cart[$produk->id] = $sudah + $tambah;
        session(['cart' => $cart]);

        return back()->with('status', "{$produk->nama} ditambahkan ke keranjang.");
    }

    public function ubah(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'produk_id' => ['required', 'integer', 'exists:produk,id'],
            'aksi'      => ['required', 'in:tambah,kurang,atur'],
            'qty'       => ['required_if:aksi,atur', 'nullable', 'integer', 'min:1', 'max:1000'],
        ], [
            'qty.required_if' => 'Masukkan jumlah produk.',
            'qty.integer' => 'Jumlah produk harus berupa bilangan bulat.',
            'qty.min' => 'Jumlah produk minimal 1.',
            'qty.max' => 'Jumlah produk maksimal 1.000.',
        ]);

        $produk = Produk::findOrFail($data['produk_id']);
        $cart   = session('cart', []);

        if (! isset($cart[$produk->id])) {
            return back();
        }

        if ($data['aksi'] === 'tambah') {
            if ($cart[$produk->id] + 1 > $produk->stok) {
                return back()->with('error', "Stok {$produk->nama} hanya {$produk->stok}.");
            }
            $cart[$produk->id]++;
        } elseif ($data['aksi'] === 'atur') {
            $qty = (int) $data['qty'];
            if ($qty > $produk->stok) {
                return back()->with('error', "Stok {$produk->nama} hanya {$produk->stok}.");
            }
            $cart[$produk->id] = $qty;
        } else {
            $cart[$produk->id] = max(1, $cart[$produk->id] - 1);
        }

        session(['cart' => $cart]);

        if ($data['aksi'] === 'atur') {
            return back()->with('status', "Jumlah {$produk->nama} disimpan menjadi {$qty}.");
        }

        return back();
    }

    public function hapus(Produk $produk)
    {
        $cart = session('cart', []);
        unset($cart[$produk->id]);
        session(['cart' => $cart]);

        return back()->with('status', "{$produk->nama} dihapus dari keranjang.");
    }
}
