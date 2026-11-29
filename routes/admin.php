<?php

use App\Http\Controllers\Admin\AdminLaporanController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\BeritaController;
use App\Http\Controllers\Admin\DashboardAdminController;
use App\Http\Controllers\Admin\FasilitasController;
use App\Http\Controllers\Admin\JenisSuratController;
use App\Http\Controllers\Admin\KategoriLaporanController;
use App\Http\Controllers\Admin\KeluargaController;
use App\Http\Controllers\Admin\LogController;
use App\Http\Controllers\Admin\MasyarakatController;
use App\Http\Controllers\Admin\PengaturanDesaController;
use App\Http\Controllers\Admin\PotensiController;
use App\Http\Controllers\Admin\SuratController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WargaController;
use App\Http\Controllers\Admin\WilayahController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['role:admin'])
    ->group(function (): void {
        Route::get('/', [DashboardAdminController::class, 'index'])->name('dashboard');

        Route::resource('users', UserController::class)->except(['show']);
        Route::get('wilayah/template-resmi', [WilayahController::class, 'templateResmi'])->name('wilayah.template-resmi');
        Route::post('wilayah/parse-shapefile', [WilayahController::class, 'parseShapefile'])->name('wilayah.parse-shapefile');
        Route::resource('wilayah', WilayahController::class)->except(['show']);
        Route::resource('kategori-laporan', KategoriLaporanController::class)->except(['show']);
        Route::post('jenis-surat/preview-live', [JenisSuratController::class, 'previewLive'])->name('jenis-surat.preview-live');
        Route::get('jenis-surat/{jenis_surat}/preview-pdf', [JenisSuratController::class, 'previewPdf'])->name('jenis-surat.preview-pdf');
        Route::resource('jenis-surat', JenisSuratController::class)->except(['show']);
        Route::resource('berita', BeritaController::class)
            ->parameters(['berita' => 'berita'])
            ->except(['show']);

        Route::get('pengaturan-desa', [PengaturanDesaController::class, 'edit'])->name('pengaturan.edit');
        Route::put('pengaturan-desa', [PengaturanDesaController::class, 'update'])->name('pengaturan.update');

        Route::get('laporan', [AdminLaporanController::class, 'index'])->name('laporan.index');
        Route::get('laporan/export', [AdminLaporanController::class, 'exportCsv'])->name('laporan.export');

        Route::get('surat', [SuratController::class, 'index'])->name('surat.index');
        Route::get('surat/{surat}', [SuratController::class, 'show'])->name('surat.show');
        Route::get('surat/{surat}/preview', [SuratController::class, 'preview'])->name('surat.preview');
        Route::post('surat/{surat}/generate', [SuratController::class, 'generate'])->name('surat.generate');
        Route::get('surat/{surat}/download', [SuratController::class, 'download'])->name('surat.download');

        Route::get('masyarakat', [MasyarakatController::class, 'index'])->name('masyarakat.index');
        Route::get('masyarakat/validasi', [MasyarakatController::class, 'validasi'])->name('masyarakat.validasi');
        Route::post('masyarakat/warga/import', [WargaController::class, 'import'])->name('masyarakat.warga.import');
        Route::get('masyarakat/warga/export', [WargaController::class, 'export'])->name('masyarakat.warga.export');
        Route::post('masyarakat/warga/{warga}/mutasi', [WargaController::class, 'storeMutasi'])->name('masyarakat.warga.mutasi');
        Route::resource('masyarakat/warga', WargaController::class)->names('masyarakat.warga');
        Route::resource('masyarakat/keluarga', KeluargaController::class)->names('masyarakat.keluarga');

        Route::get('potensi', [PotensiController::class, 'index'])->name('potensi.index');
        Route::get('fasilitas', [FasilitasController::class, 'index'])->name('fasilitas.index');

        Route::get('log', [LogController::class, 'index'])->name('log.index');
        Route::get('log/akses-pribadi', [LogController::class, 'aksesPribadi'])->name('log.akses-pribadi');

        Route::get('backup', [BackupController::class, 'index'])->name('backup.index');
        Route::post('backup', [BackupController::class, 'run'])->name('backup.run');
        Route::get('backup/download/{file}', [BackupController::class, 'download'])
            ->where('file', '.*')
            ->name('backup.download');
        Route::delete('backup/{file}', [BackupController::class, 'destroy'])
            ->where('file', '.*')
            ->name('backup.destroy');
    });
