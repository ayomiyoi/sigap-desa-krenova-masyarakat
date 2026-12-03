@extends('layouts.admin')

@section('title', 'Log Aktivitas — Admin SIGAP')
@section('page-title', 'Log Aktivitas & Audit Trail')
@section('page-subtitle', 'Rekam jejak perubahan data sistem dan aktivitas pengguna admin/perangkat')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex flex-wrap max-w-full p-1 rounded-full bg-white/75 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
                <a href="{{ route('admin.log.index') }}" wire:navigate aria-current="page" class="px-4 py-2 rounded-full text-xs font-semibold bg-gradient-to-r from-primary to-primary-mid text-white shadow-green">
                    Semua Aktivitas
                </a>
                <a href="{{ route('admin.log.akses-pribadi') }}" wire:navigate class="px-4 py-2 rounded-full text-xs font-semibold text-ink-soft hover:text-primary">
                    Akses Data Pribadi (NIK/KK)
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.log.index') }}" class="flex flex-wrap items-center gap-2.5">
            <select name="user_id" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                <option value="">Semua Pengguna</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" @selected((string) request('user_id') === (string) $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>

            <select name="log_name" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                <option value="">Semua Modul</option>
                @foreach ($modules as $mod)
                    <option value="{{ $mod }}" @selected(request('log_name') === $mod)>{{ ucfirst($mod) }}</option>
                @endforeach
            </select>

            <select name="event" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                <option value="">Semua Event</option>
                @foreach (['created', 'updated', 'deleted'] as $ev)
                    <option value="{{ $ev }}" @selected(request('event') === $ev)>{{ ucfirst($ev) }}</option>
                @endforeach
            </select>

            <input type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30" aria-label="Tanggal mulai">
            <input type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30" aria-label="Tanggal selesai">

            <x-button type="submit" variant="secondary" size="md" icon="filter" class="w-full sm:w-auto">Filter</x-button>
            @if (request()->hasAny(['user_id', 'log_name', 'event', 'tanggal_dari', 'tanggal_sampai']))
                <x-button :href="route('admin.log.index')" :navigate="true" variant="ghost" size="md" class="w-full sm:w-auto">Reset</x-button>
            @endif
        </form>

        <x-card :flush="true">
            @if ($logs->isEmpty())
                <x-empty-state icon="history" title="Belum ada log aktivitas" description="Setiap perubahan data penting di sistem akan tercatat di tabel ini." />
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                <th class="px-6 py-3.5">Waktu</th>
                                <th class="px-6 py-3.5">Pelaku</th>
                                <th class="px-6 py-3.5">Modul / Event</th>
                                <th class="px-6 py-3.5">Deskripsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-primary/[0.06] text-sm">
                            @foreach ($logs as $log)
                                <tr class="hover:bg-primary-light/30 transition-colors">
                                    <td class="px-6 py-4 font-mono text-xs text-ink-soft tabular-nums">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                                    <td class="px-6 py-4 font-semibold text-ink">{{ $log->causer?->name ?? 'Sistem' }}</td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap gap-1.5">
                                            <x-badge tone="primary">{{ $log->log_name }}</x-badge>
                                            @if ($log->event)
                                                <x-badge tone="neutral">{{ $log->event }}</x-badge>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-ink-soft">{{ $log->description }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="md:hidden divide-y divide-primary/[0.06]">
                    @foreach ($logs as $log)
                        <div class="p-4 space-y-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <x-badge tone="primary">{{ $log->log_name }}</x-badge>
                                @if ($log->event)
                                    <x-badge tone="neutral">{{ $log->event }}</x-badge>
                                @endif
                            </div>
                            <p class="text-sm text-ink">{{ $log->description }}</p>
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-soft">
                                <span class="font-semibold text-ink">{{ $log->causer?->name ?? 'Sistem' }}</span>
                                <span aria-hidden="true">&middot;</span>
                                <span class="font-mono tabular-nums">{{ $log->created_at?->format('d M Y H:i:s') }}</span>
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
