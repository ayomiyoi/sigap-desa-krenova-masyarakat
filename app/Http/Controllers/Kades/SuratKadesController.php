<?php

namespace App\Http\Controllers\Kades;

use App\Enums\RoleName;
use App\Enums\SuratStatus;
use App\Http\Controllers\Controller;
use App\Models\JenisSurat;
use App\Models\Notifikasi;
use App\Models\Surat;
use App\Models\User;
use App\Services\SuratService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SuratKadesController extends Controller
{
    public function __construct(
        private readonly SuratService $suratService,
    ) {}

    public function index(Request $request): View
    {
        $activeTab = (string) $request->query('tab', 'menunggu');

        $query = Surat::query()
            ->with(['jenis', 'user.warga', 'rt'])
            ->when($request->filled('jenis_surat_id'), fn ($q) => $q->where('jenis_surat_id', $request->integer('jenis_surat_id')))
            ->when($request->filled('tanggal_dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('tanggal_dari')->toString()))
            ->when($request->filled('tanggal_sampai'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('tanggal_sampai')->toString()));

        match ($activeTab) {
            'menunggu' => $query->where('status', SuratStatus::MENUNGGU_KADES->value),
            'disetujui' => $query->where('status', SuratStatus::DISETUJUI_KADES->value),
            'diterbitkan' => $query->where('status', SuratStatus::DITERBITKAN->value),
            'ditolak' => $query->where('status', SuratStatus::DITOLAK_KADES->value),
            default => null,
        };

        return view('kades.surat.index', [
            'surat' => $query->latest()->paginate(15)->withQueryString(),
            'activeTab' => $activeTab,
            'jenisList' => JenisSurat::orderBy('nama')->get(),
        ]);
    }

    public function show(Surat $surat): View
    {
        $this->authorize('view', $surat);
        $surat->load(['jenis', 'user.warga', 'rt', 'verifikasi']);

        $logs = Activity::query()
            ->where('subject_type', Surat::class)
            ->where('subject_id', $surat->id)
            ->with('causer')
            ->latest()
            ->get();

        $kadesHasTtd = filled(Auth::user()?->ttd_path)
            && Storage::disk('public')->exists((string) Auth::user()->ttd_path);

        return view('kades.surat.show', [
            'surat' => $surat,
            'logs' => $logs,
            'kadesHasTtd' => $kadesHasTtd,
        ]);
    }

    public function preview(Surat $surat): Response
    {
        $this->authorize('view', $surat);

        return $this->suratService->renderPreview($surat);
    }

    public function download(Surat $surat): StreamedResponse
    {
        $this->authorize('download', $surat);
        abort_if(
            blank($surat->file_pdf) || ! Storage::disk('public')->exists($surat->file_pdf),
            404,
            'Berkas PDF surat belum diterbitkan.'
        );

        return Storage::disk('public')->download($surat->file_pdf, basename($surat->file_pdf), [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function approve(Surat $surat): RedirectResponse
    {
        if ($surat->status !== SuratStatus::MENUNGGU_KADES) {
            return back()->with('error', 'Hanya surat berstatus Menunggu Persetujuan Kades yang dapat disetujui.');
        }

        $surat->update([
            'status' => SuratStatus::DISETUJUI_KADES,
        ]);

        activity('kades_surat')
            ->performedOn($surat)
            ->causedBy(Auth::user())
            ->withProperties(['surat_id' => $surat->id, 'jenis' => $surat->jenis?->nama])
            ->log("Kades menyetujui pengajuan surat #{$surat->id} ({$surat->jenis?->nama}).");

        $this->notifyPemohon(
            $surat,
            'Surat Disetujui Kepala Desa',
            "Pengajuan {$surat->jenis?->nama} Anda telah disetujui Kepala Desa, menunggu penerbitan dokumen PDF resmi.",
            'info'
        );

        $this->clearSidebarCache();

        return redirect()
            ->route('kades.surat.show', $surat)
            ->with('success', 'Surat disetujui. Silakan terbitkan surat untuk membubuhkan TTD & QR Verifikasi.');
    }

    public function reject(Request $request, Surat $surat): RedirectResponse
    {
        if ($surat->status !== SuratStatus::MENUNGGU_KADES) {
            return back()->with('error', 'Surat ini tidak dalam antrean persetujuan Kepala Desa.');
        }

        $validated = $request->validate([
            'catatan_kades' => ['required', 'string', 'min:20', 'max:2000'],
            'mode' => ['nullable', 'in:tolak,revisi'],
        ], [
            'catatan_kades.required' => 'Catatan alasan penolakan/revisi wajib diisi.',
            'catatan_kades.min' => 'Alasan minimal 20 karakter.',
        ]);

        $targetStatus = ($validated['mode'] ?? 'tolak') === 'revisi'
            ? SuratStatus::DRAFT
            : SuratStatus::DITOLAK_KADES;

        $surat->update([
            'status' => $targetStatus,
            'catatan_kades' => $validated['catatan_kades'],
        ]);

        activity('kades_surat')
            ->performedOn($surat)
            ->causedBy(Auth::user())
            ->withProperties(['surat_id' => $surat->id, 'status_baru' => $targetStatus->value])
            ->log("Kades mengembalikan/menolak surat #{$surat->id}.");

        $this->notifyPemohon(
            $surat,
            $targetStatus === SuratStatus::DRAFT ? 'Surat Perlu Revisi' : 'Surat Ditolak Kepala Desa',
            "Pengajuan {$surat->jenis?->nama}: {$validated['catatan_kades']}",
            'danger'
        );

        User::role(RoleName::KETUA_RT->value)
            ->where('rt_id', $surat->rt_id)
            ->where('is_active', true)
            ->get()
            ->each(function (User $rtUser) use ($surat, $validated): void {
                Notifikasi::create([
                    'user_id' => $rtUser->id,
                    'judul' => 'Pembaruan Pengajuan Surat RT',
                    'pesan' => "Surat #{$surat->id} ({$surat->jenis?->nama}) catatan Kades: {$validated['catatan_kades']}",
                    'tipe' => 'warning',
                    'url' => route('surat.layanan.show', $surat),
                ]);
            });

        $this->clearSidebarCache();

        return redirect()
            ->route('kades.surat.show', $surat)
            ->with('info', $targetStatus === SuratStatus::DRAFT ? 'Surat dikembalikan ke draf untuk revisi.' : 'Pengajuan surat ditolak.');
    }

    public function terbitkan(Surat $surat): RedirectResponse
    {
        $kades = Auth::user();

        if (! $kades || blank($kades->ttd_path) || ! Storage::disk('public')->exists($kades->ttd_path)) {
            return back()->with('error', 'Upload TTD dulu di profil sebelum menerbitkan surat resmi.');
        }

        if ($surat->status !== SuratStatus::DISETUJUI_KADES) {
            return back()->with('error', 'Surat harus berstatus Disetujui Kepala Desa terlebih dahulu sebelum diterbitkan.');
        }

        $surat->forceFill([
            'status' => SuratStatus::DITERBITKAN,
            'tanggal_terbit' => now(),
        ])->save();

        $filePdfPath = $this->suratService->generatePdf($surat->fresh());

        $surat->forceFill([
            'file_pdf' => $filePdfPath,
            'status' => SuratStatus::DITERBITKAN,
        ])->save();

        activity('kades_surat')
            ->performedOn($surat)
            ->causedBy($kades)
            ->withProperties([
                'surat_id' => $surat->id,
                'nomor_surat' => $surat->fresh()->nomor_surat,
                'file_pdf' => $filePdfPath,
            ])
            ->log("Kades menerbitkan surat #{$surat->id} ({$surat->fresh()->nomor_surat}).");

        $this->notifyPemohon(
            $surat,
            'Surat Resmi Telah Diterbitkan',
            'Surat Anda telah diterbitkan dengan TTD Digital & QR Verifikasi. Unduh di menu Layanan Surat.',
            'success'
        );

        $this->clearSidebarCache();

        return redirect()
            ->route('kades.surat.show', $surat)
            ->with('success', "Surat berhasil diterbitkan ({$surat->fresh()->nomor_surat}) beserta TTD Digital dan QR Verifikasi.");
    }

    private function notifyPemohon(Surat $surat, string $judul, string $pesan, string $tipe): void
    {
        if (! $surat->user_id) {
            return;
        }

        Notifikasi::create([
            'user_id' => $surat->user_id,
            'judul' => $judul,
            'pesan' => $pesan,
            'tipe' => $tipe,
            'url' => route('surat.layanan.show', $surat),
        ]);
    }

    private function clearSidebarCache(): void
    {
        if (Auth::id()) {
            Cache::forget('kades_sidebar_counts_'.Auth::id());
        }
    }
}
