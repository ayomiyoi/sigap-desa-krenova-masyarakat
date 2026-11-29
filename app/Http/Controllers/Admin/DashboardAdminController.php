<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LaporanStatus;
use App\Enums\SuratStatus;
use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\Surat;
use App\Models\User;
use App\Models\Warga;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\View\View;
use Throwable;

class DashboardAdminController extends Controller
{
    public function index(): View
    {
        $startDate = Carbon::today()->subDays(6)->startOfDay();
        $laporan7Hari = Laporan::query()
            ->where('created_at', '>=', $startDate)
            ->get(['created_at']);
        $surat7Hari = Surat::query()
            ->where('created_at', '>=', $startDate)
            ->get(['created_at']);

        $dayMap = [];
        for ($i = 0; $i < 7; $i++) {
            $date = Carbon::today()->subDays(6 - $i);
            $key = $date->format('Y-m-d');
            $dayMap[$key] = [
                'date' => $key,
                'day' => $date->translatedFormat('D'),
                'laporan' => 0,
                'surat' => 0,
                'val' => 0,
            ];
        }

        foreach ($laporan7Hari as $item) {
            $key = $item->created_at?->format('Y-m-d');
            if ($key && isset($dayMap[$key])) {
                $dayMap[$key]['laporan']++;
                $dayMap[$key]['val']++;
            }
        }

        foreach ($surat7Hari as $item) {
            $key = $item->created_at?->format('Y-m-d');
            if ($key && isset($dayMap[$key])) {
                $dayMap[$key]['surat']++;
                $dayMap[$key]['val']++;
            }
        }

        $maxVal = max(collect($dayMap)->max('val') ?? 0, 1);
        $tren = collect($dayMap)->map(static function (array $row) use ($maxVal): array {
            $row['pct'] = $row['val'] === 0 ? 8 : max((int) round(($row['val'] / $maxVal) * 100), 14);

            return $row;
        })->values()->all();

        $rawLaporanCounts = Laporan::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $laporanStatusCounts = collect(LaporanStatus::cases())
            ->map(static fn (LaporanStatus $status): array => [
                'enum' => $status,
                'label' => $status->label(),
                'count' => (int) ($rawLaporanCounts[$status->value] ?? 0),
            ])
            ->all();

        $rawSuratCounts = Surat::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $suratStatusCounts = collect(SuratStatus::cases())
            ->map(static fn (SuratStatus $status): array => [
                'enum' => $status,
                'label' => $status->label(),
                'count' => (int) ($rawSuratCounts[$status->value] ?? 0),
            ])
            ->all();

        $aktivitasTerbaru = Notifikasi::query()
            ->latest()
            ->take(5)
            ->get();

        $health = [
            'db' => $this->checkDatabase(),
            'redis' => $this->checkRedis(),
            'queue' => $this->checkQueueSize(),
            'storage' => is_link(public_path('storage')),
        ];

        return view('admin.dashboard', [
            'totalUser' => User::count(),
            'totalWarga' => Warga::count(),
            'totalLaporan' => Laporan::count(),
            'totalSurat' => Surat::count(),
            'tren' => $tren,
            'laporanStatusCounts' => $laporanStatusCounts,
            'suratStatusCounts' => $suratStatusCounts,
            'aktivitasTerbaru' => $aktivitasTerbaru,
            'health' => $health,
        ]);
    }

    private function checkDatabase(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function checkRedis(): bool
    {
        try {
            Redis::connection()->ping();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function checkQueueSize(): int
    {
        try {
            return (int) Queue::size();
        } catch (Throwable) {
            return 0;
        }
    }
}
