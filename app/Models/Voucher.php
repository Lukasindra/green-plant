<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voucher extends Model
{
    protected $table = 'voucher';

    public $timestamps = false;

    protected $fillable = ['kode', 'tipe', 'nilai', 'min_belanja', 'maks_diskon', 'mulai', 'berakhir', 'kuota', 'sekali_per_akun', 'aktif'];

    protected function casts(): array
    {
        return ['mulai' => 'datetime', 'berakhir' => 'datetime', 'aktif' => 'boolean', 'sekali_per_akun' => 'boolean'];
    }

    public function pemakaian(): HasMany
    {
        return $this->hasMany(VoucherPemakaian::class);
    }
}
