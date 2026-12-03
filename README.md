# Green Plant

Toko online tanaman hias dan jasa taman: katalog, keranjang, checkout, pembayaran
Midtrans Snap dan Core API, pelacakan pesanan, dashboard admin, dan tugas kurir.

## Stack

- PHP 8.3 / Laravel 13
- PostgreSQL (produksi & lokal); test memakai SQLite in-memory
- Vite + Tailwind CSS
- Midtrans Snap dan Core API (sandbox/production)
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

Atur URL notifikasi kanonis di dashboard Midtrans.

```text
https://domain-anda/midtrans/notifikasi
```

Untuk pengujian lokal, gunakan tunnel HTTPS dan isi `MIDTRANS_NOTIFICATION_URL`
dengan URL publik yang berakhir di `/midtrans/notifikasi`. Kosongkan variabel ini
untuk memakai konfigurasi dashboard. Alias lama `/api/midtrans/notification`
tetap menerima webhook dengan verifikasi tanda tangan yang sama.

Checkout menawarkan VA, Mandiri Bill, dan QRIS melalui Core API. Halaman pembayaran
memakai `payment_provider`, `va_number`, dan `qr_url` untuk menampilkan instruksi.
Midtrans Snap tetap tersedia melalui pilihan bayar ulang. Metode aktif digunakan
kembali selama instruksinya masih berlaku. Pergantian metode menunggu kepastian
status transaksi sebelumnya. Batas bayar Core disimpan dalam UTC dan ditampilkan
dalam WIB.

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

## Deploy produksi

1. Siapkan backup PostgreSQL sebelum migrasi dan uji proses pemulihannya. Untuk
   normalisasi jadwal dan batas bayar, hentikan sementara trafik checkout, scheduler,
   dan worker sebelum migrasi agar data lama dan data UTC baru tidak tercampur.
   Migrasi `2026_12_03_000001_normalisasi_waktu_pesanan_ke_utc` mengubah data dan
   `down()`-nya sengaja tidak tersedia; rollback hanya bisa dilakukan dengan
   memulihkan backup. Periksa `php artisan migrate:status` sebelum dan sesudah deploy.
2. Gunakan `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, dan
   `SESSION_SECURE_COOKIE=true`. Pertahankan `APP_KEY` yang dipakai instalasi.
   Zona waktu aplikasi UTC. Untuk beberapa instance, gunakan penyimpanan cache
   bersama seperti `CACHE_STORE=database` agar kunci pembayaran berlaku lintas instance.
3. Gunakan kredensial Midtrans produksi, `MIDTRANS_IS_PRODUCTION=true`, dan
   konfigurasi SMTP yang sesuai. Verifikasi alur transaksi di staging terlebih dahulu.
4. Jalankan `npm ci`, `npm run build`, dan `php artisan migrate --force`.
   Pastikan `public/hot` sudah tidak ada pada artefak produksi.
5. Jalankan `php artisan config:cache`, `php artisan route:cache`, dan
   `php artisan view:cache`. Kelola `php artisan queue:work --tries=3` melalui
   Supervisor atau systemd dengan `QUEUE_CONNECTION=database`. Gunakan
   `php artisan queue:restart` saat deploy dan `php artisan queue:failed` untuk
   memeriksa email yang gagal. Aktifkan kembali scheduler.
6. Arahkan document root ke `public/`. `/robots.txt` dan `/sitemap.xml` dilayani
   Laravel. Untuk Nginx, gunakan `try_files $uri $uri/ /index.php?$query_string;`
   pada `location /` dan pastikan aturan file statis tidak memotong kedua rute
   tersebut. Untuk Apache, aktifkan `mod_rewrite` dan aturan `public/.htaccess`.
   Uji kedua URL melalui domain publik setelah deploy.

## Gambar katalog

Foto produk dan jasa memakai URL publik eksternal seperti Supabase, atau nama file
di `public/images/produk` dan `public/images/jasa`. Komponen katalog memakai
varian WebP yang tersedia untuk foto lokal dan menampilkan placeholder bila sumber
kosong. Simpan berkas upload di penyimpanan persisten bila release berganti direktori.
Sitemap menautkan foto yang tersedia dan menyertakan `lastmod` saat katalog memiliki
nilai `updated_at`. Pemindahan foto eksternal maupun galeri multi-foto membutuhkan
keputusan tersendiri.

## Fitur Utama

- Katalog produk & jasa dengan pencarian case-insensitive (termasuk kategori).
- Keranjang berbasis session, checkout dengan reservasi stok 24 jam (anti-overselling).
- Midtrans Snap dan Core API: VA, QRIS, webhook bertanda tangan, polling, bayar ulang, rekonsiliasi.
- Stok fisik dipotong setelah lunas; jika stok tidak cukup, pesanan ditandai
  `perlu_tindakan` dan muncul di notifikasi admin.
- Riwayat status pesanan (timeline) untuk customer dan admin.
- Invoice yang bisa dicetak/disimpan sebagai PDF.
- Email transaksional melalui antrean: pesanan dibuat, lunas, dikirim, dibatalkan.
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
