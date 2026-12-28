<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FasilitasSewaController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PembelianTiketController;
use App\Http\Controllers\PenyewaanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilWisataController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\TiketController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Sistem Informasi Taman Wisata Tirta Alam
|--------------------------------------------------------------------------
*/

// ============================================================
// RUTE PUBLIK (Tanpa Login)
// ============================================================

// Beranda utama dengan data nyata dari database
Route::get('/', [PublicController::class, 'index'])->name('home');

// Halaman profil wisata & informasi lengkap
Route::get('/informasi', [PublicController::class, 'informasi'])->name('informasi');

// Halaman fasilitas, kolam renang, dan wahana
Route::get('/fasilitas', [PublicController::class, 'fasilitas'])->name('fasilitas');

// Halaman daftar tiket masuk (hanya tiket aktif)
Route::get('/tiket-info', [PublicController::class, 'tiketInfo'])->name('tiket.info');

// Halaman daftar & detail aula dan penginapan (KF-08 Publik)
Route::get('/aula-penginapan', [PublicController::class, 'sewaIndex'])->name('sewa.index');
Route::get('/aula-penginapan/{fasilitasSewa}', [PublicController::class, 'sewaShow'])
    ->whereNumber('fasilitasSewa')
    ->name('sewa.show');


// ============================================================
// RUTE DASHBOARD OPERASIONAL (Admin, Owner, Kasir)
// ============================================================
Route::middleware(['auth', 'role:admin,owner,kasir'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});


// ============================================================
// MODUL KF-03: KELOLA PENGGUNA
// ============================================================
Route::middleware('auth')->group(function () {
    // Admin dan Owner dapat melihat daftar pengguna (Owner: Read-Only)
    Route::middleware('role:admin,owner')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
    });

    // Khusus Admin: create, store, edit, update, destroy user
    Route::middleware('role:admin')->group(function () {
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});


// ============================================================
// MODUL KF-04: KELOLA PROFIL WISATA
// ============================================================
Route::middleware('auth')->group(function () {
    // Admin, Owner, Kasir: melihat daftar profil wisata (Owner & Kasir: Read-Only)
    Route::middleware('role:admin,owner,kasir')->group(function () {
        Route::get('/profil-wisata', [ProfilWisataController::class, 'index'])->name('profil-wisata.index');
    });

    // Khusus Admin: tambah, ubah, hapus profil wisata
    Route::middleware('role:admin')->group(function () {
        Route::get('/profil-wisata/create', [ProfilWisataController::class, 'create'])->name('profil-wisata.create');
        Route::post('/profil-wisata', [ProfilWisataController::class, 'store'])->name('profil-wisata.store');
        Route::get('/profil-wisata/{profilWisata}/edit', [ProfilWisataController::class, 'edit'])->name('profil-wisata.edit');
        Route::put('/profil-wisata/{profilWisata}', [ProfilWisataController::class, 'update'])->name('profil-wisata.update');
        Route::delete('/profil-wisata/{profilWisata}', [ProfilWisataController::class, 'destroy'])->name('profil-wisata.destroy');
    });
});


// ============================================================
// MODUL KF-05: KELOLA TIKET MASUK
// ============================================================
Route::middleware('auth')->group(function () {
    // Admin, Owner, Kasir: melihat daftar tiket (Owner & Kasir: Read-Only)
    Route::middleware('role:admin,owner,kasir')->group(function () {
        Route::get('/tikets', [TiketController::class, 'index'])->name('tikets.index');
    });

    // Khusus Admin: tambah, ubah, toggle status aktif, hapus tiket
    Route::middleware('role:admin')->group(function () {
        Route::get('/tikets/create', [TiketController::class, 'create'])->name('tikets.create');
        Route::post('/tikets', [TiketController::class, 'store'])->name('tikets.store');
        Route::get('/tikets/{tiket}/edit', [TiketController::class, 'edit'])->name('tikets.edit');
        Route::put('/tikets/{tiket}', [TiketController::class, 'update'])->name('tikets.update');
        Route::patch('/tikets/{tiket}/toggle-aktif', [TiketController::class, 'toggleAktif'])->name('tikets.toggle-aktif');
        Route::delete('/tikets/{tiket}', [TiketController::class, 'destroy'])->name('tikets.destroy');
    });
});


// ============================================================
// MODUL KF-06: PEMBELIAN TIKET (PENGUNJUNG & OPERASIONAL LOKET)
// ============================================================
Route::middleware('auth')->group(function () {
    // Khusus Pengunjung: beli tiket online, riwayat pembelian, dan detail e-tiket
    Route::middleware('role:pengunjung')->group(function () {
        Route::get('/beli-tiket', [PembelianTiketController::class, 'createOnline'])->name('pembelian-tiket.pengunjung.create');
        Route::post('/beli-tiket', [PembelianTiketController::class, 'storeOnline'])
            ->middleware('throttle:20,1')
            ->name('pembelian-tiket.pengunjung.store');
        Route::get('/tiket-saya', [PembelianTiketController::class, 'riwayatPengunjung'])->name('pembelian-tiket.pengunjung.index');
        Route::get('/tiket-saya/{pembelianTiket}', [PembelianTiketController::class, 'showPengunjung'])
            ->whereNumber('pembelianTiket')
            ->name('pembelian-tiket.pengunjung.show');
    });

    // Khusus Admin & Kasir: transaksi loket walk-in, verifikasi/ubah status, dan cetak struk
    Route::middleware('role:admin,kasir')->group(function () {
        Route::get('/pembelian-tiket/loket', [PembelianTiketController::class, 'createLoket'])->name('pembelian-tiket.loket.create');
        Route::post('/pembelian-tiket/loket', [PembelianTiketController::class, 'storeLoket'])
            ->middleware('throttle:30,1')
            ->name('pembelian-tiket.loket.store');
        Route::patch('/pembelian-tiket/{pembelianTiket}/status', [PembelianTiketController::class, 'updateStatus'])
            ->whereNumber('pembelianTiket')
            ->name('pembelian-tiket.update-status');
        Route::get('/pembelian-tiket/{pembelianTiket}/cetak', [PembelianTiketController::class, 'cetak'])
            ->whereNumber('pembelianTiket')
            ->name('pembelian-tiket.cetak');
    });

    // Khusus Admin: hapus data pembelian tiket
    Route::middleware('role:admin')->group(function () {
        Route::delete('/pembelian-tiket/{pembelianTiket}', [PembelianTiketController::class, 'destroy'])
            ->whereNumber('pembelianTiket')
            ->name('pembelian-tiket.destroy');
    });

    // Admin, Owner, Kasir: melihat daftar & detail pembelian tiket (Owner: Read-Only)
    Route::middleware('role:admin,owner,kasir')->group(function () {
        Route::get('/pembelian-tiket', [PembelianTiketController::class, 'index'])->name('pembelian-tiket.index');
        Route::get('/pembelian-tiket/{pembelianTiket}', [PembelianTiketController::class, 'show'])
            ->whereNumber('pembelianTiket')
            ->name('pembelian-tiket.show');
    });
});


// ============================================================
// MODUL KF-07: PENYEWAAN AULA & PENGINAPAN
// ============================================================
Route::middleware('auth')->group(function () {
    // Khusus Pengunjung: pengajuan sewa online, riwayat sewa, dan detail sewa sendiri
    Route::middleware('role:pengunjung')->group(function () {
        Route::get('/sewa/{fasilitasSewa}', [PenyewaanController::class, 'createOnline'])
            ->whereNumber('fasilitasSewa')
            ->name('penyewaan.pengunjung.create');
        Route::post('/sewa/{fasilitasSewa}', [PenyewaanController::class, 'storeOnline'])
            ->whereNumber('fasilitasSewa')
            ->middleware('throttle:20,1')
            ->name('penyewaan.pengunjung.store');
        Route::get('/sewa-saya', [PenyewaanController::class, 'riwayatPengunjung'])->name('penyewaan.pengunjung.index');
        Route::get('/sewa-saya/{penyewaan}', [PenyewaanController::class, 'showPengunjung'])
            ->whereNumber('penyewaan')
            ->name('penyewaan.pengunjung.show');
    });

    // Khusus Admin & Kasir: input penyewaan loket & ubah status
    Route::middleware('role:admin,kasir')->group(function () {
        Route::get('/penyewaan/loket', [PenyewaanController::class, 'createLoket'])->name('penyewaan.loket.create');
        Route::post('/penyewaan/loket', [PenyewaanController::class, 'storeLoket'])
            ->middleware('throttle:30,1')
            ->name('penyewaan.loket.store');
        Route::patch('/penyewaan/{penyewaan}/status', [PenyewaanController::class, 'updateStatus'])
            ->whereNumber('penyewaan')
            ->name('penyewaan.update-status');
    });

    // Khusus Admin: hapus data penyewaan
    Route::middleware('role:admin')->group(function () {
        Route::delete('/penyewaan/{penyewaan}', [PenyewaanController::class, 'destroy'])
            ->whereNumber('penyewaan')
            ->name('penyewaan.destroy');
    });

    // Admin, Owner, Kasir: melihat daftar & detail penyewaan (Owner: Read-Only)
    Route::middleware('role:admin,owner,kasir')->group(function () {
        Route::get('/penyewaan', [PenyewaanController::class, 'index'])->name('penyewaan.index');
        Route::get('/penyewaan/{penyewaan}', [PenyewaanController::class, 'show'])
            ->whereNumber('penyewaan')
            ->name('penyewaan.show');
    });
});


// ============================================================
// MODUL KF-08: KELOLA DATA AULA DAN PENGINAPAN (FASILITAS SEWA)
// ============================================================
Route::middleware('auth')->group(function () {
    // Khusus Admin: tambah, ubah, hapus (didaftarkan sebelum rute {fasilitasSewa})
    Route::middleware('role:admin')->group(function () {
        Route::get('/fasilitas-sewa/create', [FasilitasSewaController::class, 'create'])->name('fasilitas-sewa.create');
        Route::post('/fasilitas-sewa', [FasilitasSewaController::class, 'store'])->name('fasilitas-sewa.store');
        Route::get('/fasilitas-sewa/{fasilitasSewa}/edit', [FasilitasSewaController::class, 'edit'])
            ->whereNumber('fasilitasSewa')
            ->name('fasilitas-sewa.edit');
        Route::put('/fasilitas-sewa/{fasilitasSewa}', [FasilitasSewaController::class, 'update'])
            ->whereNumber('fasilitasSewa')
            ->name('fasilitas-sewa.update');
        Route::delete('/fasilitas-sewa/{fasilitasSewa}', [FasilitasSewaController::class, 'destroy'])
            ->whereNumber('fasilitasSewa')
            ->name('fasilitas-sewa.destroy');
    });

    // Admin, Owner, Kasir: melihat daftar dan detail aula & penginapan (Owner & Kasir: Read-Only)
    Route::middleware('role:admin,owner,kasir')->group(function () {
        Route::get('/fasilitas-sewa', [FasilitasSewaController::class, 'index'])->name('fasilitas-sewa.index');
        Route::get('/fasilitas-sewa/{fasilitasSewa}', [FasilitasSewaController::class, 'show'])
            ->whereNumber('fasilitasSewa')
            ->name('fasilitas-sewa.show');
    });
});


// ============================================================
// MODUL KF-09: KELOLA PEMBAYARAN (UPLOAD BUKTI, VERIFIKASI, & TUNAI)
// ============================================================
Route::middleware('auth')->group(function () {
    // Khusus Pengunjung: form bayar & unggah bukti pembayaran (tiket / sewa)
    Route::middleware('role:pengunjung')->group(function () {
        Route::get('/bayar/{jenis}/{id}', [PembayaranController::class, 'createOnline'])
            ->whereIn('jenis', ['tiket', 'sewa'])
            ->whereNumber('id')
            ->name('pembayaran.pengunjung.create');
        Route::post('/bayar/{jenis}/{id}', [PembayaranController::class, 'storeOnline'])
            ->whereIn('jenis', ['tiket', 'sewa'])
            ->whereNumber('id')
            ->middleware('throttle:20,1')
            ->name('pembayaran.pengunjung.store');
    });

    // Akses file bukti pembayaran privat (Admin, Owner, Kasir, dan Pengunjung pemilik transaksi)
    Route::get('/pembayaran/{pembayaran}/bukti', [PembayaranController::class, 'bukti'])
        ->whereNumber('pembayaran')
        ->name('pembayaran.bukti');

    // Khusus Admin & Kasir: catat pembayaran tunai langsung, verifikasi, dan tolak
    Route::middleware('role:admin,kasir')->group(function () {
        Route::get('/pembayaran/tunai', [PembayaranController::class, 'createTunai'])->name('pembayaran.tunai.create');
        Route::post('/pembayaran/tunai', [PembayaranController::class, 'storeTunai'])->name('pembayaran.tunai.store');
        Route::patch('/pembayaran/{pembayaran}/verifikasi', [PembayaranController::class, 'verifikasi'])
            ->whereNumber('pembayaran')
            ->name('pembayaran.verifikasi');
        Route::patch('/pembayaran/{pembayaran}/tolak', [PembayaranController::class, 'tolak'])
            ->whereNumber('pembayaran')
            ->name('pembayaran.tolak');
    });

    // Khusus Admin: hapus data pembayaran
    Route::middleware('role:admin')->group(function () {
        Route::delete('/pembayaran/{pembayaran}', [PembayaranController::class, 'destroy'])
            ->whereNumber('pembayaran')
            ->name('pembayaran.destroy');
    });

    // Admin, Owner, Kasir: melihat daftar & detail pembayaran (Owner: Read-Only)
    Route::middleware('role:admin,owner,kasir')->group(function () {
        Route::get('/pembayaran', [PembayaranController::class, 'index'])->name('pembayaran.index');
        Route::get('/pembayaran/{pembayaran}', [PembayaranController::class, 'show'])
            ->whereNumber('pembayaran')
            ->name('pembayaran.show');
    });
});


// ============================================================
// MODUL KF-10: LAPORAN OPERASIONAL (LIHAT, CETAK, EKSPOR PDF & EXCEL)
// ============================================================
Route::middleware('auth')->group(function () {
    // Admin, Owner, Kasir: melihat halaman laporan dan filter (Owner tanpa cetak/ekspor)
    Route::middleware('role:admin,owner,kasir')->group(function () {
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    });

    // Khusus Admin & Kasir: pratinjau cetak, ekspor PDF, dan ekspor Excel (Owner diblokir 403)
    Route::middleware('role:admin,kasir')->group(function () {
        Route::get('/laporan/cetak', [LaporanController::class, 'cetak'])->name('laporan.cetak');
        Route::get('/laporan/pdf', [LaporanController::class, 'exportPdf'])->name('laporan.pdf');
        Route::get('/laporan/excel', [LaporanController::class, 'exportExcel'])->name('laporan.excel');
    });
});


// ============================================================
// PENGATURAN PROFIL AKUN (Semua Role yang Login)
// ============================================================
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
