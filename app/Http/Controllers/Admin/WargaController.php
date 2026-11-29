<?php

namespace App\Http\Controllers\Admin;

use App\Exports\WargaExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\WargaRequest;
use App\Imports\WargaImport;
use App\Models\Keluarga;
use App\Models\MutasiWarga;
use App\Models\Warga;
use App\Models\Wilayah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class WargaController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.masyarakat.index', ['tab' => 'warga']);
    }

    public function create(): View
    {
        return view('admin.masyarakat.warga-form', [
            'rtList' => Wilayah::rt()->orderBy('nama')->get(),
            'keluargaList' => Keluarga::with('rt')->orderBy('id')->get(),
        ]);
    }

    public function store(WargaRequest $request): RedirectResponse
    {
        $this->authorize('create', Warga::class);
        $data = $request->validated();
        Warga::create($data);

        return redirect()
            ->route('admin.masyarakat.index', ['tab' => 'warga'])
            ->with('success', "Data warga {$data['nama_lengkap']} berhasil ditambahkan.");
    }

    public function show(Warga $warga): View
    {
        $this->authorize('view', $warga);
        $warga->load(['rt', 'keluarga', 'mutasi.user']);
        $canViewFullNik = Auth::user()?->can('viewFullNik', $warga) ?? false;

        if ($canViewFullNik) {
            Log::info('Akses detail NIK lengkap warga', [
                'user_id' => Auth::id(),
                'warga_id' => $warga->id,
            ]);

            activity('akses_nik')
                ->performedOn($warga)
                ->causedBy(Auth::user())
                ->withProperties(['user_id' => Auth::id(), 'ip_address' => request()->ip()])
                ->log('Melihat NIK lengkap');
        }

        return view('admin.masyarakat.warga-show', [
            'warga' => $warga,
            'canViewFullNik' => $canViewFullNik,
        ]);
    }

    public function edit(Warga $warga): View
    {
        return view('admin.masyarakat.warga-form', [
            'warga' => $warga,
            'rtList' => Wilayah::rt()->orderBy('nama')->get(),
            'keluargaList' => Keluarga::with('rt')->orderBy('id')->get(),
        ]);
    }

    public function update(WargaRequest $request, Warga $warga): RedirectResponse
    {
        $this->authorize('update', $warga);
        $data = $request->validated();
        $warga->update($data);

        return redirect()
            ->route('admin.masyarakat.index', ['tab' => 'warga'])
            ->with('success', "Data warga {$warga->nama_lengkap} berhasil diperbarui.");
    }

    public function destroy(Warga $warga): RedirectResponse
    {
        $this->authorize('delete', $warga);
        $nama = $warga->nama_lengkap;
        $warga->delete();

        return redirect()
            ->route('admin.masyarakat.index', ['tab' => 'warga'])
            ->with('success', "Data warga {$nama} berhasil dihapus.");
    }

    /**
     * Catat peristiwa mutasi kependudukan (lahir, wafat, pindah masuk, pindah keluar).
     */
    public function storeMutasi(Request $request, Warga $warga): RedirectResponse
    {
        $validated = $request->validate([
            'tipe' => ['required', 'in:lahir,wafat,pindah_masuk,pindah_keluar'],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        MutasiWarga::create([
            'warga_id' => $warga->id,
            'tipe' => $validated['tipe'],
            'tanggal' => $validated['tanggal'],
            'keterangan' => $validated['keterangan'] ?? null,
            'user_id' => Auth::id(),
        ]);

        return back()->with('success', 'Catatan mutasi warga berhasil disimpan.');
    }

    /**
     * Impor data warga secara massal dari berkas Excel (.xlsx/.xls/.csv).
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        $file = $request->file('file');
        WargaImport::assertRequiredHeaders($file);

        $import = new WargaImport;
        Excel::import($import, $file);

        $imported = $import->getImportedCount();
        $rowErrors = $import->getRowErrors();

        $redirect = redirect()
            ->route('admin.masyarakat.index', ['tab' => 'warga'])
            ->with('success', "Impor selesai: {$imported} data warga berhasil ditambahkan.");

        if (! empty($rowErrors)) {
            $redirect->with('warning', count($rowErrors).' baris gagal diimpor dan dilewati.')
                ->with('import_errors', $rowErrors);
        }

        return $redirect;
    }

    /**
     * Ekspor data warga ke Excel dengan NIK tersensor default (full NIK hanya untuk admin/kades bila diminta).
     */
    public function export(Request $request): BinaryFileResponse
    {
        $fullNik = $request->boolean('full_nik') && (Auth::user()?->hasAnyRole(['admin', 'kepala_desa']) ?? false);
        $rtId = $request->filled('rt_id') ? $request->integer('rt_id') : null;
        $status = $request->filled('status') ? $request->string('status')->toString() : null;

        if ($fullNik) {
            Log::info('Export Excel warga dengan NIK lengkap', [
                'user_id' => Auth::id(),
                'rt_id' => $rtId,
                'status' => $status,
            ]);

            activity('akses_nik')
                ->causedBy(Auth::user())
                ->withProperties(['user_id' => Auth::id(), 'rt_id' => $rtId, 'status' => $status])
                ->log('Ekspor Excel warga dengan NIK lengkap');
        }

        $filename = $fullNik ? 'data-warga-lengkap.xlsx' : 'data-warga-masked.xlsx';

        return Excel::download(new WargaExport($fullNik, $rtId, $status), $filename);
    }
}
