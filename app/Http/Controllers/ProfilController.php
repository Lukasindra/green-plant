<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function index(): View
    {
        /** @var Akun $akun */
        $akun = Auth::user();
        $akun->load('customer');

        return view('profil.index', [
            'akun'     => $akun,
            'customer' => $akun->customer,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var Akun $akun */
        $akun = Auth::user();

        $rules = [
            'nama'  => ['required', 'string', 'max:100'],
            'no_hp' => ['nullable', 'regex:/^[0-9+]{8,20}$/'],
        ];

        if ($akun->isCustomer()) {
            $rules['alamat'] = ['required', 'string', 'max:500'];
        }

        $data = $request->validate($rules, [
            'nama.required'   => 'Nama wajib diisi.',
            'no_hp.regex'     => 'Nomor HP hanya berisi angka (8 sampai 20 digit).',
            'alamat.required' => 'Alamat pengiriman wajib diisi.',
        ]);

        DB::transaction(function () use ($akun, $data): void {
            $akun->nama  = $data['nama'];
            $akun->no_hp = $data['no_hp'] ?? null;
            $akun->save();

            if ($akun->isCustomer()) {
                $akun->customer()->updateOrCreate(
                    ['akun_id' => $akun->id],
                    ['alamat'  => $data['alamat']]
                );
            }
        });

        return redirect()->route('profil.index')->with('status', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var Akun $akun */
        $akun = Auth::user();

        $data = $request->validate([
            'password_lama' => ['required', 'current_password'],
            'password'      => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password_lama.required'         => 'Password saat ini wajib diisi.',
            'password_lama.current_password' => 'Password saat ini tidak sesuai.',
            'password.required'              => 'Password baru wajib diisi.',
            'password.min'                   => 'Password baru minimal 8 karakter.',
            'password.confirmed'             => 'Konfirmasi password baru tidak sama.',
        ]);

        $akun->password = $data['password'];
        $akun->save();

        return redirect()->route('profil.index')->with('status', 'Password berhasil diubah.');
    }
}
