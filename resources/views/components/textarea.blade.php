@props([
    'nama',
    'label' => null,
    'baris' => 4,
])
@php
    $id = $attributes->get('id', $nama);
    $adaGalat = $errors->has($nama);
    $deskripsi = trim(implode(' ', array_filter([
        $attributes->get('aria-describedby'),
        $adaGalat ? $id . '-galat' : null,
    ])));
    $atributKontrol = $attributes->except('aria-describedby')->merge([
        'aria-describedby' => $deskripsi !== '' ? $deskripsi : null,
        'aria-invalid' => $adaGalat ? 'true' : null,
    ]);
@endphp
<div>
    @if ($label)
        <label for="{{ $id }}" class="mb-1 block text-sm font-medium text-gray-700">{{ $label }}</label>
    @endif
    <textarea {{ $atributKontrol->merge(['id' => $id, 'name' => $nama, 'rows' => $baris,
        'class' => 'block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm aria-invalid:border-red-600 focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600']) }}>{{ $slot }}</textarea>
    @error($nama) <p id="{{ $id }}-galat" class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>
