<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class PencarianPesanan
{
    public static function kata(Request $request): string
    {
        $kata = $request->query('q');

        return is_string($kata) ? mb_substr(trim($kata), 0, 100) : '';
    }

    public static function terapkan(Builder $query, string $kata): Builder
    {
        if ($kata === '') {
            return $query;
        }

        return $query->where(function (Builder $cari) use ($kata): void {
            $pola = '%'.$kata.'%';
            $cari->whereLike('kode', $pola)
                ->orWhereLike('invoice_number', $pola)
                ->orWhereHas('customer.akun', fn (Builder $akun) => $akun->whereLike('nama', $pola));
        });
    }
}
