<?php

namespace App\Http\Controllers\Surat;

use App\Enums\RoleName;
use App\Enums\SuratStatus;
use App\Http\Controllers\Controller;
use App\Models\JenisSurat;
use App\Models\Notifikasi;
use App\Models\Surat;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\SuratService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LayananSuratController extends Controller
{
    public function __construct(
        private readonly SuratService $suratService,
    ) {}

    /**
     * Katalog jenis surat aktif & daftar pengajuan surat yang dapat diperiksa pengguna.
     */
    public function index(): View
    {
        $user = Auth::user();

        $jenisAktif = JenisSurat::query()
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();

        $riwayatQuery = Surat::query()
            ->with(['jenis', 'rt', 'user']);

        if ($user->hasAnyRole([RoleName::ADMIN->value, RoleName::KEPALA_DESA->value])) {
            // Admin & Kades melihat ringkasan pengajuan masuk terbaru
        } elseif ($user->hasRole(RoleName::KETUA_RT->value) && $user->rt_id) {
            $riwayatQuery->where(function ($q) use ($user): void {
                $q->where('user_id', $user->id)
                    ->orWhere('rt_id', $user->rt_id);
            });
        } else {
            $riwayatQuery->where('user_id', $user->id);
        }

        $riwayatSurat = $riwayatQuery
            ->latest()
            ->paginate(10);

        return view('surat.layanan.index', [
            'jenisAktif' => $jenisAktif,
            'riwayatSurat' => $riwayatSurat,
        ]);
    }

    /**
     * Halaman pengisian form pengajuan surat + pratinjau PDF DomPDF asli secara live.
     */
    public function create(JenisSurat $jenisSurat): View
    {
        $user = Auth::user();
        abort_unless($jenisSurat->aktif || $user->hasRole(RoleName::ADMIN->value), 404);

        $user->loadMissing('warga');
        $warga = $user->warga;
        $rtList = Wilayah::rt()->orderBy('nama')->get();

        $prefillPemohon = [
            'nama' => old('pemohon.nama', $warga?->nama_lengkap ?? $user->name),
            'nik' => old('pemohon.nik', $warga?->nik ?? ''),
            'tempat_lahir' => old('pemohon.tempat_lahir', $warga?->tempat_lahir ?? ''),
            'tanggal_lahir' => old('pemohon.tanggal_lahir', $warga?->tanggal_lahir?->format('Y-m-d') ?? ''),
            'jenis_kelamin' => old('pemohon.jenis_kelamin', $warga?->jenis_kelamin ?? 'L'),
            'agama' => old('pemohon.agama', $warga?->agama ?? ''),
            'pekerjaan' => old('pemohon.pekerjaan', $warga?->pekerjaan ?? ''),
            'alamat' => old('pemohon.alamat', $warga?->alamat ?? ''),
        ];

        $defaultRtId = old('rt_id', $warga?->rt_id ?? $user->rt_id ?? $rtList->first()?->id);

        return view('surat.layanan.create', [
            'jenis' => $jenisSurat,
            'formFields' => $jenisSurat->effectiveFormFields(),
            'rtList' => $rtList,
            'prefillPemohon' => $prefillPemohon,
            'defaultRtId' => $defaultRtId,
        ]);
    }

    /**
     * Render pratinjau PDF real asli live dari DomPDF berdasar ketikan form saat ini.
     */
    public function previewLive(Request $request): Response
    {
        $validated = $request->validate([
            'jenis_surat_id' => ['required', 'integer', 'exists:jenis_surat,id'],
            'rt_id' => ['nullable', 'integer', 'exists:wilayah,id'],
            'pemohon' => ['nullable', 'array'],
            'isian' => ['nullable', 'array'],
        ]);

        $jenis = JenisSurat::findOrFail((int) $validated['jenis_surat_id']);
        $rt = ! empty($validated['rt_id']) ? Wilayah::find((int) $validated['rt_id']) : null;

        $draftInput = [];
        foreach ($validated['isian'] ?? [] as $k => $v) {
            if (is_string($k) && is_scalar($v)) {
                $draftInput[$k] = (string) $v;
            }
        }
        $draftInput['_pemohon'] = is_array($validated['pemohon'] ?? null)
            ? array_map(static fn ($v): string => is_scalar($v) ? (string) $v : '', $validated['pemohon'])
            : [];

        return $this->suratService->renderLiveDraftPdf($jenis, $draftInput, Auth::user(), $rt);
    }

    /**
     * Simpan pengajuan surat baru beserta data isian & biodata pemohon, lalu redirect ke cek hasil.
     */
    public function store(Request $request, JenisSurat $jenisSurat): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($jenisSurat->aktif || $user->hasRole(RoleName::ADMIN->value), 404);

        $formFields = $jenisSurat->effectiveFormFields();

        $rules = [
            'rt_id' => ['required', 'integer', 'exists:wilayah,id'],
            'pemohon.nama' => ['required', 'string', 'max:120'],
            'pemohon.nik' => ['nullable', 'string', 'max:20'],
            'pemohon.tempat_lahir' => ['nullable', 'string', 'max:100'],
            'pemohon.tanggal_lahir' => ['nullable', 'date'],
            'pemohon.jenis_kelamin' => ['nullable', 'in:L,P'],
            'pemohon.agama' => ['nullable', 'string', 'max:40'],
            'pemohon.pekerjaan' => ['nullable', 'string', 'max:80'],
            'pemohon.alamat' => ['nullable', 'string', 'max:255'],
        ];

        $messages = [
            'rt_id.required' => 'Pilih wilayah RT tempat tinggal Anda.',
            'pemohon.nama.required' => 'Nama lengkap pemohon wajib diisi.',
        ];

        foreach ($formFields as $field) {
            $key = (string) ($field['key'] ?? '');
            if ($key === '') {
                continue;
            }
            $fieldRules = [(bool) ($field['required'] ?? true) ? 'required' : 'nullable'];
            $fieldRules[] = match ($field['type'] ?? 'text') {
                'number' => 'numeric',
                'date' => 'date',
                default => 'string',
            };
            if (($field['type'] ?? 'text') !== 'textarea') {
                $fieldRules[] = 'max:255';
            }
            $rules["isian.{$key}"] = $fieldRules;
            $messages["isian.{$key}.required"] = "Kolom {$field['label']} wajib diisi.";
        }

        $validated = $request->validate($rules, $messages);

        $cleanPemohon = [];
        foreach ($validated['pemohon'] ?? [] as $k => $v) {
            $cleanPemohon[$k] = trim((string) $v);
        }

        $cleanIsian = [];
        foreach ($formFields as $field) {
            $key = (string) ($field['key'] ?? '');
            if ($key !== '' && array_key_exists($key, $validated['isian'] ?? [])) {
                $cleanIsian[$key] = trim((string) ($validated['isian'][$key] ?? ''));
            }
        }
        $cleanIsian['_pemohon'] = $cleanPemohon;

        $surat = Surat::create([
            'user_id' => $user->id,
            'jenis_surat_id' => $jenisSurat->id,
            'rt_id' => (int) $validated['rt_id'],
            'data_isian' => $cleanIsian,
            'status' => SuratStatus::DIAJUKAN,
            'tanggal_pengajuan' => now(),
        ]);

        // Kirim notifikasi pemberitahuan ke Admin agar pengajuan tampil di antrean
        User::role(RoleName::ADMIN->value)->get()->each(function (User $adminUser) use ($surat, $jenisSurat, $cleanPemohon): void {
            Notifikasi::create([
                'user_id' => $adminUser->id,
                'judul' => 'Pengajuan Surat Baru',
                'pesan' => "{$cleanPemohon['nama']} mengajukan {$jenisSurat->nama}.",
                'tautan' => route('admin.surat.show', $surat),
            ]);
        });

        return redirect()
            ->route('surat.layanan.show', $surat)
            ->with('success', 'Pengajuan surat berhasil dikirim! Silakan periksa ringkasan data dan pratinjau PDF resmi di bawah ini.');
    }

    /**
     * Halaman pemeriksaan surat yang telah dikirim beserta data isian & pratinjau PDF DomPDF asli.
     */
    public function show(Surat $surat): View
    {
        $this->authorize('view', $surat);
        $surat->load(['jenis', 'rt', 'user.warga']);

        $pemohonProfile = $this->suratService->resolvePemohonProfile(
            $surat->user?->warga,
            $surat->user,
            $surat->rt,
            is_array($surat->data_isian['_pemohon'] ?? null) ? $surat->data_isian['_pemohon'] : []
        );

        $dataTerkirim = [];
        $fieldLabels = collect($surat->jenis?->effectiveFormFields() ?? [])->pluck('label', 'key')->all();

        foreach ($surat->data_isian ?? [] as $k => $v) {
            if ($k === '_pemohon') {
                continue;
            }
            $dataTerkirim[] = [
                'key' => $k,
                'label' => $fieldLabels[$k] ?? ucwords(str_replace('_', ' ', (string) $k)),
                'value' => is_scalar($v) && trim((string) $v) !== '' ? (string) $v : '-',
            ];
        }

        return view('surat.layanan.show', [
            'surat' => $surat,
            'pemohon' => $pemohonProfile,
            'dataTerkirim' => $dataTerkirim,
        ]);
    }

    /**
     * Stream atau unduh dokumen PDF DomPDF milik surat terkait (dilindungi Policy).
     */
    public function pdf(Request $request, Surat $surat): Response|StreamedResponse
    {
        $this->authorize('view', $surat);

        if ($request->boolean('download') && filled($surat->file_pdf) && Storage::disk('public')->exists($surat->file_pdf)) {
            return Storage::disk('public')->download($surat->file_pdf, basename($surat->file_pdf), [
                'Content-Type' => 'application/pdf',
            ]);
        }

        $response = $this->suratService->renderPreview($surat);

        if ($request->boolean('download')) {
            $filename = filled($surat->nomor_surat)
                ? str_replace(['/', '\\', ' '], '-', (string) $surat->nomor_surat).'.pdf'
                : 'surat-pengajuan-'.$surat->id.'.pdf';

            $response->headers->set('Content-Disposition', 'attachment; filename="'.$filename.'"');
        }

        return $response;
    }
}
