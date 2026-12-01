<?php

namespace App\Http\Controllers\Masyarakat;

use App\Http\Controllers\Controller;
use App\Http\Requests\Masyarakat\UpdateAlamatRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use App\Models\Wilayah;

class AlamatController extends Controller
{
    /**
     * FR-PRO-03 — Halaman Alamat / RT / RW (default wilayah untuk laporan).
     */
    public function edit(): View
    {
        $user = Auth::user();
        $user->loadMissing('warga');

        return view('masyarakat.profil.alamat', [
            'user' => $user,
            'warga' => $user->warga,
            'rtList' => Wilayah::rt()
                ->orderBy('nama')
                ->get(),
            'rwList' => Wilayah::query()
                ->where('tipe', 'rw')
                ->orderBy('nama')
                ->get(),
        ]);
    }

    /**
     * FR-PRO-03 — Simpan alamat lengkap, RT, dan RW terkait akun warga.
     */
    public function update(UpdateAlamatRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();

        $user->update([
            'rt_id' => (int) $validated['rt_id'],
        ]);

        if ($user->warga) {
            $user->warga->update([
                'alamat' => $validated['alamat'],
                'rt_id' => (int) $validated['rt_id'],
            ]);
        }

        return redirect()
            ->route('masyarakat.profil.alamat')
            ->with('success', 'Alamat, RT, dan RW berhasil diperbarui.');
    }
}
