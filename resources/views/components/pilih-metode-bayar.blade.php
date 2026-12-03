@props(['terpilih' => null, 'nama' => 'payment_provider', 'izinkanSnap' => false])
@php
    $metode = \App\Services\MidtransCoreService::daftarMetode();
    $aktif  = old($nama, $terpilih ?: ($izinkanSnap ? 'snap' : 'bca'));
    if ($izinkanSnap) {
        $metode['snap'] = ['grup' => 'instan', 'kode' => 'SNAP', 'nama' => 'Bayar melalui Midtrans Snap', 'keterangan' => 'Pilih metode di jendela pembayaran Midtrans.'];
    }
    $va     = array_filter($metode, fn (array $m) => $m['grup'] === 'va');
    $instan = array_filter($metode, fn (array $m) => $m['grup'] === 'instan');
@endphp

<div class="space-y-4">
    {{-- Grup Virtual Account --}}
    <div>
        <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-500">Virtual Account</p>
        <div class="grid gap-2.5 sm:grid-cols-2">
            @foreach ($va as $kunci => $item)
                <label class="group flex cursor-pointer items-center gap-3 rounded-xl border border-gray-200 bg-white p-3.5 transition hover:border-brand-300 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50/70 has-[:checked]:ring-1 has-[:checked]:ring-brand-700">
                    <input type="radio" name="{{ $nama }}" value="{{ $kunci }}"
                        @checked($aktif === $kunci) required
                        class="h-4 w-4 shrink-0 border-gray-300 accent-brand-700">
                    <span class="flex h-9 w-12 shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-gray-50 text-xs font-bold tracking-tight text-brand-800 group-has-[:checked]:border-brand-200 group-has-[:checked]:bg-white">
                        {{ $item['kode'] }}
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-gray-900">{{ $item['nama'] }}</span>
                        <span class="block truncate text-xs text-gray-500">{{ $item['keterangan'] }}</span>
                    </span>
                </label>
            @endforeach
        </div>
    </div>

    {{-- Grup Pembayaran Instan --}}
    <div>
        <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-500">Pembayaran Instan</p>
        <div class="grid gap-2.5">
            @foreach ($instan as $kunci => $item)
                <label class="group flex cursor-pointer items-center gap-3 rounded-xl border border-gray-200 bg-white p-3.5 transition hover:border-brand-300 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50/70 has-[:checked]:ring-1 has-[:checked]:ring-brand-700">
                    <input type="radio" name="{{ $nama }}" value="{{ $kunci }}"
                        @checked($aktif === $kunci) required
                        class="h-4 w-4 shrink-0 border-gray-300 accent-brand-700">
                    <span class="flex h-9 w-12 shrink-0 items-center justify-center rounded-lg border border-brand-200 bg-brand-50 text-xs font-bold tracking-tight text-brand-800 group-has-[:checked]:bg-white">
                        {{ $item['kode'] }}
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-gray-900">{{ $item['nama'] }}</span>
                        <span class="block text-xs text-gray-500">{{ $item['keterangan'] }}</span>
                    </span>
                </label>
            @endforeach
        </div>
    </div>

    @error($nama)
        <p class="text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>
