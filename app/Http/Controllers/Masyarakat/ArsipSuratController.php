<?php

namespace App\Http\Controllers\Masyarakat;

use App\Enums\SuratStatus;
use App\Http\Controllers\Controller;
use App\Models\JenisSurat;
use App\Models\Surat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ArsipSuratController extends Controller
{
    /**
     * FR-SRT-07 — Arsip surat resmi yang telah terbit, dapat dicari, disaring per jenis/tahun, dan diunduh ulang.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Surat::class);

        $baseQuery = Surat::query()
            ->where('user_id', Auth::id())
            ->where('status', SuratStatus::DITERBITKAN->value);

        $query = (clone $baseQuery)
            ->with(['jenis', 'rt'])
            ->latest('tanggal_terbit')
            ->latest();

        if ($request->filled('jenis_surat_id')) {
            $query->where('jenis_surat_id', $request->integer('jenis_surat_id'));
        }

        if ($request->filled('tahun')) {
            $tahun = $request->integer('tahun');
            $query->where(function ($sub) use ($tahun): void {
                $sub->whereYear('tanggal_terbit', $tahun)
                    ->orWhere(function ($fallback) use ($tahun): void {
                        $fallback->whereNull('tanggal_terbit')->whereYear('created_at', $tahun);
                    });
            });
        }

        if ($request->filled('q')) {
            $search = $request->string('q')->toString();
            $query->where(function ($sub) use ($search): void {
                $sub->where('nomor_surat', 'like', '%'.$search.'%')
                    ->orWhere('data_isian', 'like', '%'.$search.'%')
                    ->orWhereHas('jenis', fn ($jq) => $jq->where('nama', 'like', '%'.$search.'%'));
            });
        }

        $availableYears = (clone $baseQuery)
            ->get(['tanggal_terbit', 'created_at'])
            ->map(static fn (Surat $item): int => (int) ($item->tanggal_terbit ?? $item->created_at ?? now())->year)
            ->unique()
            ->sortDesc()
            ->values();

        return view('masyarakat.arsip.index', [
            'arsipList' => $query->paginate(15)->withQueryString(),
            'jenisList' => JenisSurat::query()->orderBy('nama')->get(),
            'availableYears' => $availableYears,
        ]);
    }
}
