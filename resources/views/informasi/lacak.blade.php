@extends('layouts.app')
@section('judul', 'Lacak Pesanan')
@section('isi')
    <div class="mx-auto max-w-3xl space-y-5">
        <form method="POST" action="{{ route('lacak.cari') }}" class="space-y-4 rounded-xl border border-gray-200 bg-white p-5 sm:p-6">
            @csrf
            <h1 class="text-2xl font-semibold text-brand-900">Lacak pesanan</h1>
            <p class="text-sm text-gray-600">Masukkan nomor invoice dan email akun yang digunakan saat memesan.</p>
            <div class="grid gap-3 sm:grid-cols-2">
                <x-input nama="invoice" label="Nomor invoice" :wajib="true" maxlength="100" autocomplete="off" />
                <x-input nama="email" label="Email pemesan" tipe="email" :wajib="true" maxlength="254" autocomplete="email" />
            </div>
            <x-button>Cari pesanan</x-button>
        </form>
        @if ($pesanan)
            <section aria-labelledby="hasil-lacak" class="space-y-4 rounded-xl border border-gray-200 bg-white p-5 sm:p-6">
                <h2 id="hasil-lacak" class="break-all text-lg font-semibold text-brand-900">{{ $pesanan->invoice_number }}</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2"><dt>Status pesanan</dt><dd><x-status-badge :nilai="$pesanan->status_pesanan" /></dd></div>
                    <div class="flex flex-wrap items-center justify-between gap-2"><dt>Pembayaran</dt><dd><x-status-badge :nilai="$pesanan->status_pembayaran" /></dd></div>
                    @if ($pesanan instanceof \App\Models\PesananJasa && $pesanan->jadwal_pengerjaan)
                        <div class="flex flex-wrap items-center justify-between gap-2"><dt>Jadwal pengerjaan</dt><dd>{{ \App\Support\Waktu::wib($pesanan->jadwal_pengerjaan)->translatedFormat('d M Y H:i') }} WIB</dd></div>
                    @endif
                </dl>
                @if ($riwayat->isNotEmpty())
                    <h3 class="font-semibold text-brand-900">Riwayat status</h3>
                    <ol class="divide-y divide-gray-100 text-sm">
                        @foreach ($riwayat as $item)
                            <li class="flex flex-wrap items-baseline justify-between gap-2 py-2">
                                <span>{{ \App\Support\CatatanPesanan::label($item->status) }}</span>
                                <time datetime="{{ $item->created_at?->toAtomString() }}">{{ \App\Support\Waktu::wib($item->created_at)?->translatedFormat('d M Y H:i') }} WIB</time>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        @elseif ($dicari)
            <p role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">Pesanan tidak ditemukan. Periksa kembali nomor invoice dan email pemesan.</p>
        @endif
    </div>
@endsection
