<?php

namespace App\Support;

use App\Models\Pengaturan;
use Illuminate\Support\Facades\Cache;

class Toko
{
    private const KUNCI_CACHE = 'toko.pengaturan';

    /**
     * @param  list<string>  $kunci
     * @return array<string, mixed>
     */
    public static function pengaturan(array $kunci): array
    {
        $tersimpan = self::tersimpan($kunci);
        $hasil = [];
        foreach ($kunci as $nama) {
            $hasil[$nama] = config('toko.'.$nama);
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
        request()->attributes->remove(self::KUNCI_CACHE);
        Cache::forget(self::KUNCI_CACHE);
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

            $atribut = request()->attributes;
            if (request()->route()) {
                if (! $atribut->has(self::KUNCI_CACHE)) {
                    $atribut->set(self::KUNCI_CACHE, self::ambilPengaturan());
                }
                $tersimpan = $atribut->get(self::KUNCI_CACHE);
            } elseif (app()->runningUnitTests()) {
                $tersimpan = self::ambilPengaturan();
            } else {
                $tersimpan = Cache::remember(self::KUNCI_CACHE, 60, self::ambilPengaturan(...));
            }

            return array_intersect_key($tersimpan, array_flip($kunci));
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<string, mixed> */
    private static function ambilPengaturan(): array
    {
        return Pengaturan::query()->pluck('nilai', 'kunci')->all();
    }
}
