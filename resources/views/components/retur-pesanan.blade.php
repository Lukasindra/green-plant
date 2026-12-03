@props(['pesanan', 'tipe', 'riwayat', 'admin' => false])

@php
    $retur = $riwayat->first();
    $dapatMengajukan = ! $admin && auth()->user()?->isCustomer()
        && \App\Support\SkemaCache::adaTabel('retur') && \App\Support\SkemaCache::adaTabel('retur_detail')
        && \App\Models\Retur::dapatDiajukan($pesanan, $retur);
    $tersedia = $dapatMengajukan ? \App\Models\Retur::itemTersedia($pesanan)->filter(fn ($item) => $item['qty'] > 0) : collect();
@endphp
@if ($retur || $tersedia->isNotEmpty())
    <section aria-labelledby="judul-retur" class="mt-6 space-y-3 rounded-xl border border-gray-200 bg-white p-5">
        <h2 id="judul-retur" class="font-semibold text-brand-900">Retur dan pengembalian dana</h2>
        @if ($retur)
            <p class="text-sm"><strong>Status:</strong> {{ \App\Models\Retur::STATUS[$retur->status] }}</p>
            <p class="whitespace-pre-line break-words text-sm"><strong>Alasan:</strong> {{ $retur->alasan }}</p>
            @if ($retur->relationLoaded('detail'))
                <ul class="list-disc space-y-1 pl-5 text-sm">
                    @foreach ($retur->detail as $baris)
                        @php
                            $idItem = $baris->{$tipe . '_id'};
                            $itemPesanan = $pesanan->detail->firstWhere($tipe . '_id', $idItem);
                        @endphp
                        <li>{{ $itemPesanan?->{$tipe}?->nama ?? ucfirst($tipe) . ' #' . $idItem }} × {{ $baris->qty }}</li>
                    @endforeach
                </ul>
            @endif
            @if ($retur->nominal !== null)
                <p class="text-sm"><strong>{{ $retur->status === 'diminta' ? 'Usulan nominal' : 'Nominal pengembalian' }}</strong> Rp {{ number_format($retur->nominal, 0, ',', '.') }}</p>
            @endif
            @if ($retur->catatan_admin)
                <p class="whitespace-pre-line break-words text-sm"><strong>Catatan admin:</strong> {{ $retur->catatan_admin }}</p>
            @endif
            @if ($admin && $retur->foto)
                <x-button varian="outline" :href="route('admin.retur.lampiran', $retur)">Unduh lampiran</x-button>
            @endif
            @if ($riwayat->count() > 1)
                <details class="rounded-lg border border-gray-200 p-3 text-sm">
                    <summary class="cursor-pointer font-medium">Pengajuan sebelumnya</summary>
                    <ul class="mt-2 space-y-2">
                        @foreach ($riwayat->skip(1) as $sebelumnya)
                            <li>{{ $sebelumnya->created_at?->translatedFormat('d M Y') }} · {{ \App\Models\Retur::STATUS[$sebelumnya->status] }} @if ($sebelumnya->nominal !== null) · Rp {{ number_format($sebelumnya->nominal, 0, ',', '.') }} @endif</li>
                        @endforeach
                    </ul>
                </details>
            @endif
        @endif
        @if ($admin && $retur && $retur->aksiBerikutnya())
            <form method="POST" action="{{ route('admin.retur.update', $retur) }}" class="max-w-xl space-y-3">
                @csrf @method('PUT')
                <x-select nama="status_retur" label="Ubah status retur" :wajib="true">
                    @foreach ($retur->aksiBerikutnya() as $aksi)
                        <option value="{{ $aksi }}">{{ \App\Models\Retur::STATUS[$aksi] }}</option>
                    @endforeach
                </x-select>
                @if ($retur->status === 'diminta')
                    @php($batasNominal = \App\Models\Retur::sisaNominal($pesanan, $retur->id))
                    <x-input nama="nominal" tipe="number" label="Nominal bila disetujui (Rp)" min="0" :max="$batasNominal" :value="old('nominal', min($batasNominal, $retur->nominal ?? $batasNominal))" />
                @endif
                <x-textarea nama="catatan_admin" label="Catatan untuk pelanggan" maxlength="1500" :baris="3">{{ old('catatan_admin', $retur->catatan_admin) }}</x-textarea>
                <p class="text-sm text-gray-600">Proses refund melalui dashboard Midtrans setelah retur disetujui.</p>
                <x-button>Simpan status retur</x-button>
            </form>
        @elseif ($tersedia->isNotEmpty())
            <form method="POST" enctype="multipart/form-data" action="{{ route($tipe === 'produk' ? 'pesanan.retur' : 'pesanan-jasa.retur', $pesanan) }}" class="max-w-xl space-y-3">
                @csrf
                <fieldset class="space-y-2">
                    <legend class="mb-1 text-sm font-medium">Item yang diretur</legend>
                    <p class="text-sm text-gray-600">Masukkan jumlah unit yang akan dikembalikan. Gunakan 0 untuk melewati item.</p>
                    @foreach ($tersedia as $id => $item)
                        <div class="grid gap-2 rounded-lg border border-gray-200 p-3 sm:grid-cols-[minmax(0,1fr)_7rem] sm:items-center">
                            <label for="retur-item-{{ $id }}" class="break-words text-sm font-medium">{{ $item['nama'] }} <span class="font-normal text-gray-600">(maks. {{ $item['qty'] }})</span></label>
                            <input type="number" id="retur-item-{{ $id }}" name="item_retur[{{ $id }}]" min="0" max="{{ $item['qty'] }}" value="{{ is_scalar($jumlah = old('item_retur.' . $id, 0)) ? $jumlah : 0 }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        </div>
                    @endforeach
                    @error('item_retur') <p role="alert" class="text-sm text-red-700">{{ $message }}</p> @enderror
                    @foreach ($errors->get('item_retur.*') as $pesan)
                        <p role="alert" class="text-sm text-red-700">{{ $pesan[0] }}</p>
                    @endforeach
                </fieldset>
                <x-textarea nama="alasan_retur" label="Alasan retur" maxlength="1500" :baris="3" required>{{ is_string(old('alasan_retur')) ? old('alasan_retur') : '' }}</x-textarea>
                <x-input nama="lampiran_retur" tipe="file" label="Foto bukti (opsional)" accept="image/jpeg,image/png,image/webp" bantuan="JPG, PNG atau WebP maksimal 2 MB." />
                <x-button>Ajukan retur</x-button>
            </form>
        @endif
    </section>
@endif
