<?php

namespace App\Http\Controllers\Admin;

use App\Exports\WargaExport;
use App\Http\Controllers\Controller;
use App\Imports\WargaImport;
use App\Models\Keluarga;
use App\Models\MutasiWarga;
use App\Models\Warga;
use App\Models\Wilayah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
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

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateWarga($request);
        Warga::create($data);

        return redirect()
            ->route('admin.masyarakat.index', ['tab' => 'warga'])
            ->with('success', "Data warga {$data['nama_lengkap']} berhasil ditambahkan.");
    }

    public function show(Warga $warga): View
    {
        $warga->load(['rt', 'keluarga', 'mutasi.user']);
        $canViewFullNik = Auth::user()?->hasAnyRole(['admin', 'kepala_desa']) ?? false;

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

    public function update(Request $request, Warga $warga): RedirectResponse
    {
        $data = $this->validateWarga($request, $warga->id);
        $warga->update($data);

        return redirect()
            ->route('admin.masyarakat.index', ['tab' => 'warga'])
            ->with('success', "Data warga {$warga->nama_lengkap} berhasil diperbarui.");
    }

    public function destroy(Warga $warga): RedirectResponse
    {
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

    /**
     * Validasi atribut warga termasuk keunikan NIK melalui SHA-256 hash.
     *
     * @return array<string, mixed>
     */
    private function validateWarga(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'nik' => [
                'required',
                'digits:16',
                function (string $attribute, mixed $value, callable $fail) use ($ignoreId): void {
                    $exists = Warga::query()
                        ->where('nik_hash', hash('sha256', (string) $value))
                        ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                        ->exists();

                    if ($exists) {
                        $fail('NIK tersebut sudah terdaftar.');
                    }
                },
            ],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tanggal_lahir' => ['required', 'date'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'agama' => ['nullable', 'string', 'max:32'],
            'pekerjaan' => ['nullable', 'string', 'max:64'],
            'status_keluarga' => ['required', Rule::in(['kepala_keluarga', 'istri', 'anak', 'lainnya'])],
            'status_kependudukan' => ['sometimes', Rule::in(['aktif', 'wafat', 'pindah'])],
            'rt_id' => ['nullable', 'exists:wilayah,id'],
            'keluarga_id' => ['nullable', 'exists:keluarga,id'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
        ]);
    }
}
