<h1>Pengajuan retur baru</h1>
<p>Pesanan {{ $referensi }}</p>
<ul>
    @foreach ($item as $baris)
        <li>{{ $baris['nama'] }} × {{ $baris['qty'] }}</li>
    @endforeach
</ul>
<p style="white-space: pre-wrap">{{ $alasan }}</p>
<p><a href="{{ $tautan }}">Tinjau pengajuan di panel admin</a></p>
