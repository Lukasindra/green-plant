<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransaksiMidtrans extends Model
{
    protected $table = 'transaksi_midtrans';

    protected $fillable = ['order_id', 'tipe', 'pesanan_id', 'status', 'perlu_tinjau'];
}
