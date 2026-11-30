    <x-input nama="nama" label="Nama" wajib value="{{ old('nama', $pengguna->nama ?? '') }}" />

    <x-input nama="email" label="Email" tipe="email" wajib value="{{ old('email', $pengguna->email ?? '') }}" />

    <x-select nama="role" label="Peran" data-peran-pengguna>
        @foreach ($daftarRole as $peran)
            <option value="{{ $peran }}" @selected(old('role', $pengguna->role ?? '') === $peran)>{{ $peran === 'customer' ? 'Pelanggan' : ucfirst($peran) }}</option>
        @endforeach
    </x-select>

    <x-input nama="no_hp" label="No HP (opsional)" value="{{ old('no_hp', $pengguna->no_hp ?? '') }}" />

    <x-input nama="password" tipe="password" :wajib="! isset($pengguna)" :label="isset($pengguna) ? 'Password baru (kosongkan bila tidak diubah)' : 'Password'" />

    <div data-username-kurir>
        <x-input nama="username" label="Username kurir" bantuan="Diisi untuk peran Kurir." value="{{ old('username', ($pengguna->role ?? null) === 'kurir' ? ($pengguna->karyawan?->username ?? '') : '') }}" />
    </div>
