<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogAdmin extends Model
{
    protected $table = 'log_admin';

    public const UPDATED_AT = null;

    protected $fillable = ['akun_id', 'aksi', 'model', 'model_id', 'perubahan', 'ip', 'user_agent'];

    protected function casts(): array
    {
        return ['perubahan' => 'array'];
    }
}
