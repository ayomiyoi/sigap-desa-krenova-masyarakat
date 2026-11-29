@extends('layouts.kades')

@section('title', 'Peninjauan Ulang — Kepala Desa')
@section('page-title', 'Peninjauan Ulang Laporan')
@section('page-subtitle', 'Evaluasi banding/permohonan peninjauan ulang warga terhadap laporan yang sebelumnya ditolak RT')

@section('content')
    @php
        use Illuminate\Support\Facades\Storage;
    @endphp

    <div class="space-y-5" data-gsap="fade-up">
        @if ($laporan->isEmpty())
            <x-card>
                <x-empty-state
                    icon="rotate-ccw"
                    title="Tidak ada permohonan peninjauan ulang"
                    description="Semua pengajuan peninjauan ulang dari warga telah diproses."
                />
            </x-card>
        @else
            <div class="space-y-4">
                @foreach ($laporan as $item)
                    <x-card :interactive="true">
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                            <div class="lg:col-span-7 space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-primary">{{ $item->nomor_laporan }}</span>
                                    <x-badge :status="$item->status" />
                                    <span class="text-xs text-ink-soft">{{ $item->rt?->nama ?? '-' }} · {{ $item->kategori?->nama ?? '-' }} · {{ $item->created_at?->format('d M Y') }}</span>
                                </div>

                                <h3 class="font-heading text-lg font-bold tracking-tightest text-ink">{{ $item->judul }}</h3>
                                <p class="text-sm text-ink-soft leading-relaxed">{{ $item->deskripsi }}</p>

                                <div class="p-3.5 rounded-2xl bg-warning/10 ring-1 ring-warning/20 text-xs space-y-1">
                                    <p class="font-bold text-warning uppercase tracking-[0.06em]">Alasan Peninjauan Ulang Warga</p>
                                    <p class="text-ink">{{ $item->alasan_peninjauan ?: 'Warga mengajukan verifikasi ulang atas kendala lapangan terbaru.' }}</p>
                                </div>

                                @if ($item->catatan_rt)
                                    <div class="p-3 rounded-2xl bg-primary-softer/70 text-xs text-ink-soft">
                                        <strong>Catatan RT Sebelumnya:</strong> {{ $item->catatan_rt }}
                                    </div>
                                @endif

                                @if ($item->bukti_peninjauan && Storage::disk('public')->exists($item->bukti_peninjauan))
                                    <img src="{{ Storage::disk('public')->url($item->bukti_peninjauan) }}" alt="Bukti Tambahan {{ $item->nomor_laporan }}" class="rounded-xl max-h-48 object-cover ring-1 ring-primary/[0.08]">
                                @endif
                            </div>

                            <div class="lg:col-span-5 space-y-3 p-4 rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08]">
                                <form method="POST" action="{{ route('kades.peninjauan.proses', $item) }}" class="space-y-3">
                                    @csrf
                                    <input type="hidden" name="keputusan" value="terima">
                                    <x-textarea label="Catatan Penerimaan (Opsional)" name="catatan_kades" rows="2" placeholder="Catatan pengantar peninjauan ulang..." />
                                    <x-button type="submit" variant="primary" size="md" icon="check-circle" class="w-full">
                                        Terima Peninjauan
                                    </x-button>
                                </form>

                                <form method="POST" action="{{ route('kades.peninjauan.proses', $item) }}" class="space-y-2.5 pt-3 border-t border-primary/[0.08]">
                                    @csrf
                                    <input type="hidden" name="keputusan" value="tolak">
                                    <x-textarea label="Alasan Tolak Peninjauan (min. 10 karakter)" name="catatan_kades" rows="2" placeholder="Jelaskan alasan penolakan banding..." required />
                                    <x-button type="submit" variant="danger" size="md" icon="x-circle" class="w-full">
                                        Tolak Peninjauan
                                    </x-button>
                                </form>
                            </div>
                        </div>
                    </x-card>
                @endforeach
            </div>

            @if ($laporan->hasPages())
                <div>{{ $laporan->links() }}</div>
            @endif
        @endif
    </div>
@endsection
