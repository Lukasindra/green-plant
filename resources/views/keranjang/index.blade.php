@extends('layouts.app')

@section('judul', 'Keranjang')

@section('isi')
<x-langkah-checkout :aktif="1" />
<h1 class="mb-5 text-2xl font-semibold text-brand-900">Keranjang Belanja</h1>

@if ($perubahanStok)
    <div role="status" class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
        <h2 class="font-semibold">Keranjang disesuaikan dengan stok</h2>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            @foreach ($perubahanStok as $pesan)
                <li>{{ $pesan }}</li>
            @endforeach
        </ul>
        <p class="mt-2 font-medium">Total terbaru Rp {{ number_format($total, 0, ',', '.') }}</p>
    </div>
@endif

@if (count($baris))
    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_18rem] lg:gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
        <section class="min-w-0 overflow-hidden rounded-xl border border-gray-200 bg-white" aria-label="Produk di keranjang">
            <div class="border-b border-gray-200 bg-gray-50 px-4 py-3 text-sm font-medium text-gray-700 lg:grid lg:grid-cols-[minmax(0,1fr)_14rem_7rem_2.5rem] lg:items-center lg:gap-3">
                <label class="inline-flex cursor-pointer items-center gap-2 has-[[hidden]]:hidden">
                    <input type="checkbox" id="pilih-semua-keranjang" checked hidden class="h-4 w-4 accent-brand-700">
                    Pilih semua produk
                </label>
                <span class="hidden lg:inline">Jumlah</span>
                <span class="hidden text-right lg:inline">Subtotal</span>
            </div>

            @foreach ($baris as $b)
                @php
                    $p = $b['produk'];
                    $jumlahInvalid = old('produk_id') == $p->id && $errors->has('qty');
                    $jumlah = $jumlahInvalid && is_scalar(old('qty')) ? old('qty') : $b['qty'];
                @endphp
                <div class="grid grid-cols-2 items-center gap-3 border-b border-gray-100 px-4 py-4 last:border-b-0 lg:grid-cols-[minmax(0,1fr)_14rem_7rem_2.5rem]">

                    {{-- Produk --}}
                    <div class="col-span-2 flex min-w-0 items-center gap-3 lg:col-span-1">
                        <input type="checkbox" name="produk_ids[]" value="{{ $p->id }}" form="form-checkout-keranjang"
                            class="pilih-item-keranjang h-4 w-4 shrink-0 accent-brand-700"
                            data-subtotal="{{ $b['subtotal'] }}" aria-label="Pilih {{ $p->nama }}" checked>
                        <div class="h-14 w-14 shrink-0 overflow-hidden rounded-lg bg-gray-50">
                            <x-gambar-produk :foto="$p->foto" :nama="$p->nama" />
                        </div>
                        <div>
                            <p class="wrap-anywhere text-sm font-semibold">{{ $p->nama }}</p>
                            <p class="mt-1 text-xs text-gray-600">Rp {{ number_format($p->harga, 0, ',', '.') }} per unit</p>
                            <p class="mt-1 text-xs text-gray-500">Stok tersedia: {{ number_format($p->stok) }} unit</p>
                        </div>
                    </div>

                    {{-- Jumlah --}}
                    <div class="order-1 col-span-2 lg:order-none lg:col-span-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <form method="POST" action="{{ route('keranjang.ubah') }}">
                                @csrf
                                <input type="hidden" name="produk_id" value="{{ $p->id }}">
                                <input type="hidden" name="aksi" value="kurang">
                                <button type="submit" aria-label="Kurangi jumlah {{ $p->nama }}"
                                    class="h-9 w-9 rounded border border-gray-300 text-sm hover:bg-gray-100 disabled:opacity-50"
                                    @disabled($b['qty'] <= 1)>&minus;</button>
                            </form>
                            <form id="ubah-qty-{{ $p->id }}" method="POST" action="{{ route('keranjang.ubah') }}">
                                @csrf
                                <input type="hidden" name="produk_id" value="{{ $p->id }}">
                                <input type="hidden" name="aksi" value="atur">
                                <label for="qty-{{ $p->id }}" class="sr-only">Jumlah {{ $p->nama }}</label>
                                <input id="qty-{{ $p->id }}" type="number" name="qty" min="1" max="{{ min(1000, $p->stok) }}"
                                    value="{{ $jumlah }}" required inputmode="numeric"
                                    @if ($jumlahInvalid) aria-invalid="true" aria-describedby="galat-qty-{{ $p->id }}" @endif
                                    class="h-9 w-14 rounded border border-gray-300 px-1 text-center text-sm aria-invalid:border-red-600 focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">
                            </form>
                            <form method="POST" action="{{ route('keranjang.ubah') }}">
                                @csrf
                                <input type="hidden" name="produk_id" value="{{ $p->id }}">
                                <input type="hidden" name="aksi" value="tambah">
                                <button type="submit" aria-label="Tambah jumlah {{ $p->nama }}"
                                    class="h-9 w-9 rounded border border-gray-300 text-sm hover:bg-gray-100 disabled:opacity-50"
                                    @disabled($b['qty'] >= $p->stok)>+</button>
                            </form>
                            <x-button type="submit" form="ubah-qty-{{ $p->id }}" varian="brand-outline" ukuran="sm" class="min-h-9"
                                aria-label="Simpan jumlah {{ $p->nama }}">Simpan</x-button>
                        </div>
                        @if ($jumlahInvalid)
                            <p id="galat-qty-{{ $p->id }}" role="alert" class="mt-2 text-xs text-red-700">{{ $errors->first('qty') }}</p>
                        @endif
                    </div>

                    {{-- Subtotal --}}
                    <p class="order-2 text-sm font-semibold tabular-nums lg:order-none lg:text-right"><span class="block text-xs font-normal text-gray-600 lg:hidden">Subtotal</span>Rp {{ number_format($b['subtotal'], 0, ',', '.') }}</p>

                    {{-- Hapus --}}
                    <form method="POST" action="{{ route('keranjang.hapus', $p) }}" class="order-2 justify-self-end lg:order-none">
                        @csrf
                        @method('DELETE')
                        <button type="submit" aria-label="Hapus {{ $p->nama }}" class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-lg px-2 text-sm text-gray-600 transition hover:bg-red-50 hover:text-red-700">
                            <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1l1-12M9 7V4h6v3"/></svg>
                            <span class="lg:sr-only">Hapus</span>
                        </button>
                    </form>
                </div>
            @endforeach
        </section>

        <aside class="rounded-xl border border-brand-200 bg-white p-5 lg:sticky lg:top-6" aria-labelledby="judul-ringkasan-keranjang">
            <h2 id="judul-ringkasan-keranjang" class="text-base font-semibold text-brand-900">Ringkasan Belanja</h2>
            <div class="mt-4 rounded-lg bg-brand-50 px-4 py-3" aria-live="polite">
                <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                    <span class="text-sm text-gray-700"><span id="jumlah-terpilih">{{ count($baris) }}</span> produk dipilih</span>
                    <span id="total-terpilih" class="text-lg font-semibold text-brand-800 tabular-nums">Rp {{ number_format($total, 0, ',', '.') }}</span>
                </div>
                <p class="mt-1 text-xs text-gray-600">Ongkir ditampilkan saat checkout.</p>
            </div>

            <form id="form-checkout-keranjang" method="GET" action="{{ route('checkout.index') }}" class="mt-4">
                <input type="hidden" name="pilihan" value="1">
                <x-button id="tombol-checkout-keranjang" type="submit" class="w-full">
                    {{ auth()->check() ? 'Checkout' : 'Login untuk Checkout' }}
                </x-button>
            </form>
            <x-button varian="outline" href="{{ route('produk.index') }}" class="mt-2 w-full">Lanjut Belanja</x-button>
        </aside>
    </div>

@else
    <div class="rounded-xl border border-dashed border-gray-300 bg-white p-10 text-center">
        <p class="font-semibold text-gray-800">Keranjang Anda masih kosong.</p>
        <x-button href="{{ route('produk.index') }}" class="mt-4">Mulai Belanja</x-button>
    </div>
@endif

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (function () {
            var kunciPilihan = 'green-plant:keranjang:produk-tidak-dipilih';
            var pilihSemua = document.getElementById('pilih-semua-keranjang');
            var items = Array.prototype.slice.call(document.querySelectorAll('.pilih-item-keranjang'));
            var totalEl = document.getElementById('total-terpilih');
            var jumlahEl = document.getElementById('jumlah-terpilih');
            var tombolEl = document.getElementById('tombol-checkout-keranjang');
            if (!pilihSemua || !tombolEl || !items.length) {
                simpanPilihan();
                return;
            }

            var labelCheckout = tombolEl.textContent.trim();

            function simpanPilihan() {
                var dilewati = items.filter(function (item) { return !item.checked; })
                    .map(function (item) { return item.value; });

                try {
                    if (dilewati.length) {
                        sessionStorage.setItem(kunciPilihan, JSON.stringify(dilewati));
                    } else {
                        sessionStorage.removeItem(kunciPilihan);
                    }
                } catch {
                    // Pilihan masih berfungsi selama halaman ini terbuka.
                }
            }

            function pulihkanPilihan() {
                try {
                    var dilewati = JSON.parse(sessionStorage.getItem(kunciPilihan)) ?? [];
                    if (Array.isArray(dilewati)) {
                        items.forEach(function (item) { item.checked = !dilewati.includes(item.value); });
                    }
                } catch {
                    // Gunakan pilihan yang tersedia pada halaman.
                }

                sinkronkan();
            }

            function formatRupiah(angka) {
                return 'Rp ' + Number(angka || 0).toLocaleString('id-ID');
            }

            function sinkronkan() {
                var terpilih = items.filter(function (cb) { return cb.checked; });
                var total = terpilih.reduce(function (acc, cb) {
                    return acc + (Number(cb.dataset.subtotal) || 0);
                }, 0);

                pilihSemua.checked = terpilih.length === items.length;
                pilihSemua.indeterminate = terpilih.length > 0 && terpilih.length < items.length;

                if (totalEl) totalEl.textContent = formatRupiah(total);
                if (jumlahEl) jumlahEl.textContent = String(terpilih.length);

                tombolEl.disabled = terpilih.length === 0;
                tombolEl.textContent = terpilih.length > 0
                    ? labelCheckout + ' (' + terpilih.length + ')'
                    : 'Pilih produk untuk checkout';
            }

            pilihSemua.hidden = false;
            pilihSemua.addEventListener('change', function () {
                items.forEach(function (cb) { cb.checked = pilihSemua.checked; });
                simpanPilihan();
                sinkronkan();
            });

            items.forEach(function (cb) {
                cb.addEventListener('change', function () {
                    simpanPilihan();
                    sinkronkan();
                });
            });

            window.addEventListener('pageshow', pulihkanPilihan);
            pulihkanPilihan();
            simpanPilihan();
        })();
    </script>
@endsection
