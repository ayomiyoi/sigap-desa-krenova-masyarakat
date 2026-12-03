@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Notifikasi — SIGAP')
@section('page-title', 'Notifikasi')
@section('page-subtitle', 'Pantau pembaruan status laporan dan pengajuan surat Anda')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex flex-wrap max-w-full p-1 rounded-full bg-white/75 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
                <a
                    href="{{ route('masyarakat.notifikasi.index', ['filter' => 'all']) }}"
                    wire:navigate
                    @if ($filter === 'all') aria-current="page" @endif
                    @class([
                        'px-4 py-2 rounded-full text-xs font-semibold transition-all focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
                        'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $filter === 'all',
                        'text-ink-soft hover:text-primary' => $filter !== 'all',
                    ])
                >
                    Semua
                </a>
                <a
                    href="{{ route('masyarakat.notifikasi.index', ['filter' => 'unread']) }}"
                    wire:navigate
                    @if ($filter === 'unread') aria-current="page" @endif
                    @class([
                        'inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-semibold transition-all focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
                        'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $filter === 'unread',
                        'text-ink-soft hover:text-primary' => $filter !== 'unread',
                    ])
                >
                    <span>Belum Dibaca</span>
                    @if ($unreadCount > 0)
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums {{ $filter === 'unread' ? 'bg-white/20 text-white' : 'bg-primary-light text-primary' }}">
                            {{ $unreadCount }}
                        </span>
                    @endif
                </a>
            </div>

            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('masyarakat.notifikasi.baca-semua') }}" class="w-full sm:w-auto">
                    @csrf
                    <x-button type="submit" variant="outline" size="md" icon="check-check" class="w-full sm:w-auto">
                        Tandai Semua Dibaca
                    </x-button>
                </form>
            @endif
        </div>

        <x-card :flush="true">
            @if ($notifikasi->isEmpty())
                <x-empty-state
                    icon="bell"
                    title="Belum ada notifikasi"
                    description="Pemberitahuan perubahan status laporan, progres penanganan, dan penerbitan surat akan muncul di sini."
                />
            @else
                <div class="divide-y divide-primary/[0.06]">
                    @foreach ($notifikasi as $item)
                        <div class="px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $item->read_at === null ? 'bg-primary-softer/70' : '' }}">
                            <a href="{{ route('masyarakat.notifikasi.show', $item) }}" class="space-y-1 min-w-0 flex-1 group rounded-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($item->read_at === null)
                                        <span class="w-2 h-2 rounded-full bg-primary shrink-0"></span>
                                    @endif
                                    <p class="font-semibold text-sm text-ink group-hover:text-primary transition-colors">{{ $item->judul }}</p>
                                    <span class="text-[11px] text-ink-muted">{{ $item->created_at?->diffForHumans() }}</span>
                                </div>
                                <p class="text-xs text-ink-soft leading-relaxed">{{ $item->pesan }}</p>
                            </a>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <x-button :href="route('masyarakat.notifikasi.show', $item)" variant="{{ $item->read_at === null ? 'secondary' : 'outline' }}" size="sm" icon="{{ $item->url ? 'external-link' : 'check' }}">
                                    {{ $item->url ? 'Buka' : ($item->read_at === null ? 'Tandai Dibaca' : 'Dibaca') }}
                                </x-button>

                                <form method="POST" action="{{ route('masyarakat.notifikasi.destroy', $item) }}" onsubmit="return confirm('Hapus notifikasi ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="ghost" size="sm" icon="trash-2" class="text-danger hover:bg-danger/10 hover:text-danger" aria-label="Hapus notifikasi">
                                        Hapus
                                    </x-button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($notifikasi->hasPages())
                    <div class="px-4 sm:px-6 py-4 border-t border-primary/[0.06]">
                        {{ $notifikasi->links() }}
                    </div>
                @endif
            @endif
        </x-card>
    </div>
@endsection
