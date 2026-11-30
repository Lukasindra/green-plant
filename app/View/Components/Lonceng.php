<?php

namespace App\View\Components;

use App\Models\Akun;
use App\Support\Notifikasi;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;

class Lonceng extends Component
{
    public bool $tampil = false;

    public int $total = 0;

    /** @var list<array{judul: string, keterangan: string, jumlah: int, url: string}> */
    public array $item = [];

    public function __construct()
    {
        /** @var Akun|null $akun */
        $akun = Auth::user();

        // Lonceng hanya untuk admin dan kurir
        if ($akun && ($akun->isAdmin() || $akun->isKurir())) {
            $hasil = Notifikasi::untuk($akun);

            $this->tampil = true;
            $this->total = $hasil['total'];
            $this->item = $hasil['item'];
        }
    }

    public function render(): View
    {
        return view('components.lonceng');
    }
}
