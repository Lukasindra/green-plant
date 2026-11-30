@props([
    'nama',
    'label' => null,
    'tipe' => 'text',
    'wajib' => false,
    'bantuan' => null,
])
@php
    $id = $attributes->get('id', $nama);
    $adaGalat = $errors->has($nama);
    $deskripsi = trim(implode(' ', array_filter([
        $attributes->get('aria-describedby'),
        $bantuan ? $id . '-bantuan' : null,
        $adaGalat ? $id . '-galat' : null,
    ])));
    $atributKontrol = $attributes->except('aria-describedby')->merge([
        'aria-describedby' => $deskripsi !== '' ? $deskripsi : null,
        'aria-invalid' => $adaGalat ? 'true' : null,
    ]);
@endphp
<div>
    @if ($label)
        <label for="{{ $id }}" class="mb-1 block text-sm font-medium text-gray-700">
            {{ $label }}@if ($wajib) <span class="text-red-600">*</span>@endif
        </label>
    @endif
    <div @class(['relative' => $tipe === 'password'])>
        <input {{ $atributKontrol->class(['pr-28' => $tipe === 'password'])->merge(['id' => $id, 'name' => $nama, 'type' => $tipe, 'required' => $wajib,
            'class' => 'block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm aria-invalid:border-red-600 focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600']) }}>
        @if ($tipe === 'password')
            <button type="button" hidden data-lihat-sandi aria-controls="{{ $id }}" aria-pressed="false"
                class="absolute inset-y-0 right-0 rounded-lg px-3 text-xs font-semibold text-brand-800 hover:bg-brand-50">Lihat</button>
        @endif
    </div>
    @if ($bantuan)
        <p id="{{ $id }}-bantuan" class="mt-1 text-xs text-gray-500">{{ $bantuan }}</p>
    @endif
    @error($nama) <p id="{{ $id }}-galat" class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>
