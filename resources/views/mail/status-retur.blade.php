<h1>{{ $status }}</h1>
<p>Pesanan {{ $referensi }}</p>
@if ($nominal !== null)
    <p>Nominal pengembalian dana Rp {{ number_format($nominal, 0, ',', '.') }}</p>
@endif
@if (filled($catatan))
    <p style="white-space: pre-wrap">{{ $catatan }}</p>
@endif
<p>Rincian pengajuan tersedia di halaman pesanan Green Plant.</p>
