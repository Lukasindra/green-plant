@props(['id', 'rute', 'kata' => '', 'parameter' => [], 'tombol' => true])

@php
    $label = $rute === 'jasa.index' ? 'Cari jasa' : 'Cari produk';
@endphp

<form method="GET" action="{{ route($rute) }}" role="search" aria-label="{{ $label }}" {{ $attributes }}>
    <label for="{{ $id }}" class="sr-only">{{ $label }}</label>
    <input id="{{ $id }}" type="search" name="q" value="{{ $kata }}" maxlength="100" placeholder="{{ $label }}…"
        class="min-h-10 min-w-0 flex-1 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">
    @foreach (\Illuminate\Support\Arr::except($parameter, ['q', 'page']) as $nama => $nilai)
        <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">
    @endforeach
    @if ($tombol)
        <x-button type="submit">Cari</x-button>
    @endif
</form>
