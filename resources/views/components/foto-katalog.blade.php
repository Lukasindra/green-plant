@props(['tipe', 'foto' => null, 'nama' => '', 'utama' => false, 'sizes' => '(min-width: 1280px) 17vw, (min-width: 1024px) 25vw, (min-width: 640px) 33vw, 50vw'])
@php
    $urlEksternal = is_string($foto) && preg_match('#^https?://#i', $foto);
    $path = $urlEksternal ? null : \App\Support\FotoKatalog::path($tipe, $foto);
    $varian = $path ? \App\Support\FotoKatalog::varianTampil($path) : [];
    $src = $urlEksternal ? $foto : ($path ? asset($varian[640] ?? $path) : null);
@endphp
@if ($src)
    <img src="{{ $src }}" alt="{{ $nama }}" class="h-full w-full object-cover"
        @if ($varian)
            srcset="{{ collect($varian)->map(fn ($file, $width) => asset($file).' '.$width.'w')->implode(', ') }}"
            sizes="{{ $sizes }}"
        @endif
        loading="{{ $utama ? 'eager' : 'lazy' }}" @if ($utama) fetchpriority="high" @endif decoding="async">
@else
    <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-brand-50 to-brand-100" aria-hidden="true">
        <x-logo-icon class="h-14 w-14 text-brand-500/50" />
    </div>
@endif
