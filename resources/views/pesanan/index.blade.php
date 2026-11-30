@extends('layouts.app')

@section('judul', 'Pesanan Saya')

@section('isi')
<x-daftar-pesanan-customer :pesanan="$pesanan" tipe="produk" />
@endsection
