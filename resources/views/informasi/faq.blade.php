@extends('layouts.app')

@section('judul', 'Pertanyaan Umum')

@section('isi')
<x-halaman-informasi judul="Pertanyaan Umum">
    <details class="rounded-lg border border-gray-200 p-4">
        <summary class="cursor-pointer font-semibold">Bagaimana cara membeli tanaman?</summary>
        <p class="mt-2">Pilih tanaman di <a href="{{ route('produk.index') }}">katalog produk</a>, masukkan ke keranjang, lalu isi alamat saat checkout dan lanjutkan ke pembayaran.</p>
    </details>
    <details class="rounded-lg border border-gray-200 p-4">
        <summary class="cursor-pointer font-semibold">Kapan saya bisa melihat ongkir?</summary>
        <p class="mt-2">Ongkir ditampilkan bersama total pesanan di halaman checkout sebelum pembayaran.</p>
    </details>
    <details class="rounded-lg border border-gray-200 p-4">
        <summary class="cursor-pointer font-semibold">Bagaimana cara memesan jasa taman?</summary>
        <p class="mt-2">Pilih <a href="{{ route('jasa.index') }}">jasa taman</a>, pilih tanggal dan jam yang tersedia, lalu isi lokasi pengerjaan dan lanjutkan ke pembayaran. Jadwal yang dikonfirmasi toko akan tampil di halaman Pesanan Saya.</p>
    </details>
    <details class="rounded-lg border border-gray-200 p-4">
        <summary class="cursor-pointer font-semibold">Bagaimana cara mengecek pembayaran dan mencetak invoice?</summary>
        <p class="mt-2">Buka detail pesanan produk atau jasa untuk melihat status pembayaran dan membuka invoice. Dari halaman invoice, gunakan fitur cetak di browser untuk menyimpan PDF.</p>
    </details>
    <details class="rounded-lg border border-gray-200 p-4">
        <summary class="cursor-pointer font-semibold">Apa yang harus saya lakukan jika pesanan bermasalah?</summary>
        <p class="mt-2">Cek riwayat pesanan. Jika masih perlu bantuan, lihat <a href="{{ route('kontak') }}">halaman kontak</a> dan siapkan kode pesananmu.</p>
    </details>
</x-halaman-informasi>
@endsection
