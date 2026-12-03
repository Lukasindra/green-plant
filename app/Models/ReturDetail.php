<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturDetail extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'retur_detail';

    protected $fillable = ['produk_id', 'jasa_id', 'qty', 'nominal'];

    protected function casts(): array
    {
        return ['qty' => 'integer', 'nominal' => 'integer'];
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    public function jasa(): BelongsTo
    {
        return $this->belongsTo(Jasa::class, 'jasa_id');
    }

    public function nama(): string
    {
        return $this->produk_id !== null
            ? ($this->produk?->nama ?? 'Produk #'.$this->produk_id)
            : ($this->jasa?->nama ?? 'Jasa #'.$this->jasa_id);
    }
}
