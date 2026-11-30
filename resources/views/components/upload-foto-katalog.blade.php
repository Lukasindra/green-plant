@props(['tipe', 'label', 'foto' => null, 'nama' => ''])

<div data-upload-foto>
    <label for="foto" class="block text-sm font-medium text-gray-700">{{ $label }}</label>
    <input id="foto" name="foto" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
        aria-describedby="foto-panduan foto-status{{ $errors->has('foto') ? ' foto-galat' : '' }}"
        @error('foto') aria-invalid="true" @enderror
        class="mt-1 block w-full rounded-lg border border-gray-300 bg-white text-sm text-gray-700 aria-invalid:border-red-600 file:mr-4 file:border-0 file:bg-brand-50 file:px-4 file:py-2.5 file:font-medium file:text-brand-800">
    <p id="foto-panduan" class="mt-1 text-xs text-gray-600">JPG, PNG, atau WebP. Ukuran maksimal 2 MB.</p>
    @error('foto')
        <p id="foto-galat" class="mt-1 text-sm text-red-700">{{ $message }}</p>
    @enderror
    <p id="foto-status" role="status" data-status-foto class="mt-1 text-sm text-gray-700"></p>

    <div class="mt-3 flex flex-wrap items-start gap-4">
        @if ($foto)
            <figure>
                <div class="h-28 w-28 overflow-hidden rounded-lg border border-gray-200 bg-gray-50">
                    <x-foto-katalog :tipe="$tipe" :foto="$foto" :nama="$nama" sizes="112px" />
                </div>
                <figcaption class="mt-1 text-xs font-medium text-gray-600">Foto saat ini</figcaption>
            </figure>
        @endif
        <figure data-pratinjau-foto hidden>
            <img class="h-28 w-28 rounded-lg border border-gray-200 bg-gray-50 object-cover" alt="Foto yang dipilih">
            <figcaption class="mt-1 text-xs font-medium text-brand-800">Pratinjau foto baru</figcaption>
        </figure>
    </div>
    <button type="button" data-batalkan-foto hidden
        class="mt-2 min-h-9 text-sm font-medium text-brand-800 underline underline-offset-2">Batalkan pilihan foto</button>

    @if ($foto)
        <label class="mt-3 flex items-center gap-2 text-sm text-gray-700 has-disabled:opacity-60">
            <input type="checkbox" name="hapus_foto" value="1" @checked(old('hapus_foto'))
                class="rounded border-gray-300 text-brand-700 focus:ring-brand-600">
            Hapus foto saat ini
        </label>
        @error('hapus_foto') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    @endif
</div>
