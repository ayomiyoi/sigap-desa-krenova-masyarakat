<?php

namespace App\Http\Controllers\Masyarakat;

use App\Enums\LaporanStatus;
use App\Http\Controllers\Controller;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Services\LaporanMasyarakatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LaporanSayaController extends Controller
{
    public function __construct(
        private readonly LaporanMasyarakatService $laporanService,
    ) {}

    /**
     * FR-SAYA-01 — Daftar laporan milik warga dengan filter status/kategori & pencarian.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Laporan::class);

        $query = Laporan::query()
            ->with(['kategori', 'rt'])
            ->where('user_id', Auth::id())
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->integer('kategori_id'));
        }

        if ($request->filled('q')) {
            $search = $request->string('q')->toString();
            $query->where(function ($sub) use ($search): void {
                $sub->where('judul', 'like', '%'.$search.'%')
                    ->orWhere('deskripsi', 'like', '%'.$search.'%')
                    ->orWhere('nomor_laporan', 'like', '%'.$search.'%');
            });
        }

        $laporanList = $query->paginate(15)->withQueryString();

        return view('masyarakat.laporan-saya.index', [
            'laporanList' => $laporanList,
            'statuses' => LaporanStatus::cases(),
            'kategoriList' => KategoriLaporan::query()
                ->where('aktif', true)
                ->orderBy('nama')
                ->get(),
        ]);
    }

    /**
     * FR-SAYA-02/03/04/05 — Detail laporan, riwayat status, progres penanganan, dan peninjauan ulang.
     */
    public function show(Laporan $laporan): View
    {
        $this->authorize('view', $laporan);

        $laporan->load(['kategori', 'rt']);

        $logs = $this->laporanService->getActivityLogs($laporan);
        $riwayatStatus = $this->laporanService->buildRiwayatStatus($laporan, $logs);
        $progres = $this->laporanService->buildProgresPenanganan($laporan);
        $peninjauan = $this->laporanService->evaluatePeninjauanEligibility($laporan, $logs);

        $lampiranLog = $logs->firstWhere('log_name', 'laporan_lampiran');
        $fotoPaths = collect(data_get($lampiranLog?->properties, 'foto_paths', []))
            ->filter(static fn ($path): bool => is_string($path) && $path !== '')
            ->values();

        if ($fotoPaths->isEmpty() && filled($laporan->foto)) {
            $fotoPaths = collect([$laporan->foto]);
        }

        return view('masyarakat.laporan-saya.show', [
            'laporan' => $laporan,
            'riwayatStatus' => $riwayatStatus,
            'progres' => $progres,
            'peninjauan' => $peninjauan,
            'fotoPaths' => $fotoPaths,
        ]);
    }
}
