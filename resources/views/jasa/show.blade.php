@extends('layouts.app')

@section('judul', $jasa->nama)

@section('isi')
<div class="grid gap-6 lg:grid-cols-2">

    {{-- Detail jasa --}}
    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white p-5">
        <div class="aspect-[16/9] overflow-hidden rounded-lg">
            <x-gambar-jasa :foto="$jasa->foto" :nama="$jasa->nama" />
        </div>

        <span class="mt-4 inline-block text-xs uppercase tracking-wide text-teal-600">{{ $jasa->kategori?->nama }}</span>
        <h1 class="text-xl font-semibold">{{ $jasa->nama }}</h1>
        <p class="mt-2 text-base font-medium text-brand-700">
            Rp {{ number_format($jasa->harga, 0, ',', '.') }}
            <span class="text-xs text-gray-400">/ {{ $jasa->satuan }}</span>
        </p>
        @if ($jasa->deskripsi)
            <p class="mt-3 text-sm leading-relaxed text-gray-600">{{ $jasa->deskripsi }}</p>
        @endif

        <a href="{{ route('jasa.index') }}" class="mt-4 inline-block text-sm text-brand-700 hover:underline">&larr; Semua jasa</a>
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
                <form method="POST" action="{{ route('jasa.pesan', $jasa) }}" class="mt-4 space-y-4">
                    @csrf

                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-input nama="qty" label="Jumlah {{ $jasa->satuan }}" tipe="number" required min="1" max="10" value="{{ old('qty', 1) }}" />
                        <x-input nama="jadwal" label="Jadwal pengerjaan" tipe="datetime-local" required
                            min="{{ now()->format('Y-m-d\TH:i') }}" value="{{ old('jadwal') }}" />
                    </div>

                    <x-textarea nama="alamat_lokasi" label="Alamat lokasi pengerjaan" :baris="2" required>{{ old('alamat_lokasi', $alamat) }}</x-textarea>

                    <x-textarea nama="catatan" label="Catatan (opsional)" :baris="2">{{ old('catatan') }}</x-textarea>

                    <x-button class="w-full py-3">Pesan Sekarang</x-button>
                    <p class="text-center text-xs text-gray-500">Pembayaran via Midtrans (QRIS, e-wallet, transfer, kartu) terbuka setelah pesanan dibuat.</p>
                </form>
            @endif
        @endguest
    </section>
</div>
@endsection
