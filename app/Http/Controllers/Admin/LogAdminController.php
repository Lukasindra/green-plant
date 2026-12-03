<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAdmin;
use App\Support\AuditAdmin;
use App\Support\SkemaCache;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LogAdminController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(SkemaCache::adaTabel('log_admin'), 503);
        $model = array_column(AuditAdmin::MODEL, 0);
        $aksi = ['tambah' => 'Tambah', 'ubah' => 'Ubah', 'hapus' => 'Hapus'];
        $filter = $request->validate([
            'model' => ['nullable', Rule::in($model)],
            'aksi' => ['nullable', Rule::in(array_keys($aksi))],
            'akun_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $query = LogAdmin::query();
        foreach (array_filter($filter) as $kolom => $nilai) {
            $query->where($kolom, $nilai);
        }

        return view('admin.log-audit', [
            'log' => $query->latest('id')->paginate(25)->withQueryString(),
            'model' => $model,
            'aksi' => $aksi,
            'filter' => $filter,
        ]);
    }
}
