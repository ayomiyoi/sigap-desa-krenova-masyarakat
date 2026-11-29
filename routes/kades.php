<?php

use App\Http\Controllers\Kades\DashboardKadesController;
use App\Http\Controllers\Kades\InformasiKadesController;
use App\Http\Controllers\Kades\LaporanKadesController;
use App\Http\Controllers\Kades\MasyarakatKadesController;
use App\Http\Controllers\Kades\NotifikasiKadesController;
use App\Http\Controllers\Kades\PeninjauanController;
use App\Http\Controllers\Kades\ProfilKadesController;
use App\Http\Controllers\Kades\StatistikKadesController;
use App\Http\Controllers\Kades\SuratKadesController;
use Illuminate\Support\Facades\Route;

Route::prefix('kades')
    ->name('kades.')
    ->middleware(['role:kepala_desa'])
    ->group(function (): void {
        Route::get('/', [DashboardKadesController::class, 'index'])->name('dashboard');

        Route::get('/laporan', [LaporanKadesController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/{laporan}', [LaporanKadesController::class, 'show'])->name('laporan.show');
        Route::post('/laporan/{laporan}/approve', [LaporanKadesController::class, 'approve'])->name('laporan.approve');
        Route::post('/laporan/{laporan}/reject', [LaporanKadesController::class, 'reject'])->name('laporan.reject');
        Route::post('/laporan/{laporan}/instruksi', [LaporanKadesController::class, 'instruksi'])->name('laporan.instruksi');
        Route::post('/laporan/{laporan}/validasi', [LaporanKadesController::class, 'validasi'])->name('laporan.validasi');

        Route::get('/peninjauan', [PeninjauanController::class, 'index'])->name('peninjauan.index');
        Route::post('/peninjauan/{laporan}', [PeninjauanController::class, 'proses'])->name('peninjauan.proses');

        Route::get('/surat', [SuratKadesController::class, 'index'])->name('surat.index');
        Route::get('/surat/{surat}', [SuratKadesController::class, 'show'])->name('surat.show');
        Route::get('/surat/{surat}/preview', [SuratKadesController::class, 'preview'])->name('surat.preview');
        Route::get('/surat/{surat}/download', [SuratKadesController::class, 'download'])->name('surat.download');
        Route::post('/surat/{surat}/approve', [SuratKadesController::class, 'approve'])->name('surat.approve');
        Route::post('/surat/{surat}/reject', [SuratKadesController::class, 'reject'])->name('surat.reject');
        Route::post('/surat/{surat}/terbitkan', [SuratKadesController::class, 'terbitkan'])->name('surat.terbitkan');

        Route::get('/masyarakat', [MasyarakatKadesController::class, 'index'])->name('masyarakat.index');
        Route::get('/masyarakat/{warga}', [MasyarakatKadesController::class, 'show'])->name('masyarakat.show');

        Route::get('/statistik', [StatistikKadesController::class, 'index'])->name('statistik.index');
        Route::get('/statistik/export', [StatistikKadesController::class, 'exportCsv'])->name('statistik.export');

        Route::get('/informasi', [InformasiKadesController::class, 'index'])->name('informasi.index');

        Route::get('/notifikasi', [NotifikasiKadesController::class, 'index'])->name('notifikasi.index');
        Route::post('/notifikasi/read-all', [NotifikasiKadesController::class, 'markAllRead'])->name('notifikasi.read-all');
        Route::post('/notifikasi/{notifikasi}/read', [NotifikasiKadesController::class, 'markRead'])->name('notifikasi.read');

        Route::get('/profil', [ProfilKadesController::class, 'edit'])->name('profil.edit');
        Route::put('/profil', [ProfilKadesController::class, 'update'])->name('profil.update');
    });
