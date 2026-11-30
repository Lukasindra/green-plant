@props(['produk', 'aktif' => false, 'denganLabel' => false])

@php
    $label = $aktif ? 'Hapus dari Favorit' : 'Simpan ke Favorit';
    $ukuran = $denganLabel ? 'min-h-11 gap-2 border border-gray-200 px-4 text-sm font-medium' : 'h-8 w-8 shadow-sm';
    $kelas = 'inline-flex items-center justify-center rounded-full bg-white transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 ' . $ukuran;
@endphp

@if (auth()->guest())
    <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('login', now()->addMinutes(30), [
        'kembali' => request()->getRequestUri() . (request()->routeIs('produk.show') ? '' : '#produk-' . $produk->id),
    ]) }}" aria-label="Masuk untuk menyimpan {{ $produk->nama }} ke favorit"
        title="Masuk untuk menyimpan ke favorit"
        {{ $attributes->class([$kelas, 'text-gray-500 hover:text-red-600']) }}>
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78Z" />
        </svg>
        @if ($denganLabel) <span>Masuk untuk menyimpan ke Favorit</span> @endif
    </a>
@elseif (auth()->user()->isCustomer())
    <form method="POST"
        action="{{ $aktif ? route('favorit.produk.destroy', $produk) : route('favorit.produk.store', $produk) }}"
        {{ $attributes }}>
        @csrf
        @if ($aktif)
            @method('DELETE')
        @endif
        <button type="submit"
            aria-label="{{ $aktif ? 'Hapus ' . $produk->nama . ' dari favorit' : 'Simpan ' . $produk->nama . ' ke favorit' }}"
            aria-pressed="{{ $aktif ? 'true' : 'false' }}" title="{{ $label }}"
            class="{{ $kelas }} {{ $aktif ? 'text-red-600 hover:text-red-700' : 'text-gray-500 hover:text-red-600' }}">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="{{ $aktif ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78Z" />
            </svg>
            @if ($denganLabel) <span>{{ $label }}</span> @endif
        </button>
    </form>
@endif
