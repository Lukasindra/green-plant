<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoucherPemakaian extends Model
{
    protected $table = 'voucher_pemakaian';

    public const UPDATED_AT = null;

    protected $fillable = ['akun_id', 'tipe_pesanan', 'pesanan_id', 'nominal'];

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }
}
