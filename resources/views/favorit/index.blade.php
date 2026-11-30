@extends('layouts.app')

@section('judul', 'Favorit Saya')

@section('isi')
<div class="mb-4">
    <h1 class="text-2xl font-semibold text-brand-900">Favorit Saya</h1>
</div>

@if ($produk->count())
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
        @foreach ($produk as $p)
            <x-produk-card :produk="$p" :favorit-produk-ids="$favoritProdukIds" />
        @endforeach
    </div>
    <div class="mt-6">{{ $produk->links() }}</div>
@else
    <div class="rounded-xl border border-dashed border-gray-300 bg-white p-6 text-center">
        <p class="font-semibold text-gray-800">Belum ada produk favorit.</p>
        <x-button :href="route('produk.index')" varian="brand-outline" class="mt-3">Jelajahi Produk</x-button>
    </div>
@endif
@endsection
