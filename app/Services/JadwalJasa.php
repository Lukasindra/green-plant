<?php

namespace App\Services;

use App\Models\Jasa;
use App\Models\PesananJasa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class JadwalJasa
{
    public const ZONA = 'Asia/Jakarta';

    public static function waktuMinimum(): Carbon
    {
        return now(self::ZONA)->addMinutes(6);
    }

    /** @return list<string> */
    public function jamTersedia(Jasa $jasa, string $tanggal): array
    {
        $awalHari = Carbon::parse($tanggal, self::ZONA)->startOfDay();
        $akhirHari = $awalHari->copy()->addDay();
        $minimum = self::waktuMinimum();
        if ($akhirHari->lessThanOrEqualTo($minimum)) {
            return [];
        }

        $durasi = $this->durasi();
        $pesanan = $this->pesananAktif([(int) $jasa->id])
            ->where('jadwal_pengerjaan', '>', $awalHari->copy()->subMinutes($durasi)->toDateTimeString())
            ->where('jadwal_pengerjaan', '<', $akhirHari->copy()->addMinutes($durasi)->toDateTimeString())
            ->pluck('jadwal_pengerjaan')
            ->map(fn ($waktu) => $waktu->shiftTimezone(self::ZONA));

        $pilihan = [];
        for ($jam = $awalHari->copy(); $jam->lessThan($akhirHari); $jam->addMinutes(30)) {
            if ($jam->lessThan($minimum) || $pesanan->contains(fn ($waktu): bool => abs($jam->diffInMinutes($waktu)) < $durasi)) {
                continue;
            }

            $pilihan[] = $jam->format('Y-m-d\TH:i');
        }

        return $pilihan;
    }

    /** Validasi waktu lokal dan kunci jenis jasa sampai pemanggil menyimpan pesanan. */
    public function pastikanTersedia(string $nilai, array $jasaIds, ?int $kecualiPesanan = null): string
    {
        $jadwal = Carbon::parse($nilai, self::ZONA);
        if ($jadwal->lessThan(now(self::ZONA)->startOfMinute())) {
            throw ValidationException::withMessages(['jadwal' => 'Jadwal pengerjaan (WIB) tidak boleh berada di masa lalu.']);
        }

        if ($jasaIds === []) {
            return $jadwal->toDateTimeString();
        }

        Jasa::query()->whereKey($jasaIds)->orderBy('id')->lockForUpdate()->get(['id']);
        $durasi = $this->durasi();
        $awal = $jadwal->copy()->subMinutes($durasi)->toDateTimeString();
        $akhir = $jadwal->copy()->addMinutes($durasi)->toDateTimeString();

        $bentrok = $this->pesananAktif($jasaIds)
            ->when($kecualiPesanan, fn (Builder $query) => $query->whereKeyNot($kecualiPesanan))
            ->where('jadwal_pengerjaan', '>', $awal)
            ->where('jadwal_pengerjaan', '<', $akhir)
            ->exists();

        if ($bentrok) {
            throw ValidationException::withMessages(['jadwal' => 'Jadwal jasa tersebut sudah terisi. Pilih waktu lain (WIB).']);
        }

        return $jadwal->toDateTimeString();
    }

    private function durasi(): int
    {
        return max(1, (int) config('toko.durasi_jasa_menit', 60));
    }

    /** @param list<int> $jasaIds */
    private function pesananAktif(array $jasaIds): Builder
    {
        $punyaBatas = Schema::hasColumn('pesanan_jasa', 'pembayaran_kedaluwarsa_pada');

        return PesananJasa::query()
            ->whereNotIn('status_pesanan', ['dibatalkan', 'selesai'])
            ->where(function (Builder $query) use ($punyaBatas): void {
                $query->where('status_pembayaran', 'paid')->orWhere(function (Builder $menunggu) use ($punyaBatas): void {
                    $menunggu->whereIn('status_pembayaran', ['unpaid', 'failed']);
                    if ($punyaBatas) {
                        $menunggu->where(fn (Builder $batas) => $batas->whereNull('pembayaran_kedaluwarsa_pada')
                            ->orWhere('pembayaran_kedaluwarsa_pada', '>', now()));
                    }
                });
            })
            ->whereHas('detail', fn (Builder $detail) => $detail->whereIn('jasa_id', $jasaIds));
    }
}
