@extends('layouts.app')

@section('judul', 'Profil Saya')

@section('isi')
<div class="mx-auto max-w-6xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-2xl font-semibold text-brand-900">Profil Saya</h1>
        <span class="rounded-full bg-brand-100 px-3 py-1 text-xs font-medium text-brand-800">{{ $akun->isCustomer() ? 'Pelanggan' : ucfirst($akun->role) }}</span>
    </div>

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)]">
        {{-- Data akun --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5">
            <h2 class="mb-1 text-sm font-semibold">Data Akun</h2>
            <p class="mb-4 text-xs text-gray-500">Email tidak dapat diubah. Hubungi admin bila perlu mengganti email.</p>

            <form method="POST" action="{{ route('profil.update') }}" class="space-y-3">
                @csrf
                @method('PUT')

                <x-input nama="nama" label="Nama lengkap" required value="{{ old('nama', $akun->nama) }}" />
                <x-input nama="no_hp" label="No. HP" inputmode="tel" value="{{ old('no_hp', $akun->no_hp) }}" />
                <x-input nama="email" label="Email" tipe="email" value="{{ $akun->email }}" disabled />

                @if ($customer)
                    <x-textarea nama="alamat" label="Alamat pengiriman" :baris="3">{{ old('alamat', $customer->alamat) }}</x-textarea>
                    @if (\App\Support\SkemaCache::adaKolom('customer', 'whatsapp_opt_in'))
                        <input type="hidden" name="whatsapp_opt_in" value="0">
                        <label class="flex items-start gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="whatsapp_opt_in" value="1" @checked(old('whatsapp_opt_in', $customer->whatsapp_opt_in))>
                            Kirim pembaruan pesanan lewat WhatsApp ke nomor HP saya
                        </label>
                    @endif
                @endif

                <x-button>Simpan Profil</x-button>
            </form>
        </section>

        {{-- Password --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5">
            <h2 class="mb-1 text-base font-semibold">Ganti Kata Sandi</h2>
            <p class="mb-4 text-xs text-gray-500">Gunakan minimal 8 karakter.</p>

            <form method="POST" action="{{ route('profil.password') }}" class="space-y-3">
                @csrf
                @method('PUT')

                <x-input nama="password_lama" label="Kata sandi lama" tipe="password" required autocomplete="current-password" />
                <x-input nama="password" label="Kata sandi baru" tipe="password" required autocomplete="new-password" />
                <x-input nama="password_confirmation" label="Ulangi kata sandi baru" tipe="password" required autocomplete="new-password" />

                <x-button varian="brand-outline">Perbarui Kata Sandi</x-button>
            </form>
        </section>
    </div>
</div>
@if ($customer && \App\Support\SkemaCache::adaTabel('alamat_customer'))
    @include('profil.alamat', ['daftarAlamat' => $daftarAlamat, 'alamatEdit' => $alamatEdit, 'akun' => $akun])
@endif
@endsection
