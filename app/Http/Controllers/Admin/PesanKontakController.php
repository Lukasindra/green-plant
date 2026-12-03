<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\BalasanKontakMail;
use App\Models\PesanKontak;
use App\Support\SkemaCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PesanKontakController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(SkemaCache::adaTabel('pesan_kontak'), 503);

        $status = $request->validate(['status' => ['nullable', 'in:belum,sudah']])['status'] ?? null;
        $fiturBaca = SkemaCache::adaKolom('pesan_kontak', 'dibaca_pada');
        $fiturBalas = $fiturBaca && SkemaCache::adaKolom('pesan_kontak', 'dibalas_pada') && SkemaCache::adaKolom('pesan_kontak', 'balasan');
        $pesan = PesanKontak::query()
            ->when($fiturBaca && $status === 'belum', fn ($query) => $query->whereNull('dibaca_pada'))
            ->when($fiturBaca && $status === 'sudah', fn ($query) => $query->whereNotNull('dibaca_pada'))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.pesan-kontak', compact('pesan', 'status', 'fiturBaca', 'fiturBalas'));
    }

    public function baca(PesanKontak $pesan): RedirectResponse
    {
        abort_unless(SkemaCache::adaKolom('pesan_kontak', 'dibaca_pada'), 503);
        PesanKontak::whereKey($pesan->id)->whereNull('dibaca_pada')->update(['dibaca_pada' => now()]);

        return back()->with('status', 'Pesan ditandai sudah dibaca.');
    }

    public function balas(Request $request, PesanKontak $pesan): RedirectResponse
    {
        abort_unless(
            SkemaCache::adaKolom('pesan_kontak', 'dibaca_pada')
                && SkemaCache::adaKolom('pesan_kontak', 'dibalas_pada')
                && SkemaCache::adaKolom('pesan_kontak', 'balasan'),
            503,
        );
        $balasan = $request->validate(['balasan' => ['required', 'string', 'max:3000']])['balasan'];

        $pesan = DB::transaction(function () use ($pesan, $balasan): PesanKontak {
            $segar = PesanKontak::lockForUpdate()->findOrFail($pesan->id);
            if ($segar->dibalas_pada !== null || ! $segar->emailValid()) {
                throw ValidationException::withMessages(['balasan' => $segar->dibalas_pada !== null
                    ? 'Pesan ini sudah memiliki balasan.'
                    : 'Alamat email pengirim tidak valid.']);
            }

            $segar->forceFill([
                'dibaca_pada' => $segar->dibaca_pada ?? now(),
                'dibalas_pada' => now(),
                'balasan' => $balasan,
            ])->save();

            return $segar;
        });

        try {
            Mail::to($pesan->email)->queue((new BalasanKontakMail($pesan->id, $pesan->subjek, $balasan))->afterCommit());
        } catch (Throwable $e) {
            PesanKontak::whereKey($pesan->id)->where('dibalas_pada', $pesan->dibalas_pada)
                ->update(['dibalas_pada' => null, 'balasan' => null]);
            Log::warning('Balasan kontak belum dapat dimasukkan ke antrean.', ['pesan_id' => $pesan->id, 'exception' => $e::class]);

            return back()->withInput()->withErrors(['balasan' => 'Balasan belum masuk antrean. Coba lagi.']);
        }

        return back()->with('status', 'Balasan masuk antrean email.');
    }
}
