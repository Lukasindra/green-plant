@extends('layouts.auth')

@section('judul', 'Registrasi')

@section('panel_kiri')
<div class="relative isolate hidden flex-col items-center justify-start overflow-hidden bg-[#e2ece2] px-9 pt-12 text-center md:flex">
    <img src="{{ asset('images/brand/auth-register.webp') }}"
        alt="" aria-hidden="true"
        class="absolute inset-0 -z-20 h-full w-full object-cover object-bottom">
    <div aria-hidden="true"
        class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-60 bg-gradient-to-b from-[#e4eee4]/90 via-[#e4eee4]/45 to-transparent"></div>

    <x-logo-icon class="h-12 w-12 text-brand-700 drop-shadow-xs" />
    <h2 class="mt-3 text-3xl font-bold leading-tight tracking-tight text-brand-900">Bergabung bersama kami</h2>
    <p class="mt-2 max-w-[16rem] text-balance text-sm leading-relaxed text-brand-900/80">
        Buat akun untuk mulai berbelanja tanaman dan perlengkapan taman favorit Anda.
    </p>
</div>
@endsection

@section('isi')
<div class="text-center">
    <h1 class="text-2xl font-bold tracking-tight text-brand-900">Registrasi</h1>
    <p class="mt-1 text-sm text-gray-500">Buat akun baru untuk melanjutkan</p>
</div>

<form method="POST" action="{{ route('daftar') }}" class="mt-5 space-y-3">
    @csrf

    {{-- Nama Lengkap --}}
    <div>
        <label for="nama" class="sr-only">Nama Lengkap</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400" aria-hidden="true">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <circle cx="12" cy="8" r="4" /><path stroke-linecap="round" d="M4 20c0-4 3.6-6 8-6s8 2 8 6" />
                </svg>
            </span>
            <input id="nama" type="text" name="nama" value="{{ old('nama') }}"
                placeholder="Nama Lengkap" required autofocus autocomplete="name"
                class="block h-11 w-full rounded-xl border {{ $errors->has('nama') ? 'border-red-400' : 'border-gray-200' }} bg-white pl-10 pr-3.5 text-sm text-gray-800 transition placeholder:text-gray-400 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/15">
        </div>
        @error('nama')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Email --}}
    <div>
        <label for="email" class="sr-only">Email</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400" aria-hidden="true">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <rect x="3" y="5" width="18" height="14" rx="2" /><path d="m3 7 9 6 9-6" />
                </svg>
            </span>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                placeholder="Email" required autocomplete="email"
                class="block h-11 w-full rounded-xl border {{ $errors->has('email') ? 'border-red-400' : 'border-gray-200' }} bg-white pl-10 pr-3.5 text-sm text-gray-800 transition placeholder:text-gray-400 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/15">
        </div>
        @error('email')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Nomor Handphone --}}
    <div>
        <label for="no_hp" class="sr-only">Nomor Handphone</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400" aria-hidden="true">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                </svg>
            </span>
            <input id="no_hp" type="tel" name="no_hp" value="{{ old('no_hp') }}"
                placeholder="Nomor Handphone (opsional)" inputmode="tel" autocomplete="tel"
                class="block h-11 w-full rounded-xl border {{ $errors->has('no_hp') ? 'border-red-400' : 'border-gray-200' }} bg-white pl-10 pr-3.5 text-sm text-gray-800 transition placeholder:text-gray-400 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/15">
        </div>
        @error('no_hp')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Alamat Lengkap --}}
    <div>
        <label for="alamat" class="sr-only">Alamat Lengkap</label>
        <div class="relative">
            <span class="pointer-events-none absolute left-0 top-3.5 flex items-center pl-3.5 text-gray-400" aria-hidden="true">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                </svg>
            </span>
            <textarea id="alamat" name="alamat" rows="2" placeholder="Alamat Lengkap (opsional)"
                class="block w-full resize-none rounded-xl border {{ $errors->has('alamat') ? 'border-red-400' : 'border-gray-200' }} bg-white py-3 pl-10 pr-3.5 text-sm text-gray-800 transition placeholder:text-gray-400 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/15">{{ old('alamat') }}</textarea>
        </div>
        @error('alamat')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Password --}}
    <div>
        <label for="password" class="sr-only">Password</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400" aria-hidden="true">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <rect x="4" y="11" width="16" height="10" rx="2" /><path d="M8 11V7a4 4 0 0 1 8 0v4" />
                </svg>
            </span>
            <input id="password" type="password" name="password"
                placeholder="Password (minimal 8 karakter)" required autocomplete="new-password"
                class="block h-11 w-full rounded-xl border {{ $errors->has('password') ? 'border-red-400' : 'border-gray-200' }} bg-white pl-10 pr-10 text-sm text-gray-800 transition placeholder:text-gray-400 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/15">
            <button type="button" aria-label="Tampilkan password"
                data-toggle-password="password"
                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-gray-400 transition hover:text-gray-600">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" /><circle cx="12" cy="12" r="3" />
                </svg>
            </button>
        </div>
        @error('password')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Konfirmasi Password --}}
    <div>
        <label for="password_confirmation" class="sr-only">Konfirmasi Password</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400" aria-hidden="true">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <rect x="4" y="11" width="16" height="10" rx="2" /><path d="M8 11V7a4 4 0 0 1 8 0v4" />
                </svg>
            </span>
            <input id="password_confirmation" type="password" name="password_confirmation"
                placeholder="Konfirmasi Password" required autocomplete="new-password"
                class="block h-11 w-full rounded-xl border border-gray-200 bg-white pl-10 pr-10 text-sm text-gray-800 transition placeholder:text-gray-400 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/15">
            <button type="button" aria-label="Tampilkan konfirmasi password"
                data-toggle-password="password_confirmation"
                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-gray-400 transition hover:text-gray-600">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" /><circle cx="12" cy="12" r="3" />
                </svg>
            </button>
        </div>
    </div>

    <div class="pt-1.5">
        <x-button class="h-11 w-full rounded-xl text-sm font-semibold shadow-xs">Daftar</x-button>
    </div>
</form>

<p class="mt-5 text-center text-sm text-gray-500">
    Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline">Masuk di sini</a>
</p>
@endsection
