@props(['terang' => false])
<span class="inline-flex items-center gap-2">
    <x-logo-icon class="h-8 w-8 {{ $terang ? 'text-white' : 'text-brand-700' }}" />
    <span class="whitespace-nowrap text-base font-bold tracking-tight {{ $terang ? 'text-white' : 'text-brand-800' }}">Green Plant</span>
</span>
