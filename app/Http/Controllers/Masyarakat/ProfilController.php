<?php

namespace App\Http\Controllers\Masyarakat;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Masyarakat\UpdateProfilRequest;
use App\Models\User;
use App\Models\Warga;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProfilController extends Controller
{
    /**
     * FR-PRO-01 — Halaman Data Diri warga (akun + NIK 16 digit + data keluarga).
     */
    public function index(): View
    {
        $user = Auth::user();
        $user->loadMissing('warga');

        return view('masyarakat.profil.index', [
            'user' => $user,
            'warga' => $user->warga,
        ]);
    }

    /**
     * FR-PRO-01 — Simpan perubahan Data Diri (akun & data warga/NIK).
     */
    public function update(UpdateProfilRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'no_hp' => $validated['no_hp'] ?? null,
        ]);

        $wargaData = [
            'nik' => $validated['nik'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'tanggal_lahir' => $validated['tanggal_lahir'],
            'tempat_lahir' => $validated['tempat_lahir'] ?? null,
            'agama' => $validated['agama'] ?? null,
            'pekerjaan' => $validated['pekerjaan'] ?? null,
            'status_keluarga' => $validated['status_keluarga'],
        ];

        if ($user->warga) {
            $user->warga->update($wargaData);
        } else {
            $user->warga()->create($wargaData);
        }

        activity('profil_masyarakat')
            ->performedOn($user)
            ->causedBy($user)
            ->log('Warga memperbarui data diri di profil.');

        return redirect()
            ->route('masyarakat.profil.index')
            ->with('success', 'Data Diri berhasil diperbarui.');
    }
}
