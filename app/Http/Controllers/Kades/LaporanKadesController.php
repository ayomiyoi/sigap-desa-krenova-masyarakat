<?php

namespace App\Http\Controllers\Kades;

use App\Enums\LaporanStatus;
use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class LaporanKadesController extends Controller
{
    /**
     * Daftar laporan untuk Kepala Desa (tab status, filter wilayah/kategori/tanggal, dan tampilan peta).
     */
    public function index(Request $request): View
    {
        $viewMode = $request->query('view') === 'map' ? 'map' : 'list';
        $activeTab = (string) $request->query('tab', $request->filled('status') || $viewMode === 'map' ? 'semua' : 'menunggu');

        $query = Laporan::query()
            ->with(['kategori', 'rt', 'user'])
            ->when($request->filled('rt_id'), fn ($q) => $q->where('rt_id', $request->integer('rt_id')))
            ->when($request->filled('kategori_id'), fn ($q) => $q->where('kategori_id', $request->integer('kategori_id')))
            ->when($request->filled('tanggal_dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('tanggal_dari')->toString()))
            ->when($request->filled('tanggal_sampai'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('tanggal_sampai')->toString()));

        if ($request->filled('status')) {
            $statusParam = $request->string('status')->toString();
            if ($statusParam === 'dalam_proses') {
                $activeTab = 'proses';
                $query->whereIn('status', [
                    LaporanStatus::DIINSTRUKSIKAN->value,
                    LaporanStatus::DALAM_PROSES->value,
                ]);
            } else {
                $query->where('status', $statusParam);
            }
        } else {
            match ($activeTab) {
                'menunggu' => $query->where('status', LaporanStatus::DIAJUKAN_KE_KADES->value),
                'proses' => $query->whereIn('status', [
                    LaporanStatus::DIINSTRUKSIKAN->value,
                    LaporanStatus::DALAM_PROSES->value,
                ]),
                'selesai' => $query->whereIn('status', [
                    LaporanStatus::SELESAI_RT->value,
                    LaporanStatus::DIVALIDASI_KADES->value,
                ]),
                default => null,
            };
        }

        $mapPoints = $viewMode === 'map'
            ? (clone $query)->latest()->take(200)->get()->map(static fn (Laporan $item): array => [
                'id' => $item->id,
                'nomor' => $item->nomor_laporan,
                'judul' => $item->judul,
                'kategori' => $item->kategori?->nama ?? '-',
                'rt' => $item->rt?->nama ?? '-',
                'status' => $item->status->label(),
                'latitude' => $item->latitude,
                'longitude' => $item->longitude,
                'url' => route('kades.laporan.show', $item),
            ])->values()->all()
            : [];

        $laporan = $query->latest()->paginate(15)->withQueryString();

        return view('kades.laporan.index', [
            'laporan' => $laporan,
            'activeTab' => $activeTab,
            'viewMode' => $viewMode,
            'mapPoints' => $mapPoints,
            'rtList' => Wilayah::rt()->orderBy('nama')->get(),
            'kategoriList' => KategoriLaporan::orderBy('nama')->get(),
            'statuses' => LaporanStatus::cases(),
        ]);
    }

    /**
     * Detail laporan warga beserta peta mini, bukti foto, timeline status, & panel keputusan Kades.
     */
    public function show(Laporan $laporan): View
    {
        $laporan->load(['kategori', 'rt', 'user']);

        $logs = Activity::query()
            ->where('subject_type', Laporan::class)
            ->where('subject_id', $laporan->id)
            ->with('causer')
            ->latest()
            ->get();

        return view('kades.laporan.show', [
            'laporan' => $laporan,
            'logs' => $logs,
        ]);
    }

    /**
     * Setujui laporan dan berikan instruksi penanganan kepada penanggung jawab lapangan.
     */
    public function approve(Request $request, Laporan $laporan): RedirectResponse
    {
        if ($laporan->status !== LaporanStatus::DIAJUKAN_KE_KADES) {
            return back()->with('error', 'Laporan hanya dapat disetujui dan diinstruksikan saat berstatus Diajukan ke Kepala Desa.');
        }

        $validated = $request->validate([
            'catatan_kades' => ['required', 'string', 'min:20', 'max:2000'],
            'instruksi_penanggung_jawab' => ['required', 'string', 'in:Ketua RT,Tim Desa,Vendor'],
            'instruksi_target_selesai' => ['required', 'date'],
        ], [
            'catatan_kades.required' => 'Instruksi penanganan wajib diisi.',
            'catatan_kades.min' => 'Instruksi penanganan minimal 20 karakter.',
            'instruksi_penanggung_jawab.required' => 'Pilih penanggung jawab tindak lanjut.',
            'instruksi_target_selesai.required' => 'Tentukan target tanggal selesai.',
        ]);

        $laporan->update([
            'status' => LaporanStatus::DIINSTRUKSIKAN,
            'catatan_kades' => $validated['catatan_kades'],
            'instruksi_penanggung_jawab' => $validated['instruksi_penanggung_jawab'],
            'instruksi_target_selesai' => $validated['instruksi_target_selesai'],
        ]);

        activity('kades_laporan')
            ->performedOn($laporan)
            ->causedBy(Auth::user())
            ->withProperties([
                'nomor_laporan' => $laporan->nomor_laporan,
                'penanggung_jawab' => $validated['instruksi_penanggung_jawab'],
                'target_selesai' => $validated['instruksi_target_selesai'],
            ])
            ->log("Kades menyetujui laporan {$laporan->nomor_laporan} dengan instruksi penanggung jawab {$validated['instruksi_penanggung_jawab']}.");

        $this->notifyStakeholders(
            $laporan,
            'Laporan Diinstruksikan',
            "Laporan {$laporan->nomor_laporan} ({$laporan->judul}) telah diinstruksikan Kepala Desa kepada {$validated['instruksi_penanggung_jawab']}.",
            'success'
        );

        $this->clearSidebarCache();

        return redirect()
            ->route('kades.laporan.show', $laporan)
            ->with('success', "Laporan {$laporan->nomor_laporan} disetujui dan diinstruksikan ke {$validated['instruksi_penanggung_jawab']}.");
    }

    /**
     * Alias route instruksi yang mendelegasikan ke handler approve agar konsisten.
     */
    public function instruksi(Request $request, Laporan $laporan): RedirectResponse
    {
        return $this->approve($request, $laporan);
    }

    /**
     * Tolak laporan pengajuan dari RT disertai alasan penolakan yang jelas.
     */
    public function reject(Request $request, Laporan $laporan): RedirectResponse
    {
        if ($laporan->status !== LaporanStatus::DIAJUKAN_KE_KADES) {
            return back()->with('error', 'Hanya laporan berstatus Diajukan ke Kepala Desa yang dapat ditolak pada tahap ini.');
        }

        $validated = $request->validate([
            'catatan_kades' => ['required', 'string', 'min:20', 'max:2000'],
        ], [
            'catatan_kades.required' => 'Alasan penolakan wajib diisi.',
            'catatan_kades.min' => 'Alasan penolakan minimal 20 karakter.',
        ]);

        $laporan->update([
            'status' => LaporanStatus::DITOLAK_KADES,
            'catatan_kades' => $validated['catatan_kades'],
        ]);

        activity('kades_laporan')
            ->performedOn($laporan)
            ->causedBy(Auth::user())
            ->withProperties(['nomor_laporan' => $laporan->nomor_laporan])
            ->log("Kades menolak laporan {$laporan->nomor_laporan}.");

        $this->notifyStakeholders(
            $laporan,
            'Laporan Ditolak Kepala Desa',
            "Laporan {$laporan->nomor_laporan} ({$laporan->judul}) ditolak: {$validated['catatan_kades']}",
            'danger'
        );

        $this->clearSidebarCache();

        return redirect()
            ->route('kades.laporan.show', $laporan)
            ->with('info', "Laporan {$laporan->nomor_laporan} telah ditolak.");
    }

    /**
     * Validasi penyelesaian laporan lapangan (hanya valid dari status SELESAI_RT).
     */
    public function validasi(Request $request, Laporan $laporan): RedirectResponse
    {
        if ($laporan->status !== LaporanStatus::SELESAI_RT) {
            return back()->with('error', 'Validasi penyelesaian hanya dapat dilakukan setelah RT menandai laporan Selesai.');
        }

        $validated = $request->validate([
            'konfirmasi' => ['accepted'],
            'catatan_validasi' => ['nullable', 'string', 'max:1000'],
        ], [
            'konfirmasi.accepted' => 'Centang kotak konfirmasi verifikasi bukti penyelesaian terlebih dahulu.',
        ]);

        $laporan->update([
            'status' => LaporanStatus::DIVALIDASI_KADES,
            'catatan_validasi' => $validated['catatan_validasi'] ?? null,
        ]);

        activity('kades_laporan')
            ->performedOn($laporan)
            ->causedBy(Auth::user())
            ->withProperties(['nomor_laporan' => $laporan->nomor_laporan])
            ->log("Kades memvalidasi penyelesaian laporan {$laporan->nomor_laporan}.");

        $this->notifyStakeholders(
            $laporan,
            'Laporan Telah Divalidasi Selesai',
            "Laporan {$laporan->nomor_laporan} ({$laporan->judul}) telah divalidasi selesai oleh Kepala Desa.",
            'success'
        );

        $this->clearSidebarCache();

        return redirect()
            ->route('kades.laporan.show', $laporan)
            ->with('success', "Laporan {$laporan->nomor_laporan} berhasil divalidasi selesai.");
    }

    private function notifyStakeholders(Laporan $laporan, string $judul, string $pesan, string $tipe): void
    {
        if ($laporan->user_id) {
            Notifikasi::create([
                'user_id' => $laporan->user_id,
                'judul' => $judul,
                'pesan' => $pesan,
                'tipe' => $tipe,
                'url' => route('publik.laporan.detail', $laporan),
            ]);
        }

        User::role(RoleName::KETUA_RT->value)
            ->where('rt_id', $laporan->rt_id)
            ->where('is_active', true)
            ->get()
            ->each(function (User $rtUser) use ($laporan, $judul, $pesan, $tipe): void {
                Notifikasi::create([
                    'user_id' => $rtUser->id,
                    'judul' => $judul,
                    'pesan' => $pesan,
                    'tipe' => $tipe,
                    'url' => route('publik.laporan.detail', $laporan),
                ]);
            });
    }

    private function clearSidebarCache(): void
    {
        if (Auth::id()) {
            Cache::forget('kades_sidebar_counts_'.Auth::id());
        }
    }
}
