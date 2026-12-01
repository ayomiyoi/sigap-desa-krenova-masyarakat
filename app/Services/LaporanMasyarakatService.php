<?php

namespace App\Services;

use App\Enums\LaporanStatus;
use App\Models\Laporan;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

class LaporanMasyarakatService
{
    /**
     * Status final yang dapat dimintakan peninjauan ulang sesuai FR-SAYA-05.
     *
     * @return array<int, LaporanStatus>
     */
    public static function finalReviewableStatuses(): array
    {
        return [
            LaporanStatus::DITOLAK_RT,
            LaporanStatus::DITOLAK_KADES,
            LaporanStatus::SELESAI_RT,
            LaporanStatus::DIVALIDASI_KADES,
        ];
    }

    /**
     * Ambil log aktivitas laporan secara berurutan waktu (kronologis).
     *
     * @return Collection<int, Activity>
     */
    public function getActivityLogs(Laporan $laporan): Collection
    {
        return Activity::query()
            ->where('subject_type', Laporan::class)
            ->where('subject_id', $laporan->id)
            ->with('causer')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * Susun timeline riwayat status kronologis lengkap dengan catatan pengubah (FR-SAYA-03).
     *
     * @param  Collection<int, Activity>  $logs
     * @return array<int, array{waktu: ?CarbonInterface, status_label: string, judul: string, catatan: ?string, oleh: string, tone: string}>
     */
    public function buildRiwayatStatus(Laporan $laporan, Collection $logs): array
    {
        $timeline = [
            [
                'waktu' => $laporan->created_at,
                'status_label' => LaporanStatus::BARU->label(),
                'judul' => 'Laporan dikirim oleh warga',
                'catatan' => null,
                'oleh' => 'Anda (Pelapor)',
                'tone' => 'warning',
            ],
        ];

        $trackedNotes = [];

        foreach ($logs as $log) {
            if ($log->event === 'created') {
                continue;
            }

            $attributes = data_get($log->attribute_changes, 'attributes')
                ?? data_get($log->properties, 'attributes')
                ?? [];

            $statusEnum = isset($attributes['status'])
                ? LaporanStatus::tryFrom((string) $attributes['status'])
                : null;

            $catatan = $attributes['catatan_kades']
                ?? $attributes['catatan_rt']
                ?? $attributes['catatan_validasi']
                ?? $attributes['alasan_peninjauan']
                ?? data_get($log->properties, 'alasan_peninjauan');

            if (is_string($catatan) && trim($catatan) !== '') {
                $trackedNotes[] = trim($catatan);
            }

            $statusLabel = $statusEnum?->label() ?? $this->inferStatusLabelFromLog($log);
            $tone = $this->toneForStatus($statusEnum);

            $timeline[] = [
                'waktu' => $log->created_at,
                'status_label' => $statusLabel,
                'judul' => $log->description ?: 'Pembaruan status laporan',
                'catatan' => is_string($catatan) && trim($catatan) !== '' ? trim($catatan) : null,
                'oleh' => $log->causer?->name ?? 'Sistem / Petugas',
                'tone' => $tone,
            ];
        }

        // Pastikan catatan penting pada kolom laporan tetap tampil bila status diubah langsung tanpa activity log lengkap
        $fallbackEntries = [
            [
                'note' => $laporan->catatan_rt,
                'status' => LaporanStatus::DIVERIFIKASI_RT,
                'judul' => 'Catatan Verifikasi / Penanganan RT',
                'oleh' => 'Ketua RT',
            ],
            [
                'note' => $laporan->catatan_kades,
                'status' => $laporan->status === LaporanStatus::DITOLAK_KADES ? LaporanStatus::DITOLAK_KADES : LaporanStatus::DIINSTRUKSIKAN,
                'judul' => $laporan->status === LaporanStatus::DITOLAK_KADES ? 'Penolakan Kepala Desa' : 'Keputusan / Instruksi Kepala Desa',
                'oleh' => 'Kepala Desa',
            ],
            [
                'note' => $laporan->alasan_peninjauan,
                'status' => LaporanStatus::DITINJAU_ULANG,
                'judul' => 'Permohonan Peninjauan Ulang Warga',
                'oleh' => 'Anda (Pelapor)',
            ],
            [
                'note' => $laporan->catatan_validasi,
                'status' => LaporanStatus::DIVALIDASI_KADES,
                'judul' => 'Validasi Penyelesaian Kepala Desa',
                'oleh' => 'Kepala Desa',
            ],
        ];

        foreach ($fallbackEntries as $entry) {
            $note = is_string($entry['note']) ? trim($entry['note']) : '';
            if ($note !== '' && ! in_array($note, $trackedNotes, true)) {
                $timeline[] = [
                    'waktu' => $laporan->updated_at ?? $laporan->created_at,
                    'status_label' => $entry['status']->label(),
                    'judul' => $entry['judul'],
                    'catatan' => $note,
                    'oleh' => $entry['oleh'],
                    'tone' => $this->toneForStatus($entry['status']),
                ];
            }
        }

        return $timeline;
    }

    /**
     * Hitung progres penanganan (stepper, persentase, catatan perkembangan) sesuai FR-SAYA-04.
     *
     * @return array{
     *     persentase: int,
     *     is_rejected: bool,
     *     is_review: bool,
     *     steps: array<int, array{key: string, label: string, state: string}>,
     *     catatan_perkembangan: array<int, array{label: string, isi: string}>
     * }
     */
    public function buildProgresPenanganan(Laporan $laporan): array
    {
        $status = $laporan->status ?? LaporanStatus::BARU;
        $isRejected = in_array($status, [LaporanStatus::DITOLAK_RT, LaporanStatus::DITOLAK_KADES], true);
        $isReview = $status === LaporanStatus::DITINJAU_ULANG;

        $persentase = match ($status) {
            LaporanStatus::BARU => 15,
            LaporanStatus::DIVERIFIKASI_RT, LaporanStatus::DIAJUKAN_KE_KADES => 35,
            LaporanStatus::DIINSTRUKSIKAN => 55,
            LaporanStatus::DALAM_PROSES => 75,
            LaporanStatus::SELESAI_RT => 90,
            LaporanStatus::DIVALIDASI_KADES, LaporanStatus::ARSIP => 100,
            LaporanStatus::DITINJAU_ULANG => 40,
            LaporanStatus::DITOLAK_RT, LaporanStatus::DITOLAK_KADES => 100,
        };

        $currentStepIndex = match ($status) {
            LaporanStatus::BARU => 0,
            LaporanStatus::DIVERIFIKASI_RT, LaporanStatus::DIAJUKAN_KE_KADES, LaporanStatus::DITINJAU_ULANG => 1,
            LaporanStatus::DIINSTRUKSIKAN => 2,
            LaporanStatus::DALAM_PROSES => 3,
            LaporanStatus::SELESAI_RT => 4,
            LaporanStatus::DIVALIDASI_KADES, LaporanStatus::ARSIP => 5,
            LaporanStatus::DITOLAK_RT => 1,
            LaporanStatus::DITOLAK_KADES => 2,
        };

        $stepDefs = [
            ['key' => 'baru', 'label' => 'Laporan Masuk'],
            ['key' => 'verifikasi', 'label' => 'Verifikasi RT'],
            ['key' => 'instruksi', 'label' => 'Instruksi Desa'],
            ['key' => 'proses', 'label' => 'Penanganan'],
            ['key' => 'selesai_rt', 'label' => 'Selesai Lapangan'],
            ['key' => 'validasi', 'label' => 'Validasi Selesai'],
        ];

        $steps = [];
        foreach ($stepDefs as $index => $def) {
            if ($isRejected && $index === $currentStepIndex) {
                $state = 'rejected';
            } elseif ($index < $currentStepIndex || (! $isRejected && ! $isReview && $index === $currentStepIndex && $persentase === 100)) {
                $state = 'done';
            } elseif ($index === $currentStepIndex) {
                $state = 'current';
            } else {
                $state = 'pending';
            }

            $steps[] = [
                'key' => $def['key'],
                'label' => $def['label'],
                'state' => $state,
            ];
        }

        $catatan = [];
        if (filled($laporan->catatan_rt)) {
            $catatan[] = ['label' => 'Catatan Ketua RT', 'isi' => (string) $laporan->catatan_rt];
        }
        if (filled($laporan->catatan_kades)) {
            $catatan[] = ['label' => 'Arahan / Keputusan Kepala Desa', 'isi' => (string) $laporan->catatan_kades];
        }
        if (filled($laporan->catatan_validasi)) {
            $catatan[] = ['label' => 'Catatan Validasi Penyelesaian', 'isi' => (string) $laporan->catatan_validasi];
        }

        return [
            'persentase' => $persentase,
            'is_rejected' => $isRejected,
            'is_review' => $isReview,
            'steps' => $steps,
            'catatan_perkembangan' => $catatan,
        ];
    }

    /**
     * Evaluasi kelayakan pengajuan peninjauan ulang (maks. 1 kali, status Ditolak/Selesai, maks. 7 hari).
     *
     * @param  Collection<int, Activity>  $logs
     * @return array{
     *     can_submit: bool,
     *     is_final_status: bool,
     *     already_submitted: bool,
     *     within_window: bool,
     *     final_at: CarbonInterface,
     *     deadline: CarbonInterface,
     *     reason_blocked: ?string
     * }
     */
    public function evaluatePeninjauanEligibility(Laporan $laporan, Collection $logs): array
    {
        $isFinalStatus = in_array($laporan->status, self::finalReviewableStatuses(), true);

        $alreadySubmitted = filled($laporan->alasan_peninjauan)
            || $laporan->status === LaporanStatus::DITINJAU_ULANG
            || $logs->contains(static fn (Activity $log): bool => $log->log_name === 'masyarakat_peninjauan');

        $finalAt = $this->resolveFinalStatusTimestamp($laporan, $logs);
        $deadline = $finalAt->copy()->addDays(7);
        $withinWindow = now()->lessThanOrEqualTo($deadline);

        $reasonBlocked = null;
        if ($alreadySubmitted) {
            $reasonBlocked = 'Peninjauan ulang sudah pernah diajukan untuk laporan ini (dibatasi 1 kali per laporan).';
        } elseif (! $isFinalStatus) {
            $reasonBlocked = 'Peninjauan ulang hanya tersedia apabila status laporan Ditolak atau Selesai.';
        } elseif (! $withinWindow) {
            $reasonBlocked = 'Batas waktu pengajuan peninjauan ulang (7 hari setelah status final) telah berakhir.';
        }

        return [
            'can_submit' => $isFinalStatus && ! $alreadySubmitted && $withinWindow,
            'is_final_status' => $isFinalStatus,
            'already_submitted' => $alreadySubmitted,
            'within_window' => $withinWindow,
            'final_at' => $finalAt,
            'deadline' => $deadline,
            'reason_blocked' => $reasonBlocked,
        ];
    }

    private function resolveFinalStatusTimestamp(Laporan $laporan, Collection $logs): CarbonInterface
    {
        $finalValues = array_map(static fn (LaporanStatus $s): string => $s->value, self::finalReviewableStatuses());

        $matchingLog = $logs->reverse()->first(static function (Activity $log) use ($finalValues): bool {
            $status = data_get($log->attribute_changes, 'attributes.status')
                ?? data_get($log->properties, 'attributes.status');

            return is_string($status) && in_array($status, $finalValues, true);
        });

        return $matchingLog?->created_at ?? $laporan->updated_at ?? $laporan->created_at ?? now();
    }

    private function inferStatusLabelFromLog(Activity $log): string
    {
        if ($log->log_name === 'masyarakat_peninjauan') {
            return LaporanStatus::DITINJAU_ULANG->label();
        }

        return 'Pembaruan';
    }

    private function toneForStatus(?LaporanStatus $status): string
    {
        if (! $status) {
            return 'primary';
        }

        return match ($status) {
            LaporanStatus::BARU, LaporanStatus::DITINJAU_ULANG => 'warning',
            LaporanStatus::DIVERIFIKASI_RT, LaporanStatus::SELESAI_RT, LaporanStatus::DIVALIDASI_KADES => 'success',
            LaporanStatus::DITOLAK_RT, LaporanStatus::DITOLAK_KADES => 'danger',
            LaporanStatus::DIAJUKAN_KE_KADES, LaporanStatus::DIINSTRUKSIKAN, LaporanStatus::DALAM_PROSES => 'info',
            LaporanStatus::ARSIP => 'neutral',
        };
    }
}
