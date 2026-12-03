<?php

namespace App\Http\Controllers;

use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Support\SkemaCache;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class LacakPesananController extends Controller
{
    public function index(): Response
    {
        return $this->halaman();
    }

    public function cari(Request $request): Response
    {
        $data = validator($request->only(['invoice', 'email']), [
            'invoice' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:254'],
        ]);
        if ($data->fails()) {
            return $this->halaman(dicari: true);
        }

        $invoice = strtoupper(trim($data->validated()['invoice']));
        $email = mb_strtolower(trim($data->validated()['email']));
        foreach ([PesananProduk::class, PesananJasa::class] as $model) {
            if (! SkemaCache::adaKolom((new $model)->getTable(), 'invoice_number')) {
                continue;
            }

            $pesanan = $model::query()->where('invoice_number', $invoice)
                ->whereHas('customer.akun', fn ($query) => $query->whereRaw('LOWER(email) = ?', [$email]))->first();
            if ($pesanan) {
                return $this->halaman($pesanan, dicari: true);
            }
        }

        return $this->halaman(dicari: true);
    }

    private function halaman(PesananProduk|PesananJasa|null $pesanan = null, bool $dicari = false): Response
    {
        $riwayat = $pesanan && SkemaCache::adaTabel('riwayat_pesanan')
            ? $pesanan->riwayat()->latest('created_at')->latest('id')->limit(20)->get(['status', 'created_at'])
            : collect();

        return response()->view('informasi.lacak', compact('pesanan', 'dicari', 'riwayat'), headers: ['Cache-Control' => 'private, no-store']);
    }
}
