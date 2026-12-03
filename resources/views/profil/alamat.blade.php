@props(['daftarAlamat', 'alamatEdit', 'akun'])

<section id="alamat-tersimpan" class="mt-5 grid gap-5 rounded-xl border border-gray-200 bg-white p-5 lg:grid-cols-2" aria-labelledby="judul-alamat">
    <div>
        <h2 id="judul-alamat" class="mb-3 text-base font-semibold text-brand-900">Alamat tersimpan</h2>
        <ul class="divide-y divide-gray-200">
            @forelse ($daftarAlamat as $alamat)
                <li class="space-y-2 py-3">
                    <p class="font-medium">{{ $alamat->label }} @if ($alamat->utama) <span class="rounded-full bg-brand-100 px-2 py-0.5 text-xs text-brand-800">Utama</span> @endif</p>
                    <p class="whitespace-pre-line break-words text-sm text-gray-700">{{ $alamat->ekspedisi() }}</p>
                    <div class="flex flex-wrap gap-2">
                        <x-button varian="outline" :href="route('profil.index', ['alamat' => $alamat->id]) . '#alamat-tersimpan'">Edit</x-button>
                        <form method="POST" action="{{ route('profil.alamat.destroy', $alamat) }}" data-konfirmasi="Hapus alamat ini?">
                            @csrf @method('DELETE')
                            <x-button varian="danger">Hapus</x-button>
                        </form>
                    </div>
                </li>
            @empty
                <li class="text-sm text-gray-600">Belum ada alamat tersimpan.</li>
            @endforelse
        </ul>
    </div>
    <form method="POST" action="{{ $alamatEdit ? route('profil.alamat.update', $alamatEdit) : route('profil.alamat.store') }}" class="space-y-3">
        @csrf
        @if ($alamatEdit) @method('PUT') @endif
        <h3 class="font-semibold text-brand-900">{{ $alamatEdit ? 'Edit alamat' : 'Tambah alamat' }}</h3>
        <x-input nama="label" label="Label alamat" :wajib="true" maxlength="50" :value="old('label', $alamatEdit?->label)" />
        <x-input nama="nama_penerima" label="Nama penerima" :wajib="true" maxlength="100" :value="old('nama_penerima', $alamatEdit?->nama_penerima ?? $akun->nama)" />
        <x-input nama="no_hp" id="telepon-penerima" label="No. HP penerima" inputmode="tel" maxlength="30" :value="old('no_hp', $alamatEdit?->no_hp ?? $akun->no_hp)" />
        <x-textarea nama="alamat_baru" label="Alamat jalan" maxlength="250" required :baris="3">{{ old('alamat_baru', $alamatEdit?->alamat) }}</x-textarea>
        <div class="grid gap-3 sm:grid-cols-2">
            <x-input nama="kota" label="Kota" maxlength="100" :value="old('kota', $alamatEdit?->kota)" />
            <x-input nama="kode_pos" label="Kode pos" inputmode="numeric" maxlength="5" :value="old('kode_pos', $alamatEdit?->kode_pos)" />
        </div>
        <label class="flex gap-2 text-sm"><input type="checkbox" name="utama" value="1" @checked(old('utama', $alamatEdit?->utama))> Jadikan alamat utama</label>
        <div class="flex flex-wrap gap-2">
            <x-button>Simpan alamat</x-button>
            @if ($alamatEdit) <x-button varian="outline" :href="route('profil.index') . '#alamat-tersimpan'">Batal</x-button> @endif
        </div>
    </form>
</section>
