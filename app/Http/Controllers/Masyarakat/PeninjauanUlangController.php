<?php

namespace App\Http\Controllers\Masyarakat;

use App\Enums\LaporanStatus;
use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Masyarakat\StorePeninjauanUlangRequest;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\User;
use App\Services\LaporanMasyarakatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class PeninjauanUlangController extends Controller
{
    public function __construct(
        private readonly LaporanMasyarakatService $laporanService,
    ) {}

    /**
     * FR-SAYA-05 — Ajukan peninjauan ulang laporan (1 kali, maksimal 7 hari setelah status final).
     */
    public function store(StorePeninjauanUlangRequest $request, Laporan $laporan): RedirectResponse
    {
        $this->authorize('requestPeninjauan', $laporan);

        $logs = $this->laporanService->getActivityLogs($laporan);
        $eligibility = $this->laporanService->evaluatePeninjauanEligibility($laporan, $logs);

        if (! $eligibility['can_submit']) {
            return redirect()
                ->route('masyarakat.laporan-saya.show', $laporan)
                ->with('error', $eligibility['reason_blocked'] ?? 'Permohonan peninjauan ulang tidak dapat diproses.');
        }

        $validated = $request->validated();

        $buktiPath = $laporan->bukti_peninjauan;
        if ($request->hasFile('bukti_peninjauan')) {
            $buktiPath = $request->file('bukti_peninjauan')->store('laporan/peninjauan', 'public');
        }

        $laporan->update([
            'status' => LaporanStatus::DITINJAU_ULANG,
            'alasan_peninjauan' => trim((string) $validated['alasan_peninjauan']),
            'bukti_peninjauan' => $buktiPath,
        ]);

        activity('masyarakat_peninjauan')
            ->performedOn($laporan)
            ->causedBy(Auth::user())
            ->withProperties([
                'nomor_laporan' => $laporan->nomor_laporan,
                'alasan_peninjauan' => $laporan->alasan_peninjauan,
            ])
            ->log("Warga mengajukan peninjauan ulang laporan {$laporan->nomor_laporan}.");

        $this->kirimNotifikasiPetugas($laporan);

        return redirect()
            ->route('masyarakat.laporan-saya.show', $laporan)
            ->with('success', 'Permohonan peninjauan ulang berhasil dikirim dan akan ditinjau oleh petugas.');
    }

    /**
     * Kirim notifikasi peninjauan ulang ke Kepala Desa dan Ketua RT wilayah laporan.
     */
    private function kirimNotifikasiPetugas(Laporan $laporan): void
    {
        $kadesRecipients = User::role(RoleName::KEPALA_DESA->value)
            ->where('is_active', true)
            ->get();

        foreach ($kadesRecipients as $kadesUser) {
            Notifikasi::create([
                'user_id' => $kadesUser->id,
                'judul' => 'Permohonan Peninjauan Ulang: '.$laporan->nomor_laporan,
                'pesan' => "Warga mengajukan peninjauan ulang untuk laporan {$laporan->nomor_laporan} ({$laporan->judul}).",
                'tipe' => 'warning',
                'url' => route('kades.peninjauan.index'),
            ]);

            Cache::forget('kades_sidebar_counts_'.$kadesUser->id);
        }

        $ketuaRtRecipients = User::role(RoleName::KETUA_RT->value)
            ->where('rt_id', $laporan->rt_id)
            ->where('is_active', true)
            ->get();

        foreach ($ketuaRtRecipients as $ketuaRtUser) {
            Notifikasi::create([
                'user_id' => $ketuaRtUser->id,
                'judul' => 'Peninjauan Ulang Laporan RT: '.$laporan->nomor_laporan,
                'pesan' => "Warga mengajukan peninjauan ulang atas laporan {$laporan->nomor_laporan}: {$laporan->alasan_peninjauan}",
                'tipe' => 'warning',
                'url' => route('publik.laporan.detail', $laporan),
            ]);
        }
    }
}
