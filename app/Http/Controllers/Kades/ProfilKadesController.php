<?php

namespace App\Http\Controllers\Kades;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfilKadesController extends Controller
{
    public function edit(): View
    {
        return view('kades.profil.edit', [
            'user' => Auth::user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'ttd' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:1024'],
            'hapus_ttd' => ['sometimes', 'boolean'],
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'ttd.mimes' => 'File tanda tangan harus berformat PNG atau JPG.',
            'ttd.max' => 'Ukuran maksimal file tanda tangan adalah 1 MB.',
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'no_hp' => $validated['no_hp'] ?? null,
        ];

        if (filled($validated['password'] ?? null)) {
            $payload['password'] = Hash::make($validated['password']);
        }

        if ($request->boolean('hapus_ttd')) {
            if ($user->ttd_path && Storage::disk('public')->exists($user->ttd_path)) {
                Storage::disk('public')->delete($user->ttd_path);
            }
            $payload['ttd_path'] = null;
            $payload['ttd_updated_at'] = now();
        } elseif ($request->hasFile('ttd')) {
            $file = $request->file('ttd');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
            $filename = sprintf('ttd-kades-%d-%s.%s', $user->id, Str::lower(Str::random(5)), $ext);
            $storedPath = Storage::disk('public')->putFileAs('ttd', $file, $filename);

            if ($user->ttd_path && $user->ttd_path !== $storedPath && Storage::disk('public')->exists($user->ttd_path)) {
                Storage::disk('public')->delete($user->ttd_path);
            }

            $payload['ttd_path'] = $storedPath;
            $payload['ttd_updated_at'] = now();
        }

        $user->update($payload);

        activity('kades_profil')
            ->performedOn($user)
            ->causedBy($user)
            ->log('Kepala Desa memperbarui profil/spesimen TTD.');

        return redirect()
            ->route('kades.profil.edit')
            ->with('success', 'Profil & spesimen tanda tangan Kepala Desa berhasil diperbarui.');
    }
}
