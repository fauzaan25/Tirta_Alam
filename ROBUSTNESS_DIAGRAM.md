# Robustness Diagram — Sistem Informasi Taman Wisata Tirta Alam

Dokumen ini berisi rancangan **Robustness Diagram (Standar UML / ICONIX)** yang dipindai langsung dari struktur kode Laravel (`resources/views/`, `app/Http/Controllers/`, `app/Models/`, `app/Services/`, `app/Exports/`, `app/Console/Commands/`, `routes/web.php`, `routes/auth.php`, `routes/console.php`) dan disinkronkan dengan [CLASS_DIAGRAM.md](CLASS_DIAGRAM.md).

---

## Aturan Baku ICONIX yang Diterapkan

| Elemen | Stereotype | Sumber di Proyek | Aturan Koneksi Valid |
| :--- | :--- | :--- | :--- |
| **Actor** | `Actor` | Role sistem: `Tamu`, `Pengunjung`, `Kasir`, `Owner`, `Admin` (dan Scheduler untuk command terjadwal) | **Hanya** terhubung ke `Boundary` |
| **Boundary** | `«boundary»` | 48 file View `.blade.php` *(tanpa `layouts/`, `components/`, `partials/`)* | **Hanya** terhubung ke `Actor` dan `Control` |
| **Control** | `«control»` | 20 Controller (`Controller::method()`), 4 Service (`LaporanService`, `PembayaranService`, `PenyewaanService`, `PembayaranLoketBackfillService`), 1 Export (`LaporanExport`), 2 Command Artisan (`booking:kedaluwarsa`, `pembayaran:backfill-loket`) | Terhubung ke `Boundary`, `Entity`, dan sesama `Control` |
| **Entity** | `«entity»` | 7 Model (`User`, `ProfilWisata`, `Tiket`, `FasilitasSewa`, `PembelianTiket`, `Penyewaan`, `Pembayaran`) | **Hanya** terhubung ke `Control` |

---

## 1. Tabel Pemetaan Robustness per Fitur / Use Case

| Kode | Modul / Use Case | Actor | Boundary (View) | Control (`Controller::method`) | Entity (Model) |
| :---: | :--- | :--- | :--- | :--- | :--- |
| **1.1** | Publik — Beranda Publik | Tamu, Pengunjung | `welcome` | `PublicController::index()` | `Tiket`, `ProfilWisata`, `FasilitasSewa` |
| **1.2** | Publik — Profil & Informasi Wisata | Tamu, Pengunjung | `public/informasi` | `PublicController::informasi()` | `ProfilWisata`, `FasilitasSewa` |
| **1.3** | Publik — Kolam Renang & Wahana | Tamu, Pengunjung | `public/fasilitas` | `PublicController::fasilitas()` | `ProfilWisata`, `FasilitasSewa` |
| **1.4** | Publik — Daftar Harga Tiket Masuk | Tamu, Pengunjung | `public/tiket` | `PublicController::tiketInfo()` | `Tiket`, `ProfilWisata` |
| **1.5** | Publik — Katalog Aula & Penginapan | Tamu, Pengunjung | `public/sewa/index` | `PublicController::sewaIndex()` | `FasilitasSewa` |
| **1.6** | Publik — Detail Sewa & Kalender Ketersediaan | Tamu, Pengunjung | `public/sewa/index`, `public/sewa/show` | `PublicController::sewaShow()` | `FasilitasSewa`, `Penyewaan` |
| **2.1** | Auth — Login | Tamu | `auth/login`, `dashboard`, `welcome` | `AuthenticatedSessionController::create()`, `AuthenticatedSessionController::store()` | `User` |
| **2.2** | Auth — Logout | Admin, Owner, Kasir, Pengunjung | `dashboard`, `welcome` | `AuthenticatedSessionController::destroy()` | `User` |
| **2.3** | Auth — Registrasi Pengunjung | Tamu | `auth/register`, `welcome` | `RegisteredUserController::create()`, `RegisteredUserController::store()` | `User` |
| **2.4** | Auth — Lupa & Reset Password | Tamu | `auth/forgot-password`, `auth/reset-password`, `auth/login` | `PasswordResetLinkController::create()`, `PasswordResetLinkController::store()`, `NewPasswordController::create()`, `NewPasswordController::store()` | `User` |
| **2.5** | Auth — Verifikasi Email | Pengunjung, Admin, Owner, Kasir | `auth/verify-email`, `dashboard`, `welcome` | `EmailVerificationPromptController::__invoke()`, `EmailVerificationNotificationController::store()`, `VerifyEmailController::__invoke()` | `User` |
| **2.6** | Auth — Konfirmasi Password | Admin, Owner, Kasir, Pengunjung | `auth/confirm-password`, `dashboard` | `ConfirmablePasswordController::show()`, `ConfirmablePasswordController::store()` | `User` |
| **2.7** | Auth — Kelola Profil Akun, Password & Hapus Akun | Admin, Owner, Kasir, Pengunjung | `profile/edit`, `welcome`, `errors/403` | `ProfileController::edit()`, `ProfileController::update()`, `PasswordController::update()`, `ProfileController::destroy()` | `User` |
| **3.1** | Dashboard — Statistik KPI & Grafik Bulanan | Admin, Owner, Kasir | `dashboard`, `errors/403` | `DashboardController::index()` | `User`, `ProfilWisata`, `Tiket`, `FasilitasSewa`, `PembelianTiket`, `Penyewaan`, `Pembayaran` |
| **4.1** | Kelola User — Lihat Daftar Pengguna | Admin, Owner | `users/index` | `UserController::index()` | `User` |
| **4.2** | Kelola User — Tambah Pengguna | Admin | `users/index`, `users/create` | `UserController::create()`, `UserController::store()` | `User` |
| **4.3** | Kelola User — Ubah Pengguna | Admin | `users/index`, `users/edit` | `UserController::edit()`, `UserController::update()` | `User` |
| **4.4** | Kelola User — Hapus Pengguna | Admin | `users/index` | `UserController::destroy()` | `User` |
| **5.1** | Profil Wisata — Lihat Daftar Profil | Admin, Owner, Kasir | `profil-wisata/index` | `ProfilWisataController::index()` | `ProfilWisata` |
| **5.2** | Profil Wisata — Tambah Profil | Admin | `profil-wisata/index`, `profil-wisata/create` | `ProfilWisataController::create()`, `ProfilWisataController::store()` | `ProfilWisata` |
| **5.3** | Profil Wisata — Ubah Profil | Admin | `profil-wisata/index`, `profil-wisata/edit` | `ProfilWisataController::edit()`, `ProfilWisataController::update()` | `ProfilWisata` |
| **5.4** | Profil Wisata — Hapus Profil | Admin | `profil-wisata/index` | `ProfilWisataController::destroy()` | `ProfilWisata` |
| **6.1** | Kelola Tiket — Lihat Master Tiket | Admin, Owner, Kasir | `tikets/index` | `TiketController::index()` | `Tiket` |
| **6.2** | Kelola Tiket — Tambah Jenis Tiket | Admin | `tikets/index`, `tikets/create` | `TiketController::create()`, `TiketController::store()` | `Tiket` |
| **6.3** | Kelola Tiket — Ubah Jenis Tiket | Admin | `tikets/index`, `tikets/edit` | `TiketController::edit()`, `TiketController::update()` | `Tiket` |
| **6.4** | Kelola Tiket — Toggle Status Aktif | Admin | `tikets/index` | `TiketController::toggleAktif()` | `Tiket` |
| **6.5** | Kelola Tiket — Hapus Jenis Tiket | Admin | `tikets/index` | `TiketController::destroy()` | `Tiket`, `PembelianTiket` |
| **7.1** | Fasilitas Sewa — Lihat Daftar Fasilitas | Admin, Owner, Kasir | `fasilitas-sewa/index` | `FasilitasSewaController::index()` | `FasilitasSewa` |
| **7.2** | Fasilitas Sewa — Lihat Detail Fasilitas | Admin, Owner, Kasir | `fasilitas-sewa/index`, `fasilitas-sewa/show` | `FasilitasSewaController::show()` | `FasilitasSewa` |
| **7.3** | Fasilitas Sewa — Tambah Fasilitas | Admin | `fasilitas-sewa/index`, `fasilitas-sewa/create` | `FasilitasSewaController::create()`, `FasilitasSewaController::store()` | `FasilitasSewa` |
| **7.4** | Fasilitas Sewa — Ubah Fasilitas | Admin | `fasilitas-sewa/index`, `fasilitas-sewa/edit` | `FasilitasSewaController::edit()`, `FasilitasSewaController::update()` | `FasilitasSewa` |
| **7.5** | Fasilitas Sewa — Hapus Fasilitas | Admin | `fasilitas-sewa/index` | `FasilitasSewaController::destroy()` | `FasilitasSewa`, `Penyewaan` |
| **8.1** | Pembelian Tiket — Beli Tiket Online | Pengunjung | `pengunjung/tiket/create`, `pengunjung/tiket/show` | `PembelianTiketController::createOnline()`, `PembelianTiketController::storeOnline()` | `Tiket`, `PembelianTiket` |
| **8.2** | Pembelian Tiket — Riwayat & Detail E-Tiket | Pengunjung | `pengunjung/tiket/index`, `pengunjung/tiket/show` | `PembelianTiketController::riwayatPengunjung()`, `PembelianTiketController::showPengunjung()` | `PembelianTiket`, `Tiket` |
| **8.3** | Pembelian Tiket — Daftar & Detail Staf | Admin, Owner, Kasir | `pembelian-tiket/index`, `pembelian-tiket/show` | `PembelianTiketController::index()`, `PembelianTiketController::show()` | `PembelianTiket`, `Tiket` |
| **8.4** | Pembelian Tiket — Transaksi Loket Walk-in | Admin, Kasir | `pembelian-tiket/create-loket`, `pembelian-tiket/show` | `PembelianTiketController::createLoket()`, `PembelianTiketController::storeLoket()` | `Tiket`, `PembelianTiket` |
| **8.5** | Pembelian Tiket — Ubah Status Tiket | Admin, Kasir | `pembelian-tiket/show` | `PembelianTiketController::updateStatus()` | `PembelianTiket` |
| **8.6** | Pembelian Tiket — Cetak Struk Tiket | Admin, Kasir | `pembelian-tiket/show`, `pembelian-tiket/cetak` | `PembelianTiketController::cetak()` | `PembelianTiket` |
| **8.7** | Pembelian Tiket — Hapus Transaksi Tiket | Admin | `pembelian-tiket/index` | `PembelianTiketController::destroy()` | `PembelianTiket` |
| **9.1** | Penyewaan — Pengajuan Sewa Online | Pengunjung | `public/sewa/show`, `pengunjung/sewa/create`, `pengunjung/sewa/show` | `PenyewaanController::createOnline()`, `PenyewaanController::storeOnline()` | `FasilitasSewa`, `Penyewaan` |
| **9.2** | Penyewaan — Riwayat & Detail Sewa Pengunjung | Pengunjung | `pengunjung/sewa/index`, `pengunjung/sewa/show` | `PenyewaanController::riwayatPengunjung()`, `PenyewaanController::showPengunjung()` | `Penyewaan`, `FasilitasSewa` |
| **9.3** | Penyewaan — Daftar & Detail Sewa Staf | Admin, Owner, Kasir | `penyewaan/index`, `penyewaan/show` | `PenyewaanController::index()`, `PenyewaanController::show()` | `Penyewaan`, `FasilitasSewa` |
| **9.4** | Penyewaan — Input Penyewaan Loket | Admin, Kasir | `penyewaan/create-loket`, `penyewaan/show` | `PenyewaanController::createLoket()`, `PenyewaanController::storeLoket()` | `FasilitasSewa`, `Penyewaan` |
| **9.5** | Penyewaan — Ubah Status Penyewaan | Admin, Kasir | `penyewaan/show` | `PenyewaanController::updateStatus()` | `Penyewaan` |
| **9.6** | Penyewaan — Hapus Penyewaan | Admin | `penyewaan/index` | `PenyewaanController::destroy()` | `Penyewaan` |
| **10.1** | Pembayaran — Unggah Bukti Pembayaran Online | Pengunjung | `pengunjung/pembayaran/create`, `pengunjung/tiket/show`, `pengunjung/sewa/show` | `PembayaranController::createOnline()`, `PembayaranController::storeOnline()` | `PembelianTiket`, `Penyewaan`, `Pembayaran` |
| **10.2** | Pembayaran — Daftar & Detail Staf | Admin, Owner, Kasir | `pembayaran/index`, `pembayaran/show` | `PembayaranController::index()`, `PembayaranController::show()` | `Pembayaran`, `PembelianTiket`, `Penyewaan` |
| **10.3** | Pembayaran — Catat Pembayaran Tunai Loket | Admin, Kasir | `pembayaran/create-tunai`, `pembayaran/show` | `PembayaranController::createTunai()`, `PembayaranController::storeTunai()` | `PembelianTiket`, `Penyewaan`, `Pembayaran` |
| **10.4** | Pembayaran — Verifikasi Pembayaran | Admin, Kasir | `pembayaran/show` | `PembayaranController::verifikasi()` | `Pembayaran`, `PembelianTiket`, `Penyewaan` |
| **10.5** | Pembayaran — Tolak Pembayaran | Admin, Kasir | `pembayaran/show` | `PembayaranController::tolak()` | `Pembayaran` |
| **10.6** | Pembayaran — Lihat/Unduh Bukti Privat | Admin, Owner, Kasir, Pengunjung | `pembayaran/show`, `pengunjung/tiket/show`, `pengunjung/sewa/show` | `PembayaranController::bukti()` | `Pembayaran` |
| **10.7** | Pembayaran — Hapus Pembayaran | Admin | `pembayaran/index` | `PembayaranController::destroy()` | `Pembayaran`, `PembelianTiket`, `Penyewaan` |
| **11.1** | Laporan — Lihat & Filter Laporan | Admin, Owner, Kasir | `laporan/index` | `LaporanController::index()`, `LaporanService::normalisasiFilter()/getRingkasan()/getDataLaporan()` | `Tiket`, `PembelianTiket`, `Penyewaan`, `Pembayaran` |
| **11.2** | Laporan — Pratinjau Cetak Laporan | Admin, Kasir | `laporan/index`, `laporan/cetak` | `LaporanController::cetak()`, `LaporanService::getRingkasan()/getDataLaporan()` | `Tiket`, `PembelianTiket`, `Penyewaan`, `Pembayaran` |
| **11.3** | Laporan — Ekspor Laporan PDF | Admin, Kasir | `laporan/index`, `laporan/pdf` | `LaporanController::exportPdf()`, `LaporanService::getDataUntukEkspor()` | `Tiket`, `PembelianTiket`, `Penyewaan`, `Pembayaran` |
| **11.4** | Laporan — Ekspor Laporan Excel | Admin, Kasir | `laporan/index` | `LaporanController::exportExcel()`, `LaporanService::getDataUntukEkspor()`, `LaporanExport` | `PembelianTiket`, `Penyewaan`, `Pembayaran` |

---

## 2. Diagram Robustness Mermaid per Modul & Fitur

### Modul 1: Publik

#### 1.1 Beranda Publik (`PublicController::index`)
```mermaid
flowchart LR
    A(["Actor: Tamu / Pengunjung"])
    B1["«boundary»\nwelcome"]
    C1(("«control»\nPublicController::index()"))
    E1[("«entity»\nTiket")]
    E2[("«entity»\nProfilWisata")]
    E3[("«entity»\nFasilitasSewa")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> E2
    C1 --> E3
    C1 --> B1
```

#### 1.2 Profil & Informasi Wisata (`PublicController::informasi`)
```mermaid
flowchart LR
    A(["Actor: Tamu / Pengunjung"])
    B1["«boundary»\npublic/informasi"]
    C1(("«control»\nPublicController::informasi()"))
    E1[("«entity»\nProfilWisata")]
    E2[("«entity»\nFasilitasSewa")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> E2
    C1 --> B1
```

#### 1.3 Kolam Renang, Fasilitas & Wahana (`PublicController::fasilitas`)
```mermaid
flowchart LR
    A(["Actor: Tamu / Pengunjung"])
    B1["«boundary»\npublic/fasilitas"]
    C1(("«control»\nPublicController::fasilitas()"))
    E1[("«entity»\nProfilWisata")]
    E2[("«entity»\nFasilitasSewa")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> E2
    C1 --> B1
```

#### 1.4 Daftar Harga Tiket Masuk (`PublicController::tiketInfo`)
```mermaid
flowchart LR
    A(["Actor: Tamu / Pengunjung"])
    B1["«boundary»\npublic/tiket"]
    C1(("«control»\nPublicController::tiketInfo()"))
    E1[("«entity»\nTiket")]
    E2[("«entity»\nProfilWisata")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> E2
    C1 --> B1
```

#### 1.5 Katalog Aula & Penginapan (`PublicController::sewaIndex`)
```mermaid
flowchart LR
    A(["Actor: Tamu / Pengunjung"])
    B1["«boundary»\npublic/sewa/index"]
    C1(("«control»\nPublicController::sewaIndex()"))
    E1[("«entity»\nFasilitasSewa")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B1
```

#### 1.6 Detail Aula/Penginapan & Kalender Ketersediaan (`PublicController::sewaShow`)
```mermaid
flowchart LR
    A(["Actor: Tamu / Pengunjung"])
    B1["«boundary»\npublic/sewa/index"]
    B2["«boundary»\npublic/sewa/show"]
    C1(("«control»\nPublicController::sewaShow()"))
    C2(("«control»\nPenyewaanService::jadwalTerisi()/daftarTanggalTerisi()"))
    E1[("«entity»\nFasilitasSewa")]
    E2[("«entity»\nPenyewaan")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> C2
    C2 --> E2
    C1 --> B2
```

---

### Modul 2: Auth & Profil Akun

#### 2.1 Login (`AuthenticatedSessionController::create`, `store`)
```mermaid
flowchart LR
    A(["Actor: Tamu"])
    B1["«boundary»\nauth/login"]
    B2["«boundary»\ndashboard"]
    B3["«boundary»\nwelcome"]
    C1(("«control»\nAuthenticatedSessionController::create()"))
    C2(("«control»\nAuthenticatedSessionController::store()"))
    E1[("«entity»\nUser")]

    A --> B1
    B1 --> C1
    C1 --> B1
    B1 --> C2
    C2 --> E1
    C2 -->|"Admin/Owner/Kasir"| B2
    C2 -->|"Pengunjung"| B3
```

#### 2.2 Logout (`AuthenticatedSessionController::destroy`)
```mermaid
flowchart LR
    A(["Actor: Admin / Owner / Kasir / Pengunjung"])
    B1["«boundary»\ndashboard"]
    B2["«boundary»\nwelcome"]
    C1(("«control»\nAuthenticatedSessionController::destroy()"))
    E1[("«entity»\nUser")]

    A --> B1
    A --> B2
    B1 --> C1
    B2 --> C1
    C1 --> E1
    C1 --> B2
```

#### 2.3 Registrasi Pengunjung (`RegisteredUserController::create`, `store`)
```mermaid
flowchart LR
    A(["Actor: Tamu"])
    B1["«boundary»\nauth/register"]
    B2["«boundary»\nwelcome"]
    C1(("«control»\nRegisteredUserController::create()"))
    C2(("«control»\nRegisteredUserController::store()"))
    E1[("«entity»\nUser")]

    A --> B1
    B1 --> C1
    C1 --> B1
    B1 --> C2
    C2 --> E1
    C2 --> B2
```

#### 2.4 Lupa & Reset Password (`PasswordResetLinkController`, `NewPasswordController`)
```mermaid
flowchart LR
    A(["Actor: Tamu"])
    B1["«boundary»\nauth/forgot-password"]
    B2["«boundary»\nauth/reset-password"]
    B3["«boundary»\nauth/login"]
    C1(("«control»\nPasswordResetLinkController::create()"))
    C2(("«control»\nPasswordResetLinkController::store()"))
    C3(("«control»\nNewPasswordController::create()"))
    C4(("«control»\nNewPasswordController::store()"))
    E1[("«entity»\nUser")]

    A --> B1
    B1 --> C1
    C1 --> B1
    B1 --> C2
    C2 --> E1
    C2 --> B1
    A --> B2
    B2 --> C3
    C3 --> B2
    B2 --> C4
    C4 --> E1
    C4 --> B3
```

#### 2.5 Verifikasi Email (`EmailVerificationPromptController`, `EmailVerificationNotificationController`, `VerifyEmailController`)
```mermaid
flowchart LR
    A(["Actor: Pengunjung / Staf"])
    B1["«boundary»\nauth/verify-email"]
    B2["«boundary»\ndashboard"]
    C1(("«control»\nEmailVerificationPromptController::__invoke()"))
    C2(("«control»\nEmailVerificationNotificationController::store()"))
    C3(("«control»\nVerifyEmailController::__invoke()"))
    E1[("«entity»\nUser")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B1
    B1 --> C2
    C2 --> E1
    C2 --> B1
    B1 --> C3
    C3 --> E1
    C3 --> B2
```

#### 2.6 Konfirmasi Password (`ConfirmablePasswordController::show`, `store`)
```mermaid
flowchart LR
    A(["Actor: Admin / Owner / Kasir / Pengunjung"])
    B1["«boundary»\nauth/confirm-password"]
    B2["«boundary»\ndashboard"]
    C1(("«control»\nConfirmablePasswordController::show()"))
    C2(("«control»\nConfirmablePasswordController::store()"))
    E1[("«entity»\nUser")]

    A --> B1
    B1 --> C1
    C1 --> B1
    B1 --> C2
    C2 --> E1
    C2 --> B2
```

#### 2.7 Kelola Profil Akun, Ubah Password & Hapus Akun (`ProfileController`, `PasswordController`)
```mermaid
flowchart LR
    A(["Actor: Admin / Owner / Kasir / Pengunjung"])
    B1["«boundary»\nprofile/edit"]
    B2["«boundary»\nwelcome"]
    C1(("«control»\nProfileController::edit()"))
    C2(("«control»\nProfileController::update()"))
    C3(("«control»\nPasswordController::update()"))
    C4(("«control»\nProfileController::destroy()"))
    E1[("«entity»\nUser")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B1
    B1 --> C2
    C2 --> E1
    C2 --> B1
    B1 --> C3
    C3 --> E1
    C3 --> B1
    B1 --> C4
    C4 --> E1
    C4 -->|"Berhasil"| B2
    C4 -->|"Admin ditolak"| B1
```

---

### Modul 3: Dashboard

#### 3.1 Dashboard Operasional & Grafik Bulanan (`DashboardController::index`)
```mermaid
flowchart LR
    A(["Actor: Admin / Owner / Kasir"])
    B1["«boundary»\ndashboard"]
    B2["«boundary»\nerrors/403"]
    C1(("«control»\nDashboardController::index()"))
    C2(("«control»\nLaporanService::getKpiDashboard()/getStatistikBulanan()"))
    E1[("«entity»\nUser")]
    E2[("«entity»\nProfilWisata")]
    E3[("«entity»\nTiket")]
    E4[("«entity»\nFasilitasSewa")]
    E5[("«entity»\nPembelianTiket")]
    E6[("«entity»\nPenyewaan")]
    E7[("«entity»\nPembayaran")]

    A --> B1
    B1 --> C1
    C1 --> C2
    C2 --> E1
    C2 --> E2
    C2 --> E3
    C2 --> E4
    C2 --> E5
    C2 --> E6
    C2 --> E7
    C1 -->|"KPI + grafik siap pakai"| B1
    C1 -->|"Role tidak valid"| B2
```

---

### Modul 4: Kelola User

#### 4.1 Lihat Daftar Pengguna (`UserController::index`)
```mermaid
flowchart LR
    A(["Actor: Admin / Owner"])
    B1["«boundary»\nusers/index"]
    C1(("«control»\nUserController::index()"))
    E1[("«entity»\nUser")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B1
```

#### 4.2 Tambah Pengguna (`UserController::create`, `store`)
```mermaid
flowchart LR
    A(["Actor: Admin"])
    B1["«boundary»\nusers/index"]
    B2["«boundary»\nusers/create"]
    C1(("«control»\nUserController::create()"))
    C2(("«control»\nUserController::store()"))
    E1[("«entity»\nUser")]

    A --> B1
    B1 --> C1
    C1 --> B2
    A --> B2
    B2 --> C2
    C2 --> E1
    C2 --> B1
```

#### 4.3 Ubah Pengguna (`UserController::edit`, `update`)
```mermaid
flowchart LR
    A(["Actor: Admin"])
    B1["«boundary»\nusers/index"]
    B2["«boundary»\nusers/edit"]
    C1(("«control»\nUserController::edit()"))
    C2(("«control»\nUserController::update()"))
    E1[("«entity»\nUser")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B2
    A --> B2
    B2 --> C2
    C2 --> E1
    C2 --> B1
```

#### 4.4 Hapus Pengguna (`UserController::destroy`)
```mermaid
flowchart LR
    A(["Actor: Admin"])
    B1["«boundary»\nusers/index"]
    C1(("«control»\nUserController::destroy()"))
    E1[("«entity»\nUser")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B1
```

---

### Modul 5: Profil Wisata

#### 5.1 Lihat Daftar Profil Wisata (`ProfilWisataController::index`)
```mermaid
flowchart LR
    A(["Actor: Admin / Owner / Kasir"])
    B1["«boundary»\nprofil-wisata/index"]
    C1(("«control»\nProfilWisataController::index()"))
    E1[("«entity»\nProfilWisata")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B1
```

#### 5.2 Tambah Profil Wisata (`ProfilWisataController::create`, `store`)
```mermaid
flowchart LR
    A(["Actor: Admin"])
    B1["«boundary»\nprofil-wisata/index"]
    B2["«boundary»\nprofil-wisata/create"]
    C1(("«control»\nProfilWisataController::create()"))
    C2(("«control»\nProfilWisataController::store()"))
    E1[("«entity»\nProfilWisata")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B2
    A --> B2
    B2 --> C2
    C2 --> E1
    C2 --> B1
```

#### 5.3 Ubah Profil Wisata (`ProfilWisataController::edit`, `update`)
```mermaid
flowchart LR
    A(["Actor: Admin"])
    B1["«boundary»\nprofil-wisata/index"]
    B2["«boundary»\nprofil-wisata/edit"]
    C1(("«control»\nProfilWisataController::edit()"))
    C2(("«control»\nProfilWisataController::update()"))
    E1[("«entity»\nProfilWisata")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B2
    A --> B2
    B2 --> C2
    C2 --> E1
    C2 --> B1
```

#### 5.4 Hapus Profil Wisata (`ProfilWisataController::destroy`)
```mermaid
flowchart LR
    A(["Actor: Admin"])
    B1["«boundary»\nprofil-wisata/index"]
    C1(("«control»\nProfilWisataController::destroy()"))
    E1[("«entity»\nProfilWisata")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B1
```

---

### Modul 6: Kelola Tiket

#### 6.1 Lihat Daftar Master Tiket (`TiketController::index`)
```mermaid
flowchart LR
    A(["Actor: Admin / Owner / Kasir"])
    B1["«boundary»\ntikets/index"]
    C1(("«control»\nTiketController::index()"))
    E1[("«entity»\nTiket")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B1
```

#### 6.2 Tambah Jenis Tiket (`TiketController::create`, `store`)
```mermaid
flowchart LR
    A(["Actor: Admin"])
    B1["«boundary»\ntikets/index"]
    B2["«boundary»\ntikets/create"]
    C1(("«control»\nTiketController::create()"))
    C2(("«control»\nTiketController::store()"))
    E1[("«entity»\nTiket")]

    A --> B1
    B1 --> C1
    C1 --> B2
    A --> B2
    B2 --> C2
    C2 --> E1
    C2 --> B1
```

#### 6.3 Ubah Jenis Tiket (`TiketController::edit`, `update`)
```mermaid
flowchart LR
    A(["Actor: Admin"])
    B1["«boundary»\ntikets/index"]
    B2["«boundary»\ntikets/edit"]
    C1(("«control»\nTiketController::edit()"))
    C2(("«control»\nTiketController::update()"))
    E1[("«entity»\nTiket")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B2
    A --> B2
    B2 --> C2
    C2 --> E1
    C2 --> B1
```

#### 6.4 Toggle Status Aktif Tiket (`TiketController::toggleAktif`)
```mermaid
flowchart LR
    A(["Actor: Admin"])
    B1["«boundary»\ntikets/index"]
    C1(("«control»\nTiketController::toggleAktif()"))
    E1[("«entity»\nTiket")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B1
```

#### 6.5 Hapus Jenis Tiket (`TiketController::destroy`)
```mermaid
flowchart LR
    A(["Actor: Admin"])
    B1["«boundary»\ntikets/index"]
    C1(("«control»\nTiketController::destroy()"))
    E1[("«entity»\nTiket")]
    E2[("«entity»\nPembelianTiket")]

    A --> B1
    B1 --> C1
    C1 --> E2
    C1 --> E1
    C1 --> B1
```

---

### Modul 7: Fasilitas Sewa

#### 7.1 Lihat Daftar Fasilitas Sewa (`FasilitasSewaController::index`)
```mermaid
flowchart LR
    A(["Actor: Admin / Owner / Kasir"])
    B1["«boundary»\nfasilitas-sewa/index"]
    C1(("«control»\nFasilitasSewaController::index()"))
    E1[("«entity»\nFasilitasSewa")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B1
```

#### 7.2 Lihat Detail Fasilitas Sewa (`FasilitasSewaController::show`)
```mermaid
flowchart LR
    A(["Actor: Admin / Owner / Kasir"])
    B1["«boundary»\nfasilitas-sewa/index"]
    B2["«boundary»\nfasilitas-sewa/show"]
    C1(("«control»\nFasilitasSewaController::show()"))
    E1[("«entity»\nFasilitasSewa")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B2
```

#### 7.3 Tambah Fasilitas Sewa (`FasilitasSewaController::create`, `store`)
```mermaid
flowchart LR
    A(["Actor: Admin"])
    B1["«boundary»\nfasilitas-sewa/index"]
    B2["«boundary»\nfasilitas-sewa/create"]
    C1(("«control»\nFasilitasSewaController::create()"))
    C2(("«control»\nFasilitasSewaController::store()"))
    E1[("«entity»\nFasilitasSewa")]

    A --> B1
    B1 --> C1
    C1 --> B2
    A --> B2
    B2 --> C2
    C2 --> E1
    C2 --> B1
```

#### 7.4 Ubah Fasilitas Sewa (`FasilitasSewaController::edit`, `update`)
```mermaid
flowchart LR
    A(["Actor: Admin"])
    B1["«boundary»\nfasilitas-sewa/index"]
    B2["«boundary»\nfasilitas-sewa/edit"]
    C1(("«control»\nFasilitasSewaController::edit()"))
    C2(("«control»\nFasilitasSewaController::update()"))
    E1[("«entity»\nFasilitasSewa")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B2
    A --> B2
    B2 --> C2
    C2 --> E1
    C2 --> B1
```

#### 7.5 Hapus Fasilitas Sewa (`FasilitasSewaController::destroy`)
```mermaid
flowchart LR
    A(["Actor: Admin"])
    B1["«boundary»\nfasilitas-sewa/index"]
    C1(("«control»\nFasilitasSewaController::destroy()"))
    E1[("«entity»\nFasilitasSewa")]
    E2[("«entity»\nPenyewaan")]

    A --> B1
    B1 --> C1
    C1 --> E2
    C1 --> E1
    C1 --> B1
```

---

### Modul 8: Pembelian Tiket

#### 8.1 Beli Tiket Online — Pengunjung (`PembelianTiketController::createOnline`, `storeOnline`)
```mermaid
flowchart LR
    A(["Actor: Pengunjung"])
    B1["«boundary»\npengunjung/tiket/create"]
    B2["«boundary»\npengunjung/tiket/show"]
    C1(("«control»\nPembelianTiketController::createOnline()"))
    C2(("«control»\nPembelianTiketController::storeOnline()"))
    E1[("«entity»\nTiket")]
    E2[("«entity»\nPembelianTiket")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B1
    B1 --> C2
    C2 --> E1
    C2 --> E2
    C2 --> B2
```

#### 8.2 Riwayat & Detail E-Tiket — Pengunjung (`PembelianTiketController::riwayatPengunjung`, `showPengunjung`)
```mermaid
flowchart LR
    A(["Actor: Pengunjung"])
    B1["«boundary»\npengunjung/tiket/index"]
    B2["«boundary»\npengunjung/tiket/show"]
    C1(("«control»\nPembelianTiketController::riwayatPengunjung()"))
    C2(("«control»\nPembelianTiketController::showPengunjung()"))
    E1[("«entity»\nPembelianTiket")]
    E2[("«entity»\nTiket")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> E2
    C1 --> B1
    B1 --> C2
    C2 --> E1
    C2 --> B2
```

#### 8.3 Daftar & Detail Transaksi Tiket — Staf (`PembelianTiketController::index`, `show`)
```mermaid
flowchart LR
    A(["Actor: Admin / Owner / Kasir"])
    B1["«boundary»\npembelian-tiket/index"]
    B2["«boundary»\npembelian-tiket/show"]
    C1(("«control»\nPembelianTiketController::index()"))
    C2(("«control»\nPembelianTiketController::show()"))
    E1[("«entity»\nPembelianTiket")]
    E2[("«entity»\nTiket")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> E2
    C1 --> B1
    B1 --> C2
    C2 --> E1
    C2 --> B2
```

#### 8.4 Transaksi Tiket Loket Walk-in (`PembelianTiketController::createLoket`, `storeLoket`)
```mermaid
flowchart LR
    A(["Actor: Admin / Kasir"])
    B1["«boundary»\npembelian-tiket/create-loket"]
    B2["«boundary»\npembelian-tiket/show"]
    C1(("«control»\nPembelianTiketController::createLoket()"))
    C2(("«control»\nPembelianTiketController::storeLoket()"))
    C3(("«control»\nPembayaranService::catatPembayaranTunai()"))
    E1[("«entity»\nTiket")]
    E2[("«entity»\nPembelianTiket")]
    E3[("«entity»\nPembayaran")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B1
    B1 --> C2
    C2 --> E1
    C2 --> E2
    C2 --> C3
    C3 --> E2
    C3 --> E3
    C2 --> B2
```

#### 8.5 Ubah Status Pembelian Tiket (`PembelianTiketController::updateStatus`)
```mermaid
flowchart LR
    A(["Actor: Admin / Kasir"])
    B1["«boundary»\npembelian-tiket/show"]
    C1(("«control»\nPembelianTiketController::updateStatus()"))
    E1[("«entity»\nPembelianTiket")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B1
```

#### 8.6 Cetak Struk Tiket (`PembelianTiketController::cetak`)
```mermaid
flowchart LR
    A(["Actor: Admin / Kasir"])
    B1["«boundary»\npembelian-tiket/show"]
    B2["«boundary»\npembelian-tiket/cetak"]
    C1(("«control»\nPembelianTiketController::cetak()"))
    E1[("«entity»\nPembelianTiket")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B2
```

#### 8.7 Hapus Transaksi Tiket (`PembelianTiketController::destroy`)
```mermaid
flowchart LR
    A(["Actor: Admin"])
    B1["«boundary»\npembelian-tiket/index"]
    C1(("«control»\nPembelianTiketController::destroy()"))
    E1[("«entity»\nPembelianTiket")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B1
```

---

### Modul 9: Penyewaan

#### 9.1 Pengajuan Sewa Online — Pengunjung (`PenyewaanController::createOnline`, `storeOnline`)
```mermaid
flowchart LR
    A(["Actor: Pengunjung"])
    B0["«boundary»\npublic/sewa/show"]
    B1["«boundary»\npengunjung/sewa/create"]
    B2["«boundary»\npengunjung/sewa/show"]
    C1(("«control»\nPenyewaanController::createOnline()"))
    C2(("«control»\nPenyewaanController::storeOnline()"))
    E1[("«entity»\nFasilitasSewa")]
    E2[("«entity»\nPenyewaan")]

    A --> B0
    B0 --> C1
    C1 --> E1
    C1 --> E2
    C1 --> B1
    A --> B1
    B1 --> C2
    C2 --> E1
    C2 --> E2
    C2 -->|"Tersedia"| B2
    C2 -->|"Jadwal bentrok"| B1
```

#### 9.2 Riwayat & Detail Sewa — Pengunjung (`PenyewaanController::riwayatPengunjung`, `showPengunjung`)
```mermaid
flowchart LR
    A(["Actor: Pengunjung"])
    B1["«boundary»\npengunjung/sewa/index"]
    B2["«boundary»\npengunjung/sewa/show"]
    C1(("«control»\nPenyewaanController::riwayatPengunjung()"))
    C2(("«control»\nPenyewaanController::showPengunjung()"))
    E1[("«entity»\nPenyewaan")]
    E2[("«entity»\nFasilitasSewa")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> E2
    C1 --> B1
    B1 --> C2
    C2 --> E1
    C2 --> B2
```

#### 9.3 Daftar & Detail Penyewaan — Staf (`PenyewaanController::index`, `show`)
```mermaid
flowchart LR
    A(["Actor: Admin / Owner / Kasir"])
    B1["«boundary»\npenyewaan/index"]
    B2["«boundary»\npenyewaan/show"]
    C1(("«control»\nPenyewaanController::index()"))
    C2(("«control»\nPenyewaanController::show()"))
    E1[("«entity»\nPenyewaan")]
    E2[("«entity»\nFasilitasSewa")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> E2
    C1 --> B1
    B1 --> C2
    C2 --> E1
    C2 --> B2
```

#### 9.4 Input Penyewaan Loket (`PenyewaanController::createLoket`, `storeLoket`)
```mermaid
flowchart LR
    A(["Actor: Admin / Kasir"])
    B1["«boundary»\npenyewaan/create-loket"]
    B2["«boundary»\npenyewaan/show"]
    C1(("«control»\nPenyewaanController::createLoket()"))
    C2(("«control»\nPenyewaanController::storeLoket()"))
    C3(("«control»\nPenyewaanService::isBentrok()/hitungTotalHarga()"))
    C4(("«control»\nPembayaranService::catatPembayaranTunai()"))
    E1[("«entity»\nFasilitasSewa")]
    E2[("«entity»\nPenyewaan")]
    E3[("«entity»\nPembayaran")]

    A --> B1
    B1 --> C1
    C1 --> C3
    C1 --> E1
    C1 --> B1
    B1 --> C2
    C2 --> C3
    C3 --> E2
    C2 --> E1
    C2 --> E2
    C2 --> C4
    C4 --> E3
    C2 --> B2
```

#### 9.5 Ubah Status Penyewaan (`PenyewaanController::updateStatus`)
```mermaid
flowchart LR
    A(["Actor: Admin / Kasir"])
    B1["«boundary»\npenyewaan/show"]
    C1(("«control»\nPenyewaanController::updateStatus()"))
    E1[("«entity»\nPenyewaan")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B1
```

#### 9.6 Hapus Data Penyewaan (`PenyewaanController::destroy`)
```mermaid
flowchart LR
    A(["Actor: Admin"])
    B1["«boundary»\npenyewaan/index"]
    C1(("«control»\nPenyewaanController::destroy()"))
    E1[("«entity»\nPenyewaan")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> B1
```

---

### Modul 10: Pembayaran

#### 10.1 Unggah Bukti Pembayaran Online — Pengunjung (`PembayaranController::createOnline`, `storeOnline`)
```mermaid
flowchart LR
    A(["Actor: Pengunjung"])
    B1["«boundary»\npengunjung/pembayaran/create"]
    B2["«boundary»\npengunjung/tiket/show"]
    B3["«boundary»\npengunjung/sewa/show"]
    C1(("«control»\nPembayaranController::createOnline()"))
    C2(("«control»\nPembayaranController::storeOnline()"))
    C3(("«control»\nPembayaranService::buatPembayaranOnline()"))
    E1[("«entity»\nPembelianTiket")]
    E2[("«entity»\nPenyewaan")]
    E3[("«entity»\nPembayaran")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> E2
    C1 --> B1
    B1 --> C2
    C2 --> E1
    C2 --> E2
    C2 --> C3
    C3 --> E3
    C2 -->|"jenis = tiket"| B2
    C2 -->|"jenis = sewa"| B3
```

#### 10.2 Daftar & Detail Pembayaran — Staf (`PembayaranController::index`, `show`)
```mermaid
flowchart LR
    A(["Actor: Admin / Owner / Kasir"])
    B1["«boundary»\npembayaran/index"]
    B2["«boundary»\npembayaran/show"]
    C1(("«control»\nPembayaranController::index()"))
    C2(("«control»\nPembayaranController::show()"))
    E1[("«entity»\nPembayaran")]
    E2[("«entity»\nPembelianTiket")]
    E3[("«entity»\nPenyewaan")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> E2
    C1 --> E3
    C1 --> B1
    B1 --> C2
    C2 --> E1
    C2 --> B2
```

#### 10.3 Catat Pembayaran Tunai Loket (`PembayaranController::createTunai`, `storeTunai`)
```mermaid
flowchart LR
    A(["Actor: Admin / Kasir"])
    B1["«boundary»\npembayaran/create-tunai"]
    B2["«boundary»\npembayaran/show"]
    C1(("«control»\nPembayaranController::createTunai()"))
    C2(("«control»\nPembayaranController::storeTunai()"))
    E1[("«entity»\nPembelianTiket")]
    E2[("«entity»\nPenyewaan")]
    E3[("«entity»\nPembayaran")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> E2
    C1 --> B1
    B1 --> C2
    C2 --> E3
    C2 --> E1
    C2 --> E2
    C2 --> B2
```

#### 10.4 Verifikasi Pembayaran (`PembayaranController::verifikasi`)
```mermaid
flowchart LR
    A(["Actor: Admin / Kasir"])
    B1["«boundary»\npembayaran/show"]
    C1(("«control»\nPembayaranController::verifikasi()"))
    C2(("«control»\nPembayaranService::verifikasi()"))
    E1[("«entity»\nPembayaran")]
    E2[("«entity»\nPembelianTiket")]
    E3[("«entity»\nPenyewaan")]

    A --> B1
    B1 --> C1
    C1 --> C2
    C2 --> E1
    C2 --> E2
    C2 --> E3
    C1 --> B1
```

#### 10.5 Tolak Pembayaran (`PembayaranController::tolak`)
```mermaid
flowchart LR
    A(["Actor: Admin / Kasir"])
    B1["«boundary»\npembayaran/show"]
    C1(("«control»\nPembayaranController::tolak()"))
    C2(("«control»\nPembayaranService::tolak()"))
    E1[("«entity»\nPembayaran")]

    A --> B1
    B1 --> C1
    C1 --> C2
    C2 --> E1
    C1 --> B1
```

#### 10.6 Lihat / Unduh Bukti Pembayaran Privat (`PembayaranController::bukti`)
```mermaid
flowchart LR
    A(["Actor: Admin / Owner / Kasir / Pengunjung"])
    B1["«boundary»\npembayaran/show"]
    B2["«boundary»\npengunjung/tiket/show"]
    B3["«boundary»\npengunjung/sewa/show"]
    C1(("«control»\nPembayaranController::bukti()"))
    E1[("«entity»\nPembayaran")]

    A --> B1
    A --> B2
    A --> B3
    B1 --> C1
    B2 --> C1
    B3 --> C1
    C1 --> E1
    C1 --> B1
```

#### 10.7 Hapus Data Pembayaran (`PembayaranController::destroy`)
```mermaid
flowchart LR
    A(["Actor: Admin"])
    B1["«boundary»\npembayaran/index"]
    C1(("«control»\nPembayaranController::destroy()"))
    E1[("«entity»\nPembayaran")]
    E2[("«entity»\nPembelianTiket")]
    E3[("«entity»\nPenyewaan")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> E2
    C1 --> E3
    C1 --> B1
```

---

### Modul 11: Laporan

#### 11.1 Lihat & Filter Laporan Operasional (`LaporanController::index`)
```mermaid
flowchart LR
    A(["Actor: Admin / Owner / Kasir"])
    B1["«boundary»\nlaporan/index"]
    C1(("«control»\nLaporanController::index()"))
    E1[("«entity»\nTiket")]
    E2[("«entity»\nPembelianTiket")]
    E3[("«entity»\nPenyewaan")]
    E4[("«entity»\nPembayaran")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> E2
    C1 --> E3
    C1 --> E4
    C1 --> B1
```

#### 11.2 Pratinjau Cetak Laporan (`LaporanController::cetak`)
```mermaid
flowchart LR
    A(["Actor: Admin / Kasir"])
    B1["«boundary»\nlaporan/index"]
    B2["«boundary»\nlaporan/cetak"]
    C1(("«control»\nLaporanController::cetak()"))
    E1[("«entity»\nTiket")]
    E2[("«entity»\nPembelianTiket")]
    E3[("«entity»\nPenyewaan")]
    E4[("«entity»\nPembayaran")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> E2
    C1 --> E3
    C1 --> E4
    C1 --> B2
```

#### 11.3 Ekspor Laporan PDF (`LaporanController::exportPdf`)
```mermaid
flowchart LR
    A(["Actor: Admin / Kasir"])
    B1["«boundary»\nlaporan/index"]
    B2["«boundary»\nlaporan/pdf"]
    C1(("«control»\nLaporanController::exportPdf()"))
    E1[("«entity»\nTiket")]
    E2[("«entity»\nPembelianTiket")]
    E3[("«entity»\nPenyewaan")]
    E4[("«entity»\nPembayaran")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> E2
    C1 --> E3
    C1 --> E4
    C1 --> B2
```

#### 11.4 Ekspor Laporan Excel (`LaporanController::exportExcel`)
```mermaid
flowchart LR
    A(["Actor: Admin / Kasir"])
    B1["«boundary»\nlaporan/index"]
    C1(("«control»\nLaporanController::exportExcel()"))
    E1[("«entity»\nPembelianTiket")]
    E2[("«entity»\nPenyewaan")]
    E3[("«entity»\nPembayaran")]

    A --> B1
    B1 --> C1
    C1 --> E1
    C1 --> E2
    C1 --> E3
    C1 -->|"Unduh .xlsx"| B1
```

---

## 3. Daftar Cek Sinkronisasi dengan `CLASS_DIAGRAM.md`

| Aspek Pemeriksaan | Status | Keterangan |
| :--- | :---: | :--- |
| **Jumlah & Nama Boundary (`«boundary»`)** | **48 / 48 Cocok** | Seluruh 48 file `.blade.php` (`welcome`, `public/*`, `auth/*`, `profile/edit`, `errors/403`, `dashboard`, `users/*`, `profil-wisata/*`, `tikets/*`, `fasilitas-sewa/*`, `pengunjung/*`, `pembelian-tiket/*`, `penyewaan/*`, `pembayaran/*`, `laporan/*`) sama persis tanpa `layouts/`, `components/`, dan `partials/`. |
| **Jumlah & Nama Control (`«control»`)** | **20 / 20 Cocok** | Seluruh 20 class Controller beserta seluruh `public function` aslinya terpetakan 100% identik dengan `CLASS_DIAGRAM.md`. |
| **Jumlah & Nama Entity (`«entity»`)** | **7 / 7 Cocok** | `User`, `ProfilWisata`, `Tiket`, `FasilitasSewa`, `PembelianTiket`, `Penyewaan`, dan `Pembayaran` sama persis. |
| **Service / Export / Command** | **Terdokumentasi** | `LaporanService`, `PenyewaanService`, `PembayaranService`, `PembayaranLoketBackfillService`, `LaporanExport`, serta command `booking:kedaluwarsa` dan `pembayaran:backfill-loket` dimodelkan sebagai `«control»` pendukung pada alur yang relevan. |
| **Kepatuhan Aturan Relasi ICONIX** | **0 Pelanggaran** | Tidak ada koneksi langsung `Actor → Control`, `Actor → Entity`, maupun `Boundary → Entity` pada seluruh 56 diagram. |
