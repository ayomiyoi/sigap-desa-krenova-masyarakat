# Laporan Audit Fitur Admin Panel & Infrastruktur Pendukung — SIGAP

- **Tanggal Audit**: 2026-11-29
- **Commit Referensi**: `fb4c237` (branch `main`, working tree bersih saat audit dimulai)
- **Lingkungan Runtime**: `Laravel Framework 13.44.1`, `PHP 8.5.11`
- **Lingkup Audit**: Panel Admin (`/admin`), otentikasi & otorisasi RBAC, integrasi portal publik terkait, fitur pendukung (`Google OAuth`, `DomPDF`, `TTD Digital`, `Laravel Excel`, `Redis/Predis`, `Spatie Permission`, `Leaflet/GIS`, `Notifikasi`, `Upload/Storage`, `Enum/Lifecycle`, `Testing`), keamanan, serta kualitas kode.
- **Sifat Audit**: **Read-only audit** (tidak ada perubahan kode aplikasi yang dilakukan).

---

## 1. Ringkasan Eksekutif

Panel Admin SIGAP telah memiliki **fondasi Tahap 1 yang solid dan berjalan baik** untuk otentikasi lokal + OAuth Google, manajemen akun & role dasar, master wilayah & GeoJSON, kategori laporan, jenis surat, publikasi konten desa, enkripsi data sensitif NIK/No. KK, UI frosted-glass (`Livewire v4` modal CRUD + toast alerts), serta perlindungan rute `/admin`.

Namun, **modul operasional lanjutan Admin dan fitur dokumen resmi belum dibangun**: belum ada modul Data Masyarakat di Admin, tidak ada monitoring Laporan & Surat, template PDF (`DomPDF`) belum tersedia, mekanisme Tanda Tangan Digital (`TTD`) Kepala Desa belum ada, class `Excel` Import/Export belum dibuat, persistensi `PengaturanDesaController` masih validasi saja, modul `Potensi` & `Fasilitas` masih placeholder kosong, serta `Log Aktivitas` dan `Backup Data` belum diimplementasikan. Selain itu, `.env` lokal saat ini menggunakan `database` untuk session/cache/queue alih-alih `redis`, dan MariaDB lokal sedang nonaktif selama audit berlangsung.

### Tabel Skor Kesiapan per Kategori

> **Rumus Skor Kesiapan**: `(✅ Berfungsi + 0,5 × ⚠️ Bermasalah) / Item Relevan × 100%`. Kolom **Lulus Penuh** menunjukkan `✅ / Item Relevan × 100%` tanpa bobot parsial.

| Kategori Audit | Total Item | ✅ Berfungsi | ⚠️ Bermasalah | ❌ Belum Ada | 🔒 N/A | Kesiapan (%) | Lulus Penuh (%) |
|---|---:|---:|---:|---:|---:|---:|---:|
| A. Dashboard Admin | 5 | 2 | 1 | 2 | 0 | 50.0% | 40.0% |
| B. Manajemen User & Role | 8 | 5 | 1 | 2 | 0 | 68.8% | 62.5% |
| C. Manajemen Wilayah & GIS | 7 | 3 | 2 | 2 | 0 | 57.1% | 42.9% |
| D. Data Masyarakat (Warga & KK) | 5 | 2 | 0 | 3 | 0 | 40.0% | 40.0% |
| E. Manajemen Laporan & Kategori | 4 | 2 | 0 | 2 | 0 | 50.0% | 50.0% |
| F. Manajemen Surat & Jenis Surat | 5 | 1 | 0 | 4 | 0 | 20.0% | 20.0% |
| G. Konten Publik (Berita/Pengumuman/Agenda) | 4 | 1 | 1 | 2 | 0 | 37.5% | 25.0% |
| H. Manajemen Potensi Desa | 3 | 0 | 0 | 3 | 0 | 0.0% | 0.0% |
| I. Manajemen Fasilitas Desa | 2 | 0 | 0 | 2 | 0 | 0.0% | 0.0% |
| J. Pengaturan Desa | 3 | 0 | 1 | 2 | 0 | 16.7% | 0.0% |
| K. Log Aktivitas / Audit Trail | 2 | 0 | 0 | 2 | 0 | 0.0% | 0.0% |
| L. Backup Data | 2 | 0 | 0 | 2 | 0 | 0.0% | 0.0% |
| **Subtotal Menu Admin (A–L)** | **50** | **16** | **6** | **28** | **0** | **38.0%** | **32.0%** |
| Fitur Pendukung (3.1 – 3.11) | 11 | 2 | 6 | 3 | 0 | 45.5% | 18.2% |
| Keamanan Aplikasi (Fase 4) | 13 | 9 | 4 | 0 | 0 | 84.6% | 69.2% |
| Kualitas Kode & Produksi (Fase 5) | 9 | 5 | 4 | 0 | 0 | 77.8% | 55.6% |
| **TOTAL KESELURUHAN** | **83** | **32** | **20** | **31** | **0** | **50.6%** | **38.6%** |

> **Catatan Ruang Lingkup (`🔒 N/A`)**: Aksi operasional non-Admin—seperti pengajuan surat/laporan warga (`masyarakat`), verifikasi/tindak lanjut oleh `ketua_rt`, dan persetujuan akhir oleh `kepala_desa`—secara arsitektural dipisahkan ke `routes/masyarakat.php`, `routes/rt.php`, dan `routes/kades.php` yang masih dikomentari pada `routes/web.php:17-19`.

---

## 2. Checklist Lengkap Fitur Panel Admin (Menu A–L)

### A. Dashboard Admin
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `A.1` | Route `/admin` dilindungi `auth`, `verified`, & `role:admin` | ✅ | Terpasang pada `routes/web.php:13-16` dan `routes/admin.php:12-16`. |
| `A.2` | Kartu statistik utama (User, Warga, Laporan, Surat) dari DB | ✅ | `DashboardAdminController.php:16-21` menghitung `User::count()`, `Warga::count()`, `Laporan::count()`, `Surat::count()`. |
| `A.3` | Grafik tren mingguan (7 hari terakhir) berbasis data nyata | ⚠️ | `admin/dashboard.blade.php:108-118` menggunakan array statis hardcoded `$bars` (bukan agregasi DB mingguan). |
| `A.4` | Breakdown distribusi status & aktivitas/notifikasi antrean | ❌ | `DashboardAdminController.php:14-22` tidak mengirim breakdown `LaporanStatus`/`SuratStatus`; bell di `layouts/dashboard.blade.php:154-160` statis. |
| `A.5` | Widget status sistem (Redis, Queue, Storage symlink, DB) | ❌ | Tidak ada health check komponen infrastruktur pada controller maupun view `admin/dashboard.blade.php`. |

### B. Manajemen User & Role
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `B.1` | Daftar user, live search (`nama`, `email`, `no_hp`), filter role, paginasi | ✅ | `UserTable.php:22-27,202-216` dengan `#[Url]`, eager load `roles`/`wilayah`, `paginate(15)`. |
| `B.2` | Tambah user via modal CRUD, hash password, & notifikasi toast | ✅ | `UserTable.php:64-68,86-133` + `UserController.php:32-56`. |
| `B.3` | Edit user, `syncRoles`, penugasan `rt_id`, & ubah password opsional | ✅ | `UserTable.php:70-119` (`syncRoles([$validated['role']])`) + `UserController.php:67-99`. |
| `B.4` | Nonaktifkan/aktifkan (`is_active`) & proteksi nonaktif akun sendiri | ✅ | `UserTable.php:135-175` + `UserController.php:101-110` menolak jika `id === auth()->id()`. |
| `B.5` | Akun nonaktif (`is_active = false`) diblokir saat login lokal & Google | ✅ | `LoginController.php:32-40` dan `GoogleController.php:76-80` memeriksa `$user->is_active`. |
| `B.6` | Matriks manajemen Role & Permission UI di Admin | ❌ | `routes/admin.php:12-28` hanya mengelola user; tabel `permissions` belum di-seed maupun memiliki UI CRUD. |
| `B.7` | Pencatatan & tampilan `last_login_at` pada daftar pengguna | ❌ | Migrasi `users` (`0001_01_01_000000` & `2026_11_28_000002`) belum memiliki kolom `last_login_at`. |
| `B.8` | Validasi kondisional `rt_id` untuk `ketua_rt` & forgot password | ⚠️ | `UserTable.php:93` mengizinkan `rt_id` `nullable` untuk `ketua_rt`; `routes/auth.php` belum menyediakan alur reset password. |

### C. Manajemen Wilayah & GIS
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `C.1` | CRUD Wilayah hierarkis (`desa`, `dusun`, `rw`, `rt`, `parent_id`, `kode` unik) | ✅ | `WilayahTable.php:64-98`, `WilayahController.php:28-74`, migrasi `2026_11_28_000001_create_wilayah_table.php:11-23`. |
| `C.2` | Search nama/kode, filter tingkat, & blokir self-parenting | ✅ | `WilayahTable.php:69-73,148-163` (`Rule::notIn([$this->editingId])`). |
| `C.3` | Input & cast GeoJSON (`array`) dengan validasi skema GeoJSON | ⚠️ | `Wilayah.php:28` cast `'geojson' => 'array'`, namun hanya input `<textarea>` (`wilayah-table.blade.php:127`) tanpa unggah file `.geojson` atau validasi tipe Geometry/Polygon. |
| `C.4` | Peta interaktif Leaflet / Leaflet.Draw di Admin Wilayah | ❌ | `wilayah-table.blade.php:1-150` tidak memuat Leaflet; peta interaktif hanya ada di publik (`resources/views/publik/peta.blade.php`). |
| `C.5` | Render poligon GeoJSON & fokus RT di Peta Publik (`/peta-desa`) | ✅ | `PetaDesaController.php:11-19`, `publik/peta.blade.php:74-106` me-render layer GeoJSON aman dengan `try/catch`. |
| `C.6` | Proteksi hapus induk wilayah agar child tidak yatim | ⚠️ | `2026_11_28_000001:13-15` memakai `nullOnDelete()`; `WilayahTable.php:114-123` langsung menghapus tanpa cek `children()->exists()` atau `warga()->exists()`. |
| `C.7` | Pengaturan pusat koordinat peta desa dinamis | ❌ | `publik/peta.blade.php:69` hardcode `setView([-7.150975, 110.140259], 14)`. |

### D. Manajemen Data Masyarakat (Warga & KK)
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `D.1` | Tabel `keluarga` & `warga` dengan enkripsi NIK/No. KK + SHA-256 hash | ✅ | `2026_11_28_000003:13-14`, `2026_11_28_000004:22-23`, `Keluarga.php:28-43`, `Warga.php:38-53`. |
| `D.2` | Route, Controller, & UI Admin CRUD Data Warga & Keluarga (`/admin/masyarakat`) | ❌ | Tidak ada route maupun controller masyarakat/warga/keluarga di `routes/admin.php` & `app/Http/Controllers/Admin/`. |
| `D.3` | Tracking status kependudukan & log mutasi (lahir/wafat/pindah) | ❌ | Migrasi `2026_11_28_000004_create_warga_table.php:11-39` tidak memuat status hidup/wafat/pindah maupun tabel mutasi. |
| `D.4` | Import & Export Excel Data Penduduk (`maatwebsite/excel`) | ❌ | Direktori `app/Exports/` dan `app/Imports/` belum ada. |
| `D.5` | Penyembunyian atribut sensitif `nik`, `no_kk`, dan hash dari serialisasi | ✅ | `$hidden = ['nik', 'nik_hash']` (`Warga.php:29-32`) & `$hidden = ['no_kk', 'no_kk_hash']` (`Keluarga.php:20-23`), teruji di `AdminAndPublikTest.php:206-213`. |

### E. Manajemen Laporan & Kategori
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `E.1` | CRUD Kategori Laporan, slug unik, toggle aktif, & proteksi FK hapus | ✅ | `KategoriLaporanTable.php:56-125,146-160` & `KategoriLaporanController.php:26-94`. |
| `E.2` | Monitoring daftar & detail laporan warga di Panel Admin (read-only) | ❌ | `routes/admin.php:12-28` tidak mendaftarkan route monitoring `/admin/laporan`. |
| `E.3` | Konfigurasi SLA, aturan prioritas, & riwayat perubahan status | ❌ | Skema `kategori_laporan` & `laporan` tidak memiliki pengaturan SLA atau tabel history log. |
| `E.4` | Pemisahan wewenang (Admin tidak verifikasi) & filter publik aman | ✅ | `routes/admin.php` bebas aksi moderasi laporan; `LaporanPublikController.php:14-35` menyembunyikan status `BARU`/`DITOLAK_RT` serta relasi `user`. |

### F. Manajemen Surat & Jenis Surat
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `F.1` | CRUD Jenis Surat, persyaratan dinamis, `template_isi`, slug unik, toggle aktif | ✅ | `JenisSuratTable.php:60-126`, `JenisSuratController.php:26-98`, `jenis-surat-table.blade.php:91-127`. |
| `F.2` | Template Blade PDF resmi (`resources/views/pdf/...`) & pratinjau | ❌ | Folder `resources/views/pdf/` tidak ditemukan; belum ada mekanisme render/pratinjau PDF di Admin. |
| `F.3` | Monitoring pengajuan & arsip surat terbit di Admin (`/admin/surat`) | ❌ | `routes/admin.php:12-28` tidak menyediakan endpoint daftar/arsip pengajuan `Surat`. |
| `F.4` | Konfigurasi kode surat & format/counter nomor surat otomatis | ❌ | `2026_11_28_000006_create_jenis_surat_table.php` & `config/sigap.php` belum menyimpan format nomor surat/kode klasifikasi. |
| `F.5` | Manajemen unggah Tanda Tangan Digital (TTD) & kode QR validasi | ❌ | Pencarian `ttd|signature|qr|qrcode` = 0 temuan di seluruh `app/`, `config/`, `routes/`, dan `resources/views/`. |

### G. Konten Publik (Berita, Pengumuman & Agenda)
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `G.1` | CRUD Berita/Pengumuman/Agenda via modal, filter tipe, slug, jadwal terbit | ✅ | `BeritaTable.php:55-135`, `BeritaController.php:27-72`, `Berita.php:46-50` (`scopePublished`). |
| `G.2` | Upload gambar thumbnail/cover (`foto`) dari panel Admin | ❌ | Kolom `foto` ada di `2026_11_28_000010_create_berita_table.php:17` & `Berita.php:18`, tetapi form `berita-table.blade.php:93-138` & `BeritaController.php` belum menginput/mengunggah `foto`. |
| `G.3` | Editor rich text / format konten terstruktur | ⚠️ | `berita-table.blade.php:127` hanya menggunakan `<textarea>` polos tanpa editor format kaya. |
| `G.4` | Tombol pratinjau halaman publik dari tabel Admin | ❌ | `berita-table.blade.php:59-64` hanya memiliki tombol `Edit` dan `Hapus`. |

### H. Manajemen Potensi Desa
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `H.1` | Skema DB, Migration, & Model `PotensiDesa` / `Wisata` / `Umkm` | ❌ | Tidak ditemukan pada `app/Models/` maupun `database/migrations/`. |
| `H.2` | Route, Controller, & UI CRUD Admin Potensi Desa | ❌ | Tidak tersedia pada `routes/admin.php` maupun `app/Http/Controllers/Admin/`. |
| `H.3` | Integrasi data nyata ke halaman publik `/potensi-desa` | ❌ | `PotensiDesaController.php:12-17` mengembalikan `'wisata' => [], 'umkm' => []` hardcoded. |

### I. Manajemen Fasilitas Desa
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `I.1` | Skema DB, Model, CRUD Admin, & map picker koordinat fasilitas | ❌ | Tidak ditemukan pada `app/Models/`, `database/migrations/`, maupun `routes/admin.php`. |
| `I.2` | Layer titik fasilitas umum pada Peta Publik `/peta-desa` | ❌ | `PotensiDesaController.php:16` mengirim `'fasilitas' => []`; `PetaDesaController.php` hanya menampilkan RT. |

### J. Pengaturan Desa
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `J.1` | Form UI identitas lengkap & field upload logo/kop surat | ⚠️ | `admin/pengaturan/edit.blade.php:10-42` lengkap secara form, namun belum menampilkan pratinjau file logo/kop yang aktif. |
| `J.2` | Penyimpanan persisten identitas desa ke DB & file ke Storage | ❌ | `PengaturanDesaController.php:19-38` hanya memvalidasi lalu mengembalikan flash info bahwa persistensi belum diimplementasikan (`edit()` membaca `config('sigap.identitas', [])`). |
| `J.3` | Pengaturan koordinat pusat peta GIS & konfigurasi notifikasi sistem | ❌ | `config/sigap.php:10-19` & form pengaturan belum mencakup koordinat peta maupun parameter notifikasi. |

### K. Log Aktivitas / Audit Trail
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `K.1` | Infrastruktur logging (`spatie/laravel-activitylog` / tabel audit & akses data sensitif) | ❌ | Tidak terpasang di `composer.json:8-18`; tidak ada tabel audit pada `database/migrations/`. |
| `K.2` | Halaman riwayat aktivitas di Panel Admin beserta filter & export | ❌ | Tidak tersedia pada `routes/admin.php` dan `layouts/dashboard.blade.php:63-77`. |

### L. Backup Data
| Kode | Item Audit | Status | Temuan & Bukti Singkat |
|---|---|---|---|
| `L.1` | Service/package backup database & storage (`spatie/laravel-backup` / command artisan) | ❌ | Tidak terpasang di `composer.json:8-18`; `routes/console.php` hanya berisi command `inspire`. |
| `L.2` | Halaman Admin pengelolaan, unduh arsip, & jadwal backup otomatis | ❌ | Tidak ada route, controller, maupun view backup di Panel Admin. |

---

## 3. Audit Fitur Pendukung & Infrastruktur Teknis

| Kode | Komponen Pendukung | Status | Paket / Lokasi Terkait | Temuan Detail |
|---|---|---|---|---|
| `3.1` | Google OAuth | ⚠️ | `laravel/socialite` `5.33.0`, `GoogleController.php`, `config/services.php:38-42` | Alur redirect, callback, link email eksisting, auto-role `masyarakat`, blokir user nonaktif, serta graceful error saat kredensial kosong sudah berfungsi & lulus tes (`AuthAndRoleTest.php:95-173`). Namun di `.env:53-54` `GOOGLE_CLIENT_ID`/`SECRET` kosong dan migrasi `2026_11_24_162237:15` memakai `index()` bukan `unique()` pada `google_id`. |
| `3.2` | DomPDF (PDF Surat) | ❌ | `barryvdh/laravel-dompdf` `3.1.2`, `config/dompdf.php` | Paket & konfigurasi (`chroot` aman ke `base_path()`) sudah terpasang, tetapi **belum ada template Blade PDF** (`resources/views/pdf/` tidak ada), tidak ada `SuratService`, dan tidak ada pemanggilan `Pdf::` di codebase. |
| `3.3` | Tanda Tangan Digital (TTD) | ❌ | *(Blocker P0)* | Tidak ada kolom TTD pada `users` maupun `surat`, tidak ada UI unggah spesimen TTD Kepala Desa, tidak ada integrasi TTD ke dokumen, dan tidak ada generator QR verifikasi. |
| `3.4` | Laravel Excel | ❌ | `maatwebsite/excel` `4.0.7`, `config/excel.php` | Paket, config, `ext-zip` `8.5.11`, dan `ext-gd` `8.5.11` sudah siap, tetapi **tidak ada satupun class di `app/Exports/` atau `app/Imports/`** serta belum ada route export/import di Admin. |
| `3.5` | Redis & Predis | ⚠️ | `predis/predis` `3.8.0`, `config/database.php:146-182`, `.env:30-51` | `.env.example` sudah mengarahkan `SESSION_DRIVER`, `QUEUE_CONNECTION`, `CACHE_STORE` ke `redis` dengan `REDIS_CLIENT=predis`. Namun `.env:31-41` aktif masih memakai driver `database` (`SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database`) karena layanan Redis belum berjalan di mesin lokal. |
| `3.6` | Spatie Permission | ⚠️ | `spatie/laravel-permission` `8.5.0`, `bootstrap/app.php:18-22`, `RoleSeeder.php` | Trait `HasRoles`, 4 role (`masyarakat`, `ketua_rt`, `kepala_desa`, `admin`), alias middleware `role`/`permission`, serta proteksi grup `role:admin` berfungsi penuh & lulus tes. Namun permission granular belum dimanfaatkan dan 3 modul role lainnya masih dikomentari (`routes/web.php:17-19`). |
| `3.7` | Leaflet & GIS | ⚠️ | `publik/peta.blade.php`, `Wilayah.php`, `2026_11_28_000007_create_laporan_table.php` | Peta publik `/peta-desa` merender GeoJSON RT dengan baik, model `Wilayah` & `Laporan` siap menyimpan GeoJSON + `decimal(10,7)`. Kekurangan: belum ada peta/Leaflet.Draw di panel Admin untuk menggambar/pratinjau batas wilayah (`wilayah-table.blade.php:127`). |
| `3.8` | Notifikasi | ⚠️ | `app/Models/Notifikasi.php`, `2026_11_28_000009_create_notifikasi_table.php`, `layouts/dashboard.blade.php` | Tabel & model relasi `Notifikasi` tersedia, namun belum ada service/class pengirim notifikasi. Ikon lonceng pada topbar Admin (`layouts/dashboard.blade.php:154-160`) masih statis tanpa query unread maupun dropdown list. Feedback interaksi CRUD sudah memakai `x-toast`. |
| `3.9` | File Upload & Storage | ⚠️ | `config/filesystems.php:41-48`, `.env:38`, `PengaturanDesaController.php:30-31` | Disk `public` terkonfigurasi dan validasi mime/ukuran sudah ada di pengaturan desa. Namun symlink `public/storage` belum dibuat (`ls public` tidak menampilkan `storage`), tidak ada `Store`/hapus file lama, dan CRUD Berita Admin belum menangani upload `foto`. |
| `3.10` | Enum & Lifecycle | ✅ | `app/Enums/{RoleName,LaporanStatus,SuratStatus}.php` | Ketiga backed string enum beserta helper `label()` terdefinisi rapi dan di-cast langsung di `Laporan.php:47` & `Surat.php:44`. |
| `3.11` | Testing & Tooling | ✅ | `tests/Feature/{AuthAndRoleTest,AdminAndPublikTest}.php`, `pint`, `vite` | `php artisan test --compact` lulus 17/17 test (138 assertions, 1068 ms) pada SQLite `:memory:`; `./vendor/bin/pint --test` lulus; `npm run build` sukses (163 ms); `php artisan optimize` sukses. |

---

## 4. Audit Keamanan & Kualitas Kode (FASE 4 & 5)

### 4.1 Audit Keamanan
| No | Aspek Keamanan | Status | Bukti & Catatan Audit |
|---|---|---|---|
| 1 | Proteksi rute `/admin` (`auth`, `verified`, `role:admin`) | ✅ | `routes/web.php:13`, `routes/admin.php:14`; diuji pada `AdminAndPublikTest.php:39-49`. |
| 2 | Proteksi CSRF pada form Blade & komponen Livewire | ✅ | `@csrf` di `auth/login.blade.php:36`, `admin/pengaturan/edit.blade.php:11`, `layouts/dashboard.blade.php:171`. |
| 3 | Pencegahan XSS (tidak ada output mentah `{!! !!}`) | ✅ | Hasil `rg -n "\{\!\!" resources/views` nihil (exit 1); semua teks pengguna memakai `{{ }}`. |
| 4 | Proteksi Mass Assignment (`$fillable` / `#[Fillable]`) | ✅ | Seluruh 10 model mendefinisikan daftar `$fillable` atau `#[Fillable]` eksplisit; tidak ada `$guarded = []`. |
| 5 | Enkripsi & penyembunyian NIK / No. KK (`encrypted` + SHA-256 + `$hidden`) | ✅ | `Warga.php:29-53` dan `Keluarga.php:20-43`; lulus uji pada `AdminAndPublikTest.php:186-213`. |
| 6 | Pencegahan SQL Injection (Eloquent & parameter binding) | ✅ | `UserTable.php:205-209`, `WilayahTable.php:151-152` menggunakan binding Eloquent; tanpa raw query rentan. |
| 7 | Regenerasi & invalidasi session Auth | ✅ | `LoginController.php:42,50-52`, `GoogleController.php:83`, `RegisterController.php:40`. |
| 8 | Pencegahan self-deactivation Admin | ✅ | `UserController.php:103-105` dan `UserTable.php:139-143`. |
| 9 | Anonimitas pelapor & moderasi status laporan publik | ✅ | `LaporanPublikController.php:14-35` mengecualikan status `BARU`/`DITOLAK_RT` & tidak me-load `user`. |
| 10 | Rate limiting pada login & register | ⚠️ | `routes/auth.php:10,13` menggunakan `throttle:10,1` (bukan batas lebih ketat `throttle:5,1` seperti standar audit keamanan umum). |
| 11 | Pemisahan `FormRequest` & `Policy` otorisasi granular | ⚠️ | Direktori `app/Http/Requests/` dan `app/Policies/` belum ada; validasi & otorisasi masih berada di controller/komponen dan middleware route. |
| 12 | Konfigurasi `APP_DEBUG` & `.env` Git safety | ⚠️ | `.gitignore:3` aman mengecualikan `.env`, namun `.env:4` bernilai `APP_DEBUG=true` (wajib diubah menjadi `false` saat rilis produksi). |
| 13 | Keamanan file upload & ketersediaan `public/storage` | ⚠️ | Validasi upload pada `PengaturanDesaController.php:30-31` sudah membatasi `mimes:jpg,jpeg,png,webp` dan `max:2048`, namun belum memproses penyimpanan fisik maupun `storage:link`. |

### 4.2 Audit Kualitas Kode & Kesiapan Build
| No | Aspek Kualitas & Operasional | Status | Bukti & Catatan Audit |
|---|---|---|---|
| 1 | Kebersihan dari kode debug (`dd`, `dump`, `var_dump`, `print_r`) | ✅ | `rg` di `app/`, `routes/`, `resources/views/` bersih dari helper debug PHP. |
| 2 | Konsistensi gaya kode Laravel Pint | ✅ | `./vendor/bin/pint --test` lulus tanpa pelanggaran. |
| 3 | Kompilasi aset frontend produksi (Vite + Tailwind v4) | ✅ | `npm run build` sukses dalam `163ms` (`app-ChQePFse.css` 79.05 kB, `manifest.json` 0.33 kB). |
| 4 | Optimasi framework (`php artisan optimize`) | ✅ | `config` (8.11ms), `events` (0.88ms), `routes` (18.01ms), `views` (191.24ms) selesai tanpa error (cache dibersihkan kembali setelah cek). |
| 5 | Pencegahan N+1 query pada tabel utama Admin & Publik | ✅ | `UserTable.php:203`, `UserController.php:19`, `WilayahTable.php:149`, `PetaDesaController.php:13` memakai `with(...)`. |
| 6 | Duplikasi aturan validasi antara Controller & Livewire | ⚠️ | Aturan validasi & helper `generateUniqueSlug()` terduplikasi antara pasangan Controller (`app/Http/Controllers/Admin/*`) dan komponen Livewire (`app/Livewire/Admin/*`). |
| 7 | Konsistensi token visual `design.md v2.0` pada seluruh view fallback | ⚠️ | Tampilan utama Admin sudah memakai token desain modern (`head-assets.blade.php`, `app.css`), namun file `design.md` belum ada di root repo dan view fallback `_form.blade.php` (`admin/users/_form.blade.php:40,42`) masih memakai hex lama (`#E5E7EB`, `#1F2937`). |
| 8 | Koneksi Database MySQL/MariaDB lokal saat audit | ⚠️ | `php artisan migrate:status` gagal (`SQLSTATE[HY000] [2002] Connection refused` ke `127.0.0.1:3306`) karena layanan MariaDB lokal sedang mati saat audit. |
| 9 | Ketersediaan Seeder Data Master untuk Demo/KRENOVA | ⚠️ | `DatabaseSeeder.php:15-20` hanya memanggil `RoleSeeder`, belum menyertakan seeder contoh Wilayah RT, Kategori Laporan, Jenis Surat, maupun Berita. |

---

## 5. Daftar Blocker (Fitur Wajib Ada tetapi Hilang / Belum Berfungsi)

1. **Tanda Tangan Digital (TTD) & Verifikasi Dokumen Surat (`❌ Blocker P0`)**:
   - Aplikasi layanan surat desa digital tidak dapat menerbitkan surat resmi yang sah karena belum ada fitur unggah/simpan TTD Kepala Desa maupun stempel/QR verifikasi pada template surat.
2. **Template & Layanan Generator PDF Surat dengan DomPDF (`❌ Blocker P0`)**:
   - Paket `barryvdh/laravel-dompdf` sudah terpasang, tetapi tidak ada `resources/views/pdf/*.blade.php`, tidak ada `SuratService`, serta tidak ada route pratinjau/unduh PDF.
3. **Persistensi Pengaturan Identitas & Kop Desa (`❌ Blocker P0`)**:
   - `PengaturanDesaController::update()` tidak menyimpan nama desa, alamat, logo, dan kop surat ke database ataupun disk `public`. Kop surat pada dokumen PDF dan portal publik tidak dapat dikustomisasi Admin.
4. **Modul Admin Data Masyarakat / Warga & KK + Export/Import Excel (`❌ Blocker P0`)**:
   - Tabel `warga` dan `keluarga` sudah ada, tetapi Admin belum memiliki antarmuka pengelolaan data penduduk (`/admin/masyarakat`), pencatatan mutasi, maupun `Exports`/`Imports` Excel untuk migrasi data awal desa.
5. **Monitoring Laporan & Monitoring/Arsip Surat di Admin (`❌ Blocker P1`)**:
   - Admin hanya dapat mengatur kategori laporan dan jenis surat, belum memiliki halaman monitoring read-only untuk memantau laporan masuk, penomoran surat otomatis, dan arsip surat terbit.
6. **Upload Foto Berita, Integrasi Potensi/Fasilitas Desa, & Editor GeoJSON Peta (`❌ Blocker P1`)**:
   - Portal `/potensi-desa` menampilkan daftar kosong hardcoded, Admin Wilayah belum memiliki map picker/Leaflet untuk poligon GeoJSON, dan `public/storage` symlink belum dibuat.

---

## 6. Rekomendasi Perbaikan per Prioritas

### Prioritas P0 — Blocker Operasional & Dokumen Resmi
1. **Bangun Fitur TTD Digital & Konfigurasi Kepala Desa**:
   - Tambahkan kolom/tabel penyimpanan path TTD resmi Kepala Desa pada storage privat/terproteksi serta integrasi QR code/token verifikasi pada surat terbit.
2. **Buat Template Blade PDF (`resources/views/pdf/`) & `SuratService` (DomPDF)**:
   - Susun template kop surat dinamis menggunakan identitas desa, nomor surat otomatis per tahun, isi template dinamis `jenis_surat.template_isi`, dan blok TTD/QR untuk di-render via `Pdf::loadView(...)`.
3. **Lengkapi Persistensi `PengaturanDesaController` + `php artisan storage:link`**:
   - Buat tabel `pengaturan` (key-value tercache) atau model pengaturan desa; simpan `logo` dan `kop_surat` ke disk `public`, serta buat symlink `public/storage`.
4. **Implementasikan Modul Admin Data Masyarakat (`/admin/masyarakat`) + Class `maatwebsite/excel`**:
   - Buat CRUD `Keluarga` & `Warga` dengan memanfaatkan enkripsi/hash `no_kk_hash`/`nik_hash`, serta `WargaExport` & `WargaImport` (chunking + validasi baris + sanitasi nilai formula).

### Prioritas P1 — Kelengkapan Panel Admin & Data Operasional
5. **Tambahkan Halaman Monitoring Read-Only `/admin/laporan` dan `/admin/surat` + Konfigurasi Penomoran Surat**:
   - Berikan akses inspeksi status, filter wilayah RT, unduh arsip PDF surat terbit, dan aturan format penomoran surat per `JenisSurat`.
6. **Lengkapi Dashboard Admin dengan Agregasi Nyata & Health Check**:
   - Ganti array statis `$bars` pada `admin/dashboard.blade.php` dengan query tren 7 hari terakhir, tambahkan breakdown status laporan/surat, status koneksi Redis/Storage, dan dropdown notifikasi nyata dari model `Notifikasi`.
7. **Aktifkan Upload `foto` Berita & Pratinjau Publik**:
   - Tambahkan `WithFileUploads` pada `BeritaTable` (serta handler file pada `BeritaController`) dengan validasi gambar + hapus file lama saat update/delete.
8. **Tambahkan Leaflet Map Editor / Validator GeoJSON di Admin Wilayah & Proteksi Hapus Hierarki**:
   - Integrasikan pratinjau poligon Leaflet + impor file `.geojson` pada modal Wilayah, dan cegah penghapusan wilayah yang masih memiliki `children()` aktif sebelum `delete()`.
9. **Bangun Modul Potensi & Fasilitas Desa**:
   - Tambahkan migrasi/model/CRUD Admin untuk Wisata, UMKM, dan Fasilitas Umum beserta koordinat agar halaman `/potensi-desa` dan `/peta-desa` menampilkan data nyata.
10. **Tambahkan Log Aktivitas & Audit Akses Data Sensitif (`spatie/laravel-activitylog`)**:
    - Rekam aksi Admin (ubah role, nonaktif user, ubah pengaturan, akses detail NIK/KK) dan tampilkan di menu `/admin/log-aktivitas`.

### Prioritas P2 — Pengerasan Keamanan, Refactoring & Persiapan Produksi
11. **Implementasikan Modul Backup Data & Jadwal Otomatis**:
    - Pasang `spatie/laravel-backup` atau service dump DB + arsip terproteksi bagi Admin.
12. **Ekstrak Validasi ke `FormRequest` / `Action` Classes & `Policy`**:
    - Eliminasi duplikasi validasi antara Controller REST dan Livewire Table; tambahkan aturan `required_if:role,ketua_rt` untuk `rt_id`.
13. **Pengerasan Environment Produksi & Kredensial**:
    - Aktifkan layanan Redis + ubah `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` pada `.env` server menjadi `redis` (`REDIS_CLIENT=predis`), pastikan `APP_DEBUG=false`, isi `GOOGLE_CLIENT_ID`/`SECRET`, jadikan `google_id` `unique()`, perketat `throttle:5,1` pada auth, dan lengkapi `DatabaseSeeder` dengan master data contoh.

---

## 7. Lampiran Bukti Detail Temuan (Path, Baris & Snippet)

### 7.1 Routing, Proteksi Role, & Modul Admin yang Tersedia vs Hilang
- **`routes/web.php:12-20`** — Grup autentikasi membungkus `/admin`, sedangkan 3 modul role lainnya masih dikomentari:
```php
Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    require __DIR__.'/admin.php';
    // require __DIR__.'/masyarakat.php'; // Pekerjaan 3
    // require __DIR__.'/rt.php';         // Pekerjaan 4
    // require __DIR__.'/kades.php';      // Pekerjaan 5
});
```
- **`routes/admin.php:12-28`** — Hanya 7 submodul aktif (33 routes total); tidak ada `masyarakat`, `laporan`, `surat`, `potensi`, `fasilitas`, `log`, `backup`:
```php
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['role:admin'])
    ->group(function (): void {
        Route::get('/', [DashboardAdminController::class, 'index'])->name('dashboard');
        Route::resource('users', UserController::class)->except(['show']);
        Route::resource('wilayah', WilayahController::class)->except(['show']);
        ...
```
- **`routes/auth.php:10,13,15-17`** — Rate limit login/register memakai `throttle:10,1` (belum ada route forgot/reset password):
```php
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');
```

### 7.2 Dashboard Admin, Data Hardcoded & Pengaturan Non-Persisten
- **`app/Http/Controllers/Admin/DashboardAdminController.php:16-21`** — Hanya mengirim 4 count global:
```php
        return view('admin.dashboard', [
            'totalUser' => User::count(),
            'totalWarga' => Warga::count(),
            'totalLaporan' => Laporan::count(),
            'totalSurat' => Surat::count(),
        ]);
```
- **`resources/views/admin/dashboard.blade.php:108-118`** — Tren 7 hari hardcoded:
```php
                    $bars = [
                        ['day' => 'Sen', 'pct' => 42, 'val' => 4],
                        ['day' => 'Sel', 'pct' => 65, 'val' => 7],
                        ...
                    ];
```
- **`app/Http/Controllers/Admin/PengaturanDesaController.php:19-38`** — Hanya validasi, belum menyimpan ke database/storage:
```php
        // Penyimpanan persisten ke database/storage akan dilengkapi pada modul Admin Lanjutan
        return back()
            ->with('success', 'Validasi pengaturan identitas desa berhasil.')
            ->with('info', 'Catatan: Penyimpanan permanen ke database & file logo desa akan aktif pada modul Admin Lanjutan.');
```
- **`app/Http/Controllers/Publik/PotensiDesaController.php:12-17`** — Mengembalikan array kosong placeholder:
```php
        // Menggunakan data placeholder sementara sebelum tabel potensi dibuat pada modul Admin Lanjutan
        return view('publik.potensi', [
            'wisata' => [],
            'umkm' => [],
            'fasilitas' => [],
        ]);
```

### 7.3 User, Wilayah, Berita, & Integritas Data Sensitif
- **`app/Livewire/Admin/UserTable.php:92-93,139-143`** — `rt_id` masih `nullable` untuk semua role, namun self-deactivation sudah dicegah:
```php
            'role' => ['required', 'exists:roles,name'],
            'rt_id' => ['nullable', 'exists:wilayah,id'],
...
        if ($target->id === Auth::id()) {
            $this->toastError('Anda tidak dapat menonaktifkan akun Anda sendiri.');
```
- **`database/migrations/2026_11_28_000001_create_wilayah_table.php:13-15`** & **`app/Livewire/Admin/WilayahTable.php:114-123`** — Foreign key self-referencing memakai `nullOnDelete()` dan modal delete belum mengecek `children()->exists()`:
```php
            $table->foreignId('parent_id')->nullable()
                ->constrained('wilayah')
                ->nullOnDelete();
```
- **`app/Models/Warga.php:29-53`** & **`app/Models/Keluarga.php:20-43`** — Enkripsi Eloquent + SHA-256 hash + `$hidden` terlaksana baik:
```php
    protected $hidden = ['nik', 'nik_hash'];
    protected function casts(): array {
        return ['nik' => 'encrypted', 'tanggal_lahir' => 'date'];
    }
```
- **`resources/views/livewire/admin/berita-table.blade.php:93-130`** & **`app/Livewire/Admin/BeritaTable.php:77-91`** — Form modal Berita tidak memiliki input upload `foto` meski kolomnya tersedia di migrasi `2026_11_28_000010_create_berita_table.php:17`.

### 7.4 Fitur Pendukung (OAuth, Redis, Publik Map/Laporan, Views)
- **`app/Http/Controllers/Auth/GoogleController.php:20-23,48-51,76-83`** & **`database/migrations/2026_11_24_162237_add_google_id_to_users_table.php:15`** — Handler blank credentials aman; kolom `google_id` masih `->index()` (belum `->unique()`):
```php
            $table->string('google_id')->nullable()->after('email')->index();
```
- **`config/database.php:148`** & **`.env:31-46`** — `config/database.php` default ke `phpredis`, sedangkan `.env` aktif memakai driver `database` sementara walau `REDIS_CLIENT=predis` sudah diset:
```dotenv
SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database
REDIS_CLIENT=predis
```
- **`app/Http/Controllers/Publik/LaporanPublikController.php:14-35`** — Filter anonimitas & status publik:
```php
        abort_if(
            in_array($laporan->status, [LaporanStatus::BARU, LaporanStatus::DITOLAK_RT], true),
            404
        );
        // Hanya muat relasi publik; jangan pernah memuat relasi user demi menjaga anonimitas pelapor
        $laporan->load(['kategori', 'rt']);
```
- **`resources/views/admin/users/_form.blade.php:40-42`** — Sisa token warna legacy (`#E5E7EB`, `#1F2937`) pada fallback partial form non-modal.
- **`resources/views/layouts/dashboard.blade.php:154-160`** — Indikator notifikasi topbar statis (belum terhubung ke `Notifikasi`):
```html
                    <div class="relative inline-flex items-center justify-center w-10 h-10 rounded-full ...">
                        <i data-lucide="bell" class="w-4 h-4"></i>
                        <span class="absolute top-2.5 right-2.5 flex h-2 w-2">...</span>
                    </div>
```

---

## 8. Lampiran Hasil Verifikasi Perintah

| Perintah | Hasil | Ringkasan Output Teramati |
|---|---|---|
| `git rev-parse --short HEAD` | Exit 0 | `fb4c237` (working tree bersih sebelum pembuatan `AUDIT-ADMIN.md`) |
| `php artisan --version` | Exit 0 | `Laravel Framework 13.44.1` |
| `php artisan route:list --path=admin` | Exit 0 | `Showing [33] routes` |
| `composer check-platform-reqs` | Exit 0 | Seluruh 24 requirement platform `success` (`php 8.5.11`, `ext-gd 8.5.11`, `ext-zip 1.22.8`, dll.) |
| `php artisan migrate:status` | Exit 1 | `SQLSTATE[HY000] [2002] Connection refused` ke `127.0.0.1:3306` (`sigap_db`, layanan MariaDB lokal sedang mati) |
| `php artisan test --compact` | Exit 0 | `{"tool":"phpunit","result":"passed","tests":17,"passed":17,"assertions":138,"duration_ms":1068}` (SQLite `:memory:`) |
| `./vendor/bin/pint --test` | Exit 0 | `{"tool":"pint","result":"passed"}` |
| `npm run build` | Exit 0 | `vite v8.4.0`: `public/build/manifest.json` (0.33 kB), `app-ChQePFse.css` (79.05 kB), `163ms` |
| `php artisan optimize` | Exit 0 | `config 8.11ms`, `events 0.88ms`, `routes 18.01ms`, `views 191.24ms` (dibersihkan kembali via `config:clear`, `route:clear`, `view:clear`, `event:clear`) |
| `rg -n "\{\!\!" resources/views` | Exit 1 | 0 temuan unescaped Blade output |
| `rg -n "dd\(|dump\(|var_dump\(|print_r\(" app resources/views routes` | Exit 0 | 0 temuan fungsi debug PHP (hanya kecocokan JS `add()` / `.dispatch()` di `toast.blade.php`) |
