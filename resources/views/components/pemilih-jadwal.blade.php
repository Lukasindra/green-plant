@props(['batasAwal', 'jamOperasional', 'nilai' => null])

<div class="space-y-2">
    <p class="text-xs text-gray-600">Jam layanan {{ $jamOperasional['buka'] }}-{{ $jamOperasional['tutup'] }} WIB.</p>
    <div id="jadwal-manual" data-jadwal-manual>
        <x-input nama="jadwal" label="Jadwal pengerjaan (WIB)" tipe="datetime-local" required
            min="{{ $batasAwal->format('Y-m-d\TH:i') }}" value="{{ old('jadwal', $nilai) }}" />
    </div>
    <div data-pilihan-jam hidden>
        <fieldset data-jadwal-tersedia disabled>
            <legend class="sr-only">Jadwal pengerjaan jasa</legend>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="tanggal-jasa" class="mb-1 block text-sm font-medium text-gray-700">Tanggal pengerjaan</label>
                    <input id="tanggal-jasa" type="date" min="{{ $batasAwal->toDateString() }}" required
                        class="min-h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm">
                </div>
                <div>
                    <label for="jam-jasa" class="mb-1 block text-sm font-medium text-gray-700">Jam tersedia (WIB)</label>
                    <select id="jam-jasa" aria-describedby="status-jam-jasa" required
                        class="min-h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm">
                        <option value="">Pilih jam</option>
                    </select>
                </div>
            </div>
            <p id="status-jam-jasa" role="status" class="mt-2 text-xs text-gray-600"></p>
        </fieldset>
        <button type="button" data-ganti-jadwal aria-controls="jadwal-manual" aria-expanded="false"
            class="mt-1 inline-flex min-h-9 items-center text-sm font-medium text-brand-800 underline underline-offset-2">
            Masukkan jadwal manual
        </button>
    </div>
</div>
