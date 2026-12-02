<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cache pengecekan keberadaan tabel dan kolom per request.
 *
 * Mengurangi round-trip ke information_schema (terutama saat DB berada di Supabase)
 * tanpa mengganggu isolasi skema SQLite :memory: saat menjalankan unit test.
 */
class SkemaCache
{
    /** @var array<string, bool> */
    private static array $tabel = [];

    /** @var array<string, array<string, int>> */
    private static array $kolom = [];

    public static function adaTabel(string $tabel): bool
    {
        if (app()->runningUnitTests()) {
            return Schema::hasTable($tabel);
        }

        $kunci = self::kunci($tabel);

        if (! array_key_exists($kunci, self::$tabel)) {
            self::$tabel[$kunci] = Schema::hasTable($tabel);
        }

        return self::$tabel[$kunci];
    }

    public static function adaKolom(string $tabel, string $kolom): bool
    {
        if (app()->runningUnitTests()) {
            return Schema::hasColumn($tabel, $kolom);
        }

        if (! self::adaTabel($tabel)) {
            return false;
        }

        $kunci = self::kunci($tabel);

        if (! array_key_exists($kunci, self::$kolom)) {
            $daftar = array_map('strtolower', Schema::getColumnListing($tabel));
            self::$kolom[$kunci] = array_flip($daftar);
        }

        return isset(self::$kolom[$kunci][strtolower($kolom)]);
    }

    public static function bersihkan(): void
    {
        self::$tabel = [];
        self::$kolom = [];
    }

    private static function kunci(string $tabel): string
    {
        return DB::getDefaultConnection() . ':' . strtolower($tabel);
    }
}
