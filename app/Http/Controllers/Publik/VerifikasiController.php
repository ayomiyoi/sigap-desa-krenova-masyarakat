<?php

namespace App\Http\Controllers\Publik;

use App\Enums\SuratStatus;
use App\Http\Controllers\Controller;
use App\Models\SuratVerifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class VerifikasiController extends Controller
{
    /**
     * Tampilkan status keaslian dokumen surat berdasarkan token QR verifikasi publik.
     */
    public function show(Request $request, string $token): View
    {
        $verifikasi = SuratVerifikasi::query()
            ->with(['surat.jenis', 'surat.user.warga', 'surat.rt'])
            ->where('token', $token)
            ->first();

        if (! $verifikasi || ! $verifikasi->surat || $verifikasi->surat->status !== SuratStatus::DITERBITKAN) {
            return view('publik.verifikasi', [
                'valid' => false,
                'verifikasi' => null,
                'surat' => null,
                'maskedName' => null,
                'multiIpDetected' => false,
                'previousScanAt' => null,
                'previousIp' => null,
            ]);
        }

        $previousIp = $verifikasi->ip_address;
        $previousScanAt = $verifikasi->scanned_at;
        $currentIp = $request->ip();
        $multiIpDetected = filled($previousIp) && $previousIp !== $currentIp;

        if ($multiIpDetected) {
            Log::warning('Verifikasi QR surat diakses ulang dari IP berbeda', [
                'surat_id' => $verifikasi->surat_id,
                'nomor_surat' => $verifikasi->surat->nomor_surat,
                'previous_ip' => $previousIp,
                'current_ip' => $currentIp,
            ]);
        } else {
            Log::info('Verifikasi QR surat diakses', [
                'surat_id' => $verifikasi->surat_id,
                'ip_address' => $currentIp,
            ]);
        }

        $verifikasi->forceFill([
            'scanned_at' => now(),
            'ip_address' => $currentIp,
        ])->save();

        $surat = $verifikasi->surat;
        $rawName = (string) ($surat->user?->warga?->nama_lengkap ?? $surat->user?->name ?? 'Warga');

        return view('publik.verifikasi', [
            'valid' => true,
            'verifikasi' => $verifikasi,
            'surat' => $surat,
            'maskedName' => $this->maskName($rawName),
            'multiIpDetected' => $multiIpDetected,
            'previousScanAt' => $previousScanAt,
            'previousIp' => $previousIp,
        ]);
    }

    /**
     * Sensor sebagian nama pemohon untuk menjaga privasi pada laman verifikasi publik.
     */
    private function maskName(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];

        return collect($words)
            ->filter()
            ->map(static function (string $word): string {
                $len = mb_strlen($word);
                if ($len <= 1) {
                    return '*';
                }

                return mb_substr($word, 0, 1).str_repeat('*', max($len - 1, 2));
            })
            ->implode(' ');
    }
}
