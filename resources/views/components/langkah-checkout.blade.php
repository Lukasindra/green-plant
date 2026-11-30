@props(['aktif'])

<nav aria-label="Tahap belanja" class="mb-5 rounded-xl border border-brand-200 bg-brand-50 px-3 py-3 sm:px-5">
    <ol class="grid grid-cols-3 gap-2">
        @foreach ([1 => 'Keranjang', 2 => 'Checkout', 3 => 'Pembayaran'] as $nomor => $nama)
            <li @if ($aktif === $nomor) aria-current="step" @endif
                class="flex min-w-0 flex-col items-center gap-1.5 text-center text-xs sm:flex-row sm:text-sm {{ $aktif === $nomor ? 'font-semibold text-brand-900' : 'text-gray-700' }}">
                <span aria-hidden="true" class="grid size-7 shrink-0 place-items-center rounded-full font-semibold {{ $aktif === $nomor ? 'bg-brand-700 text-white' : 'border border-brand-200 bg-white text-brand-800' }}">
                    {{ $aktif > $nomor ? '✓' : $nomor }}
                </span>
                @if ($aktif > $nomor)
                    <span class="sr-only">Selesai</span>
                @endif
                @if ($nomor === 1 && $aktif === 2)
                    <a href="{{ route('keranjang.index') }}" class="underline underline-offset-2">{{ $nama }}</a>
                @else
                    {{ $nama }}
                @endif
            </li>
        @endforeach
    </ol>
</nav>
