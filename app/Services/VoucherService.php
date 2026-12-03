<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Models\Voucher;
use App\Models\VoucherPemakaian;
use App\Support\SkemaCache;
use Illuminate\Validation\ValidationException;

class VoucherService
{
    /** @return array{voucher: ?Voucher, diskon: int} */
    public function tawaran(Customer $customer, ?string $kode, int $subtotal, bool $kunci = false): array
    {
        if (blank($kode)) {
            return ['voucher' => null, 'diskon' => 0];
        }

        $voucher = SkemaCache::adaTabel('voucher') && SkemaCache::adaTabel('voucher_pemakaian')
            ? Voucher::where('kode', strtoupper(trim($kode)))->when($kunci, fn ($query) => $query->lockForUpdate())->first()
            : null;
        if (! $voucher || ! $voucher->aktif || $voucher->mulai?->isFuture() || $voucher->berakhir?->lte(now())) {
            throw ValidationException::withMessages(['voucher' => 'Kode voucher tidak berlaku atau sudah kedaluwarsa.']);
        }
        if ($voucher->kuota !== null && $voucher->terpakai >= $voucher->kuota) {
            throw ValidationException::withMessages(['voucher' => 'Kuota voucher sudah habis.']);
        }
        if ($subtotal < $voucher->min_belanja) {
            throw ValidationException::withMessages(['voucher' => 'Subtotal belum memenuhi minimum belanja voucher.']);
        }
        if ($voucher->sekali_per_akun && $voucher->pemakaian()->where('akun_id', $customer->akun_id)->whereNull('dibatalkan_pada')->exists()) {
            throw ValidationException::withMessages(['voucher' => 'Voucher ini sudah digunakan untuk akun Anda.']);
        }

        $diskon = $voucher->tipe === 'persen'
            ? intdiv($subtotal * (int) $voucher->nilai, 100)
            : (int) $voucher->nilai;

        $diskon = min($diskon, $subtotal, $voucher->maks_diskon ?? PHP_INT_MAX);
        if ($diskon <= 0) {
            throw ValidationException::withMessages(['voucher' => 'Voucher ini tidak memberikan potongan untuk subtotal Anda.']);
        }

        return ['voucher' => $voucher, 'diskon' => $diskon];
    }

    /** Dipanggil dalam transaksi checkout setelah penawaran dikunci. */
    public function pakai(Voucher $voucher, PesananProduk|PesananJasa $pesanan, Customer $customer, int $diskon): void
    {
        $voucher->pemakaian()->create([
            'akun_id' => $customer->akun_id,
            'tipe_pesanan' => $pesanan instanceof PesananProduk ? 'produk' : 'jasa',
            'pesanan_id' => $pesanan->id,
            'nominal' => $diskon,
        ]);
        $voucher->increment('terpakai');
    }

    /** Dipanggil dalam transaksi pembatalan setelah pesanan dikunci. */
    public function kembalikan(PesananProduk|PesananJasa $pesanan): void
    {
        if (! SkemaCache::adaTabel('voucher') || ! SkemaCache::adaTabel('voucher_pemakaian')) {
            return;
        }

        $pemakaian = VoucherPemakaian::where('tipe_pesanan', $pesanan instanceof PesananProduk ? 'produk' : 'jasa')->where('pesanan_id', $pesanan->id)
            ->whereNull('dibatalkan_pada')->first();
        if ($pemakaian) {
            Voucher::whereKey($pemakaian->voucher_id)->where('terpakai', '>', 0)->decrement('terpakai');
            $pemakaian->forceFill(['dibatalkan_pada' => now()])->save();
        }
    }
}
