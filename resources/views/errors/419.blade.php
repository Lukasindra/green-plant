@extends('layouts.error')

@section('kode', '419')
@section('judul', 'Sesi Anda telah berakhir')
@section('pesan', 'Halaman ini terlalu lama dibiarkan terbuka. Muat ulang halaman lalu coba lagi.')

@section('aksi')
    @guest
        <x-button :href="route('login')">Masuk Kembali</x-button>
        <x-button varian="outline" :href="route('keranjang.index')">Buka Keranjang</x-button>
    @else
        <x-button :href="auth()->user()->isAdmin() ? route('admin.dashboard') : (auth()->user()->isKurir() ? route('kurir.index') : route('keranjang.index'))">Lanjutkan</x-button>
        <x-button varian="outline" href="{{ url('/') }}">Kembali ke Beranda</x-button>
    @endguest
@endsection
