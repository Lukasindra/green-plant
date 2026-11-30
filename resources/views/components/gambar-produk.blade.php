@props(['foto' => null, 'nama' => ''])
@php
    $urlEksternal = is_string($foto) && preg_match('#^https?://#i', $foto);
    $file = (! $urlEksternal && $foto) ? 'images/produk/' . basename($foto) : null;
    $src = $urlEksternal
        ? $foto
        : ($file && file_exists(public_path($file)) ? asset($file) : null);
@endphp
@if ($src)
    <img src="{{ $src }}" alt="{{ $nama }}" class="h-full w-full object-cover" loading="lazy" decoding="async">
@else
    <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-brand-50 to-brand-100">
        <x-logo-icon class="h-14 w-14 text-brand-500/50" />
    </div>
@endif
