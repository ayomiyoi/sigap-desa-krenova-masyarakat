# Panduan Kontribusi SIGAP

Terima kasih atas minat Anda untuk berkontribusi pada proyek **SIGAP (Sistem Informasi Geografis dan Aspirasi Publik)**!

Repositori ini terbuka untuk publik. Karena bersifat publik, alur kerja kontribusi standar yang digunakan adalah melalui mekanisme **Fork & Pull Request (PR)** di GitHub.

---

## 🧭 Alur Kerja Kontribusi (Fork & Pull Request)

Berikut panduan langkah demi langkah dari awal fork hingga Pull Request diterima:

```
[Repositori Asli] ----(1. Fork)----> [Repositori Fork Anda]
       ^                                      |
       |                                      v (2. Git Clone)
       |                               [Lokal Komputer]
       |                                      | (3. Branch Baru)
       |                                      | (4. Coding & Test)
       |                                      | (5. Commit & Push)
       |                                      v
       +<-------(6. Buat PR)--------- [Repositori Fork Anda]
```

### 1. Fork Repositori
1. Buka repositori resmi SIGAP di GitHub: [https://github.com/uroo-dev/sigap-desa-krenova](https://github.com/uroo-dev/sigap-desa-krenova).
2. Klik tombol **Fork** di pojok kanan atas untuk membuat salinan repositori ke akun GitHub pribadi Anda.

### 2. Kloning ke Komputer Lokal
Kloning repositori hasil fork Anda ke komputer lokal:
```bash
git clone https://github.com/<username-github-anda>/sigap-desa-krenova.git
cd sigap-desa-krenova
```

Tambahkan remote asli (`upstream`) agar Anda dapat menyelaraskan perubahan terkini kapan saja:
```bash
git remote add upstream https://github.com/uroo-dev/sigap-desa-krenova.git
git fetch upstream
```

### 3. Setup Lingkungan Pengembangan Lokal
Pastikan prasyarat sistem terpasang (PHP >= 8.3, Composer, Node.js >= 20, MariaDB/MySQL).

```bash
# 1. Pasang dependensi PHP & JS
composer install
npm install

# 2. Salin environment dan generate app key
cp .env.example .env
php artisan key:generate

# 3. Sesuaikan koneksi database di .env, lalu jalankan migrasi & seeder
php artisan migrate --seed

# 4. Buat symlink storage dan kompilasi aset
php artisan storage:link
npm run build
```

### 4. Buat Cabang Baru (Branch)
Sebelum mulai coding, selalu buat branch baru dari `main` terbaru:
```bash
git checkout main
git pull upstream main
git checkout -b feat/nama-fitur-anda
# Atau untuk perbaikan bug:
# git checkout -b fix/deskripsi-perbaikan
```

> **Aturan Penamaan Branch:**
> - `feat/<nama-fitur>`: Penambahan fitur baru (contoh: `feat/impor-geojson-rw`)
> - `fix/<nama-bug>`: Perbaikan bug (contoh: `fix/koordinat-gps-null`)
> - `docs/<topik>`: Pembaruan dokumentasi (contoh: `docs/panduan-kontribusi`)
> - `refactor/<topik>`: Perapian struktur kode tanpa mengubah fungsionalitas

### 5. Kerjakan Perubahan & Jaga Kualitas Kode
Lakukan perubahan sesuai kebutuhan issue atau fitur yang Anda kerjakan.

Sebelum membuat commit, pastikan seluruh standar mutu terpenuhi:
```bash
# 1. Jalankan test otomatis (wajib lulus semua)
php artisan test

# 2. Format kode otomatis dengan Laravel Pint
./vendor/bin/pint

# 3. Pastikan tidak ada pelanggaran linting
./vendor/bin/pint --test

# 4. Pastikan build aset Vite tidak error
npm run build
```

### 6. Buat Commit Sesuai Konvensi
Gunakan format **Conventional Commits**:
```bash
git add .
git commit -m "feat(wilayah): tambah filter pencarian batas RT pada studio peta"
```

**Format Tipe Commit:**
- `feat`: Fitur baru.
- `fix`: Perbaikan bug.
- `docs`: Dokumentasi.
- `style`: Format / spasi / styling tanpa ubah logika.
- `refactor`: Restrukturisasi kode.
- `test`: Penambahan / pembaruan automated test.
- `chore`: Konfigurasi build, dependensi, dsb.

### 7. Sinkronkan dengan Upstream & Push ke Fork Anda
Sebelum push, pastikan branch Anda tetap selaras dengan repositori utama untuk menghindari *merge conflict*:
```bash
git fetch upstream
git rebase upstream/main
```

Lalu push branch Anda ke repositori fork di GitHub:
```bash
git push -u origin feat/nama-fitur-anda
```

### 8. Buka Pull Request (PR)
1. Buka repositori fork Anda di browser GitHub.
2. Klik tombol **Compare & pull request**.
3. Pastikan target branch adalah:
   - **Base repository**: `uroo-dev/sigap-desa-krenova` (branch: `main`)
   - **Head repository**: `<username-anda>/sigap-desa-krenova` (branch Anda)
4. Isi judul dan deskripsi PR secara jelas menggunakan format yang disediakan template:
   - Apa latar belakang perubahan?
   - Apa saja yang diubah?
   - Bukti pengujian (`php artisan test` & `./vendor/bin/pint --test`).
5. Klik **Create pull request**.

---

## 🧪 Standar Pengujian & Mutu Kode

Pull Request hanya akan diterima (di-merge) jika:
1. **Semua automated test lulus** (`php artisan test` status 100% hijau).
2. **Format kode rapi** sesuai standar Laravel Pint (`./vendor/bin/pint --test` lulus).
3. **Build aset sukses** (`npm run build` tanpa warning/error fatal).
4. Setiap fitur baru (terutama yang menyangkut logika wilayah GIS, alur surat, dan role permission) **wajib menyertakan Feature Test baru** di direktori `tests/Feature/`.
5. **Keamanan & Otorisasi**:
   - Selalu validasi input menggunakan Form Request.
   - Gunakan Policy / Role Middleware untuk membatasi hak akses (`admin`, `kepala_desa`, `ketua_rt`, `masyarakat`).
   - Jangan pernah menyertakan rahasia seperti file `.env`, API key, atau kredensial privat ke git.

---

## 🎨 Konvensi Arsitektur & Desain

- **Backend**:
  - Gunakan Laravel 13 standard, Eloquent Enums untuk status, dan Services untuk logika bisnis yang kompleks.
  - Dokumentasikan aksi audit penting menggunakan Spatie Activitylog.
- **Frontend**:
  - Ikuti design token SIGAP di `desain.md` (menggunakan utilitas Tailwind CSS v4, `bg-primary`, `rounded-2xl`, dsb. Hindari kode hex mentah di Blade).
  - Utamakan Blade Components di `resources/views/components/` untuk konsistensi UI.
- **GIS / Peta**:
  - Validasi koordinat dan poligon GeoJSON menggunakan helper model `Wilayah::extractValidPolygonGeometry()`.

---

## 💡 Melaporkan Bug atau Mengusulkan Ide Fitur

Jika Anda menemukan bug atau memiliki ide perbaikan tetapi belum sempat menulis kode:
1. Periksa tab [Issues](https://github.com/uroo-dev/sigap-desa-krenova/issues) apakah masalah serupa sudah pernah dilaporkan.
2. Jika belum, buat issue baru dengan detail:
   - Langkah reproduksi bug (step-by-step).
   - Perilaku yang diharapkan vs perilaku yang terjadi.
   - Screenshot atau log error (jika ada).
   - Lingkungan pengujian (OS, versi PHP, browser).

---

## 📜 Kode Etik

Dengan berpartisipasi dalam proyek ini, Anda diharapkan menjunjung tinggi rasa saling menghargai, komunikasi yang ramah, dan profesionalisme sesuai dengan [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md).

Terima kasih atas kontribusi Anda dalam memajukan digitalisasi desa bersama **SIGAP**!
