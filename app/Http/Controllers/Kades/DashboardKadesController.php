<?php

namespace App\Http\Controllers\Kades;

use App\Enums\LaporanStatus;
use App\Enums\SuratStatus;
use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\Surat;
use App\Models\Warga;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardKadesController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_laporan' => Laporan::query()->count(),
            'menunggu_keputusan' => Laporan::query()->where('status', LaporanStatus::DIAJUKAN_KE_KADES->value)->count(),
            'dalam_penanganan' => Laporan::query()->whereIn('status', [
                LaporanStatus::DIINSTRUKSIKAN->value,
                LaporanStatus::DALAM_PROSES->value,
            ])->count(),
            'selesai' => Laporan::query()->where('status', LaporanStatus::DIVALIDASI_KADES->value)->count(),
            'total_penduduk' => Warga::query()->aktif()->count(),
            'total_surat' => Surat::query()->count(),
            'surat_menunggu' => Surat::query()->where('status', SuratStatus::MENUNGGU_KADES->value)->count(),
        ];

        $laporanTerbaru = Laporan::query()
            ->with(['kategori', 'rt'])
            ->where('status', LaporanStatus::DIAJUKAN_KE_KADES->value)
            ->latest()
            ->take(5)
            ->get();

        $suratMenunggu = Surat::query()
            ->with(['jenis', 'user', 'rt'])
            ->where('status', SuratStatus::MENUNGGU_KADES->value)
            ->latest()
            ->take(5)
            ->get();

        $startDate = Carbon::today()->subDays(6);
        $rawChartLaporan = Laporan::query()
            ->selectRaw('DATE(created_at) as tgl, COUNT(*) as total')
            ->whereDate('created_at', '>=', $startDate->toDateString())
            ->groupBy('tgl')
            ->pluck('total', 'tgl');

        $dayList = [];
        for ($i = 0; $i < 7; $i++) {
            $date = Carbon::today()->subDays(6 - $i);
            $key = $date->format('Y-m-d');
            $val = (int) ($rawChartLaporan[$key] ?? 0);
            $dayList[] = [
                'date' => $key,
                'day' => $date->translatedFormat('D'),
                'val' => $val,
            ];
        }

        $maxVal = max(collect($dayList)->max('val') ?? 0, 1);
        $chartLaporan = collect($dayList)->map(static function (array $item) use ($maxVal): array {
            $item['pct'] = $item['val'] === 0 ? 10 : max((int) round(($item['val'] / $maxVal) * 100), 16);

            return $item;
        })->all();

        $chartKategori = Laporan::query()
            ->selectRaw('kategori_id, COUNT(*) as total')
            ->with('kategori')
            ->groupBy('kategori_id')
            ->get();

        $chartStatus = Laporan::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $hour = (int) now()->format('G');
        $sapaan = match (true) {
            $hour < 11 => 'Selamat pagi',
            $hour < 15 => 'Selamat siang',
            $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        return view('kades.dashboard', [
            'stats' => $stats,
            'laporanTerbaru' => $laporanTerbaru,
            'suratMenunggu' => $suratMenunggu,
            'chartLaporan' => $chartLaporan,
            'chartKategori' => $chartKategori,
            'chartStatus' => $chartStatus,
            'sapaan' => $sapaan,
        ]);
    }
}
