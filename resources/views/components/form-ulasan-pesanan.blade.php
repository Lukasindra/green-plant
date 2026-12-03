@props(['pesanan', 'tipe', 'ulasan'])

@if ($pesanan->status_pesanan === 'selesai' && $pesanan->sudahLunas() && auth()->user()?->isCustomer() && \App\Support\SkemaCache::adaTabel('ulasan'))
    <section aria-labelledby="judul-ulasan-pesanan" class="mt-6 space-y-4 rounded-xl border border-gray-200 bg-white p-5">
        <h2 id="judul-ulasan-pesanan" class="text-lg font-semibold text-brand-900">Ulasan pesanan</h2>
        @foreach ($pesanan->detail->unique($tipe . '_id') as $detail)
            @continue(! $detail->{$tipe})
            @php
                $item = $detail->{$tipe};
                $tercatat = $ulasan->get($item->id);
                $formAktif = (string) old('item') === (string) $item->id;
            @endphp
            <div class="border-t border-gray-100 pt-4">
                <h3 class="font-medium text-gray-900">{{ $item->nama }}</h3>
                @if ($tercatat)
                    <p class="mt-1 text-sm text-gray-600">{{ $tercatat->rating }}/5 · {{ $tercatat->trashed() ? 'Dihapus oleh moderator' : \App\Models\Ulasan::STATUS[$tercatat->status] }}</p>
                    @if ($formAktif) @error('rating') <p role="alert" class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror @endif
                @else
                    <form method="POST" action="{{ route($tipe === 'produk' ? 'pesanan.ulasan' : 'pesanan-jasa.ulasan', $pesanan) }}" class="mt-3 max-w-xl space-y-3">
                        @csrf
                        <input type="hidden" name="item" value="{{ $item->id }}">
                        <x-select nama="rating" id="rating-{{ $item->id }}" label="Nilai" :wajib="true">
                            <option value="">Pilih nilai</option>
                            @for ($nilai = 5; $nilai >= 1; $nilai--)
                                <option value="{{ $nilai }}" @selected($formAktif && (int) old('rating') === $nilai)>{{ $nilai }}/5</option>
                            @endfor
                        </x-select>
                        <x-textarea nama="komentar" id="komentar-{{ $item->id }}" label="Komentar (opsional)" maxlength="1500" :baris="3">{{ $formAktif ? old('komentar') : '' }}</x-textarea>
                        <x-button>Kirim ulasan</x-button>
                    </form>
                @endif
            </div>
        @endforeach
    </section>
@endif
