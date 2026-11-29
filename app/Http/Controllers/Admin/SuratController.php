<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SuratStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SuratRequest;
use App\Models\JenisSurat;
use App\Models\Surat;
use App\Models\Wilayah;
use App\Services\SuratService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SuratController extends Controller
{
    public function __construct(private readonly SuratService $suratService) {}

    /**
     * Tampilkan arsip pengajuan dan penerbitan surat (read-only bagi Admin).
     */
    public function index(SuratRequest $request): View
    {
        $this->authorize('viewAny', Surat::class);
        $surat = Surat::query()
            ->with(['user', 'jenis', 'rt'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('jenis_surat_id'), fn ($q) => $q->where('jenis_surat_id', $request->integer('jenis_surat_id')))
            ->when($request->filled('rt_id'), fn ($q) => $q->where('rt_id', $request->integer('rt_id')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.surat.index', [
            'surat' => $surat,
            'statuses' => SuratStatus::cases(),
            'jenisList' => JenisSurat::orderBy('nama')->get(),
            'rtList' => Wilayah::rt()->orderBy('nama')->get(),
        ]);
    }

    /**
     * Tampilkan detail surat beserta riwayat status dan dokumen PDF-nya.
     */
    public function show(Surat $surat): View
    {
        $this->authorize('view', $surat);
        $surat->load(['user.warga', 'jenis', 'rt']);

        return view('admin.surat.show', [
            'surat' => $surat,
        ]);
    }

    /**
     * Stream pratinjau PDF langsung di browser tanpa memaksa unduh.
     */
    public function preview(Surat $surat): Response
    {
        $this->authorize('view', $surat);

        return $this->suratService->renderPreview($surat);
    }

    /**
     * Generate nomor otomatis + berkas PDF surat dan simpan ke storage publik.
     */
    public function generate(Surat $surat): RedirectResponse
    {
        $this->authorize('generatePdf', $surat);
        $path = $this->suratService->generatePdf($surat);

        return redirect()
            ->route('admin.surat.show', $surat)
            ->with('success', "PDF surat berhasil dibuat ({$surat->fresh()->nomor_surat}) dan disimpan di {$path}.");
    }

    /**
     * Unduh dokumen PDF surat yang sudah disimpan di storage.
     */
    public function download(Surat $surat): StreamedResponse
    {
        $this->authorize('download', $surat);
        abort_if(
            blank($surat->file_pdf) || ! Storage::disk('public')->exists($surat->file_pdf),
            404,
            'Berkas PDF surat belum digenerate.'
        );

        $downloadName = basename($surat->file_pdf);

        return Storage::disk('public')->download($surat->file_pdf, $downloadName, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
