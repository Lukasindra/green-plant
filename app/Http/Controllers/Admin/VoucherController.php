<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Support\SkemaCache;
use App\Support\Waktu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(SkemaCache::adaTabel('voucher') && SkemaCache::adaTabel('voucher_pemakaian'), 503);
        $diedit = $request->integer('edit') > 0 ? Voucher::findOrFail($request->integer('edit')) : new Voucher;
        $voucher = Voucher::query()->withCount('pemakaian')->latest('id')->paginate(20);

        return view('admin.voucher', compact('voucher', 'diedit'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(SkemaCache::adaTabel('voucher'), 503);
        Voucher::create($this->data($request, new Voucher));

        return redirect()->route('admin.voucher.index')->with('status', 'Voucher ditambahkan.');
    }

    public function update(Request $request, Voucher $voucher): RedirectResponse
    {
        $data = $this->data($request, $voucher);
        DB::transaction(fn () => Voucher::lockForUpdate()->findOrFail($voucher->id)->update($data));

        return redirect()->route('admin.voucher.index')->with('status', 'Voucher diperbarui.');
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        abort_unless(SkemaCache::adaTabel('voucher_pemakaian'), 503);

        $dihapus = DB::transaction(function () use ($voucher): bool {
            $voucher = Voucher::lockForUpdate()->findOrFail($voucher->id);
            if ($voucher->pemakaian()->exists()) {
                return false;
            }

            return (bool) $voucher->delete();
        });

        return redirect()->route('admin.voucher.index')->with(
            $dihapus ? 'status' : 'error',
            $dihapus ? 'Voucher dihapus.' : 'Voucher sudah memiliki riwayat pemakaian. Nonaktifkan dari formulir edit.'
        );
    }

    private function data(Request $request, Voucher $voucher): array
    {
        $input = $request->input('kode');
        if (is_string($input)) {
            $request->merge(['kode' => strtoupper(trim($input))]);
        }
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:40', 'regex:/\A[A-Z0-9_-]+\z/', Rule::unique('voucher')->ignore($voucher)],
            'tipe' => ['required', 'in:nominal,persen'],
            'nilai' => ['required', 'integer', 'min:1', 'max:'.($request->input('tipe') === 'persen' ? 100 : 1000000000)],
            'min_belanja' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'maks_diskon' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'kuota' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'mulai' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'berakhir' => ['nullable', 'date_format:Y-m-d\TH:i', Rule::when($request->filled('mulai'), 'after:mulai')],
            'aktif' => ['required', 'boolean'],
            'sekali_per_akun' => ['required', 'boolean'],
        ]);

        foreach (['mulai', 'berakhir'] as $nama) {
            $data[$nama] = filled($data[$nama] ?? null) ? Carbon::parse($data[$nama], Waktu::WIB)->utc() : null;
        }

        return $data;
    }
}
