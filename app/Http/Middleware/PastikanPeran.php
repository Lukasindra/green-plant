<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi rute berdasarkan peran akun. Dipakai setelah 'auth', contoh:
 *   ->middleware(['auth', 'role:admin'])
 *   ->middleware(['auth', 'role:admin,kurir'])
 * Akun dengan peran lain mendapat 403.
 */
class PastikanPeran
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $akun = $request->user();

        if ($akun && $peran === ['customer', 'redirect']) {
            $dashboard = match ($akun->role) {
                'admin' => 'admin.dashboard',
                'kurir' => 'kurir.index',
                default => null,
            };
            if ($dashboard !== null) {
                return redirect()->route($dashboard)->with('info', 'Halaman tersebut tersedia untuk akun customer.');
            }
            $peran = ['customer'];
        }

        abort_unless($akun && in_array($akun->role, $peran, true), 403);

        return $next($request);
    }
}
