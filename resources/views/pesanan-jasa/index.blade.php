@extends('layouts.app')

@section('judul', 'Pesanan Jasa Saya')

@section('isi')
<x-daftar-pesanan-customer :pesanan="$pesanan" tipe="jasa" />
@endsection
