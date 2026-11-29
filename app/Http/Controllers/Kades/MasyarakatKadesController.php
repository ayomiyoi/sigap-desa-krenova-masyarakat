<?php

namespace App\Http\Controllers\Kades;

use App\Http\Controllers\Controller;
use App\Models\Warga;
use App\Models\Wilayah;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MasyarakatKadesController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Warga::class);

        $search = trim((string) $request->query('q', ''));
        $rtId = $request->filled('rt_id') ? $request->integer('rt_id') : null;

        $warga = Warga::query()
            ->with(['rt', 'keluarga'])
            ->when($rtId !== null, fn ($q) => $q->where('rt_id', $rtId))
            ->when($search !== '', fn ($q) => $q->where('nama_lengkap', 'like', '%'.$search.'%'))
            ->orderBy('nama_lengkap')
            ->paginate(15)
            ->withQueryString();

        $rtStats = Wilayah::rt()
            ->withCount(['warga' => fn ($q) => $q->aktif()])
            ->orderBy('nama')
            ->get();

        $allAktif = Warga::query()->aktif()->get(['jenis_kelamin', 'tanggal_lahir']);
        $genderStats = [
            'L' => $allAktif->where('jenis_kelamin', 'L')->count(),
            'P' => $allAktif->where('jenis_kelamin', 'P')->count(),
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
        foreach ($allAktif as $row) {
            if (! $row->tanggal_lahir) {
                continue;
            }
            $age = (int) $row->tanggal_lahir->diffInYears($today);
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

        return view('kades.masyarakat.index', [
            'warga' => $warga,
            'rtStats' => $rtStats,
            'totalPenduduk' => $allAktif->count(),
            'genderStats' => $genderStats,
            'ageGroups' => $ageGroups,
            'search' => $search,
            'rtId' => $rtId,
        ]);
    }

    public function show(Request $request, Warga $warga): View
    {
        $this->authorize('view', $warga);
        $this->authorize('viewFullNik', $warga);

        $warga->load(['rt', 'keluarga.anggota', 'mutasi.user']);

        activity('akses_nik')
            ->performedOn($warga)
            ->causedBy(Auth::user())
            ->withProperties([
                'user_id' => Auth::id(),
                'role' => 'kepala_desa',
                'ip_address' => $request->ip(),
            ])
            ->log('Kepala Desa melihat NIK lengkap warga');

        return view('kades.masyarakat.show', [
            'warga' => $warga,
        ]);
    }
}
