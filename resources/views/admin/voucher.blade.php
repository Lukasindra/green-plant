@extends('layouts.admin')
@section('judul', 'Voucher')
@section('isi')
    <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]">
        <section class="rounded-xl border border-gray-200 bg-white p-4">
            <h2 class="font-semibold text-brand-900">Daftar voucher</h2>
            <p class="mb-3 text-sm text-gray-600">Voucher berlaku untuk pemesanan produk dan jasa.</p>
            <ul class="divide-y divide-gray-200">
                @forelse ($voucher as $item)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div>
                            <p class="break-all font-semibold text-brand-900">{{ $item->kode }}</p>
                            <p class="text-sm text-gray-700">{{ $item->tipe === 'persen' ? $item->nilai . '%' : 'Rp ' . number_format($item->nilai, 0, ',', '.') }} · {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</p>
                            <p class="text-sm text-gray-600">{{ $item->terpakai }} terpakai @if ($item->kuota) dari {{ $item->kuota }} @endif · {{ $item->pemakaian_count }} transaksi tercatat</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <x-button varian="outline" :href="route('admin.voucher.index', ['edit' => $item->id])">Edit</x-button>
                            @if (! $item->pemakaian_count)
                                <form method="POST" action="{{ route('admin.voucher.destroy', $item) }}" data-konfirmasi="Hapus voucher ini?">
                                    @csrf @method('DELETE')
                                    <x-button varian="danger">Hapus</x-button>
                                </form>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="py-3 text-sm text-gray-600">Belum ada voucher.</li>
                @endforelse
            </ul>
            {{ $voucher->links() }}
        </section>
        <section class="rounded-xl border border-gray-200 bg-white p-4">
            <h2 class="mb-3 font-semibold text-brand-900">{{ $diedit->exists ? 'Edit voucher' : 'Tambah voucher' }}</h2>
            <form class="grid gap-3 sm:grid-cols-2" method="POST" action="{{ $diedit->exists ? route('admin.voucher.update', $diedit) : route('admin.voucher.store') }}">
                @csrf
                @if ($diedit->exists) @method('PUT') @endif
                <x-input nama="kode" label="Kode" :value="old('kode', $diedit->kode)" maxlength="40" :wajib="true" />
                <x-select nama="tipe" label="Jenis potongan" :wajib="true">
                    <option value="nominal" @selected(old('tipe', $diedit->tipe) === 'nominal')>Nominal (Rp)</option>
                    <option value="persen" @selected(old('tipe', $diedit->tipe) === 'persen')>Persen</option>
                </x-select>
                <x-input nama="nilai" tipe="number" label="Nilai potongan" :value="old('nilai', $diedit->nilai)" min="1" :wajib="true" />
                <x-input nama="min_belanja" tipe="number" label="Minimum subtotal (Rp)" :value="old('min_belanja', $diedit->min_belanja ?? 0)" min="0" :wajib="true" />
                <x-input nama="maks_diskon" tipe="number" label="Batas potongan (opsional)" :value="old('maks_diskon', $diedit->maks_diskon)" min="1" />
                <x-input nama="kuota" tipe="number" label="Kuota (opsional)" :value="old('kuota', $diedit->kuota)" min="1" />
                <x-input nama="mulai" tipe="datetime-local" label="Mulai (WIB)" :value="old('mulai', \App\Support\Waktu::wib($diedit->mulai)?->format('Y-m-d\TH:i'))" />
                <x-input nama="berakhir" tipe="datetime-local" label="Berakhir (WIB)" :value="old('berakhir', \App\Support\Waktu::wib($diedit->berakhir)?->format('Y-m-d\TH:i'))" />
                <div class="space-y-2 sm:col-span-2">
                    <input type="hidden" name="aktif" value="0">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="aktif" value="1" @checked(old('aktif', $diedit->aktif ?? true))> Aktif</label>
                    <input type="hidden" name="sekali_per_akun" value="0">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="sekali_per_akun" value="1" @checked(old('sekali_per_akun', $diedit->sekali_per_akun))> Maksimum sekali per akun</label>
                </div>
                <div class="flex gap-2 sm:col-span-2">
                    <x-button>Simpan voucher</x-button>
                    @if ($diedit->exists) <x-button varian="outline" :href="route('admin.voucher.index')">Batal</x-button> @endif
                </div>
            </form>
        </section>
    </div>
@endsection
