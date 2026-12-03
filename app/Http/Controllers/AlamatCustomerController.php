<?php

namespace App\Http\Controllers;

use App\Models\AlamatCustomer;
use App\Models\Customer;
use App\Support\SkemaCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AlamatCustomerController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        AlamatCustomer::simpan($this->customer($request), $this->data($request));

        return redirect()->route('profil.index')->with('status', 'Alamat disimpan.');
    }

    public function update(Request $request, int $alamat): RedirectResponse
    {
        AlamatCustomer::simpan($this->customer($request), $this->data($request), $alamat);

        return redirect()->route('profil.index')->with('status', 'Alamat diperbarui.');
    }

    public function destroy(Request $request, int $alamat): RedirectResponse
    {
        AlamatCustomer::hapus($this->customer($request), $alamat);

        return redirect()->route('profil.index')->with('status', 'Alamat dihapus.');
    }

    private function customer(Request $request): Customer
    {
        abort_unless($request->user()->isCustomer() && $request->user()->customer, 403);
        abort_unless(SkemaCache::adaTabel('alamat_customer'), 503);

        return $request->user()->customer;
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'nama_penerima' => ['required', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'alamat_baru' => ['required', 'string', 'max:250'],
            'kota' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'regex:/\A[0-9]{5}\z/'],
            'utama' => ['nullable', 'boolean'],
        ]);
        $data['alamat'] = $data['alamat_baru'];
        unset($data['alamat_baru']);

        return $data;
    }
}
