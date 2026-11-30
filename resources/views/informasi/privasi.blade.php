@extends('layouts.app')

@section('judul', 'Kebijakan Privasi')

@section('isi')
<x-halaman-informasi judul="Kebijakan Privasi">
    <section>
        <h2>Data akun dan pesanan</h2>
        <p>Green Plant menggunakan nama, email, nomor telepon, dan alamat yang kamu berikan untuk mengelola akun, memproses pesanan, serta mengatur pengiriman atau pengerjaan jasa. Detail pesanan juga dipakai untuk membuat invoice dan mengirim pemberitahuan.</p>
    </section>
    <section>
        <h2>Pembayaran dan pengiriman</h2>
        <p>Midtrans memproses pembayaran. Green Plant mengirim informasi transaksi yang diperlukan Midtrans dan menyimpan referensi serta status pembayaran. Kurir yang ditugaskan dapat melihat informasi pengantaran untuk memenuhi pesanan.</p>
    </section>
    <section>
        <h2>Sesi dan keranjang</h2>
        <p>Situs menggunakan cookie sesi untuk mengingat status login dan isi keranjang selama sesi berlangsung.</p>
    </section>
    <section>
        <h2>Memperbarui data atau mengajukan pertanyaan</h2>
        <p>Kamu bisa memperbarui informasi akun dari <a href="{{ route('profil.index') }}">halaman profil</a>. Untuk pertanyaan lain terkait privasi, lihat <a href="{{ route('kontak') }}">halaman kontak</a>.</p>
    </section>
</x-halaman-informasi>
@endsection
