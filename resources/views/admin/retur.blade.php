@extends('layouts.admin')
@section('judul', 'Pengajuan Retur')
@section('isi')
    <section class="space-y-4 rounded-xl border border-gray-200 bg-white p-4">
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <x-select nama="status" label="Status">
                <option value="">Semua status</option>
                @foreach (\App\Models\Retur::STATUS as $kode => $label)
                    <option value="{{ $kode }}" @selected($status === $kode)>{{ $label }}</option>
                @endforeach
            </x-select>
            <x-button varian="outline">Terapkan</x-button>
        </form>
        <ul class="divide-y divide-gray-100">
            @forelse ($retur as $item)
                <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                    <div>
                        <p class="font-semibold">Retur #{{ $item->id }} · {{ \App\Models\Retur::STATUS[$item->status] }}</p>
                        <p class="text-sm text-gray-600">{{ ucfirst($item->tipe_pesanan) }} #{{ $item->pesanan_id }}</p>
                    </div>
                    <x-button varian="outline" :href="route('admin.pesanan.' . $item->tipe_pesanan . '.show', $item->pesanan_id) . '#judul-retur'">Lihat pengajuan</x-button>
                </li>
            @empty
                <li class="py-4 text-sm text-gray-600">Belum ada pengajuan untuk status ini.</li>
            @endforelse
        </ul>
        {{ $retur->links() }}
    </section>
@endsection
