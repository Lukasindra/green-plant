<?php

namespace App\Services;

use App\Models\Jasa;
use App\Models\PesananJasa;
use App\Support\Toko;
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

    /** @return array{buka: string, tutup: string} */
    public function jamOperasional(): array
    {
        $pengaturan = Toko::pengaturan(['jam_buka_jasa', 'jam_tutup_jasa']);
        $buka = (string) $pengaturan['jam_buka_jasa'];
        $tutup = (string) $pengaturan['jam_tutup_jasa'];
        $formatJam = '/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/';

        if (! preg_match($formatJam, $buka) || ! preg_match($formatJam, $tutup) || $buka >= $tutup) {
            return ['buka' => '08:00', 'tutup' => '17:00'];
        }

        return ['buka' => $buka, 'tutup' => $tutup];
    }

    /** @return list<string> */
    public function jamTersedia(Jasa $jasa, string $tanggal): array
    {
        return $this->slotTersedia([(int) $jasa->id], $tanggal, self::waktuMinimum());
    }

    /**
     * @param list<int> $jasaIds
     * @return list<string>
     */
    public function slotTersedia(array $jasaIds, string $tanggal, Carbon $minimum, ?int $kecualiPesanan = null): array
    {
        [$buka, $tutup] = $this->batasOperasional(Carbon::parse($tanggal, self::ZONA));
        $durasi = $this->durasi();
        $jamMulaiTerakhir = $tutup->copy()->subMinutes($durasi);
        if ($jamMulaiTerakhir->lessThan($minimum) || $jamMulaiTerakhir->lessThan($buka)) {
            return [];
        }

        $pesanan = $this->pesananAktif($jasaIds)
            ->when($kecualiPesanan, fn (Builder $query) => $query->whereKeyNot($kecualiPesanan))
            ->where('jadwal_pengerjaan', '>', $buka->copy()->subMinutes($durasi)->toDateTimeString())
            ->where('jadwal_pengerjaan', '<', $tutup->toDateTimeString())
            ->pluck('jadwal_pengerjaan')
            ->map(fn ($waktu) => $waktu->shiftTimezone(self::ZONA));

        $pilihan = [];
        for ($jam = $buka->copy(); $jam->lessThanOrEqualTo($jamMulaiTerakhir); $jam->addMinutes(30)) {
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

        [$buka, $tutup] = $this->batasOperasional($jadwal);
        $durasi = $this->durasi();
        $waktuSelesai = $jadwal->copy()->addMinutes($durasi);
        if ($jadwal->lessThan($buka) || $waktuSelesai->greaterThan($tutup)) {
            throw ValidationException::withMessages([
                'jadwal' => 'Pilih jadwal yang mulai dan selesai dalam jam layanan ' . $buka->format('H:i') . '–' . $tutup->format('H:i') . ' WIB.',
            ]);
        }

        if ($jasaIds === []) {
            return $jadwal->toDateTimeString();
        }

        Jasa::query()->whereKey($jasaIds)->orderBy('id')->lockForUpdate()->get(['id']);
        $awal = $jadwal->copy()->subMinutes($durasi)->toDateTimeString();

        $bentrok = $this->pesananAktif($jasaIds)
            ->when($kecualiPesanan, fn (Builder $query) => $query->whereKeyNot($kecualiPesanan))
            ->where('jadwal_pengerjaan', '>', $awal)
            ->where('jadwal_pengerjaan', '<', $waktuSelesai->toDateTimeString())
            ->exists();

        if ($bentrok) {
            throw ValidationException::withMessages(['jadwal' => 'Jadwal jasa tersebut sudah terisi. Pilih waktu lain (WIB).']);
        }

        return $jadwal->toDateTimeString();
    }

    /** @return array{Carbon, Carbon} */
    private function batasOperasional(Carbon $tanggal): array
    {
        $jam = $this->jamOperasional();

        return [
            $tanggal->copy()->setTimeFromTimeString($jam['buka']),
            $tanggal->copy()->setTimeFromTimeString($jam['tutup']),
        ];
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
