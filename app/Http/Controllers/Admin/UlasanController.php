<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ulasan;
use App\Support\SkemaCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UlasanController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(SkemaCache::adaTabel('ulasan'), 503);
        $status = $request->query('status', 'pending');
        $status = is_string($status) && isset(Ulasan::STATUS[$status]) ? $status : '';
        $ulasan = Ulasan::query()->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.ulasan', compact('ulasan', 'status'));
    }

    public function update(Request $request, Ulasan $ulasan): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Ulasan::STATUS))]]);
        $ulasan->update($data);

        return back()->with('status', 'Status ulasan diperbarui.');
    }

    public function destroy(Ulasan $ulasan): RedirectResponse
    {
        $ulasan->delete();

        return back()->with('status', 'Ulasan dihapus dari moderasi.');
    }
}
