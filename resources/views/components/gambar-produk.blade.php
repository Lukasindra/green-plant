@props(['foto' => null, 'nama' => ''])
@php
    $bucket = rawurlencode(config('services.supabase.storage_bucket', 'produk'));
    $publicPrefix = rtrim((string) config('services.supabase.url'), '/') . '/storage/v1/object/public/' . $bucket . '/';
    $fotoUrl = $foto && str_starts_with($foto, $publicPrefix) ? $foto : null;

    if (!$fotoUrl && $foto && basename($foto) === $foto) {
        $file = 'images/produk/' . $foto;
        $fotoUrl = file_exists(public_path($file)) ? asset($file) : null;
    }
@endphp
@if ($fotoUrl)
    <img src="{{ $fotoUrl }}" alt="{{ $nama }}" class="h-full w-full object-cover" loading="lazy" decoding="async">
@else
    <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-brand-50 to-brand-100">
        <x-logo-icon class="h-14 w-14 text-brand-500/50" />
    </div>
@endif
