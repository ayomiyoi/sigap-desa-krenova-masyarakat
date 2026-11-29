<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Keluarga;
use App\Models\Wilayah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KeluargaController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.masyarakat.index', ['tab' => 'keluarga']);
    }

    public function create(): View
    {
        return view('admin.masyarakat.keluarga-form', [
            'rtList' => Wilayah::rt()->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateKeluarga($request);
        Keluarga::create($data);

        return redirect()
            ->route('admin.masyarakat.index', ['tab' => 'keluarga'])
            ->with('success', 'Kartu keluarga baru berhasil ditambahkan.');
    }

    public function show(Keluarga $keluarga): RedirectResponse
    {
        return redirect()->route('admin.masyarakat.index', ['tab' => 'keluarga']);
    }

    public function edit(Keluarga $keluarga): View
    {
        return view('admin.masyarakat.keluarga-form', [
            'keluarga' => $keluarga,
            'rtList' => Wilayah::rt()->orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, Keluarga $keluarga): RedirectResponse
    {
        $data = $this->validateKeluarga($request, $keluarga->id);
        $keluarga->update($data);

        return redirect()
            ->route('admin.masyarakat.index', ['tab' => 'keluarga'])
            ->with('success', 'Data kartu keluarga berhasil diperbarui.');
    }

    public function destroy(Keluarga $keluarga): RedirectResponse
    {
        if ($keluarga->anggota()->exists()) {
            return back()->with('error', 'Kartu keluarga tidak dapat dihapus karena masih memiliki anggota warga.');
        }

        $keluarga->delete();

        return redirect()
            ->route('admin.masyarakat.index', ['tab' => 'keluarga'])
            ->with('success', 'Kartu keluarga berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateKeluarga(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'no_kk' => [
                'required',
                'digits:16',
                function (string $attribute, mixed $value, callable $fail) use ($ignoreId): void {
                    $exists = Keluarga::query()
                        ->where('no_kk_hash', hash('sha256', (string) $value))
                        ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                        ->exists();

                    if ($exists) {
                        $fail('Nomor Kartu Keluarga sudah terdaftar.');
                    }
                },
            ],
            'rt_id' => ['nullable', 'exists:wilayah,id'],
            'alamat' => ['nullable', 'string'],
        ]);
    }
}
