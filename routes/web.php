<?php

use App\Http\Controllers\Admin\JasaController as AdminJasaController;
use App\Http\Controllers\Admin\KategoriController as AdminKategoriController;
use App\Http\Controllers\Admin\LaporanController as AdminLaporanController;
use App\Http\Controllers\Admin\LogAdminController;
use App\Http\Controllers\Admin\MutasiStokController;
use App\Http\Controllers\Admin\PembayaranController as AdminPembayaranController;
use App\Http\Controllers\Admin\PengaturanController as AdminPengaturanController;
use App\Http\Controllers\Admin\PenggunaController as AdminPenggunaController;
use App\Http\Controllers\Admin\PengirimanController as AdminPengirimanController;
use App\Http\Controllers\Admin\PesananController as AdminPesananController;
use App\Http\Controllers\Admin\PesanKontakController;
use App\Http\Controllers\Admin\ProdukController as AdminProdukController;
use App\Http\Controllers\Admin\ReturController as AdminReturController;
use App\Http\Controllers\Admin\UlasanController as AdminUlasanController;
use App\Http\Controllers\Admin\VoucherController as AdminVoucherController;
use App\Http\Controllers\AlamatCustomerController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FavoritController;
use App\Http\Controllers\JasaController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\KontakController;
use App\Http\Controllers\Kurir\PengirimanController as KurirPengirimanController;
use App\Http\Controllers\LacakPesananController;
use App\Http\Controllers\LupaPasswordController;
use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\PesananJasaController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\ReturController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\UlasanController;
use App\Support\SeoPublik;
use Illuminate\Support\Facades\Route;

Route::get('/', BerandaController::class)->name('beranda');

Route::get('/produk', [ProdukController::class, 'index'])->name('produk.index');
Route::get('/produk/{produk}', [ProdukController::class, 'show'])->name('produk.show');
Route::get('/jasa', [JasaController::class, 'index'])->name('jasa.index');
Route::get('/jasa/{jasa}', [JasaController::class, 'show'])->name('jasa.show');
Route::view('/tentang', 'tentang.index')->name('tentang');
Route::view('/kontak', 'informasi.kontak')->name('kontak');
Route::post('/kontak', [KontakController::class, 'store'])->middleware('throttle:5,1,kontak')->name('kontak.store');
Route::view('/privasi', 'informasi.privasi')->name('privasi');
Route::view('/syarat', 'informasi.syarat')->name('syarat');
Route::view('/faq', 'informasi.faq')->name('faq');
Route::middleware('throttle:10,1,lacak')->group(function () {
    Route::get('/lacak', [LacakPesananController::class, 'index'])->name('lacak');
    Route::post('/lacak', [LacakPesananController::class, 'cari'])->name('lacak.cari');
});
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', fn () => response("User-agent: *\nDisallow:\nSitemap: ".SeoPublik::url('sitemap')."\n", 200, [
    'Content-Type' => 'text/plain; charset=UTF-8',
]))->name('robots');

// Webhook Midtrans (tanpa login, CSRF dikecualikan di bootstrap/app.php).
Route::post('/midtrans/notifikasi', MidtransNotificationController::class)
    ->name('midtrans.notifikasi')
    ->middleware('throttle:120,1');
// Alias lama untuk konfigurasi webhook Midtrans yang masih merujuk URL ini.
Route::post('/api/midtrans/notification', MidtransNotificationController::class)
    ->name('api.midtrans.notification')
    ->middleware('throttle:120,1');
// Panel admin: seluruh rute dilindungi middleware auth + role:admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Kelola produk
    Route::get('/produk', [AdminProdukController::class, 'index'])->name('produk.index');
    Route::get('/produk/tambah', [AdminProdukController::class, 'create'])->name('produk.create');
    Route::post('/produk', [AdminProdukController::class, 'store'])->name('produk.store');
    Route::get('/produk/{produk}/edit', [AdminProdukController::class, 'edit'])->name('produk.edit');
    Route::put('/produk/{produk}', [AdminProdukController::class, 'update'])->name('produk.update');
    Route::delete('/produk/{produk}', [AdminProdukController::class, 'destroy'])->name('produk.destroy');

    // Kelola jasa
    Route::get('/jasa', [AdminJasaController::class, 'index'])->name('jasa.index');
    Route::get('/jasa/tambah', [AdminJasaController::class, 'create'])->name('jasa.create');
    Route::post('/jasa', [AdminJasaController::class, 'store'])->name('jasa.store');
    Route::get('/jasa/{jasa}/edit', [AdminJasaController::class, 'edit'])->name('jasa.edit');
    Route::put('/jasa/{jasa}', [AdminJasaController::class, 'update'])->name('jasa.update');
    Route::delete('/jasa/{jasa}', [AdminJasaController::class, 'destroy'])->name('jasa.destroy');

    Route::get('/ulasan', [AdminUlasanController::class, 'index'])->name('ulasan.index');
    Route::put('/ulasan/{ulasan}', [AdminUlasanController::class, 'update'])->name('ulasan.update');
    Route::delete('/ulasan/{ulasan}', [AdminUlasanController::class, 'destroy'])->name('ulasan.destroy');

    Route::resource('voucher', AdminVoucherController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('/kartu-stok', [MutasiStokController::class, 'index'])->name('stok.index');
    Route::get('/kartu-stok/csv', [MutasiStokController::class, 'csv'])->name('stok.csv');
    Route::post('/kartu-stok/opname', [MutasiStokController::class, 'opname'])->name('stok.opname');

    Route::get('/retur', [AdminReturController::class, 'index'])->name('retur.index');
    Route::put('/retur/{retur}', [AdminReturController::class, 'update'])->name('retur.update');
    Route::get('/retur/{retur}/lampiran', [AdminReturController::class, 'lampiran'])->name('retur.lampiran');

    Route::get('/pesan-kontak', [PesanKontakController::class, 'index'])->name('pesan-kontak.index');
    Route::patch('/pesan-kontak/{pesan}/baca', [PesanKontakController::class, 'baca'])->name('pesan-kontak.baca');
    Route::post('/pesan-kontak/{pesan}/balas', [PesanKontakController::class, 'balas'])->name('pesan-kontak.balas');

    Route::get('/log-audit', [LogAdminController::class, 'index'])->name('log-audit.index');
    Route::get('/log-audit/csv', [LogAdminController::class, 'csv'])->name('log-audit.csv');

    // Kelola kategori produk dan jasa
    Route::get('/kategori', [AdminKategoriController::class, 'index'])->name('kategori.index');
    Route::get('/kategori/tambah', [AdminKategoriController::class, 'create'])->name('kategori.create');
    Route::post('/kategori', [AdminKategoriController::class, 'store'])->name('kategori.store');
    Route::get('/kategori/{kategori}/edit', [AdminKategoriController::class, 'edit'])->name('kategori.edit');
    Route::put('/kategori/{kategori}', [AdminKategoriController::class, 'update'])->name('kategori.update');
    Route::delete('/kategori/{kategori}', [AdminKategoriController::class, 'destroy'])->name('kategori.destroy');

    // Kelola pesanan produk & jasa — pembayaran diverifikasi Midtrans, admin fokus pengiriman/pengerjaan
    Route::get('/pesanan', [AdminPesananController::class, 'index'])->name('pesanan.index');
    Route::get('/pesanan/produk/{pesanan}', [AdminPesananController::class, 'showProduk'])->name('pesanan.produk.show');
    Route::get('/pesanan/jasa/{pesanan}', [AdminPesananController::class, 'showJasa'])->name('pesanan.jasa.show');
    Route::get('/pesanan/jasa/{pesanan}/slot', [AdminPesananController::class, 'slotJasa'])->middleware('throttle:60,1')->name('pesanan.jasa.slot');
    Route::get('/pesanan/produk/{pesanan}/invoice', [AdminPesananController::class, 'invoiceProduk'])->name('pesanan.produk.invoice');
    Route::get('/pesanan/jasa/{pesanan}/invoice', [AdminPesananController::class, 'invoiceJasa'])->name('pesanan.jasa.invoice');
    Route::post('/pesanan/produk/{pesanan}/aksi', [AdminPesananController::class, 'aksiProduk'])->name('pesanan.produk.aksi');
    Route::post('/pesanan/jasa/{pesanan}/aksi', [AdminPesananController::class, 'aksiJasa'])->name('pesanan.jasa.aksi');

    // Pembayaran (rekap & pemantauan status pembayaran)
    Route::get('/pembayaran', [AdminPembayaranController::class, 'index'])->name('pembayaran.index');

    // Pengiriman (penugasan kurir & pelacakan status)
    Route::get('/pengiriman', [AdminPengirimanController::class, 'index'])->name('pengiriman.index');
    Route::post('/pengiriman/{pesanan}/aksi', [AdminPengirimanController::class, 'aksi'])->name('pengiriman.aksi');

    // Laporan (rekap penjualan produk & jasa per periode)
    Route::get('/laporan', [AdminLaporanController::class, 'index'])->name('laporan.index');

    // Pengguna (kelola akun admin/kurir/customer)
    Route::get('/pengguna', [AdminPenggunaController::class, 'index'])->name('pengguna.index');
    Route::get('/pengguna/tambah', [AdminPenggunaController::class, 'create'])->name('pengguna.create');
    Route::post('/pengguna', [AdminPenggunaController::class, 'store'])->name('pengguna.store');
    Route::get('/pengguna/{pengguna}/edit', [AdminPenggunaController::class, 'edit'])->name('pengguna.edit');
    Route::put('/pengguna/{pengguna}', [AdminPenggunaController::class, 'update'])->name('pengguna.update');
    Route::delete('/pengguna/{pengguna}', [AdminPenggunaController::class, 'destroy'])->name('pengguna.destroy');

    // Pengaturan toko (ongkir, informasi toko, dll.)
    Route::get('/pengaturan', [AdminPengaturanController::class, 'index'])->name('pengaturan.index');
    Route::put('/pengaturan', [AdminPengaturanController::class, 'simpan'])->name('pengaturan.simpan');
});

// Kurir: daftar pengantaran milik sendiri dan tandai selesai
Route::middleware(['auth', 'role:kurir'])->prefix('kurir')->name('kurir.')->group(function () {
    Route::get('/', [KurirPengirimanController::class, 'index'])->name('index');
    Route::get('/pesanan/{pesanan}', [KurirPengirimanController::class, 'show'])->name('show');
    Route::post('/pesanan/{pesanan}/selesai', [KurirPengirimanController::class, 'selesai'])->name('selesai');
});

// Keranjang (session, boleh tanpa login)
Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang.index');
Route::post('/keranjang/tambah', [KeranjangController::class, 'tambah'])->name('keranjang.tambah');
Route::post('/keranjang/ubah', [KeranjangController::class, 'ubah'])->name('keranjang.ubah');
Route::delete('/keranjang/{produk}', [KeranjangController::class, 'hapus'])->name('keranjang.hapus');

// Hanya untuk yang belum login
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('daftar');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:10,1');
});

// Lupa/reset password (boleh diakses walau sudah login, mis. dari email)
Route::get('/lupa-password', [LupaPasswordController::class, 'form'])->name('password.request');
Route::post('/lupa-password', [LupaPasswordController::class, 'kirim'])
    ->middleware('throttle:6,1')->name('password.email');
Route::get('/reset-password/{token}', [LupaPasswordController::class, 'formReset'])->name('password.reset');
Route::post('/reset-password', [LupaPasswordController::class, 'reset'])
    ->middleware('throttle:6,1')->name('password.update');

// Hanya untuk yang sudah login
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profil', [ProfilController::class, 'index'])->name('profil.index');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [ProfilController::class, 'password'])->name('profil.password');
    Route::post('/profil/alamat', [AlamatCustomerController::class, 'store'])->name('profil.alamat.store');
    Route::put('/profil/alamat/{alamat}', [AlamatCustomerController::class, 'update'])->whereNumber('alamat')->name('profil.alamat.update');
    Route::delete('/profil/alamat/{alamat}', [AlamatCustomerController::class, 'destroy'])->whereNumber('alamat')->name('profil.alamat.destroy');

    Route::get('/checkout', [CheckoutController::class, 'index'])->middleware('role:customer,redirect')->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store')->middleware('throttle:10,1');
    Route::get('/checkout/langsung/{produk}', [CheckoutController::class, 'langsung'])->middleware('role:customer,redirect')->name('checkout.langsung');
    Route::post('/checkout/langsung/{produk}', [CheckoutController::class, 'storeLangsung'])->name('checkout.langsung.store')->middleware('throttle:10,1');

    Route::middleware('role:customer')->group(function () {
        Route::get('/favorit', [FavoritController::class, 'index'])->name('favorit.index');
        Route::post('/favorit/produk/{produk}', [FavoritController::class, 'store'])->name('favorit.produk.store');
        Route::delete('/favorit/produk/{produk}', [FavoritController::class, 'destroy'])->name('favorit.produk.destroy');
    });

    Route::post('/jasa/{jasa}', [JasaController::class, 'pesan'])->name('jasa.pesan')->middleware('throttle:10,1');
    Route::get('/jasa/{jasa}/jadwal', [JasaController::class, 'jadwal'])->name('jasa.jadwal')->middleware('throttle:60,1');

    // Midtrans Snap dan Core API: instruksi, verifikasi, dan bayar ulang.
    // {tipe} = produk|jasa. {pesanan} = id record pesanan.
    Route::get('/pembayaran/{tipe}/{pesanan}', [PaymentController::class, 'show'])->name('payment.show');
    Route::get('/pembayaran/{tipe}/{pesanan}/sukses', [PaymentController::class, 'success'])
        ->name('payment.success');
    Route::get('/pembayaran/{tipe}/{pesanan}/status', [PaymentController::class, 'status'])
        ->name('payment.status')->middleware('throttle:120,1');
    Route::post('/pembayaran/{tipe}/{pesanan}/bayar-ulang', [PaymentController::class, 'retry'])
        ->name('payment.retry')->middleware('throttle:10,1');

    Route::get('/pesanan', [PesananController::class, 'index'])->middleware('role:customer,redirect')->name('pesanan.index');
    Route::get('/pesanan/{pesanan}', [PesananController::class, 'show'])->name('pesanan.show');
    Route::get('/pesanan/{pesanan}/invoice', [PesananController::class, 'invoice'])->name('pesanan.invoice');
    Route::post('/pesanan/{pesanan}/batalkan', [PesananController::class, 'batalkan'])
        ->name('pesanan.batalkan')->middleware('throttle:10,1');

    Route::post('/pesanan/{pesanan}/retur', [ReturController::class, 'produk'])->middleware('throttle:5,1')->name('pesanan.retur');
    Route::post('/pesanan-jasa/{pesanan}/retur', [ReturController::class, 'jasa'])->middleware('throttle:5,1')->name('pesanan-jasa.retur');
    Route::post('/pesanan/{pesanan}/ulasan', [UlasanController::class, 'produk'])->middleware('throttle:10,1')->name('pesanan.ulasan');
    Route::post('/pesanan-jasa/{pesanan}/ulasan', [UlasanController::class, 'jasa'])->middleware('throttle:10,1')->name('pesanan-jasa.ulasan');

    Route::get('/pesanan-jasa', [PesananJasaController::class, 'index'])->middleware('role:customer,redirect')->name('pesanan-jasa.index');
    Route::get('/pesanan-jasa/{pesanan}', [PesananJasaController::class, 'show'])->name('pesanan-jasa.show');
    Route::get('/pesanan-jasa/{pesanan}/invoice', [PesananJasaController::class, 'invoice'])->name('pesanan-jasa.invoice');
    Route::post('/pesanan-jasa/{pesanan}/batalkan', [PesananJasaController::class, 'batalkan'])
        ->name('pesanan-jasa.batalkan')->middleware('throttle:10,1');
});
