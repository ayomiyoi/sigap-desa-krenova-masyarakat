# Laporan Re-Audit Fitur Admin Panel & Infrastruktur Pendukung — SIGAP (v2)

- **Tanggal Re-Audit**: 2026-11-29
- **Commit Baseline (v1)**: `fb4c237`
- **Commit Saat Re-Audit (v2)**: `94c7352` (branch `main`, 14 commit perbaikan beruntun sejak `fb4c237`)
- **Lingkungan Runtime**: `Laravel Framework 13.44.1`, `PHP 8.5.11`, `MariaDB 127.0.0.1:3306` aktif (`26/26` migrasi `[Ran]`), `Vite v8.4.0`
- **Lingkup Re-Audit**: Seluruh 83 item baseline `AUDIT-ADMIN.md` pada Panel Admin (`/admin`), otentikasi & otorisasi RBAC/Policy, integrasi portal publik terkait, 11 komponen infrastruktur pendukung (`3.1–3.11`), keamanan aplikasi (`13` aspek), serta kualitas kode & kesiapan produksi (`9` aspek).

---

## 1. Ringkasan Eksekutif

Perbaikan bertahap dari **Phase 1 (P0)**, **Phase 2 (P1)**, hingga **Phase 3 (P2)** telah menutup **seluruh 4 blocker P0** dan hampir seluruh temuan P1/P2 pada laporan audit v1. Skor kesiapan keseluruhan meningkat dari **50.6%** pada v1 menjadi **91.0%** pada v2 (**+40.4 poin persen**), sementara tingkat kelulusan penuh (`✅`) melonjak dari **38.6% (32/83)** menjadi **85.5% (71/83)**.

Seluruh modul inti administrasi desa kini berjalan persisten dan teruji otomatis: pengaturan identitas & koordinat desa tersimpan di database + storage dengan symlink aktif; layanan dokumen surat digital menghasilkan nomor urut otomatis tahunan (`lockForUpdate`), berkas PDF DomPDF, spesimen TTD Kepala Desa, dan tautan QR verifikasi publik (`/verifikasi/{token}`); manajemen Warga & Kartu Keluarga mendukung mutasi status kependudukan, statistik demografi, audit kualitas NIK/KK, serta ekspor/impor Excel yang aman dari formula injection; monitoring laporan/surat, editorial foto berita, editor poligon GeoJSON Leaflet.Draw, direktori Potensi & Fasilitas Desa, ActivityLog akses data sensitif, Backup terjadwal, `FormRequest`, serta `Policy` otorisasi telah terpasang lengkap dengan **48/48 feature test lulus (379 assertions)** tanpa regresi.

### Tabel Skor Kesiapan per Kategori (v2)

> **Rumus Skor Kesiapan**: `(✅ Berfungsi + 0,5 × ⚠️ Bermasalah) / Item Relevan × 100%`. Kolom **Lulus Penuh** menunjukkan `✅ / Item Relevan × 100%` tanpa bobot parsial.

| Kategori Audit | Total Item | ✅ Berfungsi | ⚠️ Bermasalah | ❌ Belum Ada | 🔒 N/A | Kesiapan (%) | Lulus Penuh (%) |
|---|---:|---:|---:|---:|---:|---:|---:|
| A. Dashboard Admin | 5 | 5 | 0 | 0 | 0 | 100.0% | 100.0% |
| B. Manajemen User & Role | 8 | 6 | 0 | 2 | 0 | 75.0% | 75.0% |
| C. Manajemen Wilayah & GIS | 7 | 7 | 0 | 0 | 0 | 100.0% | 100.0% |
| D. Data Masyarakat (Warga & KK) | 5 | 5 | 0 | 0 | 0 | 100.0% | 100.0% |
| E. Manajemen Laporan & Kategori | 4 | 3 | 0 | 1 | 0 | 75.0% | 75.0% |
| F. Manajemen Surat & Jenis Surat | 5 | 5 | 0 | 0 | 0 | 100.0% | 100.0% |
| G. Konten Publik (Berita/Pengumuman/Agenda) | 4 | 3 | 1 | 0 | 0 | 87.5% | 75.0% |
| H. Manajemen Potensi Desa | 3 | 3 | 0 | 0 | 0 | 100.0% | 100.0% |
| I. Manajemen Fasilitas Desa | 2 | 2 | 0 | 0 | 0 | 100.0% | 100.0% |
| J. Pengaturan Desa | 3 | 2 | 1 | 0 | 0 | 83.3% | 66.7% |
| K. Log Aktivitas / Audit Trail | 2 | 1 | 1 | 0 | 0 | 75.0% | 50.0% |
| L. Backup Data | 2 | 2 | 0 | 0 | 0 | 100.0% | 100.0% |
| **Subtotal Menu Admin (A–L)** | **50** | **44** | **3** | **3** | **0** | **91.0%** | **88.0%** |
| Fitur Pendukung (3.1 – 3.11) | 11 | 8 | 3 | 0 | 0 | 86.4% | 72.7% |
| Keamanan Aplikasi (Fase 4) | 13 | 12 | 1 | 0 | 0 | 96.2% | 92.3% |
| Kualitas Kode & Produksi (Fase 5) | 9 | 7 | 2 | 0 | 0 | 88.9% | 77.8% |
| **TOTAL KESELURUHAN** | **83** | **71** | **9** | **3** | **0** | **91.0%** | **85.5%** |

> **Catatan Ruang Lingkup (`routes/web.php:21-23`)**: Sesuai batasan arsitektur proyek, rute operasional non-Admin (`routes/masyarakat.php`, `routes/rt.php`, `routes/kades.php`) sengaja tetap dikomentari hingga pekerjaan modul peran tersebut dikerjakan.

---

## 2. Checklist Lengkap Fitur Panel Admin (Menu A–L)

### A. Dashboard Admin
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `A.1` | Route `/admin` dilindungi `auth`, `verified`, & `role:admin` | ✅ | Terpasang pada `routes/web.php:17-20` dan `routes/admin.php:21-25`. |
| `A.2` | Kartu statistik utama (User, Warga, Laporan, Surat) dari DB | ✅ | `DashboardAdminController.php:106-110` menghitung agregasi nyata `User`, `Warga`, `Laporan`, dan `Surat` ke `admin/dashboard.blade.php:75-95`. |
| `A.3` | Grafik tren mingguan (7 hari terakhir) berbasis data nyata | ✅ | `DashboardAdminController.php:24-66` mengagregasi `Laporan` dan `Surat` 7 hari terakhir ke `$tren`; array statis `$bars` dihapus dan dirender di `admin/dashboard.blade.php:111-124`. |
| `A.4` | Breakdown distribusi status & aktivitas/notifikasi antrean | ✅ | `DashboardAdminController.php:68-97` mengirim `$laporanStatusCounts`, `$suratStatusCounts`, serta 5 `Notifikasi` terbaru; bell topbar di `layouts/dashboard.blade.php:184-194` menampilkan unread count & dropdown nyata. |
| `A.5` | Widget status sistem (Redis, Queue, Storage symlink, DB) | ✅ | `DashboardAdminController.php:99-104,119-148` & `admin/dashboard.blade.php:206-226` memantau DB, Redis (`ping`), Queue size, dan status symlink `public/storage`. |

### B. Manajemen User & Role
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `B.1` | Daftar user, live search (`nama`, `email`, `no_hp`), filter role, paginasi | ✅ | `UserTable.php:257` + `livewire/admin/user-table.blade.php:1-70` dengan live search, filter role, eager loading `roles`/`wilayah`. |
| `B.2` | Tambah user via modal CRUD, hash password, & notifikasi toast | ✅ | `UserTable.php` + `UserController.php` + `UserRequest.php:20-31`. |
| `B.3` | Edit user, `syncRoles`, penugasan `rt_id`, & ubah password opsional | ✅ | `UserTable.php` + `UserController.php` + unggah/hapus spesimen TTD pada `admin/users/_form.blade.php:53-72`. |
| `B.4` | Nonaktifkan/aktifkan (`is_active`) & proteksi nonaktif akun sendiri | ✅ | `UserController.php:119`, `UserTable.php`, dan `UserPolicy.php:30-33`. |
| `B.5` | Akun nonaktif (`is_active = false`) diblokir saat login lokal & Google | ✅ | Dipertahankan & teruji pada `AuthAndRoleTest.php` dan `GoogleController.php:78`. |
| `B.6` | Matriks manajemen Role & Permission UI di Admin | ❌ | `RoleSeeder.php:15-17` membuat 4 role dasar, namun belum ada permission granular ter-seed maupun UI manajemen role/permission di Panel Admin (opsional P2). |
| `B.7` | Pencatatan & tampilan `last_login_at` pada daftar pengguna | ❌ | Kolom `last_login_at` belum ditambahkan ke tabel `users` (opsional P2). |
| `B.8` | Validasi kondisional `rt_id` untuk `ketua_rt` & forgot password | ✅ | `UserRequest.php:27` menerapkan `required_if:role,ketua_rt` (dipakai bersama `UserTable`); `routes/auth.php:16-21` + `PasswordResetController.php` + `forgot-password.blade.php` + `reset-password.blade.php` lulus uji `ProductionHardeningTest.php`. |

### C. Manajemen Wilayah & GIS
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `C.1` | CRUD Wilayah hierarkis (`desa`, `dusun`, `rw`, `rt`, `parent_id`, `kode` unik) | ✅ | `WilayahTable.php:66-90`, `WilayahController.php`, `WilayahRequest.php:19-40`. |
| `C.2` | Search nama/kode, filter tingkat, & blokir self-parenting | ✅ | `WilayahTable.php:146-163` + `WilayahRequest.php:24-28` (`Rule::notIn`). |
| `C.3` | Input & cast GeoJSON (`array`) dengan validasi skema GeoJSON | ✅ | `Wilayah.php:41,97-125` (`extractValidPolygonGeometry`) & `WilayahRequest.php:30-38` memvalidasi JSON bertipe `Polygon`/`MultiPolygon` dengan koordinat valid. |
| `C.4` | Peta interaktif Leaflet / Leaflet.Draw di Admin Wilayah | ✅ | `admin/wilayah/index.blade.php:39-115` menyediakan editor `L.Control.Draw` poligon interaktif serta unggah berkas `.geojson`. |
| `C.5` | Render poligon GeoJSON & fokus RT di Peta Publik (`/peta-desa`) | ✅ | `PetaDesaController.php:13-31` & `publik/peta.blade.php:77-90`. |
| `C.6` | Proteksi hapus induk wilayah agar child tidak yatim | ✅ | `Wilayah.php:83-90` (`hasBlockingRelations()`) memeriksa `children`, `warga`, `keluarga`, `laporan`, `surat`; dicegah di `WilayahTable.php:109-114` dan `WilayahController.php:65-67`. |
| `C.7` | Pengaturan pusat koordinat peta desa dinamis | ✅ | `PengaturanDesaController.php:45-47,62-64` & `publik/peta.blade.php:69-72` membaca `pengaturan('koordinat_lat'|'koordinat_lng'|'zoom_default')`. |

### D. Manajemen Data Masyarakat (Warga & KK)
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `D.1` | Tabel `keluarga` & `warga` dengan enkripsi NIK/No. KK + SHA-256 hash | ✅ | `Warga`, `Keluarga`, beserta proteksi hash terenkripsi dipertahankan penuh. |
| `D.2` | Route, Controller, & UI Admin CRUD Data Warga & Keluarga (`/admin/masyarakat`) | ✅ | `routes/admin.php:47-53`, `MasyarakatController.php:19-112`, `WargaController.php`, `KeluargaController.php`, `WargaTable.php`, `KeluargaTable.php`, tab Statistik Kependudukan & halaman audit `/admin/masyarakat/validasi`. |
| `D.3` | Tracking status kependudukan & log mutasi (lahir/wafat/pindah) | ✅ | `2026_11_29_000006_add_status_kependudukan_to_warga_table.php`, `2026_11_29_000007_create_mutasi_warga_table.php`, `MutasiWarga.php`, `Warga::scopeAktif()`, `WargaController::storeMutasi()`. |
| `D.4` | Import & Export Excel Data Penduduk (`maatwebsite/excel`) | ✅ | `WargaImport.php:23-92` (header wajib, chunk 200, tanggal Excel, skip/lapor baris gagal), `WargaExport.php:54-91` (masking NIK & `sanitizeFormula` untuk `= + - @`), `WargaTemplateExport.php`, `public/template/warga-import.xlsx`. |
| `D.5` | Penyembunyian atribut sensitif `nik`, `no_kk`, dan hash dari serialisasi | ✅ | `$hidden` pada `Warga` & `Keluarga` serta kontrol akses NIK penuh via `WargaPolicy::viewFullNik()`. |

### E. Manajemen Laporan & Kategori
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `E.1` | CRUD Kategori Laporan, slug unik, toggle aktif, & proteksi FK hapus | ✅ | `KategoriLaporanTable.php`, `KategoriLaporanController.php`. |
| `E.2` | Monitoring daftar & detail laporan warga di Panel Admin (read-only) | ✅ | `routes/admin.php:38-39`, `AdminLaporanController.php:18-75`, `admin/laporan/index.blade.php` (filter RT/status/tanggal, modal detail read-only, ekspor CSV tanpa kolom pelapor). |
| `E.3` | Konfigurasi SLA, aturan prioritas, & riwayat perubahan status | ❌ | Kolom SLA pada `kategori_laporan` serta tabel log transisi status laporan terpisah belum ditambahkan (opsional P2). |
| `E.4` | Pemisahan wewenang (Admin tidak verifikasi) & filter publik aman | ✅ | `LaporanPolicy.php:39-44` membatasi `verify()` ke `ketua_rt`; `routes/admin.php` bebas mutasi laporan; `LaporanPublikController.php:14` menyembunyikan status awal & identitas pelapor. |

### F. Manajemen Surat & Jenis Surat
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `F.1` | CRUD Jenis Surat, persyaratan dinamis, `template_isi`, slug unik, toggle aktif | ✅ | `JenisSuratTable.php`, `JenisSuratController.php`, dilengkapi field `kode_klasifikasi` & pratinjau template modal. |
| `F.2` | Template Blade PDF resmi (`resources/views/pdf/...`) & pratinjau | ✅ | `resources/views/pdf/surat.blade.php:218-240`, `SuratService.php:61-99` (`generatePdf()`, `renderPreview()`), `SuratController.php:58-79`. |
| `F.3` | Monitoring pengajuan & arsip surat terbit di Admin (`/admin/surat`) | ✅ | `routes/admin.php:41-45`, `SuratController.php:25-98`, `admin/surat/{index,show}.blade.php`. |
| `F.4` | Konfigurasi kode surat & format/counter nomor surat otomatis | ✅ | `2026_11_29_000002`, `2026_11_29_000003`, `SuratPenomoran.php`, `SuratService.php:24-56` (`{kode}/{counter:04d}/{kode_desa}/{tahun}` dengan `lockForUpdate()`). |
| `F.5` | Manajemen unggah Tanda Tangan Digital (TTD) & kode QR validasi | ✅ | `2026_11_29_000004`, `2026_11_29_000005`, `SuratVerifikasi.php`, `SuratService.php:104-165` (TTD & QR SVG hanya untuk `DITERBITKAN`), `VerifikasiController.php:17-59`, `routes/web.php:11`, `admin/users/_form.blade.php:53-72`. |

### G. Konten Publik (Berita, Pengumuman & Agenda)
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `G.1` | CRUD Berita/Pengumuman/Agenda via modal, filter tipe, slug, jadwal terbit | ✅ | `BeritaTable.php`, `BeritaController.php`. |
| `G.2` | Upload gambar thumbnail/cover (`foto`) dari panel Admin | ✅ | `BeritaTable.php:19,97-112,149-155` (`WithFileUploads`), `BeritaController.php`, hapus file lama saat ganti/hapus, tampil di `publik/informasi-detail.blade.php`. |
| `G.3` | Editor rich text / format konten terstruktur | ⚠️ | Input isi konten pada `livewire/admin/berita-table.blade.php` & `admin/berita/_form.blade.php` masih berupa `<textarea>` teks biasa tanpa toolbar editor kaya (P2 opsional). |
| `G.4` | Tombol pratinjau halaman publik dari tabel Admin | ✅ | `livewire/admin/berita-table.blade.php:61-63` menyediakan tombol `Pratinjau` ke `route('publik.informasi.detail', $item->slug)`. |

### H. Manajemen Potensi Desa
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `H.1` | Skema DB, Migration, & Model `PotensiDesa` / `Wisata` / `Umkm` | ✅ | `2026_11_29_000008_create_potensi_desa_table.php`, `PotensiDesa.php:8-47`, `PotensiSeeder.php`. |
| `H.2` | Route, Controller, & UI CRUD Admin Potensi Desa | ✅ | `routes/admin.php:55`, `PotensiController.php`, `PotensiTable.php`, `admin/potensi/index.blade.php`. |
| `H.3` | Integrasi data nyata ke halaman publik `/potensi-desa` | ✅ | `Publik/PotensiDesaController.php:14-22` & `PetaDesaController.php:20-24` mengambil data aktif DB (bukan array kosong hardcoded). |

### I. Manajemen Fasilitas Desa
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `I.1` | Skema DB, Model, CRUD Admin, & koordinat fasilitas | ✅ | `2026_11_29_000009_create_fasilitas_desa_table.php`, `FasilitasDesa.php:7-38`, `FasilitasSeeder.php`, `FasilitasController.php`, `FasilitasTable.php`, `fasilitas-table.blade.php:82-89` (input koordinat lat/lng numerik; peningkatan opsional: mini map click-picker di modal). |
| `I.2` | Layer titik fasilitas umum pada Peta Publik `/peta-desa` | ✅ | `PetaDesaController.php:16-19` & `publik/peta.blade.php:78-79`. |

### J. Pengaturan Desa
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `J.1` | Form UI identitas lengkap & field upload logo/kop surat | ✅ | `admin/pengaturan/edit.blade.php:45-85` menampilkan pratinjau file `logo` dan `kop_surat` aktif dari disk `public`. |
| `J.2` | Penyimpanan persisten identitas desa ke DB & file ke Storage | ✅ | `2026_11_29_000001_create_pengaturan_table.php`, `Pengaturan.php`, `PengaturanDesaController.php:52-97`, `app/Helpers/pengaturan.php` (cache `pengaturan.*`), symlink `public/storage` aktif. |
| `J.3` | Pengaturan koordinat pusat peta GIS & konfigurasi notifikasi sistem | ⚠️ | `PengaturanDesaController.php:45-47,62-64` & `admin/pengaturan/edit.blade.php:37-43` menyimpan `koordinat_lat`, `koordinat_lng`, `zoom_default` ke peta publik, namun preferensi konfigurasi kanal notifikasi belum tersedia pada form Pengaturan (opsional P2). |

### K. Log Aktivitas / Audit Trail
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `K.1` | Infrastruktur logging (`spatie/laravel-activitylog` / tabel audit & akses data sensitif) | ✅ | `spatie/laravel-activitylog` `5.1.5`, `config/activitylog.php:49-56`, `2026_11_29_124447_create_activity_log_table.php`, `LogsActivity` pada 7 model utama + pencatatan `akses_nik`/`akses_kk` (`WargaController.php:59-63`). |
| `K.2` | Halaman riwayat aktivitas di Panel Admin beserta filter & export | ⚠️ | `routes/admin.php:58-59`, `LogController.php:16-60`, `admin/log/index.blade.php:20-91`, dan `admin/log/akses-pribadi.blade.php` menyediakan daftar, paginasi, serta filter pengguna/modul/event/tanggal, namun belum ada tombol ekspor CSV/Excel khusus log (opsional P2). |

### L. Backup Data
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `L.1` | Service/package backup database & storage (`spatie/laravel-backup` / command artisan) | ✅ | `spatie/laravel-backup` `10.5.0`, `config/backup.php`, disk privat `backups` pada `config/filesystems.php:50-56`, dan jadwal harian di `routes/console.php:11-12` (`schedule:list` terverifikasi). |
| `L.2` | Halaman Admin pengelolaan, unduh arsip, & jadwal backup otomatis | ✅ | `routes/admin.php:61-68`, `BackupController.php:19-121` (validasi path allowlist cegah path traversal), `admin/backup/index.blade.php:1-76`, teruji di `BackupTest.php`. |

---

## 3. Audit Fitur Pendukung & Infrastruktur Teknis

| Kode | Komponen Pendukung | Status | Paket / Lokasi Terkait | Temuan Detail |
|---|---|---|---|---|
| `3.1` | Google OAuth | ⚠️ | `laravel/socialite` `5.33.0`, `GoogleController.php`, `2026_11_29_000010_alter_google_id_unique_on_users_table.php:11-14`, `.env.example:54-56` | Kolom `google_id` kini berindeks `unique()`, pesan error kredensial kosong tampil jelas (`f5f0954`), dan `.env.example` didokumentasikan lengkap. Kredensial `.env:53-54` pada lingkungan lokal masih kosong sehingga login OAuth nyata tetap memerlukan pengisian Client ID/Secret Google Cloud Console saat deployment. |
| `3.2` | DomPDF (PDF Surat) | ✅ | `barryvdh/laravel-dompdf` `3.1.2`, `SuratService.php:61-99`, `resources/views/pdf/surat.blade.php`, `SuratController.php` | Template A4 resmi lengkap kop dinamis, placeholder ter-escape, penomoran otomatis atomik, penyimpanan file PDF ke `storage/app/public/surat/`, stream preview, dan download terproteksi. |
| `3.3` | Tanda Tangan Digital (TTD) | ✅ | `simplesoftwareio/simple-qrcode` `4.2.0`, `SuratService.php:104-165`, `VerifikasiController.php`, `SuratVerifikasi.php` | Unggah/hapus spesimen TTD Kepala Desa/Admin (`admin/users/_form.blade.php:53-72`), blok TTD + QR SVG `verifikasi.show` hanya tersemat pada surat berstatus `DITERBITKAN`, dan halaman publik `/verifikasi/{token}` mendeteksi scan lintas IP. |
| `3.4` | Laravel Excel | ✅ | `maatwebsite/excel` `4.0.7`, `WargaImport.php`, `WargaExport.php`, `WargaTemplateExport.php`, `public/template/warga-import.xlsx` | Template, ekspor dengan NIK tersamarkan & mitigasi Excel Formula Injection (`= + - @`), serta impor bertahap (`chunkSize 200`) + validasi header wajib & laporan baris gagal. |
| `3.5` | Redis & Predis | ⚠️ | `predis/predis` `3.8.0`, `.env.example:31-46`, `.env:31-51`, `DashboardAdminController.php:130-139` | `.env.example` telah distandardisasi ke `redis` (`SESSION_DRIVER`, `QUEUE_CONNECTION`, `CACHE_STORE`, `REDIS_CLIENT=predis`) dan Dashboard memantau status koneksi Redis; namun mesin pengembangan lokal belum memasang binary `redis-server`/`redis-cli`, sehingga `.env` lokal masih memakai driver `database`. |
| `3.6` | Spatie Permission | ⚠️ | `spatie/laravel-permission` `8.5.0`, `RoleSeeder.php`, `app/Policies/*`, `routes/web.php:21-23` | 4 Role & 4 Policy model utama (`UserPolicy`, `WargaPolicy`, `LaporanPolicy`, `SuratPolicy`) berfungsi penuh; tetap berstatus `⚠️` karena tabel `permissions` belum di-seed/dikelola UI dan 3 modul role non-Admin (`masyarakat`, `rt`, `kades`) sengaja tetap dikomentari sesuai scope. |
| `3.7` | Leaflet & GIS | ✅ | `admin/wilayah/index.blade.php:39-115`, `Wilayah.php:97-125`, `PetaDesaController.php`, `publik/peta.blade.php` | Editor `Leaflet.Draw` poligon + impor file `.geojson` di Admin Wilayah, validasi geometri `Polygon`/`MultiPolygon`, pusat peta dinamis dari `pengaturan()`, serta peta publik menampilkan batas RT, potensi, dan fasilitas desa. |
| `3.8` | Notifikasi | ✅ | `Notifikasi.php`, `DashboardAdminController.php:94-97`, `layouts/dashboard.blade.php:184-194`, `x-toast` | Dropdown notifikasi topbar terhubung langsung ke unread count & 5 record terbaru `Notifikasi` di DB; feedback aksi Blade & Livewire menggunakan flash server-side (`f5f0954`) + toast real-time (`WithSigapAlerts`). |
| `3.9` | File Upload & Storage | ✅ | `public/storage -> storage/app/public`, `config/filesystems.php:41-56`, `PengaturanDesaController`, `UserController`, `BeritaTable` | Symlink `public/storage` aktif, unggah logo/kop/TTD/foto berita/potensi/fasilitas menyimpan & membersihkan file lama otomatis, dan disk privat `backups` terpisah di `storage/app/backups`. |
| `3.10` | Enum & Lifecycle | ✅ | `app/Enums/{RoleName,LaporanStatus,SuratStatus}.php` | Tiga backed string enum beserta `label()` konsisten pada model, controller, policy, dashboard, dan badge UI. |
| `3.11` | Testing & Tooling | ✅ | `tests/Feature/*Test.php` (`16` berkas test), Pint, Vite, Composer | `48/48` test lulus (`379 assertions`), `./vendor/bin/pint --test` lulus, `npm run build` sukses (`202ms`), `php artisan optimize` sukses, dan `composer check-platform-reqs` `24/24` terpenuhi. |

---

## 4. Audit Keamanan (Fase 4)

| No | Aspek Keamanan | Status | Bukti & Catatan Audit |
|---|---|---|---|
| 1 | Proteksi rute `/admin` (`auth`, `verified`, `role:admin`) | ✅ | Seluruh `67` rute admin berada dalam grup `middleware(['auth', 'verified'])` + `role:admin` (`routes/web.php:17-20`, `routes/admin.php:21-24`). |
| 2 | Proteksi CSRF pada form Blade & komponen Livewire | ✅ | Form menggunakan `@csrf` + `@method(...)` (`admin/pengaturan/edit.blade.php:17-18`, `admin/backup/index.blade.php:15,69-70`) serta token Livewire v4. |
| 3 | Pencegahan XSS (audit output `{!! !!}` & template PDF) | ✅ | Hasil `rg -n "\{\!\!" resources/views` hanya 1 kecocokan pada `resources/views/pdf/surat.blade.php:219` untuk `$resolvedBodyHtml` yang diproses lewat `e()` + `nl2br()` tanpa `eval` Blade (`SuratService.php:196-260`). |
| 4 | Proteksi Mass Assignment (`$fillable` / `#[Fillable]`) | ✅ | Semua model baru dan eksisting (`Pengaturan`, `SuratPenomoran`, `SuratVerifikasi`, `MutasiWarga`, `PotensiDesa`, `FasilitasDesa`, dll.) mendeklarasikan `$fillable` secara eksplisit. |
| 5 | Enkripsi & penyembunyian NIK / No. KK + sanitasi log | ✅ | `Warga` & `Keluarga` memakai cast `encrypted` + `$hidden`; `WargaPolicy::viewFullNik()` membatasi akses NIK utuh; `config/activitylog.php:49-56` mengecualikan `password`, `remember_token`, `nik`, `nik_hash`, `no_kk`, `no_kk_hash` dari log perubahan. |
| 6 | Pencegahan SQL Injection (Eloquent & parameter binding) | ✅ | Seluruh query filter & agregasi menggunakan Query Builder / Eloquent parameter binding. |
| 7 | Regenerasi & invalidasi session Auth | ✅ | Dipertahankan pada `LoginController`, `RegisterController`, `GoogleController`, dan `PasswordResetController`. |
| 8 | Pencegahan self-deactivation Admin | ✅ | Dicegah pada `UserController.php:119`, `UserTable`, dan `UserPolicy.php:30-33`. |
| 9 | Anonimitas pelapor & moderasi status laporan publik | ✅ | `LaporanPublikController.php` dan `AdminLaporanController.php:58-68` (ekspor CSV tanpa identitas pelapor) menjaga anonimitas warga. |
| 10 | Rate limiting pada login, register, & reset password | ✅ | `routes/auth.php:11,14,18` memperketat menjadi `throttle:5,1` pada `POST /login`, `POST /register`, dan `POST /forgot-password` (teruji HTTP 429 pada `ProductionHardeningTest.php`). |
| 11 | Pemisahan `FormRequest` & `Policy` otorisasi granular | ✅ | 5 `FormRequest` (`UserRequest`, `WargaRequest`, `BeritaRequest`, `SuratRequest`, `WilayahRequest`) & 4 `Policy` (`UserPolicy`, `WargaPolicy`, `LaporanPolicy`, `SuratPolicy`) didaftarkan pada `AppServiceProvider.php:31-34` dan diuji di `PolicyTest.php`. |
| 12 | Konfigurasi `APP_DEBUG` & `.env` Git safety | ⚠️ | `.env.example:2,4` sudah diset `APP_ENV=production` dan `APP_DEBUG=false`, dan `.gitignore` melindungi `.env`; hanya `.env:2,4` dev lokal yang masih memakai `APP_DEBUG=true`. |
| 13 | Keamanan file upload, symlink publik, & path traversal backup | ✅ | Validasi mime/size terpusat pada `FormRequest` & komponen, `public/storage` terhubung bersih, arsip backup disimpan di disk privat `backups` (`storage/app/backups`), dan `BackupController::resolveAllowedFile()` memblokir path traversal. |

---

## 5. Audit Kualitas Kode & Kesiapan Produksi (Fase 5)

| No | Aspek Kualitas & Operasional | Status | Bukti & Catatan Audit |
|---|---|---|---|
| 1 | Kebersihan dari kode debug (`dd`, `dump`, `var_dump`, `print_r`) | ✅ | `rg` pada `app/`, `routes/`, `resources/views/` bersih dari pemanggilan helper debug PHP. |
| 2 | Konsistensi gaya kode Laravel Pint | ✅ | `./vendor/bin/pint --test` lulus bersih tanpa pelanggaran. |
| 3 | Kompilasi aset frontend produksi (Vite + Tailwind v4) | ✅ | `npm run build` sukses dalam `202ms` (`public/build/assets/app-Bh9u65KD.css` `97.43 kB`, `manifest.json` `0.33 kB`). |
| 4 | Optimasi framework (`php artisan optimize`) | ✅ | `config 6.15ms`, `events 3.72ms`, `routes 18.20ms`, `views 146.19ms` selesai tanpa error (kemudian dibersihkan kembali lewat `optimize:clear`). |
| 5 | Pencegahan N+1 query pada tabel utama Admin & Publik | ✅ | `with(...)` terpasang pada `UserTable`, `WilayahTable`, `WargaTable`, `KeluargaTable`, `SuratController`, `AdminLaporanController`, `LogController`, `MasyarakatController`, `WargaExport`, `PetaDesaController`, dan `VerifikasiController`. |
| 6 | Eliminasi duplikasi aturan validasi antara Controller & Livewire | ⚠️ | `UserRequest`, `WargaRequest`, `BeritaRequest`, `WilayahRequest` menyediakan `::baseRules()` bersama untuk Controller & Livewire; helper `generateUniqueSlug()` masih terduplikasi ringan pada modul `KategoriLaporan` dan `JenisSurat` (opsional P2). |
| 7 | Konsistensi token visual `desain.md v2.0` | ⚠️ | `desain.md` ada di root repo dan semua view utama, modal Livewire, view baru Phase 1–3, serta `admin/users/_form.blade.php` telah memakai token `desain.md`; beberapa view fallback non-modal lama (`admin/kategori-laporan/{_form,create,edit}.blade.php`, `admin/jenis-surat/{_form,create,edit}.blade.php`, `admin/users/{create,edit}.blade.php`, `admin/wilayah/{create,edit}.blade.php`) masih menyisakan warna hex `#E5E7EB`/`#1F2937`. |
| 8 | Koneksi Database MySQL/MariaDB lokal & status migrasi | ✅ | Layanan MariaDB `127.0.0.1:3306` (`sigap_db`) aktif dan seluruh `26/26` migrasi berstatus `[Ran]`. |
| 9 | Ketersediaan Seeder Data Master untuk Demo/KRENOVA | ✅ | `DatabaseSeeder.php:17-26` menjalankan 8 seeder idempoten (`RoleSeeder`, `PengaturanSeeder`, `WilayahSeeder`, `KategoriLaporanSeeder`, `JenisSuratSeeder`, `BeritaSeeder`, `PotensiSeeder`, `FasilitasSeeder`). |

---

## 6. Blocker P0 Tersisa

**0 Blocker P0 Tersisa.**

Keempat blocker P0 pada audit v1 telah diselesaikan dan terverifikasi lulus uji otomatis:
1. Persistensi Pengaturan Desa, koordinat peta default, upload logo/kop, serta `public/storage` symlink (`0fa6013`) — **Selesai (`✅`)**.
2. Template PDF resmi DomPDF (`resources/views/pdf/surat.blade.php`), `SuratService`, & penomoran otomatis atomik per tahun (`c5658fb`) — **Selesai (`✅`)**.
3. Tanda Tangan Digital (TTD) Kepala Desa + QR Code verifikasi keaslian dokumen publik `/verifikasi/{token}` (`c239461`) — **Selesai (`✅`)**.
4. Modul Admin Data Masyarakat (`/admin/masyarakat`) lengkap CRUD Warga/KK, mutasi, audit validasi, statistik demografi, & Export/Import Excel (`e75190a`) — **Selesai (`✅`)**.

---

## 7. Rekomendasi P1 / P2 Tersisa (Non-Blocker / Opsional)

Daftar berikut merupakan item minor / opsional yang tersisa untuk penyempurnaan pasca-rilis atau ketika fase pengembangan modul non-Admin dimulai:

1. **P1 Operasional Deployment (Environment Server Nyata)**:
   - Aktifkan server Redis/Valkey dan ganti konfigurasi `.env` server sesuai `.env.example` (`APP_ENV=production`, `APP_DEBUG=false`, `SESSION_DRIVER=redis`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`).
   - Isi `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET` dari Google Cloud Console di server produksi.
   - Lengkapi logo, kop surat resmi, dan spesimen TTD PNG transparan Kepala Desa melalui UI Pengaturan Desa & Manajemen Pengguna (`PengaturanSeeder` sudah menandai `TODO`).
2. **P2 Fitur Admin Nice-to-Have (`3 ❌` & `⚠️` Minor)**:
   - `B.6` Tambahkan matriks UI CRUD Permission per Role bila otorisasi granular perlu diubah secara dinamis lewat antarmuka Admin.
   - `B.7` Tambahkan kolom `last_login_at` pada tabel `users` beserta listener event `Illuminate\Auth\Events\Login`.
   - `E.3` Tambahkan kolom SLA per `KategoriLaporan` dan tabel riwayat perubahan status `Laporan`.
   - `G.3`, `J.3`, `K.2` Tingkatkan textarea berita ke editor rich-text ringan (mis. Trix), tambahkan preferensi kanal notifikasi di Pengaturan Desa, ekspor CSV pada `LogController`, serta bersihkan sisa hex warna lama di fallback Blade `_form`/`create`/`edit` dan helper `generateUniqueSlug()`.
   - Aktifkan rute `masyarakat.php`, `rt.php`, dan `kades.php` pada `routes/web.php:21-23` pada tahap pengembangan modul peran operasional masing-masing.

---

## 8. Lampiran Bukti Detail (Path, Baris & Snippet Terverifikasi)

### 8.1 Pengaturan Desa, Storage & Peta Dinamis (`0fa6013`, `afd8f97`)
- **`app/Http/Controllers/Admin/PengaturanDesaController.php:67-97`** — Menyimpan key identitas/peta/media ke tabel `pengaturan`, menghapus file lama di disk `public`, dan membersihkan cache:
```php
        foreach ($textGroups as $key => $group) {
            if ($request->exists($key) || array_key_exists($key, $validated)) {
                Pengaturan::setValue($key, $validated[$key] ?? null, 'text', $group);
            }
        }
        ...
        Cache::forget(Pengaturan::CACHE_KEY);
```
- **`resources/views/publik/peta.blade.php:69-72`** — Pusat peta & zoom mengambil nilai `pengaturan()`:
```javascript
            const defaultLat = {{ (float) pengaturan('koordinat_lat', -7.150975) }};
            const defaultLng = {{ (float) pengaturan('koordinat_lng', 110.140259) }};
            const defaultZoom = {{ (int) pengaturan('zoom_default', 14) }};
            const map = L.map(container).setView([defaultLat, defaultLng], defaultZoom);
```
- **`app/Models/Wilayah.php:83-90`** — Proteksi hapus wilayah induk/terpakai:
```php
    public function hasBlockingRelations(): bool
    {
        return $this->children()->exists()
            || $this->warga()->exists()
            || $this->keluarga()->exists()
            || $this->laporan()->exists()
            || $this->surat()->exists();
    }
```

### 8.2 Surat PDF DomPDF, TTD Digital & QR Verifikasi (`c5658fb`, `c239461`)
- **`app/Services/SuratService.php:30-55,142-165`** — Counter nomor surat atomik (`lockForUpdate()`) dan penyematan TTD + QR hanya ketika `SuratStatus::DITERBITKAN`:
```php
        // TTD Kepala Desa dan QR Verifikasi HANYA ditampilkan untuk surat berstatus DITERBITKAN
        if ($surat->status === SuratStatus::DITERBITKAN) {
            ...
            $token = $this->generateQrToken($surat);
            $verifyUrl = route('verifikasi.show', ['token' => $token]);
            $qrSvg = (string) QrCode::format('svg')->size(110)->margin(1)->generate($verifyUrl);
            $qrSvgBase64 = 'data:image/svg+xml;base64,'.base64_encode($qrSvg);
        }
```
- **`resources/views/pdf/surat.blade.php:218-220`** & **`app/Services/SuratService.php:253-259`** — Satu-satunya output `{!! !!}` sudah disanitasi ketat lewat `e()` + `nl2br()` tanpa `eval` Blade.
- **`app/Http/Controllers/Publik/VerifikasiController.php:19-47`** — Validasi token QR publik & deteksi pemindaian ulang dari IP berbeda.

### 8.3 Data Masyarakat, Excel Safety, Dashboard, Audit Trail, Backup & Security (`e75190a`..`94c7352`)
- **`app/Exports/WargaExport.php:56-89`** — Masking NIK default & proteksi formula injection `^[=+\-@]`.
- **`app/Http/Controllers/Admin/AdminLaporanController.php:20,58-68`** — Otorisasi `viewAny` & ekspor CSV monitoring laporan tanpa kolom identitas pelapor.
- **`app/Http/Controllers/Admin/DashboardAdminController.php:24-148`** — Agregasi 7 hari nyata, breakdown `LaporanStatus`/`SuratStatus`, 5 `Notifikasi` terbaru, serta check DB/Redis/Queue/Storage symlink (`layouts/dashboard.blade.php:184-194`).
- **`config/activitylog.php:49-56`** — Mengecualikan atribut sensitif (`password`, `remember_token`, `nik`, `nik_hash`, `no_kk`, `no_kk_hash`) dari pencatatan diff.
- **`app/Http/Controllers/Admin/BackupController.php:45-95`** & **`routes/console.php:11-12`** — Backup manual/harian (`backup:run`, `backup:clean`) pada disk privat `backups` dengan validasi `resolveAllowedFile()`.
- **`app/Http/Requests/Admin/UserRequest.php:27`**, **`app/Providers/AppServiceProvider.php:31-34`**, & **`routes/auth.php:11-21`** — Aturan `required_if:role,ketua_rt`, registrasi 4 Policy, rate limit `throttle:5,1`, serta reset password.

---

## 9. Lampiran Hasil Verifikasi Perintah (v2)

| Perintah | Hasil | Ringkasan Output Teramati |
|---|---|---|
| `git rev-parse --short HEAD` | Exit 0 | `94c7352` (`14` commit di atas baseline `fb4c237`) |
| `php artisan --version` | Exit 0 | `Laravel Framework 13.44.1` |
| `php artisan test --compact` | Exit 0 | `{"tool":"phpunit","result":"passed","tests":48,"passed":48,"assertions":379,"duration_ms":3834}` |
| `./vendor/bin/pint --test` | Exit 0 | `{"tool":"pint","result":"passed"}` |
| `npm run build` | Exit 0 | `vite v8.4.0`: `public/build/manifest.json` (`0.33 kB`), `app-Bh9u65KD.css` (`97.43 kB`), `202ms` |
| `php artisan migrate:status` | Exit 0 | Seluruh `26/26` migrasi berstatus `[Ran]` pada `sigap_db` (`127.0.0.1:3306`) |
| `php artisan route:list --path=admin` | Exit 0 | `Showing [67] routes` |
| `php artisan route:list --path=verifikasi` | Exit 0 | `Showing [1] route` (`GET\|HEAD verifikasi/{token} verifikasi.show`) |
| `php artisan route:list --path=auth` | Exit 0 | `Showing [2] routes` (`auth/google`, `auth/google/callback`) |
| `php artisan schedule:list` | Exit 0 | `0 0 * * * php artisan backup:run --disable-notifications` & `backup:clean --disable-notifications` |
| `php artisan optimize` (+ `optimize:clear`) | Exit 0 | `config 6.15ms`, `events 3.72ms`, `routes 18.20ms`, `views 146.19ms` (kemudian dibersihkan bersih) |
| `composer check-platform-reqs` | Exit 0 | Seluruh `24/24` requirement platform `success` (`php 8.5.11`, `ext-gd 8.5.11`, `ext-zip 1.22.8`, dll.) |
| `rg -n "\{\!\!" resources/views` | Exit 0 | Hanya 1 baris (`resources/views/pdf/surat.blade.php:219`) untuk `$resolvedBodyHtml` ter-escape |
| `rg -n "dd\(|dump\(|var_dump\(|print_r\(" app resources/views routes` | Exit 0 | `0` temuan fungsi debug PHP (hanya method JS `add()` / `.dispatch()` di `toast.blade.php`) |

---

## 10. Perbandingan v1 → v2

| Kategori | v1 (`fb4c237`) | v2 (`94c7352`) | Delta (Kesiapan) | Perubahan Utama |
|---|---:|---:|---:|---|
| A. Dashboard Admin | 50.0% (2✅ 1⚠️ 2❌) | 100.0% (5✅) | **+50.0 pp** | Tren 7 hari nyata DB, breakdown status, 5 notifikasi bell dinamis, health check DB/Redis/Queue/Storage |
| B. Manajemen User & Role | 68.8% (5✅ 1⚠️ 2❌) | 75.0% (6✅ 2❌) | **+6.2 pp** | `rt_id` wajib untuk `ketua_rt` via `UserRequest`, alur lupa/reset password (`throttle:5,1`), upload/hapus TTD |
| C. Manajemen Wilayah & GIS | 57.1% (3✅ 2⚠️ 2❌) | 100.0% (7✅) | **+42.9 pp** | Editor poligon Leaflet.Draw + import `.geojson`, validasi `Polygon`/`MultiPolygon`, proteksi hapus hierarki, koordinat peta dinamis |
| D. Data Masyarakat (Warga & KK) | 40.0% (2✅ 3❌) | 100.0% (5✅) | **+60.0 pp** | Modul `/admin/masyarakat` CRUD Warga & KK, mutasi, statistik demografi, audit kualitas data, Excel Import/Export aman |
| E. Manajemen Laporan & Kategori | 50.0% (2✅ 2❌) | 75.0% (3✅ 1❌) | **+25.0 pp** | Monitoring `/admin/laporan` read-only + filter wilayah/status/tanggal + ekspor CSV tanpa ekspos pelapor |
| F. Manajemen Surat & Jenis Surat | 20.0% (1✅ 4❌) | 100.0% (5✅) | **+80.0 pp** | `SuratService`, template PDF DomPDF, kode klasifikasi & counter penomoran tahunan atomik, arsip `/admin/surat`, TTD + QR |
| G. Konten Publik | 37.5% (1✅ 1⚠️ 2❌) | 87.5% (3✅ 1⚠️) | **+50.0 pp** | Upload & hapus foto sampul Berita otomatis + tombol `Pratinjau` langsung ke artikel publik |
| H. Manajemen Potensi Desa | 0.0% (3❌) | 100.0% (3✅) | **+100.0 pp** | Migrasi, model, seeder, CRUD Admin Livewire, & integrasi nyata `/potensi-desa` + `/peta-desa` |
| I. Manajemen Fasilitas Desa | 0.0% (2❌) | 100.0% (2✅) | **+100.0 pp** | Migrasi, model, seeder, CRUD Admin Livewire, & marker fasilitas pada peta publik `/peta-desa` |
| J. Pengaturan Desa | 16.7% (1⚠️ 2❌) | 83.3% (2✅ 1⚠️) | **+66.6 pp** | Tabel `pengaturan` persisten + cache `pengaturan()`, upload & pratinjau logo/kop, konfigurasi pusat peta GIS |
| K. Log Aktivitas / Audit Trail | 0.0% (2❌) | 75.0% (1✅ 1⚠️) | **+75.0 pp** | `spatie/laravel-activitylog` v5 pada 7 model utama + filter log `/admin/log` & audit akses NIK/KK |
| L. Backup Data | 0.0% (2❌) | 100.0% (2✅) | **+100.0 pp** | `spatie/laravel-backup` v10, disk privat `backups`, CRUD/unduh aman traversal, & jadwal harian |
| **Subtotal Menu Admin (A–L)** | **38.0% (16✅ 6⚠️ 28❌)** | **91.0% (44✅ 3⚠️ 3❌)** | **+53.0 pp** | **+28 modul/item menu Admin kini berfungsi penuh** |
| Fitur Pendukung (3.1–3.11) | 45.5% (2✅ 6⚠️ 3❌) | 86.4% (8✅ 3⚠️) | **+40.9 pp** | DomPDF, TTD/QR, Laravel Excel, Leaflet/GIS, Notifikasi DB, Upload/Symlink, +31 test fitur baru |
| Keamanan Aplikasi (Fase 4) | 84.6% (9✅ 4⚠️) | 96.2% (12✅ 1⚠️) | **+11.6 pp** | `throttle:5,1`, 5 `FormRequest`, 4 `Policy`, eksklusi atribut sensitif log, allowlist path backup |
| Kualitas Kode & Produksi (Fase 5) | 77.8% (5✅ 4⚠️) | 88.9% (7✅ 2⚠️) | **+11.1 pp** | Shared `baseRules`, MariaDB `26/26` `[Ran]`, `DatabaseSeeder` demo KRENOVA 8 seeder idempoten |
| **TOTAL KESELURUHAN** | **50.6% (32✅ 20⚠️ 31❌)** | **91.0% (71✅ 9⚠️ 3❌)** | **+40.4 pp** | **Blocker P0 turun 4 → 0; Test suite naik 17 → 48 (`379 assertions`)** |
