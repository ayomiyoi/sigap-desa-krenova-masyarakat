<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LaporanStatus;
use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\Wilayah;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminLaporanController extends Controller
{
    /**
     * Tampilkan monitoring daftar laporan warga (khusus baca / read-only bagi Admin).
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Laporan::class);
        $laporan = Laporan::query()
            ->with(['kategori', 'rt'])
            ->when($request->filled('rt_id'), fn ($q) => $q->where('rt_id', $request->integer('rt_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('tanggal_dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('tanggal_dari')->toString()))
            ->when($request->filled('tanggal_sampai'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('tanggal_sampai')->toString()))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.laporan.index', [
            'laporan' => $laporan,
            'rtList' => Wilayah::rt()->orderBy('nama')->get(),
            'statuses' => LaporanStatus::cases(),
        ]);
    }

    /**
     * Ekspor rekap laporan warga ke CSV (tanpa mengekspos identitas pribadi pelapor).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $rows = Laporan::query()
            ->with(['kategori', 'rt'])
            ->when($request->filled('rt_id'), fn ($q) => $q->where('rt_id', $request->integer('rt_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('tanggal_dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('tanggal_dari')->toString()))
            ->when($request->filled('tanggal_sampai'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('tanggal_sampai')->toString()))
            ->latest()
            ->get();

        return response()->streamDownload(static function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['Nomor', 'Judul', 'Kategori', 'Wilayah RT', 'Tanggal', 'Status']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->nomor_laporan,
                    preg_match('/^[=+\-@]/', (string) $row->judul) ? "'".$row->judul : $row->judul,
                    $row->kategori?->nama ?? '-',
                    $row->rt?->nama ?? '-',
                    $row->created_at?->format('Y-m-d H:i'),
                    $row->status->label(),
                ]);
            }

            fclose($handle);
        }, 'monitoring-laporan.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
