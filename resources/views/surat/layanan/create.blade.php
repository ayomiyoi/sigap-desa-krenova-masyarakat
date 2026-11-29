@extends('layouts.app')

@section('title', 'Ajukan ' . $jenis->nama . ' — SIGAP')

@section('content')
    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <x-button :href="route('surat.layanan.index')" variant="outline" size="sm" icon="arrow-left">Kembali</x-button>
                    @if ($jenis->kode_klasifikasi)
                        <x-badge tone="primary">Kode {{ $jenis->kode_klasifikasi }}</x-badge>
                    @endif
                </div>
                <h1 class="font-heading text-2xl font-extrabold tracking-tightest text-ink mt-2">{{ $jenis->nama }}</h1>
                <p class="text-xs text-ink-soft">{{ $jenis->deskripsi ?: 'Ketik data pada formulir di kiri — pratinjau PDF DomPDF asli di kanan otomatis mengikuti perubahan Anda.' }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
            {{-- KOLOM KIRI: Formulir Ketikan Data Pemohon & Isian Dinamis --}}
            <form
                id="sigap-live-surat-form"
                method="POST"
                action="{{ route('surat.layanan.store', $jenis) }}"
                class="xl:col-span-6 space-y-5"
            >
                @csrf

                @if (count($jenis->persyaratan ?? []) > 0)
                    <div class="p-4 rounded-2xl bg-primary-softer/80 ring-1 ring-primary/[0.08] space-y-1.5">
                        <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/70">Persyaratan Dokumen</p>
                        <ul class="text-xs text-ink-soft list-disc list-inside space-y-0.5">
                            @foreach ($jenis->persyaratan as $syarat)
                                <li>{{ $syarat }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <x-card title="1. Data Diri Pemohon" subtitle="Otomatis terisi bila akun tertaut data warga; silakan lengkapi atau sesuaikan bila perlu">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-input label="Nama Lengkap" name="pemohon[nama]" :value="$prefillPemohon['nama']" required />
                        <x-input label="NIK (16 Digit)" name="pemohon[nik]" :value="$prefillPemohon['nik']" placeholder="3301xxxxxxxxxxxx" />

                        <x-input label="Tempat Lahir" name="pemohon[tempat_lahir]" :value="$prefillPemohon['tempat_lahir']" />
                        <x-input label="Tanggal Lahir" name="pemohon[tanggal_lahir]" type="date" :value="$prefillPemohon['tanggal_lahir']" />

                        <x-select label="Jenis Kelamin" name="pemohon[jenis_kelamin]">
                            <option value="L" @selected($prefillPemohon['jenis_kelamin'] === 'L')>Laki-laki</option>
                            <option value="P" @selected($prefillPemohon['jenis_kelamin'] === 'P')>Perempuan</option>
                        </x-select>

                        <x-select label="Wilayah RT" name="rt_id" required>
                            <option value="">Pilih Wilayah RT...</option>
                            @foreach ($rtList as $rt)
                                <option value="{{ $rt->id }}" @selected((string) $defaultRtId === (string) $rt->id)>{{ $rt->nama }}</option>
                            @endforeach
                        </x-select>

                        <x-input label="Agama" name="pemohon[agama]" :value="$prefillPemohon['agama']" placeholder="Islam / Kristen / ..." />
                        <x-input label="Pekerjaan" name="pemohon[pekerjaan]" :value="$prefillPemohon['pekerjaan']" placeholder="Wiraswasta / Karyawan / ..." />
                    </div>

                    <div class="mt-4">
                        <x-input label="Alamat Lengkap" name="pemohon[alamat]" :value="$prefillPemohon['alamat']" placeholder="Jl. Melati No. 5" />
                    </div>
                </x-card>

                <x-card title="2. Data Khusus {{ $jenis->nama }}" subtitle="Data di bawah ini langsung masuk ke dalam naskah PDF resmi surat">
                    <div class="space-y-4">
                        @foreach ($formFields as $field)
                            @php
                                $fKey = $field['key'];
                                $fName = "isian[{$fKey}]";
                                $fDot = "isian.{$fKey}";
                                $fRequired = (bool) ($field['required'] ?? true);
                                $fVal = old($fDot);
                            @endphp

                            @if (($field['type'] ?? 'text') === 'textarea')
                                <x-textarea
                                    :label="$field['label']"
                                    :name="$fName"
                                    rows="3"
                                    :value="$fVal"
                                    :placeholder="$field['placeholder'] ?? ''"
                                    :required="$fRequired"
                                />
                            @else
                                <x-input
                                    :label="$field['label']"
                                    :name="$fName"
                                    :type="$field['type'] ?? 'text'"
                                    :value="$fVal"
                                    :placeholder="$field['placeholder'] ?? ''"
                                    :required="$fRequired"
                                />
                            @endif
                        @endforeach
                    </div>

                    <div class="mt-6 pt-4 border-t border-primary/[0.06] flex flex-wrap items-center justify-between gap-3">
                        <x-button id="sigap-live-pdf-refresh" type="button" variant="secondary" size="md" icon="refresh-cw">
                            Perbarui Pratinjau PDF
                        </x-button>

                        <x-button type="submit" variant="primary" size="md" icon="send">
                            Kirim Pengajuan Surat
                        </x-button>
                    </div>
                </x-card>
            </form>

            {{-- KOLOM KANAN: Pratinjau PDF Real Asli Live DomPDF --}}
            <div class="xl:col-span-6 xl:sticky xl:top-[92px] space-y-3">
                <x-card title="Pratinjau PDF Real Asli (Live DomPDF)" subtitle="Hasil asli PDF yang akan diterima desa sesuai data yang Anda ketik">
                    <x-slot:actions>
                        <a
                            id="sigap-live-pdf-tab"
                            href="#"
                            target="_blank"
                            class="hidden items-center gap-1.5 text-xs font-semibold text-primary hover:underline"
                        >
                            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                            <span>Buka PDF di Tab Baru</span>
                        </a>
                    </x-slot:actions>

                    <div class="relative rounded-xl overflow-hidden ring-1 ring-primary/[0.12] bg-canvas">
                        <div id="sigap-live-pdf-loading" class="hidden absolute inset-0 z-10 bg-white/75 backdrop-blur-sm flex-col items-center justify-center gap-2 text-xs font-semibold text-primary">
                            <span class="w-6 h-6 rounded-full border-2 border-primary/30 border-t-primary animate-spin"></span>
                            <span>Memperbarui pratinjau PDF DomPDF...</span>
                        </div>

                        <div id="sigap-live-pdf-error" class="hidden p-4 text-xs text-danger bg-danger/10"></div>

                        <iframe
                            id="sigap-live-pdf-frame"
                            title="Pratinjau PDF Live DomPDF"
                            class="w-full h-[640px] bg-white"
                        ></iframe>
                    </div>
                </x-card>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('sigap-live-surat-form');
            const frame = document.getElementById('sigap-live-pdf-frame');
            const loadingEl = document.getElementById('sigap-live-pdf-loading');
            const errorEl = document.getElementById('sigap-live-pdf-error');
            const tabLink = document.getElementById('sigap-live-pdf-tab');
            const refreshBtn = document.getElementById('sigap-live-pdf-refresh');

            if (!form || !frame) return;

            const previewUrl = @json(route('surat.layanan.preview-live'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
            const jenisId = {{ (int) $jenis->id }};
            let currentBlobUrl = null;
            let timer = null;

            const collectPayload = () => {
                const payload = {
                    jenis_surat_id: jenisId,
                    rt_id: null,
                    pemohon: {},
                    isian: {},
                };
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

                    if (!response.ok) {
                        throw new Error('Gagal merender pratinjau PDF dari DomPDF.');
                    }

                    const blob = await response.blob();
                    if (currentBlobUrl) {
                        URL.revokeObjectURL(currentBlobUrl);
                    }
                    currentBlobUrl = URL.createObjectURL(blob);
                    frame.src = currentBlobUrl;

                    if (tabLink) {
                        tabLink.href = currentBlobUrl;
                        tabLink.classList.remove('hidden');
                        tabLink.classList.add('inline-flex');
                    }
                } catch (err) {
                    if (errorEl) {
                        errorEl.textContent = err?.message || 'Gagal memuat PDF.';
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
            form.addEventListener('change', () => schedule(150));
            if (refreshBtn) {
                refreshBtn.addEventListener('click', refreshPreview);
            }

            refreshPreview();
        });
    </script>
@endpush
