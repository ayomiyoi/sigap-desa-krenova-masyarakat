# PRD Portal Masyarakat: Pelaporan Masalah & Layanan Surat

*Versi 1.0 · Role: Masyarakat (login) · Disusun berdasarkan sitemap*

## 1. Ringkasan Produk

Portal Masyarakat adalah aplikasi (web/mobile web) bagi warga untuk (1) melaporkan masalah lingkungan ke RT/pengelola, (2) memantau progres penanganannya, dan (3) mengajukan layanan surat administrasi secara online. Warga login terlebih dahulu, lalu mengakses 7 modul utama:

| No | Modul | Prioritas |
| --- | --- | --- |
| 1 | Dashboard | Sedang |
| 2 | Pelaporan Masalah ⭐ | Tinggi (inti) |
| 3 | Laporan Saya ⭐ | Tinggi (inti) |
| 4 | Peta Laporan | Sedang |
| 5 | Layanan Surat ⭐ | Tinggi (inti) |
| 6 | Notifikasi | Sedang |
| 7 | Profil | Sedang (pendukung data) |

## 2. Latar Belakang & Masalah

- Warga kesulitan menyampaikan keluhan (jalan rusak, lampu mati, sampah, drainase) karena harus datang langsung atau lewat grup chat yang tidak terdokumentasi.
- Pengurus RT/RW tidak punya catatan terpusat dan tidak ada transparansi progres penanganan.
- Pengurusan surat (pengantar, domisili, SKTM, dsb.) memakan waktu, bolak-balik, dan syarat sering tidak jelas.

## 3. Tujuan & Metrik Keberhasilan

| Tujuan | Metrik | Target awal |
| --- | --- | --- |
| Mempermudah pelaporan | Waktu membuat laporan | < 3 menit |
| Transparansi penanganan | Laporan yang punya riwayat status lengkap | 100% |
| Digitalisasi surat | Pengajuan surat lewat portal vs manual | > 70% |
| Kepuasan warga | Rating / survei | ≥ 4 dari 5 |
| Keterlibatan | Warga aktif bulanan | Tentukan bersama tim |

## 4. Persona

**Warga (pengguna utama).** Usia 20-60 tahun, literasi digital beragam, kebanyakan memakai HP. Butuh alur sederhana, bahasa jelas, dan form yang pendek.

*Aktor pendukung (di luar scope dokumen ini, tapi berinteraksi dengan data warga):* Ketua RT/RW, Admin/Petugas Desa-Kelurahan.

## 5. Ruang Lingkup

**In scope:** semua halaman pada sitemap Masyarakat (login).

**Out of scope (versi ini):** registrasi dan verifikasi akun (diasumsikan sudah ada), panel admin/RT (hanya didefinisikan kebutuhan datanya), pembayaran, tanda tangan elektronik tersertifikasi.

**Asumsi:** akun warga sudah terhubung ke data RT/RW; surat diproses dan disetujui oleh RT/RW/admin; status laporan diubah oleh pihak berwenang, bukan oleh warga.

## 6. Alur Utama

1. **Lapor masalah:** Login → Pelaporan Masalah → isi kategori, lokasi, RT, bukti → kirim → status *Menunggu*.
2. **Pantau laporan:** Laporan Saya → buka detail → lihat riwayat dan progres → bila tidak puas, ajukan peninjauan ulang.
3. **Ajukan surat:** Layanan Surat → pilih jenis di katalog → cek persyaratan → isi form dan unggah berkas → kirim → pantau status → unduh PDF → tersimpan di arsip.

## 7. Status Laporan & Surat

**Status laporan (usulan):** Menunggu → Diverifikasi → Diproses → Selesai. Cabang: Ditolak (dengan alasan) dan Ditinjau Ulang (setelah warga mengajukan peninjauan ulang).

**Status pengajuan surat (usulan):** Draft → Diajukan → Diverifikasi → Perlu Perbaikan → Disetujui (PDF terbit) / Ditolak.

## 8. Rincian Fitur & Kebutuhan Fungsional

Prefiks: **FR** = Functional Requirement. Prioritas: **P0** wajib, **P1** penting, **P2** tambahan.

### 8.1 Dashboard

**Tujuan:** ringkasan cepat aktivitas warga dan pintu masuk ke fitur lain.

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| FR-DSH-01 | Menampilkan sapaan dan nama warga. | P1 |
| FR-DSH-02 | Menampilkan ringkasan jumlah laporan per status (Menunggu, Diproses, Selesai). | P0 |
| FR-DSH-03 | Menampilkan ringkasan pengajuan surat aktif dan statusnya. | P0 |
| FR-DSH-04 | Pintasan cepat: Buat Laporan, Ajukan Surat. | P0 |
| FR-DSH-05 | Menampilkan notifikasi/aktivitas terbaru (3-5 item). | P1 |
| FR-DSH-06 | Menampilkan pengumuman dari RT/desa (opsional). | P2 |

### 8.2 Pelaporan Masalah ⭐

**Tujuan:** warga membuat laporan lengkap yang bisa langsung ditindaklanjuti.

| Sub-fitur | Penjelasan | ID | Prioritas |
| --- | --- | --- | --- |
| Buat Laporan | Form utama: judul singkat, deskripsi, lalu menyatukan 4 sub-fitur di bawah. Bisa disimpan sebagai draft. | FR-LAP-01 | P0 |
| Pilih Kategori | Dropdown/kartu kategori (jalan rusak, sampah, drainase/banjir, penerangan, keamanan, fasilitas umum, lainnya). Kategori dikelola admin. | FR-LAP-02 | P0 |
| Lokasi pada Peta | Pin lokasi lewat peta; tombol *Gunakan lokasi saya* (GPS); pin bisa digeser; alamat teks otomatis (reverse geocoding) dan bisa diedit. Simpan koordinat lat/long. | FR-LAP-03 | P0 |
| Pilih RT | Pilih RT tujuan; default otomatis dari lokasi pin atau alamat profil, tetap bisa diubah. Menentukan siapa yang menerima laporan. | FR-LAP-04 | P0 |
| Unggah Bukti | Unggah foto (maks. 5, masing-masing ≤ 5 MB; JPG/PNG), opsional video pendek. Kompres otomatis di sisi klien. Minimal 1 foto wajib. | FR-LAP-05 | P0 |

**Aturan bisnis:**

- Field wajib: kategori, deskripsi, lokasi, RT, minimal 1 foto.
- Setelah dikirim, laporan mendapat nomor tiket unik (contoh: `LAP-20261201-0001`) dan status *Menunggu*.
- Peringatan jika ada laporan serupa (kategori sama, radius sekitar 50 m, 7 hari terakhir) untuk mencegah duplikat (P2).
- Warga tidak dapat mengubah laporan setelah status melewati *Menunggu* (hanya menambahkan keterangan).

### 8.3 Laporan Saya ⭐

**Tujuan:** warga memantau dan mengelola laporan yang pernah dibuat.

| Sub-fitur | Penjelasan | ID | Prioritas |
| --- | --- | --- | --- |
| Daftar Laporan | List laporan milik warga dengan nomor tiket, judul, kategori, tanggal, badge status. Ada filter status/kategori, pencarian, urutan terbaru, dan paginasi. | FR-SAYA-01 | P0 |
| Detail Laporan | Menampilkan seluruh data laporan: deskripsi, foto, lokasi pada peta mini, RT tujuan, dan petugas yang menangani (jika ada). | FR-SAYA-02 | P0 |
| Riwayat Status | Timeline perubahan status berisi waktu, status baru, dan catatan pengubah (alasan penolakan, dsb.). | FR-SAYA-03 | P0 |
| Progres Penanganan | Indikator progres (stepper/persentase), catatan perkembangan, dan foto bukti penanganan dari petugas. | FR-SAYA-04 | P1 |
| Ajukan Peninjauan Ulang | Tersedia bila status *Ditolak* atau *Selesai* namun warga tidak puas. Wajib isi alasan, boleh lampirkan foto baru. Dibatasi 1 kali per laporan dan dalam 7 hari setelah status final. Status berubah menjadi *Ditinjau Ulang*. | FR-SAYA-05 | P1 |

### 8.4 Peta Laporan

**Tujuan:** transparansi kondisi lingkungan, warga melihat sebaran laporan.

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| FR-PETA-01 | Menampilkan peta dengan penanda tiap laporan, diberi warna berdasarkan status. | P0 |
| FR-PETA-02 | Klik marker memunculkan ringkasan (kategori, status, tanggal) dan tautan ke detail. | P0 |
| FR-PETA-03 | Filter berdasarkan kategori, status, RT, dan rentang waktu. | P1 |
| FR-PETA-04 | Pengelompokan marker (cluster) saat zoom jauh. | P1 |
| FR-PETA-05 | Opsi tampilan: *Semua laporan publik* vs *Laporan saya*. | P2 |

**Aturan privasi:** laporan orang lain hanya menampilkan data non-sensitif (kategori, lokasi umum, status). Nama pelapor dan kontak tidak ditampilkan.

### 8.5 Layanan Surat ⭐

**Tujuan:** warga mengajukan surat administrasi tanpa datang berulang kali.

| Sub-fitur | Penjelasan | ID | Prioritas |
| --- | --- | --- | --- |
| Katalog Surat | Daftar jenis surat (pengantar, keterangan domisili, SKTM, keterangan usaha, dll.) dengan deskripsi singkat dan estimasi waktu proses. Pencarian tersedia. | FR-SRT-01 | P0 |
| Ajukan Surat | Form dinamis sesuai jenis surat. Data diri terisi otomatis dari Profil (bisa diedit), ditambah keperluan/keterangan dan unggah berkas. | FR-SRT-02 | P0 |
| Persyaratan | Daftar dokumen/syarat tiap jenis surat (KTP, KK, surat pengantar RT, dsb.) ditampilkan sebelum dan saat mengajukan, dengan *checklist* kelengkapan. | FR-SRT-03 | P0 |
| Status Pengajuan | Daftar semua pengajuan warga beserta status terkini; filter dan pencarian. | FR-SRT-04 | P0 |
| Detail Pengajuan | Rincian data yang diajukan, berkas terunggah, riwayat status, catatan petugas (misal alasan perbaikan), dan tombol *Perbaiki & Kirim Ulang* bila status *Perlu Perbaikan*. | FR-SRT-05 | P0 |
| Unduh PDF | Tombol unduh surat resmi (PDF) muncul jika status *Disetujui*. Mengandung nomor surat dan QR verifikasi keaslian. | FR-SRT-06 | P0 |
| Arsip Surat | Riwayat surat yang sudah terbit, dapat dicari, diunduh ulang, dan disaring per jenis/tahun. | FR-SRT-07 | P1 |

**Aturan bisnis:**

- Pengajuan tidak bisa dikirim jika persyaratan wajib belum lengkap.
- Setiap pengajuan memiliki nomor (contoh: `SRT-20261201-0001`); nomor surat resmi dibuat saat disetujui.
- Berkas pengajuan: PDF/JPG/PNG, maks. 5 MB per file.
- Warga hanya dapat melihat dan mengunduh surat miliknya sendiri.
- Data profil yang belum lengkap (NIK, alamat, dsb.) harus dilengkapi sebelum mengajukan.

### 8.6 Notifikasi

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| FR-NOT-01 | Daftar notifikasi in-app diurutkan terbaru, dengan penanda belum dibaca. | P0 |
| FR-NOT-02 | Notifikasi otomatis saat: status laporan berubah, progres baru ditambahkan, status pengajuan surat berubah, surat siap diunduh, peninjauan ulang dijawab. | P0 |
| FR-NOT-03 | Klik notifikasi menuju halaman detail terkait (deep link). | P0 |
| FR-NOT-04 | Aksi *tandai semua dibaca* dan hapus. | P1 |
| FR-NOT-05 | Badge jumlah belum dibaca pada menu. | P1 |
| FR-NOT-06 | Push/WhatsApp/email (opsional, bergantung integrasi). | P2 |

### 8.7 Profil

| Sub-fitur | Penjelasan | ID | Prioritas |
| --- | --- | --- | --- |
| Data Diri | Nama lengkap, NIK, tempat/tanggal lahir, jenis kelamin, agama, pekerjaan, status perkawinan, no. HP, email, foto profil. NIK divalidasi (16 digit) dan unik. | FR-PRO-01 | P0 |
| Data Keluarga | Nomor KK, kepala keluarga, dan daftar anggota keluarga (nama, NIK, hubungan). Digunakan untuk mengisi otomatis form surat. | FR-PRO-02 | P1 |
| Alamat/RT/RW | Alamat lengkap, RT, RW, kelurahan/desa, kode pos. Menjadi default pada pilihan RT di laporan. | FR-PRO-03 | P0 |
| Ubah Password | Input password lama, baru, dan konfirmasi. Minimal 8 karakter, kombinasi huruf dan angka. Sesi lain dikeluarkan setelah berhasil. | FR-PRO-04 | P0 |

## 9. Kebutuhan Non-Fungsional

- **Keamanan:** autentikasi sesi bawaan Laravel (Auth + middleware auth), password di-hash (bcrypt/argon2), otorisasi per role dan kepemilikan data (warga hanya melihat datanya), validasi tipe dan ukuran file di server, proteksi OWASP dasar (XSS, CSRF, SQL injection).
- **Privasi:** data pribadi (NIK, KK) dilindungi sesuai UU PDP; tidak ditampilkan ke warga lain; akses dicatat (audit log).
- **Kinerja:** halaman termuat < 3 detik pada koneksi 4G; unggahan foto dikompres.
- **Kompatibilitas:** responsif (mobile-first), browser modern (Chrome, Safari, Firefox, Edge).
- **Aksesibilitas & bahasa:** Bahasa Indonesia, font dan kontras mudah dibaca, tombol berukuran cukup untuk layar sentuh.
- **Ketersediaan:** target uptime 99%; backup database harian.
- **Penyimpanan:** foto dan berkas disimpan di object storage, bukan di database.
- **Skalabilitas:** paginasi di semua daftar; indeks pada kolom status, RT, dan user.

## 10. Usulan Model Data (Tingkat Tinggi)

| Entitas | Atribut utama |
| --- | --- |
| users | id, nama, NIK, email, no\_hp, password\_hash, role, foto, created\_at |
| keluarga / anggota\_keluarga | id, user\_id, no\_kk, nama, NIK, hubungan |
| alamat | id, user\_id, alamat, rt\_id, rw, kelurahan, kode\_pos |
| rt | id, nomor\_rt, rw, ketua\_user\_id |
| kategori\_laporan | id, nama, aktif |
| laporan | id, no\_tiket, user\_id, kategori\_id, rt\_id, judul, deskripsi, lat, lng, alamat\_teks, status, created\_at |
| laporan\_media | id, laporan\_id, url, tipe |
| laporan\_status\_log | id, laporan\_id, status, catatan, oleh\_user\_id, created\_at |
| laporan\_progres | id, laporan\_id, persentase, catatan, foto, created\_at |
| peninjauan\_ulang | id, laporan\_id, alasan, status, jawaban, created\_at |
| jenis\_surat | id, nama, deskripsi, estimasi\_hari, template, aktif |
| persyaratan\_surat | id, jenis\_surat\_id, nama\_dokumen, wajib |
| pengajuan\_surat | id, no\_pengajuan, user\_id, jenis\_surat\_id, data\_form (JSON), status, no\_surat, file\_pdf, created\_at |
| pengajuan\_berkas | id, pengajuan\_id, persyaratan\_id, url |
| pengajuan\_status\_log | id, pengajuan\_id, status, catatan, oleh\_user\_id, created\_at |
| notifikasi | id, user\_id, judul, isi, tipe, link, dibaca, created\_at |

## 11. Usulan Route & Controller (Laravel)

Aplikasi dibangun sebagai Laravel monolit (route web + Controller + Blade), tanpa REST API terpisah. Semua route berada di `routes/web.php` dalam satu grup `Route::middleware(['auth'])->prefix('masyarakat')->name('masyarakat.')`. Nama route di tabel ditulis tanpa prefiks `masyarakat.`.

| Modul | Method & URI | Nama route | Controller@method | View Blade |
| --- | --- | --- | --- | --- |
| Dashboard | `GET /dashboard` | `dashboard` | `DashboardController@index` | `dashboard` |
| Pelaporan Masalah | `GET /laporan/create` | `laporan.create` | `LaporanController@create` | `laporan.create` |
| Pelaporan Masalah | `POST /laporan` | `laporan.store` | `LaporanController@store` | redirect ke detail laporan |
| Laporan Saya | `GET /laporan-saya` | `laporan-saya.index` | `LaporanSayaController@index` | `laporan-saya.index` |
| Laporan Saya | `GET /laporan-saya/{laporan}` | `laporan-saya.show` | `LaporanSayaController@show` | `laporan-saya.show` (detail, riwayat status, progres) |
| Laporan Saya | `POST /laporan-saya/{laporan}/peninjauan` | `laporan-saya.peninjauan` | `PeninjauanUlangController@store` | redirect kembali + flash |
| Peta Laporan | `GET /peta` | `peta.index` | `PetaController@index` | `peta.index` |
| Peta Laporan | `GET /peta/data` | `peta.data` | `PetaController@data` | JSON internal untuk marker (opsional, bisa juga data dikirim langsung ke Blade) |
| Layanan Surat | `GET /surat` | `surat.index` | `SuratController@index` | `surat.index` (katalog) |
| Layanan Surat | `GET /surat/{jenisSurat}/persyaratan` | `surat.persyaratan` | `SuratController@persyaratan` | `surat.persyaratan` |
| Layanan Surat | `GET /surat/{jenisSurat}/ajukan` | `surat.create` | `PengajuanSuratController@create` | `surat.create` |
| Layanan Surat | `POST /surat/{jenisSurat}/ajukan` | `surat.store` | `PengajuanSuratController@store` | redirect ke detail pengajuan |
| Layanan Surat | `GET /pengajuan-surat` | `pengajuan.index` | `PengajuanSuratController@index` | `pengajuan.index` (status pengajuan) |
| Layanan Surat | `GET /pengajuan-surat/{pengajuan}` | `pengajuan.show` | `PengajuanSuratController@show` | `pengajuan.show` (detail pengajuan) |
| Layanan Surat | `GET /pengajuan-surat/{pengajuan}/edit` | `pengajuan.edit` | `PengajuanSuratController@edit` | `pengajuan.edit` (perbaikan) |
| Layanan Surat | `PUT /pengajuan-surat/{pengajuan}` | `pengajuan.update` | `PengajuanSuratController@update` | redirect ke detail |
| Layanan Surat | `GET /pengajuan-surat/{pengajuan}/pdf` | `pengajuan.pdf` | `PengajuanSuratController@pdf` | unduh file PDF |
| Layanan Surat | `GET /arsip-surat` | `arsip.index` | `ArsipSuratController@index` | `arsip.index` |
| Notifikasi | `GET /notifikasi` | `notifikasi.index` | `NotifikasiController@index` | `notifikasi.index` |
| Notifikasi | `GET /notifikasi/{notifikasi}` | `notifikasi.show` | `NotifikasiController@show` | tandai dibaca, redirect ke halaman terkait |
| Notifikasi | `POST /notifikasi/baca-semua` | `notifikasi.baca-semua` | `NotifikasiController@bacaSemua` | redirect kembali |
| Notifikasi | `DELETE /notifikasi/{notifikasi}` | `notifikasi.destroy` | `NotifikasiController@destroy` | redirect kembali |
| Profil | `GET /profil` | `profil.index` | `ProfilController@index` | `profil.index` (Data Diri) |
| Profil | `PUT /profil` | `profil.update` | `ProfilController@update` | redirect kembali + flash |
| Profil | `GET /profil/keluarga` | `profil.keluarga` | `KeluargaController@index` | `profil.keluarga` |
| Profil | `POST /profil/keluarga` | `profil.keluarga.store` | `KeluargaController@store` | redirect kembali |
| Profil | `PUT /profil/keluarga/{anggota}` | `profil.keluarga.update` | `KeluargaController@update` | redirect kembali |
| Profil | `DELETE /profil/keluarga/{anggota}` | `profil.keluarga.destroy` | `KeluargaController@destroy` | redirect kembali |
| Profil | `GET /profil/alamat` | `profil.alamat` | `AlamatController@edit` | `profil.alamat` |
| Profil | `PUT /profil/alamat` | `profil.alamat.update` | `AlamatController@update` | redirect kembali |
| Profil | `GET /profil/password` | `profil.password` | `PasswordController@edit` | `profil.password` |
| Profil | `PUT /profil/password` | `profil.password.update` | `PasswordController@update` | redirect kembali |

Catatan implementasi Laravel:

- **Validasi:** satu Form Request per form (`StoreLaporanRequest`, `StorePengajuanSuratRequest`, `UpdateProfilRequest`, dst.); pesan error ditampilkan lewat `@error` di Blade.
- **Otorisasi:** `LaporanPolicy` dan `PengajuanSuratPolicy` agar warga hanya bisa membuka data miliknya (`$this->authorize('view', $laporan)`).
- **Upload:** simpan dengan `Storage`; foto laporan di disk `public`, berkas persyaratan surat dan PDF di disk `local` (privat) dan hanya diakses lewat controller.
- **PDF surat:** gunakan paket `barryvdh/laravel-dompdf` dengan template Blade; QR verifikasi dengan paket QR code.
- **Notifikasi:** gunakan Laravel Notification dengan channel `database`, dipicu dari Observer atau Event saat status laporan/pengajuan berubah.
- **Peta:** Leaflet + OpenStreetMap di Blade; koordinat dikirim lewat input hidden `lat` dan `lng` pada form.
- **Daftar data:** gunakan `paginate()` dan query string filter (`?status=&kategori=`) agar filter tetap terjaga saat pindah halaman.
- **Umpan balik:** gunakan flash message session (`with('success', ...)`) setelah aksi simpan/ubah.
- **Keamanan form:** `@csrf` dan `@method('PUT')`/`@method('DELETE')` pada setiap form.

## 12. User Stories & Kriteria Penerimaan (Fitur Inti)

**US-01 Membuat laporan.** *Sebagai warga, saya ingin melaporkan masalah dengan foto dan lokasi agar cepat ditangani.*

- Given saya login, when saya mengisi kategori, lokasi, RT, dan minimal 1 foto lalu menekan Kirim, then laporan tersimpan dengan nomor tiket dan status *Menunggu*, dan saya melihat pesan sukses.
- Given ada field wajib kosong, then sistem menampilkan pesan kesalahan per field dan tidak mengirim.
- Given izin GPS ditolak, then saya tetap dapat menandai lokasi manual pada peta.

**US-02 Memantau laporan.** *Sebagai warga, saya ingin melihat status dan progres laporan saya.*

- Given saya punya laporan, when saya membuka Laporan Saya, then saya melihat daftar laporan milik saya saja, dapat difilter berdasarkan status.
- Given saya membuka detail, then riwayat status tampil berurutan waktu dengan catatan.

**US-03 Peninjauan ulang.** *Sebagai warga, saya ingin meminta peninjauan ulang bila laporan ditolak.*

- Given status laporan *Ditolak* dalam 7 hari, when saya mengisi alasan dan kirim, then status menjadi *Ditinjau Ulang* dan notifikasi terkirim ke petugas.
- Given sudah pernah mengajukan, then tombol dinonaktifkan.

**US-04 Mengajukan surat.** *Sebagai warga, saya ingin mengajukan surat secara online.*

- Given saya memilih jenis surat, then daftar persyaratan ditampilkan sebelum form.
- Given semua syarat wajib diunggah, when saya mengirim, then pengajuan berstatus *Diajukan* dengan nomor pengajuan.
- Given data profil belum lengkap, then saya diarahkan melengkapi Profil.

**US-05 Mengunduh surat.** *Sebagai warga, saya ingin mengunduh surat yang sudah disetujui.*

- Given status *Disetujui*, when saya menekan Unduh PDF, then file PDF berisi nomor surat dan QR terunduh, dan surat muncul di Arsip.
- Given status belum disetujui, then tombol unduh tidak tersedia.

**US-06 Notifikasi.** *Sebagai warga, saya ingin diberi tahu bila status berubah.*

- Given petugas mengubah status, then notifikasi muncul dalam 1 menit dengan tautan ke detail.

## 13. Ketergantungan

- Panel Admin/RT untuk memverifikasi, mengubah status, dan menerbitkan surat (tanpa ini fitur warga tidak berfungsi end-to-end).
- Layanan peta (Leaflet + OpenStreetMap atau Google Maps API) dan geocoding.
- Object storage untuk foto dan berkas.
- Generator PDF (template surat, QR code).
- Data master: RT/RW, kategori laporan, jenis surat dan persyaratan.

## 14. Risiko & Mitigasi

| Risiko | Mitigasi |
| --- | --- |
| Warga gagap teknologi | Form pendek, ikon jelas, teks bantuan, contoh isian |
| Laporan palsu/spam | Wajib login, batasi jumlah laporan per hari, fitur moderasi admin |
| Foto terlalu besar, koneksi lambat | Kompres di klien, indikator progres unggah, coba ulang otomatis |
| Kebocoran data pribadi | Enkripsi, kontrol akses, audit log, minimalkan data di peta publik |
| Laporan tidak ditindaklanjuti | SLA dan pengingat ke petugas, status terlihat transparan |
| Dokumen surat tidak diakui | Template resmi, nomor surat, QR verifikasi |

## 15. Rencana Rilis (Usulan)

- **MVP (Fase 1):** Login, Profil (data diri, alamat, password), Pelaporan Masalah, Laporan Saya (daftar, detail, riwayat), Notifikasi in-app, Dashboard sederhana.
- **Fase 2:** Layanan Surat penuh (katalog, pengajuan, persyaratan, status, PDF, arsip), Peta Laporan, Progres Penanganan.
- **Fase 3:** Peninjauan ulang, data keluarga, filter lanjutan, push/WhatsApp notification, deteksi duplikat.

## 16. Pertanyaan Terbuka

1. Platform: web saja, PWA, atau aplikasi mobile native?
2. Siapa yang menyetujui surat (RT, RW, atau admin desa), dan apakah berjenjang?
3. Jenis surat apa saja yang masuk katalog awal, beserta template dan persyaratannya?
4. Apakah laporan warga lain boleh dilihat publik di peta, atau hanya milik sendiri?
5. Apakah perlu verifikasi NIK ke data kependudukan resmi?
6. Jalur notifikasi tambahan (WhatsApp/email) dibutuhkan atau tidak?
7. SLA penanganan laporan dan pemrosesan surat yang diharapkan?

## 17. Saran Pembagian Kerja untuk Bagianmu

Bila bagianmu adalah sisi warga (Masyarakat), urutan pengerjaan yang disarankan:

1. **Fondasi:** autentikasi, layout/navigasi sidebar, halaman Profil (karena data profil dipakai fitur lain).
2. **Inti 1:** form Pelaporan Masalah (kategori, peta, RT, unggah bukti).
3. **Inti 2:** Laporan Saya (daftar, detail, riwayat, progres, peninjauan ulang).
4. **Inti 3:** Layanan Surat (katalog → pengajuan → status → PDF → arsip).
5. **Pendukung:** Peta Laporan, Notifikasi, Dashboard (menarik data dari modul di atas).
6. **Pengujian:** uji tiap user story dan kriteria penerimaan di bagian 12.

## 18. Panduan UI & Batasan Pengerjaan

UI mengikuti tampilan yang sudah ada di aplikasi, tanpa membuat gaya baru, dan pengerjaan dibatasi ketat pada fitur yang tertulis di dokumen ini.

### 18.1 Aturan Gaya UI

- **Ikuti yang sudah ada:** pakai layout, komponen Blade, warna, font, ikon, dan pola navigasi (sidebar/navbar) yang sudah dipakai di halaman lain. Jangan menambah library CSS/UI baru.
- **Gunakan ulang komponen:** tombol, form input, tabel, kartu, badge status, modal, dan alert diambil dari komponen/partial yang sudah ada. Bila belum ada, buat satu komponen dan pakai di semua halaman modul ini.
- **Konsisten antarhalaman:** susunan halaman daftar (judul, filter, tabel/kartu, paginasi) dan halaman form (judul, field, tombol Simpan/Batal) harus sama di semua modul.
- **Badge status:** satu pemetaan warna per status (Menunggu, Diverifikasi, Diproses, Selesai, Ditolak) dan dipakai sama di Laporan Saya, Dashboard, Peta, dan Layanan Surat.
- **Responsif:** tampilan harus nyaman di HP, karena mayoritas warga memakai ponsel.
- **Bahasa:** semua label, pesan error, dan notifikasi memakai Bahasa Indonesia yang sederhana.

### 18.2 Batasan Pengerjaan (Anti-Ngelantur)

1. **Scope terkunci:** hanya kerjakan halaman dan fitur pada sitemap dan bagian 8. Ide baru dicatat dulu di daftar *Backlog Ide*, tidak langsung dikerjakan.
2. **Prioritas berurutan:** selesaikan semua P0 modul inti (⭐) sebelum menyentuh P1 dan P2.
3. **Satu fitur selesai dulu:** jangan membuka fitur berikutnya sebelum fitur berjalan ini lolos kriteria penerimaan (bagian 12).
4. **Jangan ubah yang bukan milikmu:** tidak mengubah layout global, tabel database bersama, atau halaman role lain (RT/Admin) tanpa kesepakatan dengan tim.
5. **Tanpa percantikan berlebih:** tidak menambah animasi, tema, atau halaman ekstra yang tidak ada di sitemap.
6. **Perubahan scope lewat persetujuan:** bila ada fitur di luar dokumen, konfirmasikan dulu ke tim, lalu perbarui PRD ini.

### 18.3 Checklist Sebelum Menyatakan Selesai

- [ ] Semua halaman bagian itu sesuai sitemap, tidak kurang dan tidak lebih
- [ ] Tampilan sama gayanya dengan halaman yang sudah ada
- [ ] Validasi form dan pesan error berfungsi
- [ ] Warga hanya bisa melihat dan mengubah data miliknya
- [ ] Tampil baik di layar HP dan desktop
- [ ] Kriteria penerimaan user story terkait sudah lolos

### 18.4 Perlu Dikonfirmasi

Saya belum melihat tampilan UI yang sudah ada. Sebelum mulai, tentukan acuannya (halaman yang sudah jadi, template Blade, atau desain Figma) agar semua halaman modul Masyarakat mengikuti acuan yang sama.
