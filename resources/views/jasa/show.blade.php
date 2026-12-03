@extends('layouts.app')

@section('judul', $jasa->nama)

@section('isi')
<div class="grid gap-6 lg:grid-cols-2">

    {{-- Detail jasa --}}
    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white p-5">
        <div class="aspect-[16/9] overflow-hidden rounded-lg">
            <x-gambar-jasa :foto="$jasa->foto" :nama="$jasa->nama" :utama="true" sizes="(min-width: 1024px) 48vw, 100vw" />
        </div>

        <span class="mt-4 inline-block text-xs uppercase tracking-wide text-brand-800">{{ $jasa->kategori?->nama }}</span>
        <h1 class="text-xl font-semibold">{{ $jasa->nama }}</h1>
        <p class="mt-2 text-base font-medium text-brand-700">
            Rp {{ number_format($jasa->harga, 0, ',', '.') }}
            <span class="text-xs text-gray-600">/ {{ $jasa->satuan }}</span>
        </p>
        @if ($jasa->deskripsi)
            <p class="mt-3 text-sm leading-relaxed text-gray-600">{{ $jasa->deskripsi }}</p>
        @endif

        <a href="{{ route('jasa.index', $parameterKatalog) }}#jasa-{{ $jasa->id }}" class="mt-4 inline-block text-sm text-brand-700 hover:underline">&larr; Semua jasa</a>
    </section>

    {{-- Form pemesanan --}}
    <section class="rounded-xl border border-gray-200 bg-white p-5">
        <h2 class="mb-3 text-sm font-semibold">Pesan Jasa</h2>

        @guest
            <div class="rounded-md border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-800">
                <a href="{{ route('login') }}" class="font-semibold underline">Login</a> atau
                <a href="{{ route('daftar') }}" class="font-semibold underline">daftar</a>
                sebagai customer untuk memesan jasa.
            </div>
        @else
            @if (! auth()->user()->isCustomer())
                <div class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Pemesanan jasa hanya untuk akun customer.
                </div>
            @else
                <form method="POST" action="{{ route('jasa.pesan', $jasa) }}" class="mt-4 space-y-4"
                    data-pemesanan-jasa data-harga="{{ $jasa->harga }}" data-pemilih-jadwal data-jadwal-url="{{ route('jasa.jadwal', $jasa) }}"
                    data-jadwal-bermasalah="{{ $errors->has('jadwal') ? 'true' : 'false' }}">
                    @csrf

                    <x-input nama="qty" label="Jumlah {{ $jasa->satuan }}" tipe="number" required min="1" max="10" value="{{ old('qty', 1) }}" />
                    <x-pemilih-jadwal :batas-awal="$batasAwal" :jam-operasional="$jamOperasional" />

                    <x-textarea nama="alamat_lokasi" label="Alamat lokasi pengerjaan" :baris="2" required>{{ old('alamat_lokasi', $alamat) }}</x-textarea>

                    <x-textarea nama="catatan" label="Catatan (opsional)" :baris="2">{{ old('catatan') }}</x-textarea>
                    @if (\App\Support\SkemaCache::adaKolom('pesanan_jasa', 'diskon_voucher') && \App\Support\SkemaCache::adaTabel('voucher') && \App\Support\SkemaCache::adaTabel('voucher_pemakaian'))
                        <x-input nama="voucher" label="Kode voucher (opsional)" maxlength="40" :value="old('voucher')" />
                    @endif

                    <div class="border-t border-gray-200 pt-4">
                        <p class="mb-3 text-sm font-semibold text-gray-900">Pilih Metode Pembayaran</p>
                        <x-pilih-metode-bayar />
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-brand-50 px-3 py-2.5 text-sm">
                        <span id="label-estimasi" class="text-gray-700">Subtotal sebelum voucher</span>
                        <output id="estimasi-jasa" for="qty" aria-labelledby="label-estimasi" class="font-semibold text-brand-800">Rp {{ number_format($jasa->harga * max(1, min(10, (int) old('qty', 1))), 0, ',', '.') }}</output>
                    </div>
                    <x-button type="submit" class="w-full py-3">Bayar Sekarang</x-button>
                    <p class="text-center text-xs text-gray-600">Instruksi Virtual Account atau QRIS tampil setelah pesanan dibuat.</p>
                </form>
            @endif
        @endguest
    </section>
</div>
<x-ulasan-publik :ulasan="$ulasanPublik" :ringkasan="$ringkasanUlasan" />
@endsection
