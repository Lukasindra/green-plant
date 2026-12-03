@extends('layouts.admin')
@section('judul', 'Pesan Kontak')
@section('isi')
    <ul class="space-y-3">
        @forelse ($pesan as $item)
            <li class="rounded-xl border border-gray-200 bg-white p-4">
                <details>
                    <summary class="cursor-pointer break-words font-semibold text-brand-900">{{ $item->subjek }}</summary>
                    <p class="mt-2 break-all text-sm text-gray-600">{{ $item->nama }} · {{ $item->email }}</p>
                    <p class="mt-1 text-xs text-gray-600">{{ \App\Support\Waktu::wib($item->created_at)->translatedFormat('d M Y H:i') }} WIB</p>
                    <p class="mt-3 whitespace-pre-line break-words text-sm">{{ $item->pesan }}</p>
                </details>
            </li>
        @empty
            <li class="rounded-xl border border-gray-200 bg-white p-4 text-sm">Kotak masuk masih kosong.</li>
        @endforelse
    </ul>
    {{ $pesan->links() }}
@endsection
