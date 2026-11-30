@extends('layouts.app')

@section('judul', 'Kontak')

@section('isi')
<x-halaman-informasi judul="Kontak">
    <p>Hubungi Green Plant untuk pertanyaan seputar tanaman, jadwal jasa taman, atau pesanan.</p>
    @if ($email = \App\Support\Toko::pengaturan(['email_kontak'])['email_kontak'])
        <section>
            <h2>Email Bantuan</h2>
            <p><a class="break-all" href="mailto:{{ $email }}">{{ $email }}</a></p>
            <p>Sertakan kode pesanan bila pertanyaanmu terkait transaksi. Hindari mengirim kata sandi, PIN, atau OTP.</p>
        </section>
    @else
        <p>Email bantuan belum tersedia.</p>
    @endif
    <section>
        <h2>Pertanyaan Umum</h2>
        <p>Buka <a href="{{ route('faq') }}">FAQ</a> untuk panduan belanja, jadwal jasa, dan pembayaran.</p>
    </section>
    <section>
        <h2>Cek status transaksi</h2>
        <p>Buka <a href="{{ route('pesanan.index') }}">pesanan produk</a> atau <a href="{{ route('pesanan-jasa.index') }}">pesanan jasa</a> untuk melihat status pembayaran dan riwayat pesanan.</p>
    </section>
</x-halaman-informasi>
@endsection
