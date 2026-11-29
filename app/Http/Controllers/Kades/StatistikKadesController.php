<?php

namespace App\Http\Controllers\Kades;

use App\Enums\LaporanStatus;
use App\Enums\SuratStatus;
use App\Http\Controllers\Controller;
use App\Models\JenisSurat;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\Surat;
use App\Models\Warga;
use App\Models\Wilayah;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatistikKadesController extends Controller
{
    public function index(Request $request): View
    {
        $periode = in_array((int) $request->query('periode', 30), [7, 30, 90], true)
            ? (int) $request->query('periode', 30)
            : 30;

        $startDate = Carbon::today()->subDays($periode - 1);

        // Statistik Laporan
        $laporanTotal = Laporan::query()->count();
        $laporanRawStatus = Laporan::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $laporanByStatus = collect(LaporanStatus::cases())->map(static fn (LaporanStatus $st): array => [
            'label' => $st->label(),
            'status' => $st,
            'total' => (int) ($laporanRawStatus[$st->value] ?? 0),
        ])->all();

        $laporanByKategori = KategoriLaporan::query()
            ->withCount('laporan')
            ->orderByDesc('laporan_count')
            ->get();

        $laporanByRt = Wilayah::rt()
            ->withCount('laporan')
            ->orderBy('nama')
            ->get();

        // Statistik Kependudukan
        $wargaAktif = Warga::query()->aktif()->get(['jenis_kelamin', 'tanggal_lahir']);
        $totalPenduduk = $wargaAktif->count();
        $pendudukByRt = Wilayah::rt()
            ->withCount(['warga' => fn ($q) => $q->aktif()])
            ->orderBy('nama')
            ->get();

        $genderStats = [
            'Laki-laki' => $wargaAktif->where('jenis_kelamin', 'L')->count(),
            'Perempuan' => $wargaAktif->where('jenis_kelamin', 'P')->count(),
        ];

        $ageGroups = [
            '0-5' => 0,
            '6-12' => 0,
            '13-17' => 0,
            '18-30' => 0,
            '31-50' => 0,
            '51+' => 0,
        ];
        $today = Carbon::today();
        foreach ($wargaAktif as $item) {
            if (! $item->tanggal_lahir) {
                continue;
            }
            $age = (int) $item->tanggal_lahir->diffInYears($today);
            $bucket = match (true) {
                $age <= 5 => '0-5',
                $age <= 12 => '6-12',
                $age <= 17 => '13-17',
                $age <= 30 => '18-30',
                $age <= 50 => '31-50',
                default => '51+',
            };
            $ageGroups[$bucket]++;
        }

        // Statistik Surat
        $suratTotal = Surat::query()->count();
        $suratRawStatus = Surat::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $suratByStatus = collect(SuratStatus::cases())->map(static fn (SuratStatus $st): array => [
            'label' => $st->label(),
            'status' => $st,
            'total' => (int) ($suratRawStatus[$st->value] ?? 0),
        ])->all();

        $suratByJenis = JenisSurat::query()
            ->withCount('surat')
            ->orderByDesc('surat_count')
            ->get();

        // Tren periode (Laporan & Surat per tanggal)
        $rawTrenLaporan = Laporan::query()
            ->selectRaw('DATE(created_at) as tgl, COUNT(*) as total')
            ->whereDate('created_at', '>=', $startDate->toDateString())
            ->groupBy('tgl')
            ->pluck('total', 'tgl');

        $rawTrenSurat = Surat::query()
            ->selectRaw('DATE(created_at) as tgl, COUNT(*) as total')
            ->whereDate('created_at', '>=', $startDate->toDateString())
            ->groupBy('tgl')
            ->pluck('total', 'tgl');

        $trendLabels = [];
        $trendLaporan = [];
        $trendSurat = [];

        for ($i = 0; $i < $periode; $i++) {
            $d = Carbon::today()->subDays($periode - 1 - $i);
            $k = $d->format('Y-m-d');
            $trendLabels[] = $d->format('d M');
            $trendLaporan[] = (int) ($rawTrenLaporan[$k] ?? 0);
            $trendSurat[] = (int) ($rawTrenSurat[$k] ?? 0);
        }

        return view('kades.statistik.index', [
            'periode' => $periode,
            'laporanTotal' => $laporanTotal,
            'laporanByStatus' => $laporanByStatus,
            'laporanByKategori' => $laporanByKategori,
            'laporanByRt' => $laporanByRt,
            'totalPenduduk' => $totalPenduduk,
            'pendudukByRt' => $pendudukByRt,
            'genderStats' => $genderStats,
            'ageGroups' => $ageGroups,
            'suratTotal' => $suratTotal,
            'suratByStatus' => $suratByStatus,
            'suratByJenis' => $suratByJenis,
            'trendLabels' => $trendLabels,
            'trendLaporan' => $trendLaporan,
            'trendSurat' => $trendSurat,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $periode = in_array((int) $request->query('periode', 30), [7, 30, 90], true)
            ? (int) $request->query('periode', 30)
            : 30;

        $rtRows = Wilayah::rt()
            ->withCount(['laporan', 'surat', 'warga' => fn ($q) => $q->aktif()])
            ->orderBy('nama')
            ->get();

        return response()->streamDownload(static function () use ($rtRows, $periode): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['Wilayah RT', 'Penduduk Aktif', 'Total Laporan', 'Total Surat', 'Periode Analitik (Hari)']);

            foreach ($rtRows as $rt) {
                $nama = preg_match('/^[=+\-@]/', (string) $rt->nama) ? "'".$rt->nama : $rt->nama;
                fputcsv($handle, [
                    $nama,
                    $rt->warga_count,
                    $rt->laporan_count,
                    $rt->surat_count,
                    $periode,
                ]);
            }

            fclose($handle);
        }, "statistik-desa-{$periode}h.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
