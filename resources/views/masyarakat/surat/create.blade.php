@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Ajukan ' . $jenis->nama . ' — SIGAP')
@section('page-title', 'Ajukan Surat')
@section('page-subtitle', $jenis->nama)

@push('styles')
    <style>
        #sigap-live-pdf-wrapper:fullscreen {
            background: #ffffff;
        }

        #sigap-live-pdf-wrapper:fullscreen iframe {
            height: 100dvh !important;
            min-height: 100dvh !important;
        }
    </style>
@endpush

@section('content')
    <div class="space-y-5" data-gsap="fade-up" x-data="{ mobileTab: 'form' }">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <x-button :href="route('masyarakat.surat.persyaratan', $jenis)" :navigate="true" variant="outline" size="sm" icon="arrow-left">
                    Lihat Persyaratan
                </x-button>
                @if ($jenis->kode_klasifikasi)
                    <x-badge tone="primary">Kode {{ $jenis->kode_klasifikasi }}</x-badge>
                @endif
            </div>
        </div>

        @if (! $profilStatus['lengkap'])
            <div class="p-4 rounded-2xl bg-warning/10 ring-1 ring-warning/25 text-xs text-ink flex items-start gap-3">
                <i data-lucide="info" class="w-4 h-4 text-warning shrink-0 mt-0.5"></i>
                <div>
                    <p class="font-semibold text-warning">Lengkapi Data Diri Pemohon</p>
                    <p class="text-ink-soft mt-0.5">
                        Kolom berikut belum tersimpan di profil Anda: <strong>{{ implode(', ', $profilStatus['missing']) }}</strong>.
                        Silakan isi langsung pada bagian Data Diri Pemohon di bawah ini sebelum mengirim.
                    </p>
                </div>
            </div>
        @endif

        {{-- Tab mobile: Formulir / Pratinjau PDF --}}
        <div class="xl:hidden sticky top-[76px] z-20 -mx-1 px-1 py-2 bg-canvas/85 backdrop-blur-xl">
            <div class="flex gap-1 p-1 rounded-full bg-white/90 ring-1 ring-primary/[0.08] shadow-soft">
                <button
                    type="button"
                    @click="mobileTab = 'form'"
                    :class="mobileTab === 'form' ? 'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' : 'text-ink-soft'"
                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full text-xs font-semibold transition-all cursor-pointer"
                >
                    <i data-lucide="file-pen-line" class="w-3.5 h-3.5"></i>
                    <span>Formulir</span>
                </button>
                <button
                    type="button"
                    @click="mobileTab = 'preview'"
                    :class="mobileTab === 'preview' ? 'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' : 'text-ink-soft'"
                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full text-xs font-semibold transition-all cursor-pointer"
                >
                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                    <span>Pratinjau PDF</span>
                </button>
            </div>

            <div x-show="mobileTab === 'form'" class="flex gap-2 overflow-x-auto mt-2 pb-0.5">
                @php
                    $sectionTabs = [['bagian-data-diri', '1. Data Diri'], ['bagian-data-khusus', '2. Data Khusus'], ['bagian-berkas', '3. Berkas']];
                    if ($jenis->effectiveTemplateSettings()['use_ttd_pemohon'] ?? false) {
                        $sectionTabs[] = ['bagian-ttd', '4. TTD'];
                    }
                @endphp
                @foreach ($sectionTabs as [$sectionId, $sectionLabel])
                    <button
                        type="button"
                        onclick="document.getElementById('{{ $sectionId }}')?.scrollIntoView({ behavior: 'smooth', block: 'start' })"
                        class="shrink-0 px-3 py-1.5 rounded-full bg-white/80 ring-1 ring-primary/[0.08] text-[11px] font-semibold text-ink-soft hover:text-primary hover:bg-primary-light/60 transition-colors cursor-pointer"
                    >
                        {{ $sectionLabel }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            <form
                id="sigap-masyarakat-surat-form"
                method="POST"
                action="{{ route('masyarakat.surat.store', $jenis) }}"
                enctype="multipart/form-data"
                class="xl:col-span-7 space-y-5"
                :class="mobileTab === 'preview' ? 'hidden xl:block' : ''"
                x-data="{ submitting: false }"
                @submit="submitting = true"
            >
                @csrf

                @include('masyarakat.surat._form-fields', [
                    'jenis' => $jenis,
                    'formFields' => $formFields,
                    'persyaratanList' => $persyaratanList,
                    'prefillPemohon' => $prefillPemohon,
                    'rtList' => $rtList,
                    'defaultRtId' => $defaultRtId,
                    'existingIsian' => [],
                    'existingBerkas' => [],
                ])

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2">
                    <x-button :href="route('masyarakat.surat.index')" :navigate="true" variant="outline" size="md" class="w-full sm:w-auto">
                        Batal
                    </x-button>
                    <x-button type="submit" variant="primary" size="md" icon="send" class="w-full sm:w-auto" x-bind:disabled="submitting">
                        <span x-show="!submitting">Kirim Pengajuan Surat</span>
                        <span x-show="submitting" x-cloak>Mengirim Pengajuan...</span>
                    </x-button>
                </div>
            </form>

            {{-- Kolom Kanan: Pratinjau PDF Live DomPDF --}}
            <div
                class="xl:col-span-5 xl:sticky xl:top-[92px]"
                :class="mobileTab === 'form' ? 'hidden xl:block' : ''"
            >
                <x-card title="Pratinjau Dokumen PDF" subtitle="Pratinjau naskah surat berdasarkan data yang Anda ketik">
                    <x-slot:actions>
                        <button id="sigap-live-pdf-fullscreen" type="button" class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline cursor-pointer">
                            <i data-lucide="maximize-2" class="w-3.5 h-3.5"></i>
                            <span>Layar Penuh</span>
                        </button>
                        <button id="sigap-live-pdf-refresh" type="button" class="text-xs font-semibold text-primary hover:underline cursor-pointer">
                            Muat Ulang
                        </button>
                    </x-slot:actions>

                    <div id="sigap-live-pdf-wrapper" class="relative rounded-xl overflow-hidden ring-1 ring-primary/[0.12] bg-canvas">
                        <div id="sigap-live-pdf-loading" class="hidden absolute inset-0 z-10 bg-white/75 backdrop-blur-sm flex-col items-center justify-center gap-2 text-xs font-semibold text-primary">
                            <span class="w-6 h-6 rounded-full border-2 border-primary/30 border-t-primary animate-spin"></span>
                            <span>Memperbarui pratinjau...</span>
                        </div>
                        <div id="sigap-live-pdf-error" class="hidden p-4 text-xs text-danger bg-danger/10"></div>
                        <iframe id="sigap-live-pdf-frame" title="Pratinjau PDF Pengajuan" class="w-full h-[65dvh] xl:h-[calc(100dvh_-_215px)] min-h-[420px] bg-white"></iframe>
                    </div>
                </x-card>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => initMasyarakatSuratPreview());
        document.addEventListener('livewire:navigated', () => initMasyarakatSuratPreview());

        function initMasyarakatSuratPreview() {
            const form = document.getElementById('sigap-masyarakat-surat-form');
            const frame = document.getElementById('sigap-live-pdf-frame');
            const loadingEl = document.getElementById('sigap-live-pdf-loading');
            const errorEl = document.getElementById('sigap-live-pdf-error');
            const refreshBtn = document.getElementById('sigap-live-pdf-refresh');

            if (!form || !frame || form.dataset.previewBound) return;
            form.dataset.previewBound = '1';

            const previewUrl = @json(route('surat.layanan.preview-live'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
            const jenisId = {{ (int) $jenis->id }};
            let currentBlobUrl = null;
            let timer = null;

            const collectPayload = () => {
                const payload = { jenis_surat_id: jenisId, rt_id: null, pemohon: {}, isian: {} };
                const fd = new FormData(form);
                for (const [key, value] of fd.entries()) {
                    if (key === 'rt_id') {
                        payload.rt_id = value ? Number(value) : null;
                    } else if (key.startsWith('pemohon[') && key.endsWith(']')) {
                        payload.pemohon[key.slice(8, -1)] = String(value);
                    } else if (key.startsWith('isian[') && key.endsWith(']')) {
                        payload.isian[key.slice(6, -1)] = String(value);
                    }
                }
                return payload;
            };

            const refreshPreview = async () => {
                if (loadingEl) {
                    loadingEl.classList.remove('hidden');
                    loadingEl.classList.add('flex');
                }
                if (errorEl) {
                    errorEl.classList.add('hidden');
                    errorEl.textContent = '';
                }
                try {
                    const response = await fetch(previewUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/pdf',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify(collectPayload()),
                    });
                    if (!response.ok) throw new Error('Gagal memuat pratinjau PDF.');
                    const blob = await response.blob();
                    if (currentBlobUrl) URL.revokeObjectURL(currentBlobUrl);
                    currentBlobUrl = URL.createObjectURL(blob);
                    frame.src = currentBlobUrl + '#view=FitH';
                } catch (err) {
                    if (errorEl) {
                        errorEl.textContent = err?.message || 'Gagal memuat pratinjau PDF.';
                        errorEl.classList.remove('hidden');
                    }
                } finally {
                    if (loadingEl) {
                        loadingEl.classList.add('hidden');
                        loadingEl.classList.remove('flex');
                    }
                }
            };

            const schedule = (delay = 600) => {
                clearTimeout(timer);
                timer = setTimeout(refreshPreview, delay);
            };

            form.addEventListener('input', () => schedule(600));
            form.addEventListener('change', (e) => {
                if (e.target && e.target.type !== 'file') schedule(200);
            });
            if (refreshBtn) refreshBtn.addEventListener('click', refreshPreview);

            const fullscreenBtn = document.getElementById('sigap-live-pdf-fullscreen');
            const wrapper = document.getElementById('sigap-live-pdf-wrapper');
            if (fullscreenBtn && wrapper) {
                fullscreenBtn.addEventListener('click', async () => {
                    try {
                        if (document.fullscreenElement) {
                            await document.exitFullscreen();
                        } else {
                            await wrapper.requestFullscreen();
                        }
                    } catch (_) {
                        if (currentBlobUrl) {
                            window.open(currentBlobUrl + '#view=FitH', '_blank', 'noopener');
                        }
                    }
                });
            }

            refreshPreview();
        }
    </script>
@endpush
