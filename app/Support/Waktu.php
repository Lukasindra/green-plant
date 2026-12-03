<?php

namespace App\Support;

use Carbon\CarbonInterface;

class Waktu
{
    public const WIB = 'Asia/Jakarta';

    public static function wib(?CarbonInterface $waktu): ?CarbonInterface
    {
        return $waktu?->copy()->setTimezone(self::WIB);
    }
}
