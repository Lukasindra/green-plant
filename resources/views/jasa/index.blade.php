@extends('layouts.app')

@section('judul', 'Jasa')

@section('isi')
<div class="mb-4">
    <h1 class="text-2xl font-semibold text-brand-900">Jasa</h1>
    <p class="mt-1 text-sm text-gray-600">Pilih jasa taman dan atur jadwal pengerjaannya.</p>
</div>
<x-cari-katalog id="q-katalog" rute="jasa.index" :kata="$q" :parameter="$parameterKatalog" class="mb-4 flex gap-2 lg:hidden" />

<div class="grid items-start gap-5 md:grid-cols-[14rem_minmax(0,1fr)]">
    <aside class="hidden rounded-xl border border-gray-200 bg-white p-4 md:block" aria-label="Filter jasa">
        @include('jasa._filter', ['idFilter' => 'kategori-jasa-desktop'])
    </aside>

    <section class="min-w-0" aria-labelledby="hasil-jasa">
        <h2 id="hasil-jasa" class="text-sm font-medium text-gray-700">{{ number_format($jasa->total(), 0, ',', '.') }} jasa</h2>
        <details class="mt-3 rounded-xl border border-gray-200 bg-white md:hidden">
            <summary class="cursor-pointer rounded-xl px-4 py-2.5 text-sm font-semibold text-brand-800">
                Filter @if ($kategoriAktif) (1) @endif
            </summary>
            <div class="border-t border-gray-100 p-4">
                @include('jasa._filter', ['idFilter' => 'kategori-jasa-mobile'])
            </div>
        </details>

        @if (filled($q) || $kategoriAktif)
            <ul class="mt-3 flex flex-wrap gap-2" aria-label="Filter aktif">
                @if (filled($q))
                    <li class="min-w-0 max-w-full">
                        <a href="{{ route('jasa.index', \Illuminate\Support\Arr::except($parameterKatalog, ['q', 'page'])) }}"
                            aria-label="Hapus pencarian {{ $q }}"
                            class="inline-flex max-w-full gap-2 rounded-full bg-brand-100 px-3 py-1.5 text-xs font-medium text-brand-900">
                            <span class="wrap-anywhere">{{ $q }}</span><span aria-hidden="true">&times;</span>
                        </a>
                    </li>
                @endif
                @if ($kategoriAktif)
                    @php $namaKategori = $kategori->firstWhere('id', $kategoriAktif)?->nama ?? 'Kategori dipilih'; @endphp
                    <li class="min-w-0 max-w-full">
                        <a href="{{ route('jasa.index', \Illuminate\Support\Arr::except($parameterKatalog, ['kategori', 'page'])) }}"
                            aria-label="Hapus filter {{ $namaKategori }}"
                            class="inline-flex max-w-full gap-2 rounded-full bg-brand-100 px-3 py-1.5 text-xs font-medium text-brand-900">
                            <span class="wrap-anywhere">{{ $namaKategori }}</span><span aria-hidden="true">&times;</span>
                        </a>
                    </li>
                @endif
            </ul>
        @endif

        @if ($jasa->count())
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
                @foreach ($jasa as $j)
                    <x-jasa-card :jasa="$j" :parameter="$parameterKatalog" />
                @endforeach
            </div>
            <div class="mt-6">{{ $jasa->links() }}</div>
        @else
            <div class="mt-4 rounded-xl border border-dashed border-gray-300 bg-white p-6 text-center text-sm">
                <p class="font-semibold text-gray-800">Tidak ada jasa yang cocok dengan filter ini.</p>
                <a href="{{ route('jasa.index') }}" class="mt-3 inline-flex font-semibold text-brand-800 underline">Lihat semua jasa</a>
            </div>
        @endif
    </section>
</div>
@endsection
