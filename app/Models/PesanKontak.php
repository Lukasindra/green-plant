<?php

namespace App\Models;

use App\Support\SkemaCache;
use Illuminate\Database\Eloquent\Model;

class PesanKontak extends Model
{
    protected $table = 'pesan_kontak';

    public const UPDATED_AT = null;

    protected $fillable = ['nama', 'email', 'subjek', 'pesan'];

    protected function casts(): array
    {
        return ['dibaca_pada' => 'datetime', 'dibalas_pada' => 'datetime'];
    }

    public function resolveRouteBinding($value, $field = null): ?self
    {
        abort_unless(SkemaCache::adaTabel('pesan_kontak'), 503);

        return parent::resolveRouteBinding($value, $field);
    }

    public function emailValid(): bool
    {
        return filter_var($this->email, FILTER_VALIDATE_EMAIL) !== false;
    }
}
