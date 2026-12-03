@extends('layouts.admin')
@section('judul', 'Pesan Kontak')
@section('isi')
    @if ($fiturBaca)
        <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
            <x-select nama="status" label="Status baca">
                <option value="">Semua pesan</option>
                <option value="belum" @selected($status === 'belum')>Belum dibaca</option>
                <option value="sudah" @selected($status === 'sudah')>Sudah dibaca</option>
            </x-select>
            <x-button>Terapkan</x-button>
        </form>
    @endif
    <ul class="space-y-3">
        @forelse ($pesan as $item)
            <li class="rounded-xl border border-gray-200 bg-white p-4">
                <details @if ((string) old('pesan_id') === (string) $item->id) open @endif>
                    <summary class="cursor-pointer break-words font-semibold text-brand-900">
                        {{ $item->subjek }}
                        @if ($fiturBaca && ! $item->dibaca_pada)
                            <span class="ml-2 inline-flex rounded-full bg-brand-50 px-2 py-1 text-xs text-brand-800">Belum dibaca</span>
                        @endif
                        @if ($fiturBalas && $item->dibalas_pada)
                            <span class="ml-2 inline-flex rounded-full bg-gray-100 px-2 py-1 text-xs text-gray-700">Dibalas</span>
                        @endif
                    </summary>
                    <p class="mt-2 break-all text-sm text-gray-600">{{ $item->nama }} · {{ $item->email }}</p>
                    <p class="mt-1 text-xs text-gray-600">{{ \App\Support\Waktu::wib($item->created_at)->translatedFormat('d M Y H:i') }} WIB</p>
                    <p class="mt-3 whitespace-pre-line break-words text-sm">{{ $item->pesan }}</p>
                    @if ($fiturBaca && ! $item->dibaca_pada)
                        <form method="POST" action="{{ route('admin.pesan-kontak.baca', $item) }}" class="mt-3">
                            @csrf @method('PATCH')
                            <x-button varian="outline">Tandai dibaca</x-button>
                        </form>
                    @endif
                    @if ($fiturBalas && $item->dibalas_pada)
                        <div class="mt-4 rounded-lg bg-gray-50 p-3 text-sm">
                            <p class="font-medium text-brand-900">Balasan {{ \App\Support\Waktu::wib($item->dibalas_pada)->translatedFormat('d M Y H:i') }} WIB</p>
                            <p class="mt-2 whitespace-pre-line break-words">{{ $item->balasan }}</p>
                        </div>
                    @elseif ($fiturBalas && $item->emailValid())
                        <form method="POST" action="{{ route('admin.pesan-kontak.balas', $item) }}" class="mt-4 max-w-xl space-y-2">
                            @csrf
                            <input type="hidden" name="pesan_id" value="{{ $item->id }}">
                            <x-textarea nama="balasan" id="balasan-{{ $item->id }}" label="Balasan email" maxlength="3000" :baris="3" required>{{ (string) old('pesan_id') === (string) $item->id ? old('balasan') : '' }}</x-textarea>
                            <x-button>Kirim balasan</x-button>
                        </form>
                    @endif
                </details>
            </li>
        @empty
            <li class="rounded-xl border border-gray-200 bg-white p-4 text-sm">Kotak masuk masih kosong.</li>
        @endforelse
    </ul>
    {{ $pesan->links() }}
@endsection
