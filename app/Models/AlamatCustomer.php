<?php

namespace App\Models;

use App\Support\SkemaCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AlamatCustomer extends Model
{
    protected $table = 'alamat_customer';

    public $timestamps = false;

    protected $fillable = ['label', 'nama_penerima', 'no_hp', 'alamat', 'kota', 'kode_pos', 'utama'];

    protected function casts(): array
    {
        return ['utama' => 'boolean'];
    }

    public static function daftar(?Customer $customer): Collection
    {
        return $customer && SkemaCache::adaTabel('alamat_customer')
            ? $customer->alamatTersimpan()->orderByDesc('utama')->orderBy('id')->get()
            : collect();
    }

    public static function simpan(Customer $customer, array $data, ?int $id = null): self
    {
        return DB::transaction(function () use ($customer, $data, $id): self {
            $customer = Customer::lockForUpdate()->findOrFail($customer->id);
            $alamat = $id ? $customer->alamatTersimpan()->findOrFail($id) : $customer->alamatTersimpan()->make();
            $data['utama'] = ($data['utama'] ?? false) || $alamat->utama || ! $customer->alamatTersimpan()->exists();
            if ($data['utama']) {
                $customer->alamatTersimpan()->where('utama', true)
                    ->when($alamat->exists, fn ($query) => $query->whereKeyNot($alamat->id))
                    ->update(['utama' => false]);
            }
            $alamat->fill($data)->save();

            return $alamat;
        });
    }

    public static function hapus(Customer $customer, int $id): void
    {
        DB::transaction(function () use ($customer, $id): void {
            $customer = Customer::lockForUpdate()->findOrFail($customer->id);
            $alamat = $customer->alamatTersimpan()->findOrFail($id);
            $utama = $alamat->utama;
            $alamat->delete();
            if ($utama) {
                $customer->alamatTersimpan()->orderBy('id')->first()?->update(['utama' => true]);
            }
        });
    }

    public function ekspedisi(): string
    {
        return implode("\n", array_filter([$this->nama_penerima, $this->no_hp, $this->alamat, trim($this->kota.' '.$this->kode_pos)]));
    }
}
