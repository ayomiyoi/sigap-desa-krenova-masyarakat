<?php

use App\Http\Controllers\Masyarakat\AlamatController;
use App\Http\Controllers\Masyarakat\ArsipSuratController;
use App\Http\Controllers\Masyarakat\DashboardController;
use App\Http\Controllers\Masyarakat\KeluargaController;
use App\Http\Controllers\Masyarakat\LaporanController;
use App\Http\Controllers\Masyarakat\LaporanSayaController;
use App\Http\Controllers\Masyarakat\NikLookupController;
use App\Http\Controllers\Masyarakat\NotifikasiController;
use App\Http\Controllers\Masyarakat\PasswordController;
use App\Http\Controllers\Masyarakat\PengajuanSuratController;
use App\Http\Controllers\Masyarakat\PeninjauanUlangController;
use App\Http\Controllers\Masyarakat\PetaController;
use App\Http\Controllers\Masyarakat\ProfilController;
use App\Http\Controllers\Masyarakat\SuratController;
use Illuminate\Support\Facades\Route;

Route::prefix('masyarakat')
    ->name('masyarakat.')
    ->middleware(['role:masyarakat'])
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Modul 6 — Notifikasi (FR-NOT-01 s.d. FR-NOT-05)
        Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
        Route::get('/notifikasi/{notifikasi}', [NotifikasiController::class, 'show'])->name('notifikasi.show');
        Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');
        Route::delete('/notifikasi/{notifikasi}', [NotifikasiController::class, 'destroy'])->name('notifikasi.destroy');

        // Modul 7 — Profil (FR-PRO-01 s.d. FR-PRO-04)
        Route::get('/profil', [ProfilController::class, 'index'])->name('profil.index');
        Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');

        Route::get('/profil/keluarga', [KeluargaController::class, 'index'])->name('profil.keluarga');
        Route::post('/profil/keluarga', [KeluargaController::class, 'store'])->name('profil.keluarga.store');
        Route::put('/profil/keluarga/{anggota}', [KeluargaController::class, 'update'])->name('profil.keluarga.update');
        Route::delete('/profil/keluarga/{anggota}', [KeluargaController::class, 'destroy'])->name('profil.keluarga.destroy');

        Route::get('/profil/alamat', [AlamatController::class, 'edit'])->name('profil.alamat');
        Route::put('/profil/alamat', [AlamatController::class, 'update'])->name('profil.alamat.update');

        Route::get('/profil/password', [PasswordController::class, 'edit'])->name('profil.password');
        Route::put('/profil/password', [PasswordController::class, 'update'])->name('profil.password.update');

        // Pelaporan Masalah
        Route::get('/laporan/create', [LaporanController::class, 'create'])->name('laporan.create');
        Route::post('/laporan', [LaporanController::class, 'store'])->name('laporan.store');

        // Laporan Saya (FR-SAYA-01 s.d. FR-SAYA-05)
        Route::get('/laporan-saya', [LaporanSayaController::class, 'index'])->name('laporan-saya.index');
        Route::get('/laporan-saya/{laporan}', [LaporanSayaController::class, 'show'])->name('laporan-saya.show');
        Route::post('/laporan-saya/{laporan}/peninjauan', [PeninjauanUlangController::class, 'store'])->name('laporan-saya.peninjauan');

        // Peta Laporan (FR-PETA-01 s.d. FR-PETA-05)
        Route::get('/peta', [PetaController::class, 'index'])->name('peta.index');
        Route::get('/peta/data', [PetaController::class, 'data'])->name('peta.data');

        // FR-10 — Pencarian NIK terbatas untuk autofill data diri (anti-enumerasi).
        Route::post('/nik/lookup', NikLookupController::class)
            ->middleware('throttle:10,1')
            ->name('nik.lookup');

        // Layanan Surat (FR-SRT-01 s.d. FR-SRT-07)
        Route::get('/surat', [SuratController::class, 'index'])->name('surat.index');
        Route::get('/surat/{jenisSurat}/persyaratan', [SuratController::class, 'persyaratan'])->name('surat.persyaratan');
        Route::get('/surat/{jenisSurat}/ajukan', [PengajuanSuratController::class, 'create'])->name('surat.create');
        Route::post('/surat/{jenisSurat}/ajukan', [PengajuanSuratController::class, 'store'])->name('surat.store');

        Route::get('/pengajuan-surat', [PengajuanSuratController::class, 'index'])->name('pengajuan.index');
        Route::get('/pengajuan-surat/{surat}', [PengajuanSuratController::class, 'show'])->name('pengajuan.show');
        Route::get('/pengajuan-surat/{surat}/edit', [PengajuanSuratController::class, 'edit'])->name('pengajuan.edit');
        Route::put('/pengajuan-surat/{surat}', [PengajuanSuratController::class, 'update'])->name('pengajuan.update');
        Route::get('/pengajuan-surat/{surat}/berkas/{index}', [PengajuanSuratController::class, 'berkas'])->name('pengajuan.berkas');
        Route::get('/pengajuan-surat/{surat}/pdf', [PengajuanSuratController::class, 'pdf'])->name('pengajuan.pdf');

        Route::get('/arsip-surat', [ArsipSuratController::class, 'index'])->name('arsip.index');
    });
