<?php

namespace Database\Seeders;

use App\Models\Akun;
use App\Models\Customer;
use App\Models\Karyawan;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed data dasar (idempotent, aman dijalankan berulang).
     */
    public function run(): void
    {
        $admin = Akun::query()->firstOrNew(['email' => 'admin@greenplant.test']);
        if (! $admin->exists) {
            $admin->fill([
                'nama' => 'Admin Green Plant',
                'password' => 'password123',
                'no_hp' => '081200000001',
            ]);
            $admin->role = 'admin';
            $admin->save();
        }
        Karyawan::query()->firstOrCreate(
            ['akun_id' => $admin->id],
            ['username' => 'admin']
        );

        $kurir = Akun::query()->firstOrNew(['email' => 'kurir@greenplant.test']);
        if (! $kurir->exists) {
            $kurir->fill([
                'nama' => 'Kurir Green Plant',
                'password' => 'password123',
                'no_hp' => '081200000002',
            ]);
            $kurir->role = 'kurir';
            $kurir->save();
        }
        Karyawan::query()->firstOrCreate(
            ['akun_id' => $kurir->id],
            ['username' => 'kurir']
        );

        $customer = Akun::query()->firstOrNew(['email' => 'customer@greenplant.test']);
        if (! $customer->exists) {
            $customer->fill([
                'nama' => 'Customer Contoh',
                'password' => 'password123',
                'no_hp' => '081200000003',
            ]);
            $customer->role = 'customer';
            $customer->save();
        }
        Customer::query()->firstOrCreate(
            ['akun_id' => $customer->id],
            ['alamat' => 'Jl. Taman Hijau No. 1']
        );
    }
}
