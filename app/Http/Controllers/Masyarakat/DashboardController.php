<?php

namespace App\Http\Controllers\Masyarakat;

use App\Enums\LaporanStatus;
use App\Enums\SuratStatus;
use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\Surat;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard utama pengguna dengan role masyarakat.
     */
    public function index(): View
    {
        $user = Auth::user();

        $sapaan = match (true) {
            (int) now()->format('G') < 11 => 'Selamat pagi',
            (int) now()->format('G') < 15 => 'Selamat siang',
            (int) now()->format('G') < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        // FR-DSH-02 — Ringkasan jumlah laporan per status milik warga
        $laporanStatusRows = Laporan::query()
            ->where('user_id', $user->id)
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->get(['status', 'total']);

        $laporanStatusCounts = [];
        foreach ($laporanStatusRows as $laporanStatusRow) {
            $statusValue = $laporanStatusRow->status instanceof \BackedEnum
                ? $laporanStatusRow->status->value
                : (string) $laporanStatusRow->status;

            $laporanStatusCounts[$statusValue] = (int) $laporanStatusRow->total;
        }

        $laporanMenunggu = (int) ($laporanStatusCounts[LaporanStatus::BARU->value] ?? 0);
        $laporanDalamProses = (int) (
            ($laporanStatusCounts[LaporanStatus::DIVERIFIKASI_RT->value] ?? 0)
            + ($laporanStatusCounts[LaporanStatus::DIAJUKAN_KE_KADES->value] ?? 0)
            + ($laporanStatusCounts[LaporanStatus::DIINSTRUKSIKAN->value] ?? 0)
            + ($laporanStatusCounts[LaporanStatus::DALAM_PROSES->value] ?? 0)
            + ($laporanStatusCounts[LaporanStatus::DITINJAU_ULANG->value] ?? 0)
        );
        $laporanSelesai = (int) (
            ($laporanStatusCounts[LaporanStatus::SELESAI_RT->value] ?? 0)
            + ($laporanStatusCounts[LaporanStatus::DIVALIDASI_KADES->value] ?? 0)
            + ($laporanStatusCounts[LaporanStatus::ARSIP->value] ?? 0)
        );
        $laporanTotal = (int) array_sum($laporanStatusCounts);

        // FR-DSH-03 — Ringkasan pengajuan surat aktif milik warga
        $suratAktif = Surat::query()
            ->with(['jenis'])
            ->where('user_id', $user->id)
            ->where('status', '!=', SuratStatus::DRAFT->value)
            ->latest()
            ->first();

        // FR-DSH-05 — Notifikasi terbaru milik warga
        $unreadCount = (int) Notifikasi::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        $notifikasiTerbaru = Notifikasi::query()
            ->where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        // FR-DSH-06 — Pengumuman dari RT/desa yang dipublikasikan
        $pengumumanList = Berita::query()
            ->where('tipe', 'pengumuman')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderByDesc('published_at')
            ->take(5)
            ->get(['id', 'judul', 'ringkasan', 'published_at']);

        return view('masyarakat.dashboard', [
            'sapaan' => $sapaan,
            'namaUser' => $user->name,
            'laporan' => [
                'total_laporan' => $laporanTotal,
                'laporan_menunggu' => $laporanMenunggu,
                'laporan_dalam_proses' => $laporanDalamProses,
                'laporan_selesai' => $laporanSelesai,
            ],
            'suratAktif' => $suratAktif,
            'unreadCount' => $unreadCount,
            'notifikasiTerbaru' => $notifikasiTerbaru,
            'pengumumanList' => $pengumumanList,
        ]);
    }
}
