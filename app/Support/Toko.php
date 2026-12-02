<?php

namespace App\Support;

use App\Models\Pengaturan;

class Toko
{
    /** @var array<string, mixed>|null */
    private static ?array $cache = null;

    /**
     * @param  list<string>  $kunci
     * @return array<string, mixed>
     */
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

    public static function bersihkanCache(): void
    {
        self::$cache = null;
    }

    /**
     * @param  list<string>  $kunci
     * @return array<string, mixed>
     */
    private static function tersimpan(array $kunci): array
    {
        try {
            if (! SkemaCache::adaTabel('pengaturan')) {
                return [];
            }

            if (app()->runningUnitTests()) {
                return Pengaturan::query()->whereIn('kunci', $kunci)->pluck('nilai', 'kunci')->all();
            }

            if (self::$cache === null) {
                self::$cache = Pengaturan::query()->pluck('nilai', 'kunci')->all();
            }

            return array_intersect_key(self::$cache, array_flip($kunci));
        } catch (\Throwable) {
            return [];
        }
    }
}
