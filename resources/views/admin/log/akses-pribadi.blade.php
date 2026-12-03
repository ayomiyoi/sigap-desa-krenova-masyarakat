@extends('layouts.admin')

@section('title', 'Audit Akses Data Pribadi — Admin SIGAP')
@section('page-title', 'Audit Akses Data Pribadi')
@section('page-subtitle', 'Catatan khusus pembukaan atau ekspor NIK dan Nomor Kartu Keluarga lengkap')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex flex-wrap max-w-full p-1 rounded-full bg-white/75 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
                <a href="{{ route('admin.log.index') }}" wire:navigate class="px-4 py-2 rounded-full text-xs font-semibold text-ink-soft hover:text-primary">
                    Semua Aktivitas
                </a>
                <a href="{{ route('admin.log.akses-pribadi') }}" wire:navigate aria-current="page" class="px-4 py-2 rounded-full text-xs font-semibold bg-gradient-to-r from-primary to-primary-mid text-white shadow-green">
                    Akses Data Pribadi (NIK/KK)
                </a>
            </div>
        </div>

        <x-card :flush="true">
            @if ($logs->isEmpty())
                <x-empty-state icon="shield" title="Belum ada log akses data pribadi" description="Akses melihat detail NIK lengkap atau ekspor data sensitif akan muncul di sini." />
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                <th class="px-6 py-3.5">Waktu</th>
                                <th class="px-6 py-3.5">Pengakses</th>
                                <th class="px-6 py-3.5">Kategori</th>
                                <th class="px-6 py-3.5">Aktivitas</th>
                                <th class="px-6 py-3.5">IP Address</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-primary/[0.06] text-sm">
                            @foreach ($logs as $log)
                                <tr class="hover:bg-primary-light/30 transition-colors">
                                    <td class="px-6 py-4 font-mono text-xs text-ink-soft tabular-nums">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                                    <td class="px-6 py-4 font-semibold text-ink">{{ $log->causer?->name ?? 'Sistem' }}</td>
                                    <td class="px-6 py-4"><x-badge tone="warning">{{ strtoupper((string) $log->log_name) }}</x-badge></td>
                                    <td class="px-6 py-4 text-ink-soft">{{ $log->description }}</td>
                                    <td class="px-6 py-4 font-mono text-xs text-ink-soft">{{ $log->properties['ip_address'] ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="md:hidden divide-y divide-primary/[0.06]">
                    @foreach ($logs as $log)
                        <div class="p-4 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <x-badge tone="warning">{{ strtoupper((string) $log->log_name) }}</x-badge>
                                <span class="font-mono text-[11px] text-ink-soft tabular-nums">{{ $log->created_at?->format('d M Y H:i:s') }}</span>
                            </div>
                            <p class="text-sm text-ink">{{ $log->description }}</p>
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-soft">
                                <span class="font-semibold text-ink">{{ $log->causer?->name ?? 'Sistem' }}</span>
                                <span aria-hidden="true">&middot;</span>
                                <span class="font-mono">{{ $log->properties['ip_address'] ?? '-' }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($logs->hasPages())
                    <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $logs->links() }}</div>
                @endif
            @endif
        </x-card>
    </div>
@endsection
