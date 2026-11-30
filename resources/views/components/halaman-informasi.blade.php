@props(['judul'])
<article class="mx-auto max-w-3xl rounded-2xl border border-brand-100 bg-white p-5 sm:p-10">
    <h1 class="text-2xl font-semibold text-brand-900 sm:text-3xl">{{ $judul }}</h1>
    <div class="mt-5 space-y-5 text-sm leading-relaxed text-gray-700 [&_h2]:mb-1 [&_h2]:text-base [&_h2]:font-semibold [&_h2]:text-brand-900 [&_a]:font-medium [&_a]:text-brand-800 [&_a]:underline">
        {{ $slot }}
    </div>
</article>
