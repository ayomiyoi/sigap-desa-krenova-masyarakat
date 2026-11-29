<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BackupController extends Controller
{
    /**
     * Tampilkan daftar arsip backup yang tersimpan di disk 'backups'.
     */
    public function index(): View
    {
        $disk = Storage::disk('backups');
        $files = collect($disk->allFiles())
            ->map(static fn (string $path): array => [
                'path' => $path,
                'name' => basename($path),
                'size' => $disk->size($path),
                'last_modified' => $disk->lastModified($path),
            ])
            ->sortByDesc('last_modified')
            ->values();

        return view('admin.backup.index', [
            'files' => $files,
        ]);
    }

    /**
     * Jalankan proses backup secara manual melalui Artisan backup:run.
     */
    public function run(Request $request): RedirectResponse
    {
        try {
            $options = ['--disable-notifications' => true];

            $defaultConn = (string) config('database.default');
            if ($request->boolean('only_files') || (
                $defaultConn === 'sqlite'
                && config('database.connections.sqlite.database') === ':memory:'
            )) {
                $options['--only-files'] = true;
            }

            $exitCode = Artisan::call('backup:run', $options);

            if ($exitCode !== 0) {
                return redirect()
                    ->route('admin.backup.index')
                    ->with('error', 'Proses backup selesai dengan galat. Periksa log sistem atau konfigurasi mysqldump.');
            }

            return redirect()
                ->route('admin.backup.index')
                ->with('success', 'Backup database dan berkas aplikasi berhasil dibuat.');
        } catch (Throwable $e) {
            return redirect()
                ->route('admin.backup.index')
                ->with('error', 'Gagal menjalankan backup: '.$e->getMessage());
        }
    }

    /**
     * Unduh file backup setelah memvalidasi path terhadap allowlist disk backups.
     */
    public function download(string $file): StreamedResponse
    {
        $resolved = $this->resolveAllowedFile($file);
        abort_if($resolved === null, 404, 'File backup tidak ditemukan.');

        return Storage::disk('backups')->download($resolved, basename($resolved));
    }

    /**
     * Hapus file backup dari disk backups setelah validasi path.
     */
    public function destroy(string $file): RedirectResponse
    {
        $resolved = $this->resolveAllowedFile($file);
        abort_if($resolved === null, 404, 'File backup tidak ditemukan.');

        Storage::disk('backups')->delete($resolved);

        return redirect()
            ->route('admin.backup.index')
            ->with('success', 'Arsip backup '.basename($resolved).' berhasil dihapus.');
    }

    /**
     * Cegah path traversal dengan mencocokkan nama/path file persis dari disk backups.
     */
    private function resolveAllowedFile(string $requested): ?string
    {
        $clean = ltrim(rawurldecode($requested), '/');
        if ($clean === '' || str_contains($clean, '..')) {
            return null;
        }

        $allFiles = Storage::disk('backups')->allFiles();

        if (in_array($clean, $allFiles, true)) {
            return $clean;
        }

        foreach ($allFiles as $path) {
            if (basename($path) === $clean) {
                return $path;
            }
        }

        return null;
    }
}
