<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Keluarga;
use App\Models\Warga;
use App\Models\Wilayah;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MasyarakatController extends Controller
{
    /**
     * Halaman utama Manajemen Data Masyarakat dengan tab Warga, Keluarga, dan Statistik Kependudukan.
     */
    public function index(Request $request): View
    {
        $activeTab = in_array($request->query('tab'), ['warga', 'keluarga', 'statistik'], true)
            ? (string) $request->query('tab')
            : 'warga';

        $rtList = Wilayah::rt()->withCount(['warga' => fn ($q) => $q->aktif()])->orderBy('nama')->get();

        $wargaAktif = Warga::query()->aktif()->get(['jenis_kelamin', 'tanggal_lahir']);
        $genderStats = [
            'L' => $wargaAktif->where('jenis_kelamin', 'L')->count(),
            'P' => $wargaAktif->where('jenis_kelamin', 'P')->count(),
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

        return view('admin.masyarakat.index', [
            'activeTab' => $activeTab,
            'totalWarga' => Warga::count(),
            'totalWargaAktif' => $wargaAktif->count(),
            'totalKeluarga' => Keluarga::count(),
            'rtList' => $rtList,
            'genderStats' => $genderStats,
            'ageGroups' => $ageGroups,
        ]);
    }

    /**
     * Audit kualitas & integritas data kependudukan (NIK ganda, KK tanpa kepala, tgl lahir invalid, tanpa RT).
     */
    public function validasi(): View
    {
        $duplicateHashes = Warga::query()
            ->select('nik_hash', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('nik_hash')
            ->having('jumlah', '>', 1)
            ->pluck('nik_hash');

        $duplicateNik = Warga::query()
            ->with('rt')
            ->whereIn('nik_hash', $duplicateHashes)
            ->get();

        $kkTanpaKepala = Keluarga::query()
            ->with(['rt', 'anggota'])
            ->whereDoesntHave('anggota', fn ($q) => $q->where('status_keluarga', 'kepala_keluarga'))
            ->get();

        $tanggalLahirMasaDepan = Warga::query()
            ->with('rt')
            ->whereDate('tanggal_lahir', '>', now()->toDateString())
            ->get();

        $wargaTanpaRt = Warga::query()
            ->whereNull('rt_id')
            ->get();

        $totalIssues = $duplicateNik->count()
            + $kkTanpaKepala->count()
            + $tanggalLahirMasaDepan->count()
            + $wargaTanpaRt->count();

        return view('admin.masyarakat.validasi', [
            'duplicateNik' => $duplicateNik,
            'kkTanpaKepala' => $kkTanpaKepala,
            'tanggalLahirMasaDepan' => $tanggalLahirMasaDepan,
            'wargaTanpaRt' => $wargaTanpaRt,
            'totalIssues' => $totalIssues,
        ]);
    }
}
