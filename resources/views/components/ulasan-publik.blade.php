@props(['ulasan', 'ringkasan'])

<section id="ulasan" aria-labelledby="judul-ulasan" class="mt-8 rounded-xl border border-gray-200 bg-white p-5 sm:p-6">
    <h2 id="judul-ulasan" class="text-lg font-semibold text-brand-900">Ulasan pembeli</h2>
    @if ($ringkasan)
        <p class="mt-1 text-sm text-gray-700"><strong>{{ number_format($ringkasan['ratingValue'], 1, ',', '.') }}/5</strong> dari {{ $ringkasan['reviewCount'] }} ulasan</p>
    @endif
    <ul class="mt-4 divide-y divide-gray-200">
        @forelse ($ulasan as $item)
            <li class="py-4 first:pt-0">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <p class="font-semibold text-brand-900">{{ $item->rating }}/5 <span class="ml-2 text-sm font-normal text-gray-600">Pembeli terverifikasi</span></p>
                    <time class="text-sm text-gray-600" datetime="{{ $item->created_at->toDateString() }}">{{ $item->created_at->translatedFormat('d M Y') }}</time>
                </div>
                @if ($item->komentar)<p class="mt-2 whitespace-pre-line break-words text-sm text-gray-700">{{ $item->komentar }}</p>@endif
            </li>
        @empty
            <li class="text-sm text-gray-600">Belum ada ulasan yang diterbitkan.</li>
        @endforelse
    </ul>
    @if ($ringkasan) {{ $ulasan->fragment('ulasan')->links() }} @endif
</section>
