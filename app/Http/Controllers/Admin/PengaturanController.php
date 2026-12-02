<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Services\JadwalJasa;
use App\Support\SkemaCache;
use App\Support\Toko;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function index(JadwalJasa $jadwal): View
    {
        return view('admin.pengaturan.index', [
            ...Toko::pengaturan(['ongkir', 'email_kontak']),
            'jamOperasional' => $jadwal->jamOperasional(),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        if (! SkemaCache::adaTabel('pengaturan')) {
            return redirect()
                ->route('admin.pengaturan.index')
                ->with('error', 'Pengaturan belum dapat disimpan. Hubungi pengelola aplikasi.');
        }

        $data = $request->validate([
            'ongkir' => ['required', 'integer', 'min:0', 'max:1000000'],
            'email_kontak' => ['nullable', 'email', 'max:254'],
            'jam_buka_jasa' => ['required_with:jam_tutup_jasa', 'date_format:H:i'],
            'jam_tutup_jasa' => ['required_with:jam_buka_jasa', 'date_format:H:i', 'after:jam_buka_jasa'],
        ], [
            'ongkir.required' => 'Ongkir wajib diisi.',
            'ongkir.integer' => 'Ongkir harus berupa angka.',
            'ongkir.min' => 'Ongkir tidak boleh minus.',
            'email_kontak.email' => 'Masukkan alamat email bantuan yang valid.',
            'jam_tutup_jasa.after' => 'Jam tutup harus setelah jam buka pada hari yang sama.',
        ]);

        DB::transaction(function () use ($data): void {
            foreach ($data as $kunci => $nilai) {
                Pengaturan::updateOrCreate(['kunci' => $kunci], ['nilai' => json_encode($nilai, JSON_THROW_ON_ERROR)]);
            }
        });

        Toko::bersihkanCache();

        return redirect()->route('admin.pengaturan.index')->with('status', 'Pengaturan toko disimpan.');
    }
}
