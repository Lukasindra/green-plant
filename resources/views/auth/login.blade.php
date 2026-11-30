@extends('layouts.auth')

@section('judul', 'Login')

@section('isi')
<h1 class="text-2xl font-semibold">Masuk</h1>
<p class="mt-1 text-sm text-gray-500">Masuk untuk melanjutkan</p>

@if (session('status'))
    <div class="mt-4 rounded-md border border-brand-200 bg-brand-50 px-3 py-2 text-sm text-brand-800">{{ session('status') }}</div>
@endif

<form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
    @csrf

    <x-input nama="email" label="Email" tipe="email" required value="{{ old('email') }}" autofocus autocomplete="email" />

    <x-input nama="password" label="Kata sandi" tipe="password" wajib autocomplete="current-password" />

    <p class="text-right text-sm">
        <a href="{{ route('password.request') }}" class="text-brand-700 hover:underline">Lupa password?</a>
    </p>

    <label class="flex items-center gap-2 text-sm text-gray-600">
        <input type="checkbox" name="ingat" value="1" class="rounded border-gray-300 accent-brand-700"> Ingat saya
    </label>

    <x-button class="w-full">Masuk</x-button>
</form>

<p class="mt-6 text-center text-sm text-gray-500">
    Belum punya akun? <a href="{{ route('daftar') }}" class="font-semibold text-brand-700 hover:underline">Daftar di sini</a>
</p>
@endsection
