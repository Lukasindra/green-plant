@props(['rute', 'label', 'kata', 'filter' => []])
<form method="get" action="{{ route($rute) }}" class="flex flex-wrap items-end gap-3">
    @foreach (array_filter($filter) as $nama => $nilai)
        <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">
    @endforeach
    <x-input nama="q" :label="$label" tipe="search" :value="$kata" maxlength="100" />
    <x-button>Cari</x-button>
    @if ($kata !== '')
        <a class="self-center text-sm font-medium text-brand-800 underline" href="{{ route($rute, array_filter($filter)) }}">Hapus pencarian</a>
    @endif
</form>
