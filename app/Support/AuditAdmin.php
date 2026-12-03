<?php

namespace App\Support;

use App\Models\Akun;
use App\Models\Jasa;
use App\Models\Karyawan;
use App\Models\Kategori;
use App\Models\LogAdmin;
use App\Models\Pengaturan;
use App\Models\PesananJasa;
use App\Models\PesananProduk;
use App\Models\Produk;
use App\Models\Retur;
use App\Models\Ulasan;
use App\Models\Voucher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

class AuditAdmin
{
    public const MODEL = [
        Produk::class => ['produk', ['nama', 'kategori_id', 'deskripsi', 'harga', 'stok'], ['foto']],
        Jasa::class => ['jasa', ['nama', 'kategori_id', 'deskripsi', 'harga', 'satuan'], ['foto']],
        Kategori::class => ['kategori', ['nama', 'tipe'], []],
        Akun::class => ['akun', ['nama', 'role'], ['email', 'no_hp', 'password']],
        Karyawan::class => ['karyawan', ['akun_id', 'username'], []],
        PesananProduk::class => ['pesanan_produk', ['status_pesanan', 'status_pembayaran', 'kurir_id'], []],
        PesananJasa::class => ['pesanan_jasa', ['status_pesanan', 'status_pembayaran', 'jadwal_pengerjaan'], []],
        Pengaturan::class => ['pengaturan', ['kunci'], ['nilai']],
        Ulasan::class => ['ulasan', ['status', 'rating'], []],
        Voucher::class => ['voucher', ['kode', 'tipe', 'nilai', 'min_belanja', 'maks_diskon', 'kuota', 'aktif', 'sekali_per_akun', 'mulai', 'berakhir'], []],
        Retur::class => ['retur', ['status', 'nominal'], ['catatan_admin']],
    ];

    public function created(Model $model): void
    {
        $this->catat($model, 'tambah', [], $model->getAttributes());
    }

    public function updated(Model $model): void
    {
        $this->catat($model, 'ubah', $model->getRawOriginal(), $model->getChanges());
    }

    public function deleted(Model $model): void
    {
        $this->catat($model, 'hapus', $model->getRawOriginal(), []);
    }

    public static function sesi(?object $akun, string $aksi): void
    {
        if (! $akun instanceof Akun || ! $akun->isAdmin()) {
            return;
        }

        try {
            if (SkemaCache::adaTabel('log_admin')) {
                self::simpan($akun, $aksi, 'akun', $akun->id, []);
            }
        } catch (Throwable $e) {
            Log::warning('Event sesi admin tidak dapat dicatat.', ['aksi' => $aksi, 'exception' => $e::class]);
        }
    }

    public static function perubahanAman(string $model, array $perubahan): array
    {
        foreach (self::MODEL as [$nama, $terbuka, $terbatas]) {
            if ($model === $nama) {
                $hasil = array_intersect_key($perubahan, array_flip($terbuka));
                foreach (array_keys(array_intersect_key($perubahan, array_flip($terbatas))) as $kolom) {
                    $hasil[$kolom] = ['tercatat' => true];
                }

                return $hasil;
            }
        }

        return [];
    }

    private function catat(Model $model, string $aksi, array $sebelum, array $sesudah): void
    {
        if (! request()->routeIs('admin.*') || ! request()->user()?->isAdmin() || ! SkemaCache::adaTabel('log_admin')) {
            return;
        }

        [$nama, $terbuka, $terbatas] = self::MODEL[$model::class];
        $kolomBerubah = $aksi === 'hapus' ? $sebelum : $sesudah;
        $perubahan = [];
        foreach ($terbuka as $kolom) {
            if (array_key_exists($kolom, $kolomBerubah)) {
                $perubahan[$kolom] = ['sebelum' => $sebelum[$kolom] ?? null, 'sesudah' => $sesudah[$kolom] ?? null];
            }
        }
        foreach ($terbatas as $kolom) {
            if (array_key_exists($kolom, $kolomBerubah)) {
                $perubahan[$kolom] = ['tercatat' => true];
            }
        }
        if ($perubahan === []) {
            return;
        }

        self::simpan(request()->user(), $aksi, $nama, $model->getKey(), $perubahan);
    }

    private static function simpan(Akun $akun, string $aksi, string $nama, int $id, array $perubahan): void
    {
        LogAdmin::create([
            'akun_id' => $akun->id,
            'aksi' => $aksi,
            'model' => $nama,
            'model_id' => $id,
            'perubahan' => $perubahan,
            'ip' => request()->ip(),
            'user_agent' => mb_substr(mb_scrub((string) request()->userAgent()), 0, 500),
        ]);
    }
}
