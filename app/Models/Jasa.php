<?php

namespace App\Models;

use App\Support\SkemaCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Jasa extends Model
{
    public const CREATED_AT = null;

    protected $table = 'jasa';

    protected $fillable = ['kategori_id', 'nama', 'deskripsi', 'harga', 'satuan', 'foto'];

    protected function casts(): array
    {
        return ['harga' => 'integer'];
    }

    public function usesTimestamps(): bool
    {
        return parent::usesTimestamps() && SkemaCache::adaKolom($this->getTable(), $this->getUpdatedAtColumn());
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }
}
