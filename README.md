# Green Plant

Toko online tanaman hias dan jasa taman: katalog, keranjang, checkout, pembayaran
Midtrans Snap, pelacakan pesanan, dashboard admin, dan tugas kurir.

## Stack

- PHP 8.3 / Laravel 13
- PostgreSQL (produksi & lokal); test memakai SQLite in-memory
- Vite + Tailwind CSS
- Midtrans Snap (sandbox/production)
- PHPUnit

## Setup Lokal

```bash
composer install
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate
```

Isi koneksi database di `.env` (`DB_*`), lalu:

```bash
php artisan migrate --seed
php artisan storage:link
npm install
npm run dev
php artisan serve
```

Buka `http://localhost:8000`.

### Akun demo (hasil seeder)

| Peran | Email | Password |
|---|---|---|
| Admin | `admin@greenplant.test` | `password` |
| Kurir | `kurir@greenplant.test` | `password` |
| Customer | `customer@greenplant.test` | `password` |

Seeder mengisi data demo dan hanya digunakan di lingkungan pengembangan atau pengujian. Di produksi, jalankan migrasi tanpa `--seed`. Siapkan akun dan katalog produksi secara terpisah.

## Midtrans

Isi kredensial di `.env`:

```env
MIDTRANS_MERCHANT_ID=
MIDTRANS_CLIENT_KEY=
MIDTRANS_SERVER_KEY=
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_NOTIFICATION_URL=
```

Atur URL notifikasi di dashboard Midtrans ke:

```text
https://domain-anda/midtrans/notifikasi
```

Saat pengembangan lokal, gunakan tunnel (mis. ngrok) dan isi
`MIDTRANS_NOTIFICATION_URL`.

## Scheduler

Pembayaran dan pembatalan otomatis membutuhkan scheduler:

```bash
php artisan schedule:work        # lokal
```

Di server, tambahkan cron:

```cron
* * * * * cd /path/green-plant && php artisan schedule:run >> /dev/null 2>&1
```

Yang dijadwalkan:

- `pesanan:sinkronkan-pembayaran` — rekonsiliasi status Midtrans tiap 10 menit.
- `pesanan:batalkan-kedaluwarsa` - memeriksa pesanan kedaluwarsa tiap 10 menit. Pesanan baru memakai batas waktu per transaksi. Pesanan lama tanpa batas waktu tetap mengikuti opsi `--hari`.

### Pemeriksaan staging

1. Gunakan database PostgreSQL terpisah dan jalankan `php artisan migrate`.
2. Gunakan Midtrans Sandbox. Uji checkout, pembayaran pending, bayar ulang setelah transaksi gagal, dan pembatalan. Pastikan satu pesanan tetap memakai satu invoice dan setiap percobaan tercatat di **Detail Pesanan → Riwayat transaksi Midtrans**.
3. Uji email transaksi dengan kotak surat pengujian. Jalankan scheduler dan periksa `php artisan schedule:list` serta log Laravel untuk kegagalan rekonsiliasi.
4. Jika ada pembayaran terlambat atau stok habis, periksa transaksi di dashboard Midtrans. Proses refund sesuai metode bayar, lalu gunakan **Periksa status Midtrans** untuk sinkronisasi jika webhook belum diterima.

Jadwal jasa memakai WIB. `TOKO_DURASI_JASA_MENIT` menentukan durasi satu pesanan untuk pemeriksaan bentrok pada jasa yang sama.

## Fitur Utama

- Katalog produk & jasa dengan pencarian case-insensitive (termasuk kategori).
- Keranjang berbasis session, checkout dengan reservasi stok 24 jam (anti-overselling).
- Pembayaran Midtrans Snap: webhook bertanda tangan, polling, bayar ulang, rekonsiliasi.
- Stok fisik dipotong setelah lunas; jika stok tidak cukup, pesanan ditandai
  `perlu_tindakan` dan muncul di notifikasi admin.
- Riwayat status pesanan (timeline) untuk customer dan admin.
- Invoice yang bisa dicetak/disimpan sebagai PDF.
- Email transaksional: pesanan dibuat, lunas, dikirim, dibatalkan.
- Profil customer (nama, HP, alamat, ganti password) dan lupa/reset password.
- Admin: produk, jasa, kategori, pesanan, pembayaran, pengiriman, laporan,
  pengguna, pengaturan ongkir.
- Kurir: daftar tugas antar dan konfirmasi selesai.

## Testing

```bash
php artisan test
./vendor/bin/pint --test
npm run build
```

Test memakai SQLite in-memory dan tidak memanggil jaringan Midtrans.

## Struktur Penting

- `app/Services/PembayaranService.php` — satu pintu perubahan status pembayaran.
- `app/Services/ReservasiStokService.php` — reservasi stok saat checkout.
- `app/Support/CatatanPesanan.php` — pencatat riwayat pesanan.
- `app/Support/PencarianKatalog.php` — pencarian katalog lintas database.
- `database/migrations/2026_11_18_000000_buat_tabel_inti.php` — skema dasar idempotent.

## Lisensi

Aplikasi internal Green Plant. Framework Laravel memakai lisensi MIT.
