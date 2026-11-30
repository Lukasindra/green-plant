@extends('layouts.app')

@section('judul', 'Syarat dan Ketentuan')

@section('isi')
<x-halaman-informasi judul="Syarat dan Ketentuan">
    <section>
        <h2>Pemesanan dan harga</h2>
        <p>Periksa nama produk atau jasa, jumlah, alamat, jadwal yang diajukan, dan total biaya sebelum membayar. Ongkir produk ditampilkan saat checkout. Pemesanan memerlukan akun pelanggan.</p>
    </section>
    <section>
        <h2>Pembayaran, pengiriman, dan jadwal jasa</h2>
        <p>Pembayaran diproses melalui Midtrans Snap. Pesanan produk diproses setelah pembayaran terkonfirmasi dan stok siap. Untuk jasa, admin menetapkan jadwal pengerjaan setelah pembayaran terkonfirmasi. Periksa jadwal dan status terbaru di halaman pesanan.</p>
    </section>
    <section>
        <h2>Pembatalan dan kendala pesanan</h2>
        <p>Gunakan tombol pembatalan jika tersedia di detail pesanan yang belum dibayar. Untuk kendala atau perubahan pada pesanan yang sudah dibayar, lihat <a href="{{ route('kontak') }}">halaman kontak</a> dan siapkan kode pesanan.</p>
    </section>
</x-halaman-informasi>
@endsection
