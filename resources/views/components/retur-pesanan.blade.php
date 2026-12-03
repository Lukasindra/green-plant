@props(['pesanan', 'tipe', 'retur', 'admin' => false])

@if ($retur || (! $admin && auth()->user()?->isCustomer() && \App\Support\SkemaCache::adaTabel('retur') && \App\Models\Retur::dapatDiajukan($pesanan, $retur)))
    <section aria-labelledby="judul-retur" class="mt-6 space-y-3 rounded-xl border border-gray-200 bg-white p-5">
        <h2 id="judul-retur" class="font-semibold text-brand-900">Retur dan pengembalian dana</h2>
        @if ($retur)
            <p class="text-sm"><strong>Status:</strong> {{ \App\Models\Retur::STATUS[$retur->status] }}</p>
            <p class="whitespace-pre-line break-words text-sm"><strong>Alasan:</strong> {{ $retur->alasan }}</p>
            @if ($retur->nominal !== null)
                <p class="text-sm"><strong>Nominal:</strong> Rp {{ number_format($retur->nominal, 0, ',', '.') }}</p>
            @endif
            @if ($retur->catatan_admin)
                <p class="whitespace-pre-line break-words text-sm"><strong>Catatan admin:</strong> {{ $retur->catatan_admin }}</p>
            @endif
            @if ($admin && $retur->foto)
                <x-button varian="outline" :href="route('admin.retur.lampiran', $retur)">Unduh lampiran</x-button>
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
                    <x-input nama="nominal" tipe="number" label="Nominal bila disetujui (Rp)" min="0" :max="$pesanan->total_bayar" :value="old('nominal', $pesanan->total_bayar)" />
                @endif
                <x-textarea nama="catatan_admin" label="Catatan untuk pelanggan" maxlength="1500" :baris="3">{{ old('catatan_admin', $retur->catatan_admin) }}</x-textarea>
                <p class="text-sm text-gray-600">Proses refund melalui dashboard Midtrans setelah retur disetujui.</p>
                <x-button>Simpan status retur</x-button>
            </form>
        @elseif (! $admin && auth()->user()?->isCustomer() && \App\Models\Retur::dapatDiajukan($pesanan, $retur))
            <form method="POST" enctype="multipart/form-data" action="{{ route($tipe === 'produk' ? 'pesanan.retur' : 'pesanan-jasa.retur', $pesanan) }}" class="max-w-xl space-y-3">
                @csrf
                <x-textarea nama="alasan_retur" label="Alasan retur" maxlength="1500" :baris="3" required>{{ old('alasan_retur') }}</x-textarea>
                <x-input nama="lampiran_retur" tipe="file" label="Foto bukti (opsional)" accept="image/jpeg,image/png,image/webp" bantuan="JPG, PNG atau WebP maksimal 2 MB." />
                <x-button>Ajukan retur</x-button>
            </form>
        @endif
    </section>
@endif
