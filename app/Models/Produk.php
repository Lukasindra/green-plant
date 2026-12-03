<?php

namespace App\Models;

use App\Support\SkemaCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Produk extends Model
{
    public const BATAS_STOK_RENDAH = 5;

    public const CREATED_AT = null;

    protected $table = 'produk';

    protected $fillable = ['kategori_id', 'nama', 'deskripsi', 'harga', 'stok', 'foto'];

    protected function casts(): array
    {
        return ['harga' => 'integer', 'stok' => 'integer'];
    }

    public function usesTimestamps(): bool
    {
        return parent::usesTimestamps() && SkemaCache::adaKolom($this->getTable(), $this->getUpdatedAtColumn());
    }

    public function stokRendah(): bool
    {
        return $this->stok <= self::BATAS_STOK_RENDAH;
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }
}
