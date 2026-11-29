<?php

namespace App\Http\Controllers\Kades;

use App\Enums\LaporanStatus;
use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class PeninjauanController extends Controller
{
    public function index(): View
    {
        $laporan = Laporan::query()
            ->with(['kategori', 'rt', 'user'])
            ->where('status', LaporanStatus::DITINJAU_ULANG->value)
            ->latest()
            ->paginate(15);

        return view('kades.peninjauan.index', [
            'laporan' => $laporan,
        ]);
    }

    public function proses(Request $request, Laporan $laporan): RedirectResponse
    {
        if ($laporan->status !== LaporanStatus::DITINJAU_ULANG) {
            return back()->with('error', 'Laporan ini tidak berada dalam antrean peninjauan ulang.');
        }

        $validated = $request->validate([
            'keputusan' => ['required', 'in:terima,tolak'],
            'catatan_kades' => ['nullable', 'required_if:keputusan,tolak', 'string', 'min:10', 'max:2000'],
        ], [
            'catatan_kades.required_if' => 'Berikan catatan alasan apabila menolak peninjauan ulang.',
            'catatan_kades.min' => 'Catatan minimal 10 karakter.',
        ]);

        if ($validated['keputusan'] === 'terima') {
            $laporan->update([
                'status' => LaporanStatus::DIAJUKAN_KE_KADES,
                'catatan_kades' => filled($validated['catatan_kades'] ?? null)
                    ? $validated['catatan_kades']
                    : $laporan->catatan_kades,
            ]);

            activity('kades_peninjauan')
                ->performedOn($laporan)
                ->causedBy(Auth::user())
                ->withProperties(['nomor_laporan' => $laporan->nomor_laporan, 'keputusan' => 'terima'])
                ->log("Kades menerima permohonan peninjauan ulang laporan {$laporan->nomor_laporan}.");

            if ($laporan->user_id) {
                Notifikasi::create([
                    'user_id' => $laporan->user_id,
                    'judul' => 'Peninjauan Ulang Diterima',
                    'pesan' => "Laporan {$laporan->nomor_laporan} diterima untuk ditinjau ulang Kepala Desa.",
                    'tipe' => 'success',
                    'url' => route('publik.laporan.detail', $laporan),
                ]);
            }

            if (Auth::id()) {
                Cache::forget('kades_sidebar_counts_'.Auth::id());
            }

            return redirect()
                ->route('kades.laporan.show', $laporan)
                ->with('success', "Peninjauan ulang {$laporan->nomor_laporan} diterima dan masuk antrean keputusan Kepala Desa.");
        }

        $laporan->update([
            'status' => LaporanStatus::DITOLAK_RT,
            'catatan_kades' => $validated['catatan_kades'],
        ]);

        activity('kades_peninjauan')
            ->performedOn($laporan)
            ->causedBy(Auth::user())
            ->withProperties(['nomor_laporan' => $laporan->nomor_laporan, 'keputusan' => 'tolak'])
            ->log("Kades menolak permohonan peninjauan ulang laporan {$laporan->nomor_laporan}.");

        if ($laporan->user_id) {
            Notifikasi::create([
                'user_id' => $laporan->user_id,
                'judul' => 'Peninjauan Ulang Ditolak',
                'pesan' => "Permohonan peninjauan ulang {$laporan->nomor_laporan} ditolak: {$validated['catatan_kades']}",
                'tipe' => 'danger',
                'url' => route('publik.laporan.detail', $laporan),
            ]);
        }

        if (Auth::id()) {
            Cache::forget('kades_sidebar_counts_'.Auth::id());
        }

        return redirect()
            ->route('kades.peninjauan.index')
            ->with('info', "Permohonan peninjauan ulang {$laporan->nomor_laporan} ditolak.");
    }
}
