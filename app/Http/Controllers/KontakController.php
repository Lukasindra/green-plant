<?php

namespace App\Http\Controllers;

use App\Mail\PesanKontakMail;
use App\Models\PesanKontak;
use App\Support\SkemaCache;
use App\Support\Toko;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class KontakController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless(SkemaCache::adaTabel('pesan_kontak'), 503);
        if (blank($request->input('situs_web'))) {
            $data = $request->validate([
                'nama' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email:rfc', 'max:254'],
                'subjek' => ['required', 'string', 'max:150'],
                'pesan' => ['required', 'string', 'max:3000'],
            ]);
            $pesan = PesanKontak::create($data);
            $email = Toko::pengaturan(['email_kontak'])['email_kontak'];

            if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                try {
                    Mail::to($email)->queue((new PesanKontakMail($pesan))->afterCommit());
                } catch (Throwable) {
                    Log::warning('Pesan kontak tersimpan, tetapi email gagal masuk antrean.', ['pesan_id' => $pesan->id]);
                }
            }
        }

        return redirect()->route('kontak')->with('status', 'Pesan diterima. Tim Green Plant akan meninjaunya.');
    }
}
