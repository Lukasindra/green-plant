@extends('layouts.app')

@section('judul', 'Profil Saya')

@section('isi')
<div class="mb-6">
    <h1 class="text-xl font-semibold text-gray-900">Profil Saya</h1>
    <p class="mt-1 text-sm text-gray-500">Perbarui data diri, alamat pengiriman default, atau kata sandi akun Anda.</p>
</div>

<div class="grid gap-6 lg:grid-cols-2">
    {{-- Informasi akun --}}
    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="mb-4 text-base font-semibold text-gray-900">Informasi Akun</h2>

        <form method="POST" action="{{ route('profil.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Email</label>
                <input type="email" value="{{ $akun->email }}" disabled
                    class="w-full cursor-not-allowed rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-500">
            </div>

            <x-input nama="nama" label="Nama lengkap" :nilai="$akun->nama" required />
            <x-input nama="no_hp" label="Nomor HP" :nilai="$akun->no_hp" placeholder="081234567890" />

            @if ($akun->isCustomer())
                <x-textarea nama="alamat" label="Alamat pengiriman default" :baris="3" required>{{ old('alamat', $customer?->alamat) }}</x-textarea>
            @endif

            <div class="pt-1">
                <x-button>Simpan Perubahan</x-button>
            </div>
        </form>
    </section>

    {{-- Ubah password --}}
    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="mb-4 text-base font-semibold text-gray-900">Ubah Password</h2>

        <form method="POST" action="{{ route('profil.password') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <x-input nama="password_lama" tipe="password" label="Password saat ini" required />
            <x-input nama="password" tipe="password" label="Password baru (minimal 8 karakter)" required />
            <x-input nama="password_confirmation" tipe="password" label="Konfirmasi password baru" required />

            <div class="pt-1">
                <x-button varian="brand-outline">Perbarui Password</x-button>
            </div>
        </form>
    </section>
</div>
@endsection
