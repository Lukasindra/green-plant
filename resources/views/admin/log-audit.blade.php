@extends('layouts.admin')
@section('judul', 'Log Audit')
@section('isi')
    <section class="space-y-4 rounded-xl border border-gray-200 bg-white p-4">
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <x-select nama="model" label="Data">
                <option value="">Semua data</option>
                @foreach ($model as $nama)
                    <option value="{{ $nama }}" @selected(($filter['model'] ?? '') === $nama)>{{ ucfirst(str_replace('_', ' ', $nama)) }}</option>
                @endforeach
            </x-select>
            <x-select nama="aksi" label="Tindakan">
                <option value="">Semua tindakan</option>
                @foreach ($aksi as $kode => $label)
                    <option value="{{ $kode }}" @selected(($filter['aksi'] ?? '') === $kode)>{{ $label }}</option>
                @endforeach
            </x-select>
            <x-input nama="akun_id" label="ID admin" tipe="number" min="1" :value="$filter['akun_id'] ?? ''" />
            <x-input nama="q" label="ID data, IP, atau user agent" tipe="search" maxlength="100" :value="$filter['q'] ?? ''" />
            <x-input nama="dari" label="Dari (WIB)" tipe="date" :value="$filter['dari'] ?? ''" />
            <x-input nama="sampai" label="Sampai (WIB)" tipe="date" :value="$filter['sampai'] ?? ''" />
            <x-button>Terapkan</x-button>
            <x-button varian="outline" :href="route('admin.log-audit.csv', $filter)">Unduh CSV</x-button>
        </form>
        <ul class="divide-y divide-gray-100">
            @forelse ($log as $item)
                <li class="py-3">
                    <details>
                        <summary class="cursor-pointer break-words font-medium text-brand-900">{{ $aksi[$item->aksi] ?? $item->aksi }} {{ str_replace('_', ' ', $item->model) }} #{{ $item->model_id }}</summary>
                        <p class="mt-2 break-all text-sm text-gray-600">Admin #{{ $item->akun_id }} · {{ \App\Support\Waktu::wib($item->created_at)->translatedFormat('d M Y H:i') }} WIB · {{ $item->ip }}</p>
                        @if ($item->user_agent)
                            <p class="mt-1 break-all text-xs text-gray-600">{{ $item->user_agent }}</p>
                        @endif
                        <dl class="mt-2 space-y-2 text-sm">
                            @foreach (\App\Support\AuditAdmin::perubahanAman($item->model, $item->perubahan ?? []) as $kolom => $nilai)
                                <div>
                                    <dt class="font-medium">{{ ucfirst(str_replace('_', ' ', $kolom)) }}</dt>
                                    <dd class="break-words text-gray-700">
                                        @if ($nilai['tercatat'] ?? false)
                                            Nilai dilindungi
                                        @else
                                            {{ $nilai['sebelum'] ?? '—' }} → {{ $nilai['sesudah'] ?? '—' }}
                                        @endif
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    </details>
                </li>
            @empty
                <li class="py-3 text-sm text-gray-600">Belum ada perubahan untuk filter ini.</li>
            @endforelse
        </ul>
        {{ $log->links() }}
    </section>
@endsection
