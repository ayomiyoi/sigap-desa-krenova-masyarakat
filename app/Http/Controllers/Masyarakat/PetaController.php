<?php

namespace App\Http\Controllers\Masyarakat;

use App\Enums\LaporanStatus;
use App\Http\Controllers\Controller;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\Wilayah;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PetaController extends Controller
{
    /**
     * Status dengan marker hijau yang hanya ditampilkan maksimal 48 jam sejak laporan dibuat.
     *
     * @var array<int, string>
     */
    private const GREEN_MARKER_STATUSES = [
        LaporanStatus::DIVERIFIKASI_RT->value,
        LaporanStatus::SELESAI_RT->value,
        LaporanStatus::DIVALIDASI_KADES->value,
    ];

    /**
     * FR-PETA-01 s.d. FR-PETA-05 — Halaman Peta Sebaran Laporan untuk Warga.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Laporan::class);

        $scope = $request->query('scope') === 'saya' ? 'saya' : 'publik';

        return view('masyarakat.peta.index', [
            'scope' => $scope,
            'markers' => $this->buildMarkers($request),
            'kategoriList' => KategoriLaporan::query()->where('aktif', true)->orderBy('nama')->get(),
            'rtList' => Wilayah::rt()->orderBy('nama')->get(),
            'statuses' => LaporanStatus::cases(),
            'legendItems' => [
                ['label' => 'Menunggu / Ditinjau Ulang', 'color' => '#E08A1E'],
                ['label' => 'Diajukan / Diinstruksikan / Dalam Proses', 'color' => '#2563EB'],
                ['label' => 'Diverifikasi / Selesai', 'color' => '#16A34A'],
                ['label' => 'Ditolak', 'color' => '#DC2626'],
                ['label' => 'Diarsipkan', 'color' => '#5B6670'],
            ],
        ]);
    }

    /**
     * FR-PETA-01/02/03/05 — JSON internal untuk marker peta laporan dengan filter & aturan privasi.
     */
    public function data(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Laporan::class);

        return response()->json([
            'data' => $this->buildMarkers($request),
        ]);
    }

    /**
     * Susun titik marker peta laporan tanpa mengekspos identitas pribadi pelapor (Aturan Privasi FR-PETA).
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildMarkers(Request $request): array
    {
        $userId = Auth::id();
        $scope = $request->query('scope') === 'saya' ? 'saya' : 'publik';

        $query = Laporan::query()
            ->with(['kategori', 'rt'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            // FR-13 — marker hijau kedaluwarsa dari peta setelah 48 jam (data laporan tetap tersimpan).
            ->where(function ($greenQuery): void {
                $greenQuery->whereNotIn('status', self::GREEN_MARKER_STATUSES)
                    ->orWhere('created_at', '>', now()->subHours(48));
            });

        if ($scope === 'saya') {
            $query->where('user_id', $userId);
        } else {
            $query->whereNotIn('status', [
                LaporanStatus::BARU->value,
                LaporanStatus::DITOLAK_RT->value,
            ]);
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->integer('kategori_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('rt_id')) {
            $query->where('rt_id', $request->integer('rt_id'));
        }

        if ($request->filled('tanggal_dari')) {
            $query->whereDate('created_at', '>=', $request->string('tanggal_dari')->toString());
        }

        if ($request->filled('tanggal_sampai')) {
            $query->whereDate('created_at', '<=', $request->string('tanggal_sampai')->toString());
        }

        return $query
            ->latest()
            ->take(300)
            ->get()
            ->map(function (Laporan $item) use ($userId): array {
                $statusEnum = $item->status ?? LaporanStatus::BARU;
                $isMine = (int) $item->user_id === (int) $userId;

                return [
                    'id' => $item->id,
                    'nomor_laporan' => $item->nomor_laporan,
                    'judul' => $item->judul,
                    'kategori' => $item->kategori?->nama ?? '-',
                    'rt' => $item->rt?->nama ?? '-',
                    'lokasi_umum' => $item->alamat_lokasi ?: ($item->rt?->nama ?? '-'),
                    'status' => $statusEnum->value,
                    'status_label' => $statusEnum->label(),
                    'warna' => $this->resolveStatusColor($statusEnum),
                    'tanggal' => $item->created_at?->format('d M Y') ?? '-',
                    'latitude' => (float) $item->latitude,
                    'longitude' => (float) $item->longitude,
                    'is_mine' => $isMine,
                    'detail_url' => $isMine
                        ? route('masyarakat.laporan-saya.show', $item)
                        : route('publik.laporan.detail', $item),
                ];
            })
            ->values()
            ->all();
    }

    private function resolveStatusColor(LaporanStatus $status): string
    {
        return match ($status) {
            LaporanStatus::BARU, LaporanStatus::DITINJAU_ULANG => '#E08A1E',
            LaporanStatus::DIVERIFIKASI_RT, LaporanStatus::SELESAI_RT, LaporanStatus::DIVALIDASI_KADES => '#16A34A',
            LaporanStatus::DITOLAK_RT, LaporanStatus::DITOLAK_KADES => '#DC2626',
            LaporanStatus::DIAJUKAN_KE_KADES, LaporanStatus::DIINSTRUKSIKAN, LaporanStatus::DALAM_PROSES => '#2563EB',
            LaporanStatus::ARSIP => '#5B6670',
        };
    }
}
