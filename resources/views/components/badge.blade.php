@props([
    'tone' => null,   // success | warning | danger | info | neutral | primary
    'status' => null, // Opsional: instance LaporanStatus atau SuratStatus
])

@php
    use App\Enums\LaporanStatus;
    use App\Enums\SuratStatus;

    $resolvedTone = $tone;
    $label = null;

    if ($status instanceof LaporanStatus) {
        $label = $status->label();
        $resolvedTone = match ($status) {
            LaporanStatus::BARU, LaporanStatus::DITINJAU_ULANG => 'warning',
            LaporanStatus::DIVERIFIKASI_RT, LaporanStatus::SELESAI_RT, LaporanStatus::DIVALIDASI_KADES => 'success',
            LaporanStatus::DITOLAK_RT, LaporanStatus::DITOLAK_KADES => 'danger',
            LaporanStatus::DIAJUKAN_KE_KADES, LaporanStatus::DIINSTRUKSIKAN, LaporanStatus::DALAM_PROSES => 'info',
            LaporanStatus::ARSIP => 'neutral',
        };
    } elseif ($status instanceof SuratStatus) {
        $label = $status->label();
        $resolvedTone = match ($status) {
            SuratStatus::DRAFT, SuratStatus::DIBATALKAN => 'neutral',
            SuratStatus::DIAJUKAN, SuratStatus::MENUNGGU_KADES => 'warning',
            SuratStatus::DIVERIFIKASI_RT, SuratStatus::DISETUJUI_KADES => 'info',
            SuratStatus::DITERBITKAN => 'success',
            SuratStatus::DITOLAK_RT, SuratStatus::DITOLAK_KADES => 'danger',
        };
    }

    $tones = [
        'success' => 'bg-success/10 text-success ring-1 ring-success/15',
        'warning' => 'bg-warning/10 text-warning ring-1 ring-warning/15',
        'danger' => 'bg-danger/10 text-danger ring-1 ring-danger/15',
        'info' => 'bg-info/10 text-info ring-1 ring-info/15',
        'primary' => 'bg-primary-light/70 text-primary ring-1 ring-primary/15',
        'neutral' => 'bg-ink-soft/10 text-ink-soft ring-1 ring-ink-soft/15',
    ];

    $classes = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold '
        .($tones[$resolvedTone ?? 'neutral'] ?? $tones['neutral']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot->isNotEmpty() ? $slot : $label }}
</span>
