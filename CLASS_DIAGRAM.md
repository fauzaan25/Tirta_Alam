# Class Diagram — Sistem Informasi Taman Wisata Tirta Alam

Dokumen ini disusun berdasarkan pemindaian langsung terhadap kode asli proyek Laravel (`resources/views/`, `app/Http/Controllers/`, `app/Models/`, `app/Services/`, `app/Exports/`, `app/Policies/`, `app/Console/Commands/`, `app/Enums/`, `database/migrations/`, `routes/web.php`, `routes/auth.php`, dan `routes/console.php`) dengan arsitektur **MVC + Service Layer** (`<<boundary>>` View → `<<control>>` Controller → `<<service>>` Service/Export/Command → `<<entity>>` Model), dilengkapi Policy, FormRequest, Enum, dan morph map.

---

## Ringkasan Statistik Pemindaian

| Komponen | Jumlah | Cakupan |
| :--- | :---: | :--- |
| **View (`<<boundary>>`)** | **48 file** | Seluruh halaman `.blade.php` di `resources/views/` (mengecualikan `layouts/`, `components/`, dan `partials/`; termasuk `errors/403`) |
| **Controller (`<<control>>`)** | **20 class** | 10 Controller modul utama + 9 Controller `Auth/*` + 1 `ProfileController` (mengecualikan abstract `Controller.php`) |
| **Model (`<<entity>>`)** | **7 class** | `User`, `ProfilWisata`, `Tiket`, `FasilitasSewa`, `PembelianTiket`, `Penyewaan`, `Pembayaran` |
| **Service (`<<service>>`)** | **4 class** | `LaporanService`, `PembayaranService`, `PenyewaanService`, `PembayaranLoketBackfillService` |
| **Export** | **1 class** | `App\Exports\LaporanExport` (Maatwebsite Excel: `FromArray`, `WithHeadings`, `WithTitle`, `WithStyles`, `ShouldAutoSize`; PDF via barryvdh/laravel-dompdf) |
| **Policy** | **7 class** | `UserPolicy`, `PembayaranPolicy`, `PembelianTiketPolicy`, `PenyewaanPolicy`, `TiketPolicy`, `FasilitasSewaPolicy`, `ProfilWisataPolicy` |
| **Artisan Command** | **2 class** | `booking:kedaluwarsa` (`BatalkanBookingKedaluwarsaCommand`), `pembayaran:backfill-loket` (`BackfillPembayaranLoketCommand`) |
| **Enum** | **1 enum** | `App\Enums\Role` (`admin`, `owner`, `kasir`, `pengunjung`) |
| **Form Request** | **19 class** | Validasi per aksi (termasuk `Store*`, `Update*`, `UpdateStatus*`, `Verifikasi/TolakPembayaranRequest`, auth/profile requests) |
| **Modul Fungsional** | **11 modul** | Publik, Auth (+ Profil Akun), Dashboard, User, Profil Wisata, Tiket, Fasilitas Sewa, Pembelian Tiket, Penyewaan, Pembayaran, Laporan |

---

## 1. Ringkasan Pemetaan MVC per Modul

| No | Modul | File View (`<<boundary>>`) | Controller (`<<control>>`) & `public function` | Model (`<<entity>>`) — `$fillable` & `public function` |
| :---: | :--- | :--- | :--- | :--- |
| 1 | **Publik** | `welcome`<br>`public/informasi`<br>`public/fasilitas`<br>`public/tiket`<br>`public/sewa/index`<br>`public/sewa/show` | **`PublicController`**<br>• `index(): View`<br>• `informasi(): View`<br>• `fasilitas(): View`<br>• `tiketInfo(): View`<br>• `sewaIndex(Request $request): View`<br>• `sewaShow(FasilitasSewa $fasilitasSewa, PenyewaanService $penyewaanService): View` *(mengambil jadwal/tanggal terisi via `PenyewaanService`)* | **`ProfilWisata`**<br>*Atribut:* `judul`, `isi`, `kategori`, `gambar`, `urutan`<br>*Method:* `scopeKategori()`<br><br>**`Tiket`**<br>*Atribut:* `nama_tiket`, `harga`, `keterangan`, `aktif`<br>*Method:* `scopeAktif()`, `pembelianTikets()`<br><br>**`FasilitasSewa`**<br>*Atribut:* `jenis`, `nama`, `fasilitas`, `harga`, `status_ketersediaan`<br>*Method:* `scopeTersedia()`, `scopeJenis()`, `penyewaans()`<br><br>**`Penyewaan`** *(cek jadwal kalender pada `sewaShow`)*<br>*Atribut:* `kode_sewa`, `user_id`, `fasilitas_sewa_id`, `nama_penyewa`, `no_telepon`, `tanggal_mulai`, `tanggal_selesai`, `total_harga`, `sumber`, `status`, `dibuat_oleh`<br>*Method:* `generateKodeSewa()`, `transisiDiizinkan()`, `opsiStatusUntuk()`, `buatDenganKodeUnik()`, `getJumlahHariAttribute()`, `getStatusLabelAttribute()`, `user()`, `petugasKasir()`, `fasilitasSewa()`, `pembayarans()`, `pembayaran()`, `scopeStatus()`, `scopeSumber()`, `scopeBentrok()`<br><br>**`PenyewaanService`** (`<<service>>`)<br>*Method:* `isBentrok()`, `hitungJumlahHari()`, `hitungTotalHarga()`, `jadwalTerisi()`, `daftarTanggalTerisi()` |
| 2 | **Auth & Profil Akun** | `auth/login`<br>`auth/register`<br>`auth/forgot-password`<br>`auth/reset-password`<br>`auth/confirm-password`<br>`auth/verify-email`<br>`profile/edit`<br>`errors/403` | **`AuthenticatedSessionController`**<br>• `create(): View`<br>• `store(LoginRequest $request): RedirectResponse`<br>• `destroy(Request $request): RedirectResponse`<br><br>**`RegisteredUserController`**<br>• `create(): View`<br>• `store(Request $request): RedirectResponse`<br><br>**`PasswordResetLinkController`**<br>• `create(): View`<br>• `store(Request $request): RedirectResponse`<br><br>**`NewPasswordController`**<br>• `create(Request $request): View`<br>• `store(Request $request): RedirectResponse`<br><br>**`ConfirmablePasswordController`**<br>• `show(): View`<br>• `store(Request $request): RedirectResponse`<br><br>**`EmailVerificationPromptController`**<br>• `__invoke(Request $request): RedirectResponse\|View`<br><br>**`VerifyEmailController`**<br>• `__invoke(EmailVerificationRequest $request): RedirectResponse`<br><br>**`EmailVerificationNotificationController`**<br>• `store(Request $request): RedirectResponse`<br><br>**`PasswordController`**<br>• `update(Request $request): RedirectResponse`<br><br>**`ProfileController`**<br>• `edit(Request $request): View`<br>• `update(ProfileUpdateRequest $request): RedirectResponse`<br>• `destroy(Request $request): RedirectResponse` | **`User`**<br>*Atribut:* `nama`, `email`, `no_telepon`, `password`, `role`<br>*Method:* `getNameAttribute()`, `setNameAttribute()`, `isAdmin()`, `isOwner()`, `isKasir()`, `isPengunjung()`, `pembelianTikets()`, `penyewaans()`, `transaksiTiketKasir()`, `transaksiSewaKasir()`, `verifikasiPembayaran()` |
| 3 | **Dashboard** | `dashboard` | **`DashboardController`** *(inject `LaporanService`)*<br>• `index(Request $request): View` → memanggil `LaporanService::getKpiDashboard($user)` + `getStatistikBulanan($tahun)`; Blade hanya merender data (`$kpi`, `$statistikBulanan`) tanpa query model langsung | **`LaporanService`** (`<<service>>`)<br>*Konstanta:* `STATUS_TIKET_PENDAPATAN`, `STATUS_SEWA_PENDAPATAN`, `JENIS_LIST`<br>*Method:* `normalisasiFilter()`, `opsiStatus()`, `getRingkasan()`, `getDataLaporan()`, `getDataUntukEkspor()`, `getStatistikBulanan()`, `getKpiDashboard()`, `dataPengunjungPerTanggal()`<br><br>**`User`**, **`ProfilWisata`**, **`Tiket`**, **`FasilitasSewa`**, **`PembelianTiket`**, **`Penyewaan`**, **`Pembayaran`** *(dibaca oleh LaporanService untuk KPI/grafik)* |
| 4 | **User** | `users/index`<br>`users/create`<br>`users/edit` | **`UserController`**<br>• `index(Request $request): View` *(pencarian LIKE di-escape via `polaLikeAman`)*<br>• `create(): View`<br>• `store(StoreUserRequest $request): RedirectResponse`<br>• `edit(User $user): View`<br>• `update(UpdateUserRequest $request, User $user): RedirectResponse` *(blok self role-change, blok demosi/penghapusan admin terakhir, transaksi + lock)*<br>• `destroy(User $user): RedirectResponse` *(blok self-delete & admin terakhir)* | **`User`**<br>*Atribut:* `nama`, `email`, `no_telepon`, `password`, `role`<br>*Method:* `getNameAttribute()`, `setNameAttribute()`, `isAdmin()`, `isOwner()`, `isKasir()`, `isPengunjung()`, `isLastAdmin()`, `jumlahBookingMenunggu()`, `pembelianTikets()`, `penyewaans()`, `transaksiTiketKasir()`, `transaksiSewaKasir()`, `verifikasiPembayaran()`<br><br>**`UserPolicy`**: `viewAny/view/create/update` + `delete` (false untuk diri sendiri & admin terakhir)<br>**`Role` enum**: `Admin/Owner/Kasir/Pengunjung`, `values()`, `label()` |
| 5 | **Profil Wisata** | `profil-wisata/index`<br>`profil-wisata/create`<br>`profil-wisata/edit` | **`ProfilWisataController`**<br>• `index(Request $request): View`<br>• `create(): View`<br>• `store(StoreProfilWisataRequest $request): RedirectResponse`<br>• `edit(ProfilWisata $profilWisata): View`<br>• `update(UpdateProfilWisataRequest $request, ProfilWisata $profilWisata): RedirectResponse`<br>• `destroy(ProfilWisata $profilWisata): RedirectResponse` | **`ProfilWisata`**<br>*Atribut:* `judul`, `isi`, `kategori`, `gambar`, `urutan`<br>*Method:* `scopeKategori()` |
| 6 | **Tiket** | `tikets/index`<br>`tikets/create`<br>`tikets/edit` | **`TiketController`**<br>• `index(Request $request): View`<br>• `create(): View`<br>• `store(StoreTiketRequest $request): RedirectResponse`<br>• `edit(Tiket $tiket): View`<br>• `update(UpdateTiketRequest $request, Tiket $tiket): RedirectResponse`<br>• `toggleAktif(Tiket $tiket): RedirectResponse`<br>• `destroy(Tiket $tiket): RedirectResponse` | **`Tiket`**<br>*Atribut:* `nama_tiket`, `harga`, `keterangan`, `aktif`<br>*Method:* `scopeAktif()`, `pembelianTikets()` |
| 7 | **Fasilitas Sewa** | `fasilitas-sewa/index`<br>`fasilitas-sewa/show`<br>`fasilitas-sewa/create`<br>`fasilitas-sewa/edit` | **`FasilitasSewaController`**<br>• `index(Request $request): View` *(pencarian LIKE di-escape)*<br>• `show(FasilitasSewa $fasilitasSewa): View`<br>• `create(): View`<br>• `store(StoreFasilitasSewaRequest $request): RedirectResponse`<br>• `edit(FasilitasSewa $fasilitasSewa): View`<br>• `update(UpdateFasilitasSewaRequest $request, FasilitasSewa $fasilitasSewa): RedirectResponse`<br>• `destroy(FasilitasSewa $fasilitasSewa): RedirectResponse` | **`FasilitasSewa`**<br>*Atribut:* `jenis`, `nama`, `fasilitas`, `harga`, `status_ketersediaan`<br>*Method:* `scopeTersedia()`, `scopeJenis()`, `penyewaans()`<br><br>**`FasilitasSewaPolicy`** |
| 8 | **Pembelian Tiket** | `pengunjung/tiket/create`<br>`pengunjung/tiket/index`<br>`pengunjung/tiket/show`<br>`pembelian-tiket/index`<br>`pembelian-tiket/create-loket`<br>`pembelian-tiket/show`<br>`pembelian-tiket/cetak` | **`PembelianTiketController`** *(inject `PembayaranService`; throttle POST online/loket)*<br>• `riwayatPengunjung(Request $request): View`<br>• `createOnline(Request $request): View`<br>• `storeOnline(StorePembelianTiketOnlineRequest $request): RedirectResponse` *(blok >3 booking menunggu gabungan; tiket gratis langsung `terverifikasi` tanpa pembayaran; `buatDenganKodeUnik` + retry unique)*<br>• `showPengunjung(PembelianTiket $pembelianTiket): View`<br>• `index(Request $request): View`<br>• `createLoket(): View`<br>• `storeLoket(StorePembelianTiketLoketRequest $request): RedirectResponse` *(DB transaction: buat tiket `menunggu` lalu `PembayaranService::catatPembayaranTunai`)*<br>• `show(PembelianTiket $pembelianTiket): View` *(opsi status difilter peta transisi)*<br>• `updateStatus(UpdateStatusPembelianTiketRequest $request, PembelianTiket $pembelianTiket): RedirectResponse` *(otorisasi + validasi transisi dalam transaksi + lock; status lunas tidak lewat form manual)*<br>• `cetak(PembelianTiket $pembelianTiket): View`<br>• `destroy(PembelianTiket $pembelianTiket): RedirectResponse` *(admin; hapus pembayaran + file bukti via `PembayaranService::hapusUntukTransaksi`, lalu hapus transaksi)* | **`PembelianTiket`**<br>*Atribut:* `kode_tiket`, `user_id`, `nama_pembeli`, `tiket_id`, `jumlah`, `total_harga`, `tanggal_kunjungan`, `sumber`, `status`, `dibuat_oleh`<br>*Konstanta:* `STATUS_TRANSITIONS` (`menunggu→dibatalkan`, `terverifikasi→selesai/dibatalkan`, terminal: `selesai/dibatalkan`)<br>*Method:* `generateKodeTiket()`, `transisiDiizinkan()`, `opsiStatusUntuk()`, `buatDenganKodeUnik()`, `getStatusLabelAttribute()`, `user()`, `petugasKasir()`, `tiket()`, `pembayarans()`, `pembayaran()`, `scopeStatus()`, `scopeSumber()`, `scopePeriode()`<br><br>**`Tiket`**, **`PembayaranService`**, **`PembelianTiketPolicy`** |
| 9 | **Penyewaan** | `pengunjung/sewa/create`<br>`pengunjung/sewa/index`<br>`pengunjung/sewa/show`<br>`penyewaan/index`<br>`penyewaan/create-loket`<br>`penyewaan/show` | **`PenyewaanController`** *(inject `PenyewaanService`, `PembayaranService`; throttle POST online/loket)*<br>• `riwayatPengunjung(Request $request): View`<br>• `createOnline(FasilitasSewa $fasilitasSewa): View\|RedirectResponse` *(jadwal via `PenyewaanService`)*<br>• `storeOnline(StorePenyewaanOnlineRequest $request, FasilitasSewa $fasilitasSewa): RedirectResponse` *(blok >3 booking menunggu; lock `FasilitasSewa` + cek bentrok/tersedia di dalam transaksi; `buatDenganKodeUnik`)*<br>• `showPengunjung(Penyewaan $penyewaan): View`<br>• `index(Request $request): View`<br>• `createLoket(Request $request): View`<br>• `storeLoket(StorePenyewaanLoketRequest $request): RedirectResponse` *(lock + cek bentrok di transaksi; buat `menunggu` lalu `catatPembayaranTunai`)*<br>• `show(Penyewaan $penyewaan): View` *(opsi status difilter peta transisi)*<br>• `updateStatus(UpdateStatusPenyewaanRequest $request, Penyewaan $penyewaan): RedirectResponse` *(otorisasi + validasi transisi + lock; tanpa reaktivasi bentrok)*<br>• `destroy(Penyewaan $penyewaan): RedirectResponse` *(admin; hapus pembayaran + file bukti, lalu hapus transaksi)* | **`Penyewaan`**<br>*Atribut:* `kode_sewa`, `user_id`, `fasilitas_sewa_id`, `nama_penyewa`, `no_telepon`, `tanggal_mulai`, `tanggal_selesai`, `total_harga`, `sumber`, `status`, `dibuat_oleh`<br>*Konstanta:* `STATUS_TRANSITIONS` (`menunggu→dibatalkan`, `terkonfirmasi→selesai/dibatalkan`, terminal: `selesai/dibatalkan`)<br>*Method:* `generateKodeSewa()`, `transisiDiizinkan()`, `opsiStatusUntuk()`, `buatDenganKodeUnik()`, `getJumlahHariAttribute()`, `getStatusLabelAttribute()`, `user()`, `petugasKasir()`, `fasilitasSewa()`, `pembayarans()`, `pembayaran()`, `scopeStatus()`, `scopeSumber()`, `scopeBentrok()`<br><br>**`FasilitasSewa`**, **`PenyewaanService`**, **`PembayaranService`**, **`PenyewaanPolicy`** |
| 10 | **Pembayaran** | `pengunjung/pembayaran/create`<br>`pembayaran/index`<br>`pembayaran/create-tunai`<br>`pembayaran/show` | **`PembayaranController`** *(inject `PembayaranService`; throttle upload bukti)*<br>• `createOnline(string $jenis, int $id): View\|RedirectResponse`<br>• `storeOnline(StorePembayaranOnlineRequest $request, string $jenis, int $id): RedirectResponse` *(blok jika sudah ada pembayaran menunggu/diverifikasi; hapus file orphan saat gagal)*<br>• `index(Request $request): View` *(pencarian escaped LIKE + `whereIn payable_type` alias/FQCN)*<br>• `createTunai(Request $request): View`<br>• `storeTunai(StorePembayaranTunaiRequest $request): RedirectResponse`<br>• `show(Pembayaran $pembayaran): View`<br>• `verifikasi(VerifikasiPembayaranRequest $request, Pembayaran $pembayaran): RedirectResponse` *(sinkron status payable via service)*<br>• `tolak(TolakPembayaranRequest $request, Pembayaran $pembayaran): RedirectResponse`<br>• `bukti(Pembayaran $pembayaran): StreamedResponse` *(disk `local` privat, Policy `view`)*<br>• `destroy(Pembayaran $pembayaran): RedirectResponse` *(admin saja; tolak hapus status `diverifikasi` sebelum/bersamaan guard policy; file bukti ikut dihapus)* | **`Pembayaran`**<br>*Atribut:* `payable_type`, `payable_id`, `metode`, `jumlah`, `tanggal_bayar`, `bukti_pembayaran`, `status`, `catatan`, `diverifikasi_oleh`<br>*Method:* `getStatusLabelAttribute()`, `getMetodeLabelAttribute()`, `getJenisTransaksiAttribute()`, `getKodeTransaksiAttribute()`, `getNamaPelangganAttribute()`, `getIsPdfAttribute()`, `payable()`, `petugasVerifikasi()`, `scopeStatus()`, `scopeMetode()`, `queryUntukPayable()`<br><br>**`PembelianTiket`**, **`Penyewaan`** *(relasi polimorfik `payable`, morph map alias `tiket`/`sewa` + fallback FQCN lama)*<br>**`PembayaranService`**, **`PembayaranPolicy`** |
| 11 | **Laporan** | `laporan/index`<br>`laporan/cetak`<br>`laporan/pdf` | **`LaporanController`** *(inject `LaporanService`; owner read-only, admin/kasir cetak & ekspor)*<br>• `index(Request $request): View`<br>• `cetak(Request $request): View`<br>• `exportPdf(Request $request): Response` *(DomPDF)*<br>• `exportExcel(Request $request): BinaryFileResponse` *(Maatwebsite Excel `LaporanExport`)* | **`LaporanService`** (`<<service>>`) — sumber tunggal filter/ringkasan/data ekspor/rekap pengunjung SQL<br>**`LaporanExport`** (`<<service>>` / export) — `FromArray, WithHeadings, WithTitle, WithStyles, ShouldAutoSize`<br>**`Tiket`**, **`PembelianTiket`**, **`Penyewaan`**, **`Pembayaran`** |

---

## 2. Diagram Class Mermaid (MVC + Service Layer)

Agar setiap diagram mudah dibaca, tidak bertumpuk, dan siap direferensikan ke StarUML / draw.io, diagram dibagi menjadi **Diagram Relasi Antar-Entity (Model)** dan **11 Diagram MVC per Modul**. Layanan/Export (`<<service>>`) digambar di modul yang relevan; Policy/FormRequest/Enum/Command diringkas pada catatan sinkronisasi karena merupakan pengawal lintas-modul.

### 2.0 Relasi Antar-Model (`<<entity>>`)

```mermaid
classDiagram
    class User {
        <<entity>>
        +string nama
        +string email
        +string no_telepon
        +string password
        +enum role
        +getNameAttribute() string
        +setNameAttribute(value) void
        +isAdmin() bool
        +isOwner() bool
        +isKasir() bool
        +isPengunjung() bool
        +pembelianTikets() HasMany
        +penyewaans() HasMany
        +transaksiTiketKasir() HasMany
        +transaksiSewaKasir() HasMany
        +verifikasiPembayaran() HasMany
    }

    class ProfilWisata {
        <<entity>>
        +string judul
        +text isi
        +enum kategori
        +string gambar
        +int urutan
        +scopeKategori(Builder query, string kategori) Builder
    }

    class Tiket {
        <<entity>>
        +string nama_tiket
        +decimal harga
        +text keterangan
        +bool aktif
        +scopeAktif(Builder query) Builder
        +pembelianTikets() HasMany
    }

    class FasilitasSewa {
        <<entity>>
        +enum jenis
        +string nama
        +text fasilitas
        +decimal harga
        +enum status_ketersediaan
        +scopeTersedia(Builder query) Builder
        +scopeJenis(Builder query, string jenis) Builder
        +penyewaans() HasMany
    }

    class PembelianTiket {
        <<entity>>
        +STATUS_TRANSITIONS
        +string kode_tiket
        +int user_id
        +string nama_pembeli
        +int tiket_id
        +int jumlah
        +decimal total_harga
        +date tanggal_kunjungan
        +enum sumber
        +enum status
        +int dibuat_oleh
        +generateKodeTiket()$ string
        +transisiDiizinkan()$ bool
        +opsiStatusUntuk()$ array
        +buatDenganKodeUnik()$ array
        +getStatusLabelAttribute() string
        +user() BelongsTo
        +petugasKasir() BelongsTo
        +tiket() BelongsTo
        +pembayarans() MorphMany
        +pembayaran() MorphOne
        +scopeStatus(Builder query, string status) Builder
        +scopeSumber(Builder query, string sumber) Builder
        +scopePeriode(Builder query, string tanggalMulai, string tanggalSelesai) Builder
    }

    class Penyewaan {
        <<entity>>
        +STATUS_TRANSITIONS
        +string kode_sewa
        +int user_id
        +int fasilitas_sewa_id
        +string nama_penyewa
        +string no_telepon
        +date tanggal_mulai
        +date tanggal_selesai
        +decimal total_harga
        +enum sumber
        +enum status
        +int dibuat_oleh
        +generateKodeSewa()$ string
        +transisiDiizinkan()$ bool
        +opsiStatusUntuk()$ array
        +buatDenganKodeUnik()$ array
        +getJumlahHariAttribute() int
        +getStatusLabelAttribute() string
        +user() BelongsTo
        +petugasKasir() BelongsTo
        +fasilitasSewa() BelongsTo
        +pembayarans() MorphMany
        +pembayaran() MorphOne
        +scopeStatus(Builder query, string status) Builder
        +scopeSumber(Builder query, string sumber) Builder
        +scopeBentrok(Builder query, int fasilitasId, string tanggalMulai, string tanggalSelesai, int abaikanId) Builder
    }

    class Pembayaran {
        <<entity>>
        +string payable_type
        +int payable_id
        +enum metode
        +decimal jumlah
        +datetime tanggal_bayar
        +string bukti_pembayaran
        +enum status
        +text catatan
        +int diverifikasi_oleh
        +getStatusLabelAttribute() string
        +getMetodeLabelAttribute() string
        +getJenisTransaksiAttribute() string
        +getKodeTransaksiAttribute() string
        +getNamaPelangganAttribute() string
        +getIsPdfAttribute() bool
        +payable() MorphTo
        +petugasVerifikasi() BelongsTo
        +scopeStatus(Builder query, string status) Builder
        +scopeMetode(Builder query, string metode) Builder
        +queryUntukPayable()$ Builder
    }

    User "0..1" -- "0..*" PembelianTiket : user_id / dibuat_oleh
    User "0..1" -- "0..*" Penyewaan : user_id / dibuat_oleh
    User "0..1" -- "0..*" Pembayaran : diverifikasi_oleh
    Tiket "1" -- "0..*" PembelianTiket : tiket_id
    FasilitasSewa "1" -- "0..*" Penyewaan : fasilitas_sewa_id
    PembelianTiket "1" -- "0..*" Pembayaran : payable (morph alias 'tiket')
    Penyewaan "1" -- "0..*" Pembayaran : payable (morph alias 'sewa')
```

---

### 2.1 Modul Publik

```mermaid
classDiagram
    class v_welcome["welcome"] {
        <<boundary>>
    }
    class v_public_informasi["public/informasi"] {
        <<boundary>>
    }
    class v_public_fasilitas["public/fasilitas"] {
        <<boundary>>
    }
    class v_public_tiket["public/tiket"] {
        <<boundary>>
    }
    class v_public_sewa_index["public/sewa/index"] {
        <<boundary>>
    }
    class v_public_sewa_show["public/sewa/show"] {
        <<boundary>>
    }

    class PublicController {
        <<control>>
        +index() View
        +informasi() View
        +fasilitas() View
        +tiketInfo() View
        +sewaIndex(Request request) View
        +sewaShow(FasilitasSewa fasilitasSewa, PenyewaanService penyewaanService) View
    }

    class PenyewaanService {
        <<service>>
        +PESAN_BENTROK
        +isBentrok(int fasilitasSewaId, string tanggalMulai, string tanggalSelesai, int abaikanPenyewaanId) bool
        +hitungJumlahHari(string tanggalMulai, string tanggalSelesai) int
        +hitungTotalHarga(FasilitasSewa fasilitasSewa, string tanggalMulai, string tanggalSelesai) float
        +jadwalTerisi(int fasilitasSewaId) Collection
        +daftarTanggalTerisi(int fasilitasSewaId) array
    }

    class ProfilWisata {
        <<entity>>
        +string judul
        +text isi
        +enum kategori
        +string gambar
        +int urutan
        +scopeKategori(Builder query, string kategori) Builder
    }

    class Tiket {
        <<entity>>
        +string nama_tiket
        +decimal harga
        +text keterangan
        +bool aktif
        +scopeAktif(Builder query) Builder
        +pembelianTikets() HasMany
    }

    class FasilitasSewa {
        <<entity>>
        +enum jenis
        +string nama
        +text fasilitas
        +decimal harga
        +enum status_ketersediaan
        +scopeTersedia(Builder query) Builder
        +scopeJenis(Builder query, string jenis) Builder
        +penyewaans() HasMany
    }

    class Penyewaan {
        <<entity>>
        +STATUS_TRANSITIONS
        +string kode_sewa
        +int user_id
        +int fasilitas_sewa_id
        +string nama_penyewa
        +string no_telepon
        +date tanggal_mulai
        +date tanggal_selesai
        +decimal total_harga
        +enum sumber
        +enum status
        +int dibuat_oleh
        +generateKodeSewa()$ string
        +transisiDiizinkan()$ bool
        +opsiStatusUntuk()$ array
        +buatDenganKodeUnik()$ array
        +getJumlahHariAttribute() int
        +getStatusLabelAttribute() string
        +user() BelongsTo
        +petugasKasir() BelongsTo
        +fasilitasSewa() BelongsTo
        +pembayarans() MorphMany
        +pembayaran() MorphOne
        +scopeStatus(Builder query, string status) Builder
        +scopeSumber(Builder query, string sumber) Builder
        +scopeBentrok(Builder query, int fasilitasId, string tanggalMulai, string tanggalSelesai, int abaikanId) Builder
    }

    v_welcome --> PublicController
    v_public_informasi --> PublicController
    v_public_fasilitas --> PublicController
    v_public_tiket --> PublicController
    v_public_sewa_index --> PublicController
    v_public_sewa_show --> PublicController

    PublicController --> ProfilWisata
    PublicController --> Tiket
    PublicController --> FasilitasSewa
    PublicController --> PenyewaanService
    PenyewaanService --> Penyewaan
```

---

### 2.2 Modul Auth & Profil Akun

```mermaid
classDiagram
    class v_auth_login["auth/login"] {
        <<boundary>>
    }
    class v_auth_register["auth/register"] {
        <<boundary>>
    }
    class v_auth_forgot["auth/forgot-password"] {
        <<boundary>>
    }
    class v_auth_reset["auth/reset-password"] {
        <<boundary>>
    }
    class v_auth_confirm["auth/confirm-password"] {
        <<boundary>>
    }
    class v_auth_verify["auth/verify-email"] {
        <<boundary>>
    }
    class v_profile_edit["profile/edit"] {
        <<boundary>>
    }
    class v_errors_403["errors/403"] {
        <<boundary>>
    }

    class AuthenticatedSessionController {
        <<control>>
        +create() View
        +store(LoginRequest request) RedirectResponse
        +destroy(Request request) RedirectResponse
    }
    class RegisteredUserController {
        <<control>>
        +create() View
        +store(Request request) RedirectResponse
    }
    class PasswordResetLinkController {
        <<control>>
        +create() View
        +store(Request request) RedirectResponse
    }
    class NewPasswordController {
        <<control>>
        +create(Request request) View
        +store(Request request) RedirectResponse
    }
    class ConfirmablePasswordController {
        <<control>>
        +show() View
        +store(Request request) RedirectResponse
    }
    class EmailVerificationPromptController {
        <<control>>
        +__invoke(Request request) mixed
    }
    class VerifyEmailController {
        <<control>>
        +__invoke(EmailVerificationRequest request) RedirectResponse
    }
    class EmailVerificationNotificationController {
        <<control>>
        +store(Request request) RedirectResponse
    }
    class PasswordController {
        <<control>>
        +update(Request request) RedirectResponse
    }
    class ProfileController {
        <<control>>
        +edit(Request request) View
        +update(ProfileUpdateRequest request) RedirectResponse
        +destroy(Request request) RedirectResponse
    }

    class User {
        <<entity>>
        +string nama
        +string email
        +string no_telepon
        +string password
        +enum role
        +getNameAttribute() string
        +setNameAttribute(value) void
        +isAdmin() bool
        +isOwner() bool
        +isKasir() bool
        +isPengunjung() bool
        +isLastAdmin() bool
        +jumlahBookingMenunggu() int
        +pembelianTikets() HasMany
        +penyewaans() HasMany
        +transaksiTiketKasir() HasMany
        +transaksiSewaKasir() HasMany
        +verifikasiPembayaran() HasMany
    }

    v_auth_login --> AuthenticatedSessionController
    v_auth_register --> RegisteredUserController
    v_auth_forgot --> PasswordResetLinkController
    v_auth_reset --> NewPasswordController
    v_auth_confirm --> ConfirmablePasswordController
    v_auth_verify --> EmailVerificationPromptController
    v_auth_verify --> VerifyEmailController
    v_auth_verify --> EmailVerificationNotificationController
    v_profile_edit --> ProfileController
    v_profile_edit --> PasswordController
    v_errors_403 ..> User : cek role

    AuthenticatedSessionController --> User
    RegisteredUserController --> User
    PasswordResetLinkController --> User
    NewPasswordController --> User
    ConfirmablePasswordController --> User
    EmailVerificationPromptController --> User
    VerifyEmailController --> User
    EmailVerificationNotificationController --> User
    PasswordController --> User
    ProfileController --> User
```

---

### 2.3 Modul Dashboard

```mermaid
classDiagram
    class v_dashboard["dashboard"] {
        <<boundary>>
    }

    class DashboardController {
        <<control>>
        -LaporanService laporanService
        +index(Request request) View
    }

    class LaporanService {
        <<service>>
        +STATUS_TIKET_PENDAPATAN
        +STATUS_SEWA_PENDAPATAN
        +normalisasiFilter(array input) array
        +opsiStatus(string jenis) array
        +getRingkasan(array filters) array
        +getDataLaporan(array filters) Collection
        +getDataUntukEkspor(array filters) array
        +getStatistikBulanan(int tahun) array
        +getKpiDashboard(User user) array
        +dataPengunjungPerTanggal(array filters) Collection
    }

    class User {
        <<entity>>
        +string nama
        +string email
        +string no_telepon
        +string password
        +enum role
        +isAdmin() bool
        +isOwner() bool
        +isKasir() bool
        +isPengunjung() bool
    }

    class ProfilWisata {
        <<entity>>
        +string judul
        +text isi
        +enum kategori
        +string gambar
        +int urutan
        +scopeKategori(Builder query, string kategori) Builder
    }

    class Tiket {
        <<entity>>
        +string nama_tiket
        +decimal harga
        +text keterangan
        +bool aktif
        +scopeAktif(Builder query) Builder
        +pembelianTikets() HasMany
    }

    class FasilitasSewa {
        <<entity>>
        +enum jenis
        +string nama
        +text fasilitas
        +decimal harga
        +enum status_ketersediaan
        +scopeTersedia(Builder query) Builder
        +scopeJenis(Builder query, string jenis) Builder
        +penyewaans() HasMany
    }

    class PembelianTiket {
        <<entity>>
        +string kode_tiket
        +int user_id
        +string nama_pembeli
        +int tiket_id
        +int jumlah
        +decimal total_harga
        +date tanggal_kunjungan
        +enum sumber
        +enum status
        +int dibuat_oleh
        +scopeStatus(Builder query, string status) Builder
        +scopeSumber(Builder query, string sumber) Builder
        +scopePeriode(Builder query, string tanggalMulai, string tanggalSelesai) Builder
    }

    class Penyewaan {
        <<entity>>
        +string kode_sewa
        +int user_id
        +int fasilitas_sewa_id
        +string nama_penyewa
        +string no_telepon
        +date tanggal_mulai
        +date tanggal_selesai
        +decimal total_harga
        +enum sumber
        +enum status
        +int dibuat_oleh
        +scopeStatus(Builder query, string status) Builder
        +scopeSumber(Builder query, string sumber) Builder
    }

    class Pembayaran {
        <<entity>>
        +string payable_type
        +int payable_id
        +enum metode
        +decimal jumlah
        +datetime tanggal_bayar
        +string bukti_pembayaran
        +enum status
        +text catatan
        +int diverifikasi_oleh
        +scopeStatus(Builder query, string status) Builder
    }

    v_dashboard --> DashboardController
    DashboardController --> LaporanService
    LaporanService --> User
    LaporanService --> ProfilWisata
    LaporanService --> Tiket
    LaporanService --> FasilitasSewa
    LaporanService --> PembelianTiket
    LaporanService --> Penyewaan
    LaporanService --> Pembayaran
```

---

### 2.4 Modul User

```mermaid
classDiagram
    class v_users_index["users/index"] {
        <<boundary>>
    }
    class v_users_create["users/create"] {
        <<boundary>>
    }
    class v_users_edit["users/edit"] {
        <<boundary>>
    }

    class UserController {
        <<control>>
        +index(Request request) View
        +create() View
        +store(StoreUserRequest request) RedirectResponse
        +edit(User user) View
        +update(UpdateUserRequest request, User user) RedirectResponse
        +destroy(User user) RedirectResponse
    }

    class User {
        <<entity>>
        +string nama
        +string email
        +string no_telepon
        +string password
        +enum role
        +getNameAttribute() string
        +setNameAttribute(value) void
        +isAdmin() bool
        +isOwner() bool
        +isKasir() bool
        +isPengunjung() bool
        +isLastAdmin() bool
        +jumlahBookingMenunggu() int
        +pembelianTikets() HasMany
        +penyewaans() HasMany
        +transaksiTiketKasir() HasMany
        +transaksiSewaKasir() HasMany
        +verifikasiPembayaran() HasMany
    }

    v_users_index --> UserController
    v_users_create --> UserController
    v_users_edit --> UserController
    UserController --> User
```

---

### 2.5 Modul Profil Wisata

```mermaid
classDiagram
    class v_profil_index["profil-wisata/index"] {
        <<boundary>>
    }
    class v_profil_create["profil-wisata/create"] {
        <<boundary>>
    }
    class v_profil_edit["profil-wisata/edit"] {
        <<boundary>>
    }

    class ProfilWisataController {
        <<control>>
        +index(Request request) View
        +create() View
        +store(StoreProfilWisataRequest request) RedirectResponse
        +edit(ProfilWisata profilWisata) View
        +update(UpdateProfilWisataRequest request, ProfilWisata profilWisata) RedirectResponse
        +destroy(ProfilWisata profilWisata) RedirectResponse
    }

    class ProfilWisata {
        <<entity>>
        +string judul
        +text isi
        +enum kategori
        +string gambar
        +int urutan
        +scopeKategori(Builder query, string kategori) Builder
    }

    v_profil_index --> ProfilWisataController
    v_profil_create --> ProfilWisataController
    v_profil_edit --> ProfilWisataController
    ProfilWisataController --> ProfilWisata
```

---

### 2.6 Modul Tiket

```mermaid
classDiagram
    class v_tikets_index["tikets/index"] {
        <<boundary>>
    }
    class v_tikets_create["tikets/create"] {
        <<boundary>>
    }
    class v_tikets_edit["tikets/edit"] {
        <<boundary>>
    }

    class TiketController {
        <<control>>
        +index(Request request) View
        +create() View
        +store(StoreTiketRequest request) RedirectResponse
        +edit(Tiket tiket) View
        +update(UpdateTiketRequest request, Tiket tiket) RedirectResponse
        +toggleAktif(Tiket tiket) RedirectResponse
        +destroy(Tiket tiket) RedirectResponse
    }

    class Tiket {
        <<entity>>
        +string nama_tiket
        +decimal harga
        +text keterangan
        +bool aktif
        +scopeAktif(Builder query) Builder
        +pembelianTikets() HasMany
    }

    v_tikets_index --> TiketController
    v_tikets_create --> TiketController
    v_tikets_edit --> TiketController
    TiketController --> Tiket
```

---

### 2.7 Modul Fasilitas Sewa

```mermaid
classDiagram
    class v_fasilitas_index["fasilitas-sewa/index"] {
        <<boundary>>
    }
    class v_fasilitas_show["fasilitas-sewa/show"] {
        <<boundary>>
    }
    class v_fasilitas_create["fasilitas-sewa/create"] {
        <<boundary>>
    }
    class v_fasilitas_edit["fasilitas-sewa/edit"] {
        <<boundary>>
    }

    class FasilitasSewaController {
        <<control>>
        +index(Request request) View
        +show(FasilitasSewa fasilitasSewa) View
        +create() View
        +store(StoreFasilitasSewaRequest request) RedirectResponse
        +edit(FasilitasSewa fasilitasSewa) View
        +update(UpdateFasilitasSewaRequest request, FasilitasSewa fasilitasSewa) RedirectResponse
        +destroy(FasilitasSewa fasilitasSewa) RedirectResponse
    }

    class FasilitasSewa {
        <<entity>>
        +enum jenis
        +string nama
        +text fasilitas
        +decimal harga
        +enum status_ketersediaan
        +scopeTersedia(Builder query) Builder
        +scopeJenis(Builder query, string jenis) Builder
        +penyewaans() HasMany
    }

    v_fasilitas_index --> FasilitasSewaController
    v_fasilitas_show --> FasilitasSewaController
    v_fasilitas_create --> FasilitasSewaController
    v_fasilitas_edit --> FasilitasSewaController
    FasilitasSewaController --> FasilitasSewa
```

---

### 2.8 Modul Pembelian Tiket

```mermaid
classDiagram
    class v_pt_p_create["pengunjung/tiket/create"] {
        <<boundary>>
    }
    class v_pt_p_index["pengunjung/tiket/index"] {
        <<boundary>>
    }
    class v_pt_p_show["pengunjung/tiket/show"] {
        <<boundary>>
    }
    class v_pt_index["pembelian-tiket/index"] {
        <<boundary>>
    }
    class v_pt_loket["pembelian-tiket/create-loket"] {
        <<boundary>>
    }
    class v_pt_show["pembelian-tiket/show"] {
        <<boundary>>
    }
    class v_pt_cetak["pembelian-tiket/cetak"] {
        <<boundary>>
    }

    class PembelianTiketController {
        <<control>>
        -PembayaranService pembayaranService
        +riwayatPengunjung(Request request) View
        +createOnline(Request request) View
        +storeOnline(StorePembelianTiketOnlineRequest request) RedirectResponse
        +showPengunjung(PembelianTiket pembelianTiket) View
        +index(Request request) View
        +createLoket() View
        +storeLoket(StorePembelianTiketLoketRequest request) RedirectResponse
        +show(PembelianTiket pembelianTiket) View
        +updateStatus(UpdateStatusPembelianTiketRequest request, PembelianTiket pembelianTiket) RedirectResponse
        +cetak(PembelianTiket pembelianTiket) View
        +destroy(PembelianTiket pembelianTiket) RedirectResponse
    }

    class PembayaranService {
        <<service>>
        +catatPembayaranTunai(payable, petugas, catatan) Pembayaran
        +hapusUntukTransaksi(payable) void
    }

    class PembelianTiket {
        <<entity>>
        +STATUS_TRANSITIONS
        +string kode_tiket
        +int user_id
        +string nama_pembeli
        +int tiket_id
        +int jumlah
        +decimal total_harga
        +date tanggal_kunjungan
        +enum sumber
        +enum status
        +int dibuat_oleh
        +generateKodeTiket()$ string
        +transisiDiizinkan()$ bool
        +opsiStatusUntuk()$ array
        +buatDenganKodeUnik()$ array
        +getStatusLabelAttribute() string
        +user() BelongsTo
        +petugasKasir() BelongsTo
        +tiket() BelongsTo
        +pembayarans() MorphMany
        +pembayaran() MorphOne
        +scopeStatus(Builder query, string status) Builder
        +scopeSumber(Builder query, string sumber) Builder
        +scopePeriode(Builder query, string tanggalMulai, string tanggalSelesai) Builder
    }

    class Tiket {
        <<entity>>
        +string nama_tiket
        +decimal harga
        +text keterangan
        +bool aktif
        +scopeAktif(Builder query) Builder
        +pembelianTikets() HasMany
    }

    v_pt_p_create --> PembelianTiketController
    v_pt_p_index --> PembelianTiketController
    v_pt_p_show --> PembelianTiketController
    v_pt_index --> PembelianTiketController
    v_pt_loket --> PembelianTiketController
    v_pt_show --> PembelianTiketController
    v_pt_cetak --> PembelianTiketController

    PembelianTiketController --> PembelianTiket
    PembelianTiketController --> Tiket
    PembelianTiketController --> PembayaranService
    PembayaranService --> PembelianTiket
    Tiket "1" -- "0..*" PembelianTiket
```

---

### 2.9 Modul Penyewaan

```mermaid
classDiagram
    class v_sw_p_create["pengunjung/sewa/create"] {
        <<boundary>>
    }
    class v_sw_p_index["pengunjung/sewa/index"] {
        <<boundary>>
    }
    class v_sw_p_show["pengunjung/sewa/show"] {
        <<boundary>>
    }
    class v_sw_index["penyewaan/index"] {
        <<boundary>>
    }
    class v_sw_loket["penyewaan/create-loket"] {
        <<boundary>>
    }
    class v_sw_show["penyewaan/show"] {
        <<boundary>>
    }

    class PenyewaanController {
        <<control>>
        -PenyewaanService penyewaanService
        -PembayaranService pembayaranService
        +riwayatPengunjung(Request request) View
        +createOnline(FasilitasSewa fasilitasSewa) mixed
        +storeOnline(StorePenyewaanOnlineRequest request, FasilitasSewa fasilitasSewa) RedirectResponse
        +showPengunjung(Penyewaan penyewaan) View
        +index(Request request) View
        +createLoket(Request request) View
        +storeLoket(StorePenyewaanLoketRequest request) RedirectResponse
        +show(Penyewaan penyewaan) View
        +updateStatus(UpdateStatusPenyewaanRequest request, Penyewaan penyewaan) RedirectResponse
        +destroy(Penyewaan penyewaan) RedirectResponse
    }

    class PenyewaanService {
        <<service>>
        +PESAN_BENTROK
        +isBentrok(...) bool
        +hitungTotalHarga(...) float
        +jadwalTerisi(...) Collection
        +daftarTanggalTerisi(...) array
    }

    class PembayaranService {
        <<service>>
        +catatPembayaranTunai(payable, petugas, catatan) Pembayaran
        +hapusUntukTransaksi(payable) void
    }

    class Penyewaan {
        <<entity>>
        +STATUS_TRANSITIONS
        +string kode_sewa
        +int user_id
        +int fasilitas_sewa_id
        +string nama_penyewa
        +string no_telepon
        +date tanggal_mulai
        +date tanggal_selesai
        +decimal total_harga
        +enum sumber
        +enum status
        +int dibuat_oleh
        +generateKodeSewa()$ string
        +transisiDiizinkan()$ bool
        +opsiStatusUntuk()$ array
        +buatDenganKodeUnik()$ array
        +getJumlahHariAttribute() int
        +getStatusLabelAttribute() string
        +user() BelongsTo
        +petugasKasir() BelongsTo
        +fasilitasSewa() BelongsTo
        +pembayarans() MorphMany
        +pembayaran() MorphOne
        +scopeStatus(Builder query, string status) Builder
        +scopeSumber(Builder query, string sumber) Builder
        +scopeBentrok(Builder query, int fasilitasId, string tanggalMulai, string tanggalSelesai, int abaikanId) Builder
    }

    class FasilitasSewa {
        <<entity>>
        +enum jenis
        +string nama
        +text fasilitas
        +decimal harga
        +enum status_ketersediaan
        +scopeTersedia(Builder query) Builder
        +scopeJenis(Builder query, string jenis) Builder
        +penyewaans() HasMany
    }

    v_sw_p_create --> PenyewaanController
    v_sw_p_index --> PenyewaanController
    v_sw_p_show --> PenyewaanController
    v_sw_index --> PenyewaanController
    v_sw_loket --> PenyewaanController
    v_sw_show --> PenyewaanController

    PenyewaanController --> Penyewaan
    PenyewaanController --> FasilitasSewa
    PenyewaanController --> PenyewaanService
    PenyewaanController --> PembayaranService
    PenyewaanService --> Penyewaan
    PembayaranService --> Penyewaan
    FasilitasSewa "1" -- "0..*" Penyewaan
```

---

### 2.10 Modul Pembayaran

```mermaid
classDiagram
    class v_pb_p_create["pengunjung/pembayaran/create"] {
        <<boundary>>
    }
    class v_pb_index["pembayaran/index"] {
        <<boundary>>
    }
    class v_pb_tunai["pembayaran/create-tunai"] {
        <<boundary>>
    }
    class v_pb_show["pembayaran/show"] {
        <<boundary>>
    }

    class PembayaranController {
        <<control>>
        -PembayaranService pembayaranService
        +createOnline(string jenis, int id) mixed
        +storeOnline(StorePembayaranOnlineRequest request, string jenis, int id) RedirectResponse
        +index(Request request) View
        +createTunai(Request request) View
        +storeTunai(StorePembayaranTunaiRequest request) RedirectResponse
        +show(Pembayaran pembayaran) View
        +verifikasi(VerifikasiPembayaranRequest request, Pembayaran pembayaran) RedirectResponse
        +tolak(TolakPembayaranRequest request, Pembayaran pembayaran) RedirectResponse
        +bukti(Pembayaran pembayaran) StreamedResponse
        +destroy(Pembayaran pembayaran) RedirectResponse
    }

    class PembayaranService {
        <<service>>
        +STORAGE_DISK
        +STORAGE_FOLDER
        +buatPembayaranOnline(payable, metode, fileBukti, catatan) Pembayaran
        +catatPembayaranTunai(payable, petugas, catatan) Pembayaran
        +verifikasi(pembayaran, petugas, catatan) Pembayaran
        +tolak(pembayaran, petugas, catatan) Pembayaran
        +hapus(pembayaran) void
        +hapusUntukTransaksi(payable) void
    }

    class Pembayaran {
        <<entity>>
        +string payable_type
        +int payable_id
        +enum metode
        +decimal jumlah
        +datetime tanggal_bayar
        +string bukti_pembayaran
        +enum status
        +text catatan
        +int diverifikasi_oleh
        +getStatusLabelAttribute() string
        +getMetodeLabelAttribute() string
        +getJenisTransaksiAttribute() string
        +getKodeTransaksiAttribute() string
        +getNamaPelangganAttribute() string
        +getIsPdfAttribute() bool
        +payable() MorphTo
        +petugasVerifikasi() BelongsTo
        +scopeStatus(Builder query, string status) Builder
        +scopeMetode(Builder query, string metode) Builder
        +queryUntukPayable()$ Builder
    }

    class PembelianTiket {
        <<entity>>
        +string kode_tiket
        +int user_id
        +string nama_pembeli
        +int tiket_id
        +int jumlah
        +decimal total_harga
        +date tanggal_kunjungan
        +enum sumber
        +enum status
        +int dibuat_oleh
        +pembayarans() MorphMany
        +pembayaran() MorphOne
    }

    class Penyewaan {
        <<entity>>
        +string kode_sewa
        +int user_id
        +int fasilitas_sewa_id
        +string nama_penyewa
        +string no_telepon
        +date tanggal_mulai
        +date tanggal_selesai
        +decimal total_harga
        +enum sumber
        +enum status
        +int dibuat_oleh
        +pembayarans() MorphMany
        +pembayaran() MorphOne
    }

    v_pb_p_create --> PembayaranController
    v_pb_index --> PembayaranController
    v_pb_tunai --> PembayaranController
    v_pb_show --> PembayaranController

    PembayaranController --> Pembayaran
    PembayaranController --> PembelianTiket
    PembayaranController --> Penyewaan
    PembayaranController --> PembayaranService
    PembayaranService --> Pembayaran
    PembayaranService --> PembelianTiket
    PembayaranService --> Penyewaan
    PembelianTiket "1" -- "0..*" Pembayaran : payable (alias 'tiket')
    Penyewaan "1" -- "0..*" Pembayaran : payable (alias 'sewa')
```

---

### 2.11 Modul Laporan

```mermaid
classDiagram
    class v_lap_index["laporan/index"] {
        <<boundary>>
    }
    class v_lap_cetak["laporan/cetak"] {
        <<boundary>>
    }
    class v_lap_pdf["laporan/pdf"] {
        <<boundary>>
    }

    class LaporanController {
        <<control>>
        -LaporanService laporanService
        +index(Request request) View
        +cetak(Request request) View
        +exportPdf(Request request) Response
        +exportExcel(Request request) BinaryFileResponse
    }

    class LaporanService {
        <<service>>
        +STATUS_TIKET_PENDAPATAN
        +STATUS_SEWA_PENDAPATAN
        +JENIS_LIST
        +normalisasiFilter(array input) array
        +getRingkasan(array filters) array
        +getDataLaporan(array filters) Collection
        +getDataUntukEkspor(array filters) array
        +dataPengunjungPerTanggal(array filters) Collection
    }

    class LaporanExport {
        <<service>>
        +__construct(headings, rows, sheetTitle)
        +array() array
        +headings() array
        +title() string
        +styles(sheet) array
    }

    class PembelianTiket { <<entity>> }
    class Penyewaan { <<entity>> }
    class Pembayaran { <<entity>> }
    class Tiket { <<entity>> }

    v_lap_index --> LaporanController
    v_lap_cetak --> LaporanController
    v_lap_pdf --> LaporanController

    LaporanController --> LaporanService
    LaporanController --> LaporanExport : exportExcel
    LaporanService --> Tiket
    LaporanService --> PembelianTiket
    LaporanService --> Penyewaan
    LaporanService --> Pembayaran
```

---

## 3. Catatan Sinkronisasi Penamaan (Acuan Sequence Diagram)

Gunakan konvensi penamaan persis berikut saat menyusun **Sequence Diagram** di StarUML / draw.io agar 100% konsisten dengan **Class Diagram** ini:

1. **Penamaan Lifeline Boundary (View):**
   - Gunakan path relatif dari `resources/views/` **tanpa ekstensi `.blade.php`** dengan pemisah `/` (persis seperti label di kotak `<<boundary>>`):
     - Contoh: `auth/login`, `users/index`, `users/create`, `users/edit`, `pengunjung/tiket/create`, `pembelian-tiket/create-loket`, `laporan/index`.
   - File pada folder `layouts/` (`public`, `dashboard`, `guest`, `app`, `navigation`), `components/` (14 komponen Blade), dan `partials/` (`laporan/partials/tabel`, `laporan/partials/tabel-print`, `profile/partials/*`) **tidak dibuat sebagai kotak/lifeline terpisah** karena hanya merupakan fragmen yang di-`@include` di dalam View induknya.
2. **Penamaan Lifeline Control (Controller) & Pesan (Message):**
   - Nama lifeline harus persis sama dengan nama class Controller: `PublicController`, `DashboardController`, `UserController`, `ProfilWisataController`, `TiketController`, `FasilitasSewaController`, `PembelianTiketController`, `PenyewaanController`, `PembayaranController`, `LaporanController`, `ProfileController`, serta Controller Breeze di `Auth/*`.
   - Nama pesan yang dikirim dari View ke Controller harus persis menggunakan nama `public function` asli di Controller (contoh: `storeOnline()`, `createLoket()`, `updateStatus()`, `toggleAktif()`, `verifikasi()`, `tolak()`, `exportPdf()`, `exportExcel()`).
   - Service/Export dapat dimodelkan sebagai lifeline `<<control>>` pendukung ketika dipakai nyata: `LaporanService`, `PembayaranService`, `PenyewaanService`, `PembayaranLoketBackfillService`, `LaporanExport`.
3. **Penamaan Lifeline Entity (Model):**
   - Gunakan nama class Model Laravel (PascalCase, bentuk tunggal): `User`, `ProfilWisata`, `Tiket`, `FasilitasSewa`, `PembelianTiket`, `Penyewaan`, `Pembayaran`.
4. **Catatan Arsitektur Aktual:**
   - Aplikasi **bukan** MVC murni tanpa Service/Export. Controller memanggil `LaporanService`, `PenyewaanService`, `PembayaranService`; ekspor laporan memakai `LaporanExport` (Maatwebsite Excel) dan DomPDF.
   - `DashboardController`/`LaporanController` tidak menghitung KPI laporan sendiri; sumber tunggalnya `LaporanService` (konstanta status pendapatan: tiket `terverifikasi/selesai`, sewa `terkonfirmasi/selesai`).
   - `PenyewaanService::PESAN_BENTROK` dipakai saat bentrok/tidak tersedia; cek bentrok dilakukan ulang di dalam transaksi dengan `lockForUpdate()` pada `FasilitasSewa`.
   - `PembayaranService` menyimpan bukti privat di disk `local` (`bukti-pembayaran`), memblokir duplikasi pembayaran online aktif, mencatat tunai loket, verifikasi/tolak, dan menghapus file saat transaksi/pembayaran dihapus.
   - `UserPolicy/PembayaranPolicy/PembelianTiketPolicy/PenyewaanPolicy/TiketPolicy/FasilitasSewaPolicy/ProfilWisataPolicy` menegakkan otorisasi; `UserPolicy::delete` menolak self-delete dan admin terakhir.
   - `PembelianTiket` dan `Penyewaan` punya `STATUS_TRANSITIONS`, `transisiDiizinkan()`, `opsiStatusUntuk()`, `buatDenganKodeUnik()` (retry `UniqueConstraintViolationException`, default 5).
   - `Pembayaran.payable` memakai morph map alias `'tiket'`/`'sewa'` (fallback FQCN lama), dan query pencocokan memakai `Pembayaran::queryUntukPayable()` / `whereIn('payable_type', [...])`.
   - Perintah Artisan: `booking:kedaluwarsa` (hourly, membatalkan booking `menunggu` > 24 jam tanpa pembayaran `diverifikasi`) dan `pembayaran:backfill-loket` (idempoten; dipanggil juga migrasi backfill).
5. **Relasi Polimorfik Pembayaran:**
   - `Pembayaran` berelasi polimorfik (`payable_type`, `payable_id`) ke `PembelianTiket` dan `Penyewaan`. Pada Sequence Diagram modul Pembayaran, gunakan fragment `alt` (`[jenis == "tiket"]` → `PembelianTiket`, `[jenis == "sewa"]` → `Penyewaan`) agar konsisten dengan relasi `payable` di Class Diagram.
