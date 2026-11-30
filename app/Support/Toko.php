<?php

namespace App\Support;

use App\Models\Pengaturan;
use Illuminate\Support\Facades\Schema;

class Toko
{
    /** @param list<string> $kunci */
    public static function pengaturan(array $kunci): array
    {
        $tersimpan = self::tersimpan($kunci);
        $hasil = [];
        foreach ($kunci as $nama) {
            $hasil[$nama] = config('toko.' . $nama);
            if (array_key_exists($nama, $tersimpan)) {
                $nilai = json_decode((string) $tersimpan[$nama], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $hasil[$nama] = $nilai;
                }
            }
        }

        return $hasil;
    }

    public static function ongkir(): int
    {
        return max(0, (int) self::pengaturan(['ongkir'])['ongkir']);
    }

    /** @param list<string> $kunci */
    private static function tersimpan(array $kunci): array
    {
        try {
            if (! Schema::hasTable('pengaturan')) {
                return [];
            }

            return Pengaturan::query()->whereIn('kunci', $kunci)->pluck('nilai', 'kunci')->all();
        } catch (\Throwable) {
            return [];
        }
    }
}
