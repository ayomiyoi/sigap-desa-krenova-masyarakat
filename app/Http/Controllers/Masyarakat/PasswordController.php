<?php

namespace App\Http\Controllers\Masyarakat;

use App\Http\Controllers\Controller;
use App\Http\Requests\Masyarakat\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PasswordController extends Controller
{
    /**
     * FR-PRO-04 — Halaman ubah kata sandi (password lama, baru, konfirmasi).
     */
    public function edit(): View
    {
        return view('masyarakat.profil.password');
    }

    /**
     * FR-PRO-04 — Ubah kata sandi dan keluar dari sesi lain setelah berhasil.
     */
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        Auth::logoutOtherDevices($user->id);

        return redirect()
            ->route('masyarakat.profil.password')
            ->with('success', 'Kata sandi berhasil diubah dan sesi lain telah dikeluarkan.');
    }
}
