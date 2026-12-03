<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PesanKontak;
use App\Support\SkemaCache;
use Illuminate\View\View;

class PesanKontakController extends Controller
{
    public function index(): View
    {
        abort_unless(SkemaCache::adaTabel('pesan_kontak'), 503);

        return view('admin.pesan-kontak', ['pesan' => PesanKontak::query()->latest('id')->paginate(20)]);
    }
}
