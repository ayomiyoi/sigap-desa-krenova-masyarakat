<?php

namespace App\Http\Controllers\Masyarakat;

use App\Http\Controllers\Controller;
use App\Models\JenisSurat;
use App\Services\PengajuanSuratMasyarakatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SuratController extends Controller
{
    public function __construct(
        private readonly PengajuanSuratMasyarakatService $pengajuanService,
    ) {}

    /**
     * FR-SRT-01 — Katalog jenis layanan surat aktif dengan pencarian dan info persyaratan.
     */
    public function index(Request $request): View
    {
        $query = JenisSurat::query()
            ->where('aktif', true)
            ->orderBy('nama');

        if ($request->filled('q')) {
            $search = $request->string('q')->toString();
            $query->where(function ($sub) use ($search): void {
                $sub->where('nama', 'like', '%'.$search.'%')
                    ->orWhere('deskripsi', 'like', '%'.$search.'%')
                    ->orWhere('kode_klasifikasi', 'like', '%'.$search.'%');
            });
        }

        return view('masyarakat.surat.index', [
            'jenisList' => $query->get(),
            'profilStatus' => $this->pengajuanService->checkProfilKelengkapan(Auth::user()),
        ]);
    }

    /**
     * FR-SRT-03 — Halaman daftar persyaratan & checklist kelengkapan sebelum mengajukan surat.
     */
    public function persyaratan(JenisSurat $jenisSurat): View
    {
        abort_unless($jenisSurat->aktif, 404);

        return view('masyarakat.surat.persyaratan', [
            'jenis' => $jenisSurat,
            'persyaratanList' => $this->pengajuanService->normalizePersyaratan($jenisSurat),
            'formFields' => $jenisSurat->effectiveFormFields(),
            'profilStatus' => $this->pengajuanService->checkProfilKelengkapan(Auth::user()),
        ]);
    }
}
