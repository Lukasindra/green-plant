@extends('layouts.app')

@section('judul', 'Kontak')

@section('isi')
<x-halaman-informasi judul="Kontak">
    <p>Hubungi Green Plant untuk pertanyaan seputar tanaman, jadwal jasa taman, atau pesanan.</p>
    @if ($email = config('toko.email_kontak'))
        <section>
            <h2>Email</h2>
            <p><a class="break-all" href="mailto:{{ $email }}">{{ $email }}</a></p>
            <p>Sertakan kode pesanan bila pertanyaanmu terkait transaksi. Hindari mengirim kata sandi, PIN, atau OTP.</p>
        </section>
    @else
        <p>Alamat email layanan pelanggan belum tersedia. Informasi umum tersedia di <a href="{{ route('faq') }}">halaman FAQ</a>.</p>
    @endif
    <section>
        <h2>Cek status transaksi</h2>
        <p>Buka <a href="{{ route('pesanan.index') }}">pesanan produk</a> atau <a href="{{ route('pesanan-jasa.index') }}">pesanan jasa</a> untuk melihat status pembayaran dan riwayat pesanan.</p>
    </section>
</x-halaman-informasi>
@endsection
