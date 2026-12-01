<?php

namespace App\Http\Controllers\Masyarakat;

use App\Http\Controllers\Controller;
use App\Http\Requests\Masyarakat\StoreAnggotaKeluargaRequest;
use App\Models\Keluarga;
use App\Models\Warga;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class KeluargaController extends Controller
{
    /**
     * FR-PRO-02 — Halaman Data Keluarga (KK kepala keluarga & daftar anggota).
     */
    public function index(): View
    {
        $user = Auth::user();
        $user->loadMissing('warga');

        $keluargaId = $user->warga?->keluarga_id;
        $keluarga = $keluargaId ? Keluarga::with('anggota')->find($keluargaId) : null;

        if (! $keluarga) {
            $keluarga = Keluarga::where('rt_id', $user->rt_id)->first();
        }

        $keluargaList = Keluarga::query()
            ->where('rt_id', $user->rt_id)
            ->with('anggota')
            ->orderBy('id')
            ->get();

        return view('masyarakat.profil.keluarga', [
            'keluarga' => $keluarga,
            'keluargaList' => $keluargaList,
            'user' => $user,
        ]);
    }

    /**
     * FR-PRO-02 — Tambah anggota keluarga (istri, anak, atau anggota lainnya).
     */
    public function store(StoreAnggotaKeluargaRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $user->loadMissing('warga');

        $keluargaId = $user->warga?->keluarga_id
            ?? Keluarga::query()->where('rt_id', $user->rt_id)->value('id');
        $keluarga = Keluarga::find($keluargaId);

        $validated = $request->validated();

        Warga::create([
            'keluarga_id' => $keluarga?->id,
            'rt_id' => $user->rt_id,
            'nik' => $validated['nik'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'tanggal_lahir' => $validated['tanggal_lahir'],
            'tempat_lahir' => $validated['tempat_lahir'] ?? null,
            'agama' => $validated['agama'] ?? null,
            'pekerjaan' => $validated['pekerjaan'] ?? null,
            'status_keluarga' => $validated['status_keluarga'],
            'alamat' => $validated['alamat'] ?? null,
        ]);

        return redirect()
            ->route('masyarakat.profil.keluarga')
            ->with('success', 'Anggota keluarga berhasil ditambahkan.');
    }

    public function update(StoreAnggotaKeluargaRequest $request, Warga $anggota): RedirectResponse
    {
        $this->authorizeAnggota($anggota);

        $validated = $request->validated();

        $anggota->update([
            'nik' => $validated['nik'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'tanggal_lahir' => $validated['tanggal_lahir'],
            'tempat_lahir' => $validated['tempat_lahir'] ?? null,
            'agama' => $validated['agama'] ?? null,
            'pekerjaan' => $validated['pekerjaan'] ?? null,
            'status_keluarga' => $validated['status_keluarga'],
            'alamat' => $validated['alamat'] ?? null,
        ]);

        return redirect()
            ->route('masyarakat.profil.keluarga')
            ->with('success', 'Data anggota keluarga berhasil diperbarui.');
    }

    public function destroy(Warga $anggota): RedirectResponse
    {
        $this->authorizeAnggota($anggota);

        $anggota->delete();

        return redirect()
            ->route('masyarakat.profil.keluarga')
            ->with('success', 'Anggota keluarga berhasil dihapus.');
    }

    private function authorizeAnggota(Warga $anggota): void
    {
        $user = Auth::user();
        $user->loadMissing('warga');

        $keluargaId = $user->warga?->keluarga_id;

        if ($keluargaId === null) {
            abort(403);
        }

        if ($anggota->keluarga_id !== $keluargaId) {
            abort(403);
        }
    }
}
