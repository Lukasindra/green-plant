@extends('layouts.app')

@section('judul', 'Tentang Kami')

@section('isi')
{{-- Hero --}}
<section class="rounded-2xl border border-brand-100 bg-gradient-to-br from-brand-50 via-white to-white p-8 text-center shadow-sm sm:p-10">
    <span class="inline-flex items-center rounded-full bg-brand-100 px-3 py-1 text-xs font-semibold uppercase tracking-widest text-brand-800">
        Green Plant
    </span>
    <h1 class="mt-3 text-2xl font-bold text-gray-900 sm:text-3xl">Solusi hijau untuk taman impian Anda</h1>
    <p class="mx-auto mt-3 max-w-2xl text-sm leading-relaxed text-gray-600">
        Green Plant menyediakan tanaman pilihan dan jasa taman profesional untuk rumah, kantor,
        maupun ruang komersial. Kami membantu mewujudkan ruang yang lebih hidup &mdash; mulai dari
        pemilihan tanaman, penanaman, hingga perawatan berkala.
    </p>
    <div class="mt-6 flex flex-wrap justify-center gap-3">
        <x-button href="{{ route('produk.index') }}">Jelajahi Produk</x-button>
        <x-button varian="outline" href="{{ route('jasa.index') }}">Lihat Jasa Kami</x-button>
    </div>
</section>

{{-- Keunggulan --}}
<section class="mt-6" aria-label="Keunggulan kami">
    <div class="grid gap-4 sm:grid-cols-3">
        <article class="rounded-xl border border-gray-200 bg-white p-6 text-center shadow-sm">
            <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-700" aria-hidden="true">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8m0 0C12 8.5 15.5 5 20 5c0 4.5-3.5 8-8 8Zm0 0c0-3.5-3-6.5-7-6.5 0 3.5 3 6.5 7 6.5Z" />
                </svg>
            </div>
            <h2 class="mt-4 text-sm font-semibold text-gray-900">Tanaman Terpilih</h2>
            <p class="mt-2 text-xs leading-relaxed text-gray-600">
                Koleksi tanaman dikurasi dan dikirim dalam kondisi sehat, siap tumbuh subur di ruang Anda.
            </p>
        </article>

        <article class="rounded-xl border border-gray-200 bg-white p-6 text-center shadow-sm">
            <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-700" aria-hidden="true">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2Z" />
                </svg>
            </div>
            <h2 class="mt-4 text-sm font-semibold text-gray-900">Layanan Profesional</h2>
            <p class="mt-2 text-xs leading-relaxed text-gray-600">
                Tim tukang taman berpengalaman menangani desain, pembuatan, dan perawatan taman sesuai jadwal.
            </p>
        </article>

        <article class="rounded-xl border border-gray-200 bg-white p-6 text-center shadow-sm">
            <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-700" aria-hidden="true">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m5.25 2.25a8.25 8.25 0 1 1-16.5 0 8.25 8.25 0 0 1 16.5 0Z" />
                </svg>
            </div>
            <h2 class="mt-4 text-sm font-semibold text-gray-900">Transparan &amp; Mudah</h2>
            <p class="mt-2 text-xs leading-relaxed text-gray-600">
                Rincian harga jelas sejak awal, pembayaran praktis via Midtrans, dan status pesanan dapat dipantau kapan saja.
            </p>
        </article>
    </div>
</section>

{{-- Cara kerja --}}
<section class="mt-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm" aria-label="Cara memesan">
    <h2 class="text-base font-semibold text-gray-900">Cara Memesan</h2>
    <ol class="mt-4 grid gap-4 text-sm text-gray-600 sm:grid-cols-2 lg:grid-cols-4">
        <li class="flex gap-3">
            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-700 text-xs font-semibold text-white">1</span>
            <span>Pilih produk lewat <strong>Beli Sekarang</strong>, masukkan ke keranjang, atau pilih layanan jasa.</span>
        </li>
        <li class="flex gap-3">
            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-700 text-xs font-semibold text-white">2</span>
            <span>Isi alamat pengiriman atau tentukan jadwal pengerjaan jasa di lokasi Anda.</span>
        </li>
        <li class="flex gap-3">
            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-700 text-xs font-semibold text-white">3</span>
            <span>Selesaikan pembayaran melalui jendela Midtrans (QRIS, e-wallet, transfer bank, atau kartu).</span>
        </li>
        <li class="flex gap-3">
            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-700 text-xs font-semibold text-white">4</span>
            <span>Setelah lunas, pesanan langsung diproses untuk dikirim atau dijadwalkan pengerjaannya.</span>
        </li>
    </ol>
</section>

{{-- Bantuan & kontak --}}
<section class="mt-6 flex flex-col items-start justify-between gap-4 rounded-xl border border-gray-200 bg-gray-50 p-6 sm:flex-row sm:items-center">
    <div>
        <h2 class="text-sm font-semibold text-gray-900">Masih punya pertanyaan?</h2>
        <p class="mt-1 text-xs text-gray-600">Cek jawaban cepat di halaman FAQ atau hubungi tim Green Plant secara langsung.</p>
    </div>
    <div class="flex flex-wrap gap-2.5">
        <x-button varian="outline" href="{{ route('faq') }}">Lihat FAQ</x-button>
        <x-button varian="brand-outline" href="{{ route('kontak') }}">Hubungi Kami</x-button>
    </div>
</section>
@endsection
