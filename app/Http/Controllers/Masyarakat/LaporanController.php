<?php

namespace App\Http\Controllers\Masyarakat;

use App\Enums\LaporanStatus;
use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Masyarakat\StoreLaporanRequest;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LaporanController extends Controller
{
    /**
     * FR-LAP-01 s.d. FR-LAP-05 — Formulir pembuatan laporan masalah warga.
     */
    public function create(): View
    {
        $user = Auth::user();
        $user->loadMissing('warga');

        $rtList = Wilayah::rt()
            ->orderBy('nama')
            ->get();

        $defaultRtId = old('rt_id', $user->warga?->rt_id ?? $user->rt_id);

        return view('masyarakat.laporan.create', [
            'kategoriList' => KategoriLaporan::query()
                ->where('aktif', true)
                ->orderBy('nama')
                ->get(),
            'rtList' => $rtList,
            'defaultRtId' => $defaultRtId,
            'rtGeoJson' => $rtList
                ->map(fn (Wilayah $rt): array => [
                    'id' => $rt->id,
                    'nama' => $rt->nama,
                    'geojson' => $rt->geojson,
                ])
                ->filter(fn (array $rt): bool => ! empty($rt['geojson']))
                ->values(),
        ]);
    }

    /**
     * Simpan laporan baru milik warga terautentikasi dengan status awal Menunggu.
     */
    public function store(StoreLaporanRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();

        $fotoPaths = [];
        foreach ($request->file('foto') as $file) {
            $fotoPaths[] = $file->store('laporan', 'public');
        }

        $lastLaporanId = Laporan::withTrashed()
            ->orderByDesc('id')
            ->value('id');

        $nomorLaporan = 'LAP-'.now()->format('Ymd').'-'.str_pad((string) ((int) $lastLaporanId + 1), 4, '0', STR_PAD_LEFT);

        $laporan = Laporan::create([
            'user_id' => $user->id,
            'nomor_laporan' => $nomorLaporan,
            'kategori_id' => (int) $validated['kategori_id'],
            'rt_id' => (int) $validated['rt_id'],
            'judul' => $validated['judul'],
            'deskripsi' => $validated['deskripsi'],
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
            'alamat_lokasi' => $validated['alamat_lokasi'] ?? null,
            'foto' => $fotoPaths[0] ?? null,
            'status' => LaporanStatus::BARU->value,
            'prioritas' => 'sedang',
        ]);

        if (count($fotoPaths) > 1) {
            activity('laporan_lampiran')
                ->performedOn($laporan)
                ->causedBy($user)
                ->withProperties(['foto_paths' => $fotoPaths])
                ->log('Lampiran foto tambahan laporan warga.');
        }

        $this->kirimNotifikasiLaporan($laporan, $nomorLaporan);

        return redirect()
            ->route('masyarakat.dashboard')
            ->with('success', 'Laporan berhasil dikirim! Nomor tiket: '.$nomorLaporan);
    }

    /**
     * Kirim notifikasi pengajuan laporan baru ke Admin dan Ketua RT yang dituju.
     */
    private function kirimNotifikasiLaporan(Laporan $laporan, string $nomorLaporan): void
    {
        $judul = 'Laporan Baru: '.$laporan->judul;

        $adminRecipients = User::role(RoleName::ADMIN->value)->get();
        foreach ($adminRecipients as $adminUser) {
            Notifikasi::create([
                'user_id' => $adminUser->id,
                'judul' => $judul,
                'pesan' => "Laporan {$nomorLaporan} dari warga ".($laporan->user?->name ?? 'warga').": {$laporan->judul}",
                'tipe' => 'laporan',
                'url' => route('admin.laporan.index'),
            ]);
        }

        $ketuaRtRecipients = User::role(RoleName::KETUA_RT->value)
            ->where('rt_id', $laporan->rt_id)
            ->get();
        foreach ($ketuaRtRecipients as $ketuaRtUser) {
            Notifikasi::create([
                'user_id' => $ketuaRtUser->id,
                'judul' => $judul,
                'pesan' => "Laporan {$nomorLaporan} dari warga ".($laporan->user?->name ?? 'warga').": {$laporan->judul}",
                'tipe' => 'laporan',
                'url' => route('kades.laporan.index'),
            ]);
        }
    }
}
