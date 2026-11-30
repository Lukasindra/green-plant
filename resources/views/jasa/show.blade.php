@extends('layouts.app')

@section('judul', $jasa->nama)

@section('isi')
<div class="grid gap-6 lg:grid-cols-2">

    {{-- Detail jasa --}}
    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white p-5">
        <div class="aspect-[16/9] overflow-hidden rounded-lg">
            <x-gambar-jasa :foto="$jasa->foto" :nama="$jasa->nama" :utama="true" sizes="(min-width: 1024px) 48vw, 100vw" />
        </div>

        <span class="mt-4 inline-block text-xs uppercase tracking-wide text-teal-800">{{ $jasa->kategori?->nama }}</span>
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
                    data-pemesanan-jasa data-harga="{{ $jasa->harga }}" data-jadwal-url="{{ route('jasa.jadwal', $jasa) }}"
                    data-jadwal-bermasalah="{{ $errors->has('jadwal') ? 'true' : 'false' }}">
                    @csrf

                    <x-input nama="qty" label="Jumlah {{ $jasa->satuan }}" tipe="number" required min="1" max="10" value="{{ old('qty', 1) }}" />
                    <div id="jadwal-manual" data-jadwal-manual>
                        <x-input nama="jadwal" label="Jadwal pengerjaan (WIB)" tipe="datetime-local" required
                            min="{{ $batasAwal->format('Y-m-d\TH:i') }}" value="{{ old('jadwal') }}" />
                    </div>
                    <div data-pilihan-jam hidden>
                        <fieldset data-jadwal-tersedia disabled>
                            <legend class="sr-only">Jadwal pengerjaan jasa</legend>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="tanggal-jasa" class="mb-1 block text-sm font-medium text-gray-700">Tanggal pengerjaan</label>
                                    <input id="tanggal-jasa" type="date" min="{{ $batasAwal->toDateString() }}" required
                                        class="min-h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm">
                                </div>
                                <div>
                                    <label for="jam-jasa" class="mb-1 block text-sm font-medium text-gray-700">Jam tersedia (WIB)</label>
                                    <select id="jam-jasa" aria-describedby="status-jam-jasa" required
                                        class="min-h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm">
                                        <option value="">Pilih jam</option>
                                    </select>
                                </div>
                            </div>
                            <p id="status-jam-jasa" role="status" class="mt-2 text-xs text-gray-600"></p>
                        </fieldset>
                        <button type="button" data-ganti-jadwal aria-controls="jadwal-manual" aria-expanded="false"
                            class="mt-1 inline-flex min-h-9 items-center text-sm font-medium text-brand-800 underline underline-offset-2">
                            Masukkan jadwal manual
                        </button>
                    </div>

                    <x-textarea nama="alamat_lokasi" label="Alamat lokasi pengerjaan" :baris="2" required>{{ old('alamat_lokasi', $alamat) }}</x-textarea>

                    <x-textarea nama="catatan" label="Catatan (opsional)" :baris="2">{{ old('catatan') }}</x-textarea>

                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-brand-50 px-3 py-2.5 text-sm">
                        <span id="label-estimasi" class="text-gray-700">Estimasi total</span>
                        <output id="estimasi-jasa" for="qty" aria-labelledby="label-estimasi" class="font-semibold text-brand-800">Rp {{ number_format($jasa->harga * max(1, min(10, (int) old('qty', 1))), 0, ',', '.') }}</output>
                    </div>
                    <x-button type="submit" class="w-full py-3">Pesan Sekarang</x-button>
                    <p class="text-center text-xs text-gray-500">Pembayaran via Midtrans (QRIS, e-wallet, transfer, kartu) terbuka setelah pesanan dibuat.</p>
                </form>
            @endif
        @endguest
    </section>
</div>
@endsection
