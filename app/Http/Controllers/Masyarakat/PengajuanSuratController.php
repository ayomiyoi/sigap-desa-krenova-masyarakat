<?php

namespace App\Http\Controllers\Masyarakat;

use App\Enums\RoleName;
use App\Enums\SuratStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Masyarakat\StorePengajuanSuratRequest;
use App\Http\Requests\Masyarakat\UpdatePengajuanSuratRequest;
use App\Models\JenisSurat;
use App\Models\Notifikasi;
use App\Models\Surat;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\PengajuanSuratMasyarakatService;
use App\Services\SuratService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengajuanSuratController extends Controller
{
    public function __construct(
        private readonly PengajuanSuratMasyarakatService $pengajuanService,
        private readonly SuratService $suratService,
    ) {}

    /**
     * FR-SRT-04 — Daftar status pengajuan surat milik warga dengan filter dan pencarian.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Surat::class);

        $query = Surat::query()
            ->with(['jenis', 'rt'])
            ->where('user_id', Auth::id())
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('jenis_surat_id')) {
            $query->where('jenis_surat_id', $request->integer('jenis_surat_id'));
        }

        if ($request->filled('q')) {
            $search = $request->string('q')->toString();
            $query->where(function ($sub) use ($search): void {
                $sub->where('nomor_surat', 'like', '%'.$search.'%')
                    ->orWhere('data_isian', 'like', '%'.$search.'%')
                    ->orWhereHas('jenis', fn ($jq) => $jq->where('nama', 'like', '%'.$search.'%'));
            });
        }

        return view('masyarakat.pengajuan.index', [
            'pengajuanList' => $query->paginate(15)->withQueryString(),
            'statuses' => SuratStatus::cases(),
            'jenisList' => JenisSurat::query()->orderBy('nama')->get(),
        ]);
    }

    /**
     * FR-SRT-02 & FR-SRT-03 — Form pengajuan surat dinamis dengan checklist & unggah berkas persyaratan.
     */
    public function create(JenisSurat $jenisSurat): View
    {
        abort_unless($jenisSurat->aktif, 404);

        $user = Auth::user();
        $user->loadMissing('warga');
        $rtList = Wilayah::rt()->orderBy('nama')->get();
        $defaultRtId = old('rt_id', $user->warga?->rt_id ?? $user->rt_id ?? $rtList->first()?->id);

        return view('masyarakat.surat.create', [
            'jenis' => $jenisSurat,
            'formFields' => $jenisSurat->effectiveFormFields(),
            'persyaratanList' => $this->pengajuanService->normalizePersyaratan($jenisSurat),
            'prefillPemohon' => $this->pengajuanService->buildPrefillPemohon($user),
            'rtList' => $rtList,
            'defaultRtId' => $defaultRtId,
            'profilStatus' => $this->pengajuanService->checkProfilKelengkapan($user),
        ]);
    }

    /**
     * Simpan pengajuan surat baru (status Diajukan, nomor pengajuan SRT-YYYYMMDD-XXXX, berkas privat).
     */
    public function store(StorePengajuanSuratRequest $request, JenisSurat $jenisSurat): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();

        $dataIsian = $this->pengajuanService->prepareDataIsian($request, $validated, $jenisSurat, $user);

        $surat = Surat::create([
            'user_id' => $user->id,
            'jenis_surat_id' => $jenisSurat->id,
            'rt_id' => (int) $validated['rt_id'],
            'data_isian' => $dataIsian,
            'status' => SuratStatus::DIAJUKAN,
            'tanggal_pengajuan' => now(),
        ]);

        $nomorPengajuan = (string) ($dataIsian['_nomor_pengajuan'] ?? '#'.$surat->id);
        $this->kirimNotifikasiPetugas($surat, $jenisSurat, $nomorPengajuan, 'Pengajuan Surat Baru');

        return redirect()
            ->route('masyarakat.pengajuan.show', $surat)
            ->with('success', "Pengajuan surat berhasil dikirim! Nomor pengajuan: {$nomorPengajuan}");
    }

    /**
     * FR-SRT-05 — Detail pengajuan surat: data diajukan, berkas, riwayat status, catatan & aksi perbaikan.
     */
    public function show(Surat $surat): View
    {
        $this->authorize('view', $surat);

        $surat->load(['jenis', 'rt', 'user.warga', 'verifikasi']);

        $pemohonProfile = $this->suratService->resolvePemohonProfile(
            $surat->user?->warga,
            $surat->user,
            $surat->rt,
            is_array($surat->data_isian['_pemohon'] ?? null) ? $surat->data_isian['_pemohon'] : []
        );

        $fieldLabels = collect($surat->jenis?->effectiveFormFields() ?? [])->pluck('label', 'key')->all();
        $dataTerkirim = [];

        foreach ($surat->data_isian ?? [] as $k => $v) {
            if (str_starts_with((string) $k, '_')) {
                continue;
            }
            $dataTerkirim[] = [
                'key' => $k,
                'label' => $fieldLabels[$k] ?? ucwords(str_replace('_', ' ', (string) $k)),
                'value' => is_scalar($v) && trim((string) $v) !== '' ? (string) $v : '-',
            ];
        }

        $berkasList = is_array($surat->data_isian['_berkas'] ?? null) ? $surat->data_isian['_berkas'] : [];
        $nomorPengajuan = $surat->data_isian['_nomor_pengajuan'] ?? ('SRT-'.$surat->created_at?->format('Ymd').'-'.str_pad((string) $surat->id, 4, '0', STR_PAD_LEFT));

        return view('masyarakat.pengajuan.show', [
            'surat' => $surat,
            'nomorPengajuan' => $nomorPengajuan,
            'pemohon' => $pemohonProfile,
            'dataTerkirim' => $dataTerkirim,
            'berkasList' => $berkasList,
            'riwayatStatus' => $this->pengajuanService->buildRiwayatStatus($surat),
        ]);
    }

    /**
     * FR-SRT-05 — Formulir perbaikan pengajuan surat apabila dikembalikan untuk revisi (status Draft).
     */
    public function edit(Surat $surat): View
    {
        $this->authorize('update', $surat);

        $surat->load(['jenis', 'rt', 'user.warga']);
        $user = Auth::user();
        $rtList = Wilayah::rt()->orderBy('nama')->get();

        return view('masyarakat.pengajuan.edit', [
            'surat' => $surat,
            'jenis' => $surat->jenis,
            'formFields' => $surat->jenis->effectiveFormFields(),
            'persyaratanList' => $this->pengajuanService->normalizePersyaratan($surat->jenis),
            'prefillPemohon' => $this->pengajuanService->buildPrefillPemohon($user, $surat),
            'existingBerkas' => is_array($surat->data_isian['_berkas'] ?? null) ? $surat->data_isian['_berkas'] : [],
            'rtList' => $rtList,
            'defaultRtId' => old('rt_id', $surat->rt_id),
        ]);
    }

    /**
     * FR-SRT-05 — Simpan perbaikan & kirim ulang pengajuan surat.
     */
    public function update(UpdatePengajuanSuratRequest $request, Surat $surat): RedirectResponse
    {
        $this->authorize('update', $surat);
        $surat->loadMissing('jenis');

        $user = Auth::user();
        $validated = $request->validated();

        $dataIsian = $this->pengajuanService->prepareDataIsian($request, $validated, $surat->jenis, $user, $surat);

        $surat->update([
            'rt_id' => (int) $validated['rt_id'],
            'data_isian' => $dataIsian,
            'status' => SuratStatus::DIAJUKAN,
            'tanggal_pengajuan' => now(),
        ]);

        activity('masyarakat_surat')
            ->performedOn($surat)
            ->causedBy($user)
            ->withProperties([
                'surat_id' => $surat->id,
                'status_baru' => SuratStatus::DIAJUKAN->value,
            ])
            ->log("Warga memperbaiki dan mengirim ulang pengajuan {$surat->jenis?->nama}.");

        $nomorPengajuan = (string) ($dataIsian['_nomor_pengajuan'] ?? '#'.$surat->id);
        $this->kirimNotifikasiPetugas($surat, $surat->jenis, $nomorPengajuan, 'Perbaikan Pengajuan Surat');

        return redirect()
            ->route('masyarakat.pengajuan.show', $surat)
            ->with('success', 'Perbaikan pengajuan surat berhasil dikirim ulang untuk diverifikasi.');
    }

    /**
     * Unduh berkas persyaratan privat yang tersimpan di disk local melalui controller terotorisasi.
     */
    public function berkas(Surat $surat, int $index): StreamedResponse
    {
        $this->authorize('view', $surat);

        $berkasList = is_array($surat->data_isian['_berkas'] ?? null) ? $surat->data_isian['_berkas'] : [];
        $item = $berkasList[$index] ?? null;

        abort_if(
            ! is_array($item) || blank($item['path'] ?? null) || ! Storage::disk('local')->exists((string) $item['path']),
            404,
            'Berkas persyaratan tidak ditemukan.'
        );

        $filename = (string) ($item['original_name'] ?? basename((string) $item['path']));

        return Storage::disk('local')->download((string) $item['path'], $filename);
    }

    /**
     * FR-SRT-06 — Unduh PDF resmi surat yang telah diterbitkan (berisi nomor surat & QR verifikasi).
     */
    public function pdf(Surat $surat): StreamedResponse
    {
        $this->authorize('download', $surat);

        if (blank($surat->file_pdf) || ! Storage::disk('public')->exists($surat->file_pdf)) {
            $this->suratService->generatePdf($surat->fresh());
            $surat->refresh();
        }

        abort_if(
            blank($surat->file_pdf) || ! Storage::disk('public')->exists($surat->file_pdf),
            404,
            'Berkas PDF surat belum tersedia.'
        );

        return Storage::disk('public')->download($surat->file_pdf, basename($surat->file_pdf), [
            'Content-Type' => 'application/pdf',
        ]);
    }

    private function kirimNotifikasiPetugas(Surat $surat, JenisSurat $jenis, string $nomorPengajuan, string $judul): void
    {
        $namaPemohon = $surat->data_isian['_pemohon']['nama'] ?? Auth::user()?->name ?? 'Warga';

        User::role(RoleName::ADMIN->value)->where('is_active', true)->get()->each(
            function (User $adminUser) use ($surat, $jenis, $nomorPengajuan, $judul, $namaPemohon): void {
                Notifikasi::create([
                    'user_id' => $adminUser->id,
                    'judul' => $judul,
                    'pesan' => "{$namaPemohon} mengajukan {$jenis->nama} ({$nomorPengajuan}).",
                    'tipe' => 'info',
                    'url' => route('admin.surat.show', $surat),
                ]);
            }
        );

        User::role(RoleName::KETUA_RT->value)
            ->where('rt_id', $surat->rt_id)
            ->where('is_active', true)
            ->get()
            ->each(function (User $rtUser) use ($surat, $jenis, $nomorPengajuan, $judul, $namaPemohon): void {
                Notifikasi::create([
                    'user_id' => $rtUser->id,
                    'judul' => $judul,
                    'pesan' => "{$namaPemohon} mengajukan {$jenis->nama} ({$nomorPengajuan}).",
                    'tipe' => 'info',
                    'url' => route('surat.layanan.show', $surat),
                ]);
            });
    }
}
