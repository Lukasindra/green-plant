@extends('layouts.auth')

@section('judul', 'Login')

@section('isi')
<div class="text-center">
    <h1 class="text-2xl font-bold tracking-tight text-brand-900">Login</h1>
    <p class="mt-1 text-sm text-gray-500">Selamat datang kembali!</p>
</div>

@if (session('status'))
    <div class="mt-4 rounded-xl border border-brand-200 bg-brand-50 px-3.5 py-2.5 text-sm text-brand-800">{{ session('status') }}</div>
@endif

<form method="POST" action="{{ route('login') }}" class="mt-6 space-y-3.5">
    @csrf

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
                placeholder="Email" required autofocus autocomplete="email"
                class="block h-11 w-full rounded-xl border {{ $errors->has('email') ? 'border-red-400' : 'border-gray-200' }} bg-white pl-10 pr-3.5 text-sm text-gray-800 transition placeholder:text-gray-400 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/15">
        </div>
        @error('email')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Password --}}
    <div>
        <label for="password" class="sr-only">Kata sandi</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400" aria-hidden="true">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <rect x="4" y="11" width="16" height="10" rx="2" /><path d="M8 11V7a4 4 0 0 1 8 0v4" />
                </svg>
            </span>
            <input id="password" type="password" name="password"
                placeholder="Password" required autocomplete="current-password"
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
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Ingat saya & Lupa password --}}
    <div class="flex items-center justify-between pt-0.5 text-xs sm:text-sm">
        <label class="inline-flex cursor-pointer items-center gap-2 text-gray-600">
            <input type="checkbox" name="ingat" value="1" class="h-4 w-4 rounded border-gray-300 accent-brand-700">
            <span>Ingat saya</span>
        </label>
        <a href="{{ route('password.request') }}" class="font-medium text-brand-700 hover:underline">Lupa password?</a>
    </div>

    <div class="pt-1">
        <x-button class="h-11 w-full rounded-xl text-sm font-semibold shadow-xs">Login</x-button>
    </div>
</form>

<p class="mt-6 text-center text-sm text-gray-500">
    Belum punya akun? <a href="{{ route('daftar') }}" class="font-semibold text-brand-700 hover:underline">Daftar di sini</a>
</p>
@endsection
