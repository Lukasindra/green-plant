<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAdmin;
use App\Support\AuditAdmin;
use App\Support\SkemaCache;
use App\Support\Waktu;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LogAdminController extends Controller
{
    private const AKSI = ['tambah' => 'Tambah', 'ubah' => 'Ubah', 'hapus' => 'Hapus', 'login' => 'Masuk', 'logout' => 'Keluar'];

    public function index(Request $request): View
    {
        $filter = $this->filter($request);

        return view('admin.log-audit', [
            'log' => $this->query($filter)->latest('id')->paginate(25)->withQueryString(),
            'model' => array_column(AuditAdmin::MODEL, 0),
            'aksi' => self::AKSI,
            'filter' => $filter,
        ]);
    }

    public function csv(Request $request): StreamedResponse
    {
        $query = $this->query($this->filter($request));

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Waktu (WIB)', 'ID admin', 'Aksi', 'Model', 'ID model', 'IP', 'Perubahan', 'User agent'], escape: '');
            foreach ($query->lazyByIdDesc() as $baris) {
                $perubahan = AuditAdmin::perubahanAman($baris->model, $baris->perubahan ?? []);
                fputcsv($output, [
                    Waktu::wib($baris->created_at)?->format('Y-m-d H:i:s'),
                    $baris->akun_id, $baris->aksi, $baris->model, $baris->model_id, $baris->ip,
                    json_encode($perubahan, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
                    preg_match('/^[\p{Z}\s]*[=+@-]/u', $baris->user_agent ?? '') ? "'".$baris->user_agent : $baris->user_agent,
                ], escape: '');
            }
            fclose($output);
        }, 'log-audit-'.now(Waktu::WIB)->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function filter(Request $request): array
    {
        abort_unless(SkemaCache::adaTabel('log_admin'), 503);

        return $request->validate([
            'model' => ['nullable', Rule::in(array_column(AuditAdmin::MODEL, 0))],
            'aksi' => ['nullable', Rule::in(array_keys(self::AKSI))],
            'akun_id' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:100'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('dari'), 'after_or_equal:dari')],
        ]);
    }

    private function query(array $filter): Builder
    {
        $query = LogAdmin::query();
        foreach (array_filter(array_intersect_key($filter, array_flip(['model', 'aksi', 'akun_id']))) as $kolom => $nilai) {
            $query->where($kolom, $nilai);
        }
        if (filled($filter['dari'] ?? null)) {
            $query->where('created_at', '>=', Carbon::parse($filter['dari'], Waktu::WIB)->utc());
        }
        if (filled($filter['sampai'] ?? null)) {
            $query->where('created_at', '<', Carbon::parse($filter['sampai'], Waktu::WIB)->addDay()->utc());
        }
        if (filled($filter['q'] ?? null)) {
            $kata = '%'.strtr(mb_strtolower($filter['q']), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn (Builder $sub) => $sub
                ->whereRaw("CAST(model_id AS VARCHAR(32)) LIKE ? ESCAPE '!'", [$kata])
                ->orWhereRaw("LOWER(CAST(ip AS VARCHAR(64))) LIKE ? ESCAPE '!'", [$kata])
                ->orWhereRaw("LOWER(user_agent) LIKE ? ESCAPE '!'", [$kata]));
        }

        return $query;
    }
}
