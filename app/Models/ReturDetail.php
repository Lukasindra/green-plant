<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReturDetail extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'retur_detail';

    protected $fillable = ['produk_id', 'jasa_id', 'qty', 'nominal'];

    protected function casts(): array
    {
        return ['qty' => 'integer', 'nominal' => 'integer'];
    }
}
