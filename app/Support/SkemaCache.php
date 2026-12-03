<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SkemaCache
{
    private const KUNCI_CACHE = 'toko.skema.';

    public static function adaTabel(string $tabel): bool
    {
        if (! request()->route() || app()->runningUnitTests()) {
            return Schema::hasTable($tabel);
        }

        $atribut = request()->attributes;
        $kunci = self::kunci('tabel', $tabel);
        if (! $atribut->has($kunci)) {
            $atribut->set($kunci, Schema::hasTable($tabel));
        }

        return $atribut->get($kunci);
    }

    public static function adaKolom(string $tabel, string $kolom): bool
    {
        if (! request()->route() || app()->runningUnitTests()) {
            return Schema::hasColumn($tabel, $kolom);
        }

        if (! self::adaTabel($tabel)) {
            return false;
        }

        $atribut = request()->attributes;
        $kunci = self::kunci('kolom', $tabel);
        if (! $atribut->has($kunci)) {
            $atribut->set($kunci, array_flip(array_map('strtolower', Schema::getColumnListing($tabel))));
        }

        return isset($atribut->get($kunci)[strtolower($kolom)]);
    }

    public static function bersihkan(): void
    {
        $atribut = request()->attributes;
        foreach ($atribut->keys() as $kunci) {
            if (str_starts_with($kunci, self::KUNCI_CACHE)) {
                $atribut->remove($kunci);
            }
        }
    }

    private static function kunci(string $jenis, string $tabel): string
    {
        return self::KUNCI_CACHE.$jenis.':'.DB::getDefaultConnection().':'.strtolower($tabel);
    }
}
