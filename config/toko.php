<?php

// Pengaturan toko. GANTI data contoh di bawah dengan data toko yang sebenarnya.
// Pembayaran diproses Midtrans Snap (lihat config/midtrans.php), jadi metode pembayaran
// manual (transfer/qris/ewallet/cod) sudah tidak dipakai lagi.
return [
    'ongkir' => 15000,   // ongkos kirim tetap per pesanan (rupiah)
    'email_kontak' => env('TOKO_EMAIL_KONTAK'),
    'durasi_jasa_menit' => (int) env('TOKO_DURASI_JASA_MENIT', 60),
    'testimoni' => [
        // Isi hanya dengan kutipan yang sudah diizinkan pelanggan.
        // ['kutipan' => '...', 'nama' => '...', 'konteks' => '...'],
    ],
];
