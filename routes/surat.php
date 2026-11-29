<?php

use App\Http\Controllers\Surat\LayananSuratController;
use Illuminate\Support\Facades\Route;

Route::prefix('layanan-surat')
    ->name('surat.layanan.')
    ->group(function (): void {
        Route::get('/', [LayananSuratController::class, 'index'])->name('index');
        Route::post('/preview-live', [LayananSuratController::class, 'previewLive'])->name('preview-live');
        Route::get('/ajukan/{jenisSurat}', [LayananSuratController::class, 'create'])->name('create');
        Route::post('/ajukan/{jenisSurat}', [LayananSuratController::class, 'store'])->name('store');
        Route::get('/{surat}', [LayananSuratController::class, 'show'])->name('show');
        Route::get('/{surat}/pdf', [LayananSuratController::class, 'pdf'])->name('pdf');
    });
