<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

class FotoKatalog
{
    private const LEBAR = [320, 640, 960, 1280];

    public static function path(string $tipe, ?string $foto): ?string
    {
        if (! $foto || basename($foto) !== $foto) {
            return null;
        }

        $path = "images/{$tipe}/{$foto}";

        return File::isFile(public_path($path)) ? $path : null;
    }

    /** @return array<int, string> */
    public static function varian(string $path): array
    {
        $varian = [];

        foreach (self::LEBAR as $lebar) {
            $webp = self::pathVarian($path, $lebar);
            if (File::isFile(public_path($webp))) {
                $varian[$lebar] = $webp;
            }
        }

        return $varian;
    }

    public static function buatVarian(string $path): int
    {
        if (! function_exists('imagewebp')) {
            return 0;
        }

        $asli = public_path($path);
        $ukuran = @getimagesize($asli);
        if (! $ukuran || $ukuran[0] < self::LEBAR[0] || $ukuran[0] * $ukuran[1] > 24_000_000) {
            return 0;
        }

        $gambar = @imagecreatefromstring(File::get($asli));
        if (! $gambar) {
            return 0;
        }

        $dibuat = 0;
        foreach (self::LEBAR as $lebar) {
            if ($lebar > $ukuran[0]) {
                break;
            }

            $tujuan = public_path(self::pathVarian($path, $lebar));
            if (File::isFile($tujuan)) {
                continue;
            }

            $skala = imagescale($gambar, $lebar);
            if ($skala && @imagewebp($skala, $tujuan, 82)) {
                $dibuat++;
            }
        }

        return $dibuat;
    }

    public static function hapusVarian(string $path): void
    {
        foreach (self::varian($path) as $varian) {
            File::delete(public_path($varian));
        }
    }

    private static function pathVarian(string $path, int $lebar): string
    {
        return $path.'.'.$lebar.'.webp';
    }
}
