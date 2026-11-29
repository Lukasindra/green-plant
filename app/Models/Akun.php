<?php

namespace App\Models;

<<<<<<< HEAD
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
=======
use App\Notifications\ResetPasswordNotification;
>>>>>>> d5468e22aa9736c2c1b64b95162c64999ca9805f
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Akun extends Authenticatable
{
    use Notifiable;

    protected $table = 'akun';

    public $timestamps = false;

    // 'role' sengaja TIDAK di fillable agar tidak bisa diubah lewat input user
    protected $fillable = ['nama', 'email', 'password', 'no_hp'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class, 'akun_id');
    }

<<<<<<< HEAD
    public function karyawan(): HasOne
    {
        return $this->hasOne(Karyawan::class, 'akun_id');
    }

    public function favoritProduk(): BelongsToMany
    {
        return $this->belongsToMany(Produk::class, 'produk_favorit', 'akun_id', 'produk_id')
            ->withTimestamps();
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isKurir(): bool
    {
        return $this->role === 'kurir';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
=======
    public function isAdmin(): bool    { return $this->role === 'admin'; }
    public function isKurir(): bool    { return $this->role === 'kurir'; }
    public function isCustomer(): bool { return $this->role === 'customer'; }

    /** Gunakan email reset berbahasa Indonesia, bukan template bawaan Laravel. */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
>>>>>>> d5468e22aa9736c2c1b64b95162c64999ca9805f
    }
}
