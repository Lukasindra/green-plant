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
    @if (\App\Support\SkemaCache::adaTabel('pesan_kontak'))
        <section aria-labelledby="judul-form-kontak">
            <h2 id="judul-form-kontak">Kirim pesan</h2>
            <form method="POST" action="{{ route('kontak.store') }}" class="mt-3 space-y-3">
                @csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-input nama="nama" label="Nama" :value="old('nama', auth()->user()?->nama)" :wajib="true" maxlength="100" autocomplete="name" />
                    <x-input nama="email" label="Email" tipe="email" :value="old('email', auth()->user()?->email)" :wajib="true" maxlength="254" autocomplete="email" />
                </div>
                <x-input nama="subjek" label="Subjek" :value="old('subjek')" :wajib="true" maxlength="150" />
                <x-textarea nama="pesan" label="Pesan" required maxlength="3000" :baris="5">{{ old('pesan') }}</x-textarea>
                <div hidden aria-hidden="true">
                    <label for="situs-web">Situs web</label>
                    <input type="text" name="situs_web" id="situs-web" tabindex="-1" autocomplete="off">
                </div>
                <x-button>Kirim pesan</x-button>
            </form>
        </section>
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
