<div
    x-data="sigapDompdfStudio({
        initialHtml: @js($templateHtml),
        previewUrl: '{{ route('admin.jenis-surat.preview-live') }}',
        csrfToken: '{{ csrf_token() }}',
        tokenLabels: @js(collect($visualTokens)->mapWithKeys(fn ($v, $k) => [$k => $v['label']])->all()),
    })"
    @sigap-studio-set-html.window="loadHtml($event.detail.html); schedulePreview(80)"
    class="space-y-5"
>
    {{-- Header Aksi Studio --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <x-button :href="route('admin.jenis-surat.index')" :navigate="true" variant="outline" size="md" icon="arrow-left">
                Kembali ke Daftar Surat
            </x-button>
            @if ($jenisId)
                <x-button :href="route('surat.layanan.create', $jenisId)" variant="ghost" size="md" icon="external-link">
                    Tes Form Pengguna
                </x-button>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <x-button type="button" @click="refreshPreview()" variant="secondary" size="md" icon="refresh-cw">
                Segarkan PDF Live
            </x-button>
            <x-button type="button" @click="submitStudio()" wire:loading.attr="disabled" variant="primary" size="md" icon="save">
                <span wire:loading.remove wire:target="saveStudio">{{ $jenisId ? 'Simpan Template DomPDF' : 'Simpan & Aktifkan Surat' }}</span>
                <span wire:loading wire:target="saveStudio">Menyimpan...</span>
            </x-button>
        </div>
    </div>

    {{-- Card 1: Impor PDF Otomatis -> Template Visual Siap Pakai --}}
    <div class="rounded-2xl bg-gradient-to-br from-primary-softer via-white to-white/90 ring-1 ring-primary/[0.12] shadow-soft p-5 sm:p-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1 max-w-2xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary-light text-primary text-[11px] font-bold uppercase tracking-[0.06em]">
                    <i data-lucide="file-up" class="w-3.5 h-3.5"></i>
                    <span>Impor Contoh Surat dari PDF</span>
                </div>
                <h3 class="font-heading text-base font-bold tracking-tightest text-ink pt-1">
                    Unggah berkas PDF surat untuk dijadikan template DomPDF secara otomatis
                </h3>
                <p class="text-xs text-ink-soft leading-relaxed">
                    Buat draf surat di Word/Google Docs lalu ekspor ke PDF. Sistem akan membaca teks, merapikan kolom isian (seperti Nama, NIK, Usaha, Keperluan), dan mengonversinya ke editor visual tanpa perlu menulis kode apa pun.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
                <select wire:model="importMode" class="h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.14] text-xs font-medium text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                    <option value="sigap_header">Gunakan Kop &amp; TTD Resmi SIGAP</option>
                    <option value="full_pdf">Impor Utuh Semua Teks PDF</option>
                </select>

                <label class="inline-flex items-center justify-center gap-2 h-10 px-5 rounded-full bg-gradient-to-r from-primary to-primary-mid text-white text-xs font-semibold shadow-button cursor-pointer hover:brightness-105 transition-all">
                    <i data-lucide="upload" class="w-4 h-4"></i>
                    <span wire:loading.remove wire:target="pdfUpload,importFromPdf">Pilih &amp; Konversi PDF</span>
                    <span wire:loading wire:target="pdfUpload,importFromPdf">Mengonversi PDF...</span>
                    <input type="file" wire:model="pdfUpload" accept="application/pdf,.pdf" class="sr-only">
                </label>
            </div>
        </div>
        @error('pdfUpload')
            <p class="mt-2 text-xs text-danger font-medium">{{ $message }}</p>
        @enderror
    </div>

    {{-- Split Screen: Editor Visual Kiri + Live Real DomPDF Preview Kanan --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        {{-- KOLOM KIRI: Identitas Surat + Editor Visual A4 + Form Builder --}}
        <div class="xl:col-span-7 space-y-5">
            {{-- Identitas & Persyaratan --}}
            <x-card title="1. Identitas &amp; Persyaratan Surat" subtitle="Pengaturan nama layanan surat dan berkas persyaratan untuk warga">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-ink mb-1.5">Nama Jenis Surat <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            wire:model.live.debounce.400ms="nama"
                            @input="schedulePreview(450)"
                            placeholder="Contoh: Surat Keterangan Domisili Usaha"
                            class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30"
                        >
                        @error('nama') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-ink mb-1.5">Kode Klasifikasi</label>
                        <input
                            type="text"
                            wire:model.live.debounce.400ms="kode_klasifikasi"
                            @input="schedulePreview(450)"
                            placeholder="470"
                            class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary/30"
                        >
                    </div>
                </div>

                <div class="mt-4">
                    <label class="block text-xs font-semibold text-ink mb-1.5">Deskripsi Singkat</label>
                    <input
                        type="text"
                        wire:model="deskripsi"
                        placeholder="Keterangan singkat kegunaan surat untuk pemohon"
                        class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30"
                    >
                </div>

                <div class="mt-4">
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-xs font-semibold text-ink">Syarat Dokumen Pengajuan</label>
                        <button type="button" wire:click="addSyarat" class="text-xs font-semibold text-primary hover:text-primary-dark inline-flex items-center gap-1">
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            Tambah Syarat
                        </button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach ($persyaratan as $idx => $syarat)
                            <div wire:key="studio-syarat-{{ $idx }}" class="flex items-center gap-1.5">
                                <input
                                    type="text"
                                    wire:model="persyaratan.{{ $idx }}"
                                    placeholder="Fotokopi KTP"
                                    class="flex-1 h-9 px-3.5 rounded-full bg-white ring-1 ring-primary/[0.12] text-xs focus:outline-none focus:ring-2 focus:ring-primary/30"
                                >
                                <button type="button" wire:click="removeSyarat({{ $idx }})" class="h-9 w-9 rounded-full bg-white ring-1 ring-primary/[0.12] text-ink-soft hover:text-danger inline-flex items-center justify-center shrink-0">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            </x-card>

            {{-- Form Fields Builder --}}
            <x-card title="2. Kolom Data yang Diisi Pemohon" subtitle="Tentukan form input apa saja yang akan diketik pengguna saat mengajukan surat ini">
                <x-slot:actions>
                    <x-button type="button" wire:click="addFormField" variant="secondary" size="sm" icon="plus">
                        Tambah Kolom Form
                    </x-button>
                </x-slot:actions>

                @if (count($formFields) === 0)
                    <p class="text-xs text-ink-soft">Belum ada kolom form khusus. Klik <strong>Tambah Kolom Form</strong> untuk menambahkan isian.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($formFields as $fIdx => $field)
                            <div wire:key="studio-field-{{ $fIdx }}" class="p-3.5 rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08] space-y-2.5">
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center">
                                    <div class="sm:col-span-5">
                                        <label class="block text-[10.5px] uppercase tracking-[0.06em] font-bold text-primary/60 mb-1">Label di Form</label>
                                        <input
                                            type="text"
                                            wire:model.live.debounce.350ms="formFields.{{ $fIdx }}.label"
                                            placeholder="Contoh: Nama Usaha"
                                            class="w-full h-9 px-3.5 rounded-full bg-white ring-1 ring-primary/[0.12] text-xs focus:outline-none focus:ring-2 focus:ring-primary/30"
                                        >
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="block text-[10.5px] uppercase tracking-[0.06em] font-bold text-primary/60 mb-1">Tipe Input</label>
                                        <select wire:model.live="formFields.{{ $fIdx }}.type" class="w-full h-9 px-3 rounded-full bg-white ring-1 ring-primary/[0.12] text-xs focus:outline-none">
                                            <option value="text">Teks Singkat</option>
                                            <option value="textarea">Paragraf</option>
                                            <option value="number">Angka</option>
                                            <option value="date">Tanggal</option>
                                        </select>
                                    </div>
                                    <div class="sm:col-span-4 flex items-end justify-between gap-2 pt-4">
                                        <label class="inline-flex items-center gap-1.5 text-xs text-ink cursor-pointer">
                                            <input type="checkbox" wire:model="formFields.{{ $fIdx }}.required" class="rounded border-primary/30 text-primary">
                                            <span>Wajib</span>
                                        </label>
                                        <div class="flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                @click="insertChip('isian:{{ $field['key'] ?? 'isian' }}', @js($field['label'] ?? 'Isian'))"
                                                class="h-8 px-3 rounded-full bg-primary-light text-primary hover:bg-primary hover:text-white text-[11px] font-semibold transition-colors inline-flex items-center gap-1"
                                                title="Sisipkan ke naskah surat"
                                            >
                                                <i data-lucide="corner-down-left" class="w-3 h-3"></i>
                                                <span>Sisip</span>
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="removeFormField({{ $fIdx }})"
                                                class="h-8 w-8 rounded-full bg-white ring-1 ring-primary/[0.12] text-ink-soft hover:text-danger inline-flex items-center justify-center"
                                                title="Hapus kolom"
                                            >
                                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <input
                                    type="text"
                                    wire:model="formFields.{{ $fIdx }}.placeholder"
                                    placeholder="Petunjuk pengisian untuk pemohon (opsional)"
                                    class="w-full h-8 px-3.5 rounded-full bg-white/80 ring-1 ring-primary/[0.08] text-[11px] text-ink-soft focus:outline-none focus:ring-2 focus:ring-primary/25"
                                >
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            {{-- Editor Visual DomPDF Tanpa Code --}}
            <x-card title="3. Editor Visual Naskah DomPDF (Tanpa Kode)" subtitle="Sunting naskah surat secara langsung layaknya dokumen Word; klik chip data untuk menyisipkan isi otomatis">
                <x-slot:actions>
                    <button type="button" wire:click="applyDefaultVisualBody" class="text-xs font-semibold text-primary hover:text-primary-dark">
                        Reset Template Standar
                    </button>
                </x-slot:actions>

                {{-- Toggle Tata Letak DomPDF --}}
                <div class="grid grid-cols-2 sm:grid-cols-6 gap-2.5 mb-4 p-3 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] text-xs">
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" wire:model.live="useKopDesa" @change="schedulePreview(80)" class="rounded border-primary/30 text-primary">
                        <span>Kop Desa</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" wire:model.live="useHeaderJudul" @change="schedulePreview(80)" class="rounded border-primary/30 text-primary">
                        <span>Judul &amp; No</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" wire:model.live="useBiodataTable" @change="schedulePreview(80)" class="rounded border-primary/30 text-primary">
                        <span>Biodata Auto</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" wire:model.live="useTtdKades" @change="schedulePreview(80)" class="rounded border-primary/30 text-primary">
                        <span>TTD &amp; QR</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" wire:model.live="useTtdPemohon" @change="schedulePreview(80)" class="rounded border-primary/30 text-primary">
                        <span>TTD Pemohon</span>
                    </label>
                    <select wire:model.live="paperSize" @change="schedulePreview(80)" class="h-8 px-2.5 rounded-full bg-white ring-1 ring-primary/[0.12] text-xs font-medium">
                        <option value="a4">Kertas A4</option>
                        <option value="f4">Kertas F4</option>
                        <option value="letter">Letter</option>
                    </select>
                </div>

                {{-- Palet Sisip Data Pintar --}}
                <div class="mb-3 space-y-2">
                    <p class="uppercase tracking-[0.08em] text-[10px] font-bold text-primary/60">Klik untuk Sisipkan Data Otomatis ke Kursor:</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($visualTokens as $tKey => $tInfo)
                            <button
                                type="button"
                                @click="insertChip('{{ $tKey }}', '{{ $tInfo['label'] }}')"
                                class="px-2.5 py-1 rounded-full bg-white ring-1 ring-primary/[0.15] hover:bg-primary-light hover:text-primary text-[11px] font-medium text-ink transition-colors"
                            >
                                + {{ $tInfo['label'] }}
                            </button>
                        @endforeach

                        @foreach ($formFields as $ff)
                            @if (filled($ff['key'] ?? null) && filled($ff['label'] ?? null))
                                <button
                                    type="button"
                                    @click="insertChip('isian:{{ $ff['key'] }}', @js($ff['label']))"
                                    class="px-2.5 py-1 rounded-full bg-secondary-light ring-1 ring-primary/20 hover:bg-primary hover:text-white text-[11px] font-semibold text-primary-dark transition-colors"
                                >
                                    + {{ $ff['label'] }}
                                </button>
                            @endif
                        @endforeach
                    </div>
                </div>

                {{-- Toolbar Formatting ala Pengolah Kata --}}
                <div class="flex flex-wrap items-center gap-1 p-2 rounded-t-2xl bg-primary-softer/80 ring-1 ring-primary/[0.1] border-b border-primary/[0.08]">
                    <button type="button" @click="execFmt('bold')" class="h-8 px-2.5 rounded-lg bg-white ring-1 ring-primary/[0.1] text-xs font-bold hover:bg-primary-light" title="Tebal">B</button>
                    <button type="button" @click="execFmt('italic')" class="h-8 px-2.5 rounded-lg bg-white ring-1 ring-primary/[0.1] text-xs italic hover:bg-primary-light" title="Miring">I</button>
                    <button type="button" @click="execFmt('underline')" class="h-8 px-2.5 rounded-lg bg-white ring-1 ring-primary/[0.1] text-xs underline hover:bg-primary-light" title="Garis Bawah">U</button>
                    <span class="mx-1 h-5 w-px bg-primary/15"></span>
                    <button type="button" @click="execFmt('justifyLeft')" class="h-8 w-8 rounded-lg bg-white ring-1 ring-primary/[0.1] inline-flex items-center justify-center hover:bg-primary-light" title="Rata Kiri"><i data-lucide="align-left" class="w-3.5 h-3.5"></i></button>
                    <button type="button" @click="execFmt('justifyCenter')" class="h-8 w-8 rounded-lg bg-white ring-1 ring-primary/[0.1] inline-flex items-center justify-center hover:bg-primary-light" title="Rata Tengah"><i data-lucide="align-center" class="w-3.5 h-3.5"></i></button>
                    <button type="button" @click="execFmt('justifyRight')" class="h-8 w-8 rounded-lg bg-white ring-1 ring-primary/[0.1] inline-flex items-center justify-center hover:bg-primary-light" title="Rata Kanan"><i data-lucide="align-right" class="w-3.5 h-3.5"></i></button>
                    <button type="button" @click="execFmt('justifyFull')" class="h-8 w-8 rounded-lg bg-white ring-1 ring-primary/[0.1] inline-flex items-center justify-center hover:bg-primary-light" title="Rata Kiri Kanan"><i data-lucide="align-justify" class="w-3.5 h-3.5"></i></button>
                    <span class="mx-1 h-5 w-px bg-primary/15"></span>
                    <button type="button" @click="execFmt('insertUnorderedList')" class="h-8 w-8 rounded-lg bg-white ring-1 ring-primary/[0.1] inline-flex items-center justify-center hover:bg-primary-light" title="Daftar Poin"><i data-lucide="list" class="w-3.5 h-3.5"></i></button>
                    <button type="button" @click="insertKvRow()" class="h-8 px-3 rounded-lg bg-white ring-1 ring-primary/[0.1] text-[11px] font-semibold text-primary hover:bg-primary-light inline-flex items-center gap-1" title="Tambah baris pasangan Label : Isian">
                        <i data-lucide="table-2" class="w-3.5 h-3.5"></i>
                        <span>+ Baris Label : Isi</span>
                    </button>
                </div>

                {{-- Kanvas Kertas Visual A4 (wire:ignore agar kursor stabil saat mengetik) --}}
                <div class="rounded-b-2xl bg-canvas/80 ring-1 ring-t-0 ring-primary/[0.1] p-4 sm:p-6">
                    <div class="bg-white rounded-xl shadow-soft ring-1 ring-black/[0.05] p-6 sm:p-8 font-serif text-[13.5px] leading-relaxed text-ink">
                        @if ($useKopDesa)
                            <div class="border-b-[3px] border-double border-ink pb-2.5 mb-4 text-center opacity-85 select-none">
                                <p class="text-[11px] font-bold uppercase tracking-wider">{{ pengaturan('kabupaten', 'PEMERINTAH KABUPATEN') }}</p>
                                <p class="text-sm font-bold uppercase">Kantor Kepala {{ pengaturan('nama_desa', 'Desa Contoh') }}</p>
                                <p class="text-[10px] text-ink-soft">{{ pengaturan('alamat_kantor', 'Alamat Kantor Desa') }}</p>
                            </div>
                        @endif

                        @if ($useHeaderJudul)
                            <div class="text-center mb-4 select-none">
                                <p class="text-sm font-bold uppercase underline">{{ $nama ?: 'JUDUL SURAT KETERANGAN' }}</p>
                                <p class="text-[11px]">Nomor: {{ $kode_klasifikasi ?: '470' }}/DRAFT/{{ strtoupper((string) pengaturan('kode_desa', 'DS-CONTOH')) }}/{{ now()->year }}</p>
                            </div>
                        @endif

                        @if ($useBiodataTable)
                            <div class="mb-4 p-3 rounded-lg bg-primary-softer/50 border border-dashed border-primary/25 text-[11px] text-ink-soft select-none font-sans">
                                [Blok Tabel Biodata Pemohon Otomatis SIGAP — Nama, NIK, TTL, Jenis Kelamin, Agama, Pekerjaan, Alamat]
                            </div>
                        @endif

                        <div
                            wire:ignore
                            x-ref="visualEditor"
                            contenteditable="true"
                            @input="onEditorInput()"
                            @keyup="saveSelection()"
                            @mouseup="saveSelection()"
                            class="sigap-visual-editor min-h-[260px] focus:outline-none prose-sm max-w-none"
                        ></div>

                        @if ($useTtdKades)
                            <div class="mt-6 pt-3 flex items-end justify-between text-[11px] opacity-80 select-none">
                                <div class="p-2 rounded border border-dashed border-primary/30 text-[10px] font-sans text-ink-soft">
                                    [QR Verifikasi Sah]
                                </div>
                                <div class="text-center w-48">
                                    <p>{{ pengaturan('nama_desa', 'Desa Contoh') }}, {{ now()->translatedFormat('d F Y') }}</p>
                                    <p>Kepala {{ pengaturan('nama_desa', 'Desa') }}</p>
                                    <div class="h-12 flex items-center justify-center text-[10px] font-sans text-ink-soft">[TTD Kepala Desa]</div>
                                    <p class="font-bold underline">Nama Kepala Desa</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
                @error('templateHtml') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror

                <div class="mt-4 pt-3 border-t border-primary/[0.06] flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                        <input type="checkbox" wire:model="aktif" class="rounded border-primary/30 text-primary focus:ring-primary/30">
                        <span>Jenis surat aktif dibuka untuk pemohon</span>
                    </label>
                    <span class="text-xs text-ink-soft font-sans">Perubahan tersinkron otomatis ke pratinjau DomPDF.</span>
                </div>
            </x-card>
        </div>

        {{-- KOLOM KANAN: Pratinjau PDF REAL Asli Live DomPDF + Simulasi Ketikan Data --}}
        <div class="xl:col-span-5 xl:sticky xl:top-[92px] space-y-4">
            <x-card title="Pratinjau PDF Real (Live DomPDF)" subtitle="Hasil render PDF asli sesuai margin, font, kop surat, dan TTD kertas A4">
                <x-slot:actions>
                    <div class="flex items-center gap-2">
                        <template x-if="pdfBlobUrl">
                            <a :href="pdfBlobUrl" target="_blank" class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline">
                                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                <span>Tab Baru</span>
                            </a>
                        </template>
                    </div>
                </x-slot:actions>

                <div class="relative rounded-xl overflow-hidden ring-1 ring-primary/[0.12] bg-canvas">
                    <div x-show="previewLoading" x-cloak class="absolute inset-0 z-10 bg-white/75 backdrop-blur-sm flex flex-col items-center justify-center gap-2 text-xs font-semibold text-primary">
                        <span class="w-6 h-6 rounded-full border-2 border-primary/30 border-t-primary animate-spin"></span>
                        <span>Merender PDF asli DomPDF...</span>
                    </div>

                    <template x-if="previewError">
                        <div class="p-4 text-xs text-danger bg-danger/10" x-text="previewError"></div>
                    </template>

                    <iframe
                        x-show="pdfBlobUrl"
                        :src="pdfBlobUrl"
                        title="Pratinjau Live DomPDF"
                        class="w-full h-[540px] bg-white"
                    ></iframe>

                    <div x-show="!pdfBlobUrl && !previewError" class="h-[540px] flex items-center justify-center text-xs text-ink-soft">
                        Menyiapkan dokumen pratinjau PDF...
                    </div>
                </div>
            </x-card>

            {{-- Uji Simulasi Data langsung di Editor --}}
            <x-card title="Simulasi Uji Data Ketikan" subtitle="Ubah contoh data ini untuk mengetes hasil PDF asli sebelum disimpan">
                <div class="space-y-3 text-xs">
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block font-semibold text-ink mb-1">Nama Simulasi</label>
                            <input type="text" wire:model.live.debounce.350ms="samplePemohon.nama" @input="schedulePreview(450)" class="w-full h-9 px-3 rounded-full bg-white ring-1 ring-primary/[0.12] text-xs">
                        </div>
                        <div>
                            <label class="block font-semibold text-ink mb-1">NIK Simulasi</label>
                            <input type="text" wire:model.live.debounce.350ms="samplePemohon.nik" @input="schedulePreview(450)" class="w-full h-9 px-3 rounded-full bg-white ring-1 ring-primary/[0.12] text-xs font-mono">
                        </div>
                    </div>

                    @foreach ($formFields as $ff)
                        @if (filled($ff['key'] ?? null))
                            <div>
                                <label class="block font-semibold text-ink mb-1">{{ $ff['label'] ?? $ff['key'] }}</label>
                                <input
                                    type="text"
                                    wire:model.live.debounce.350ms="sampleIsian.{{ $ff['key'] }}"
                                    @input="schedulePreview(450)"
                                    class="w-full h-9 px-3 rounded-full bg-white ring-1 ring-primary/[0.12] text-xs"
                                >
                            </div>
                        @endif
                    @endforeach
                </div>
            </x-card>
        </div>
    </div>
</div>

@assets
    <style>
        .sigap-visual-editor p {
            margin: 0 0 0.65rem 0;
            text-align: justify;
        }
        .sigap-visual-editor table.sigap-kv-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0.5rem 0 0.9rem 0.75rem;
        }
        .sigap-visual-editor table.sigap-kv-table td {
            padding: 2px 4px;
            vertical-align: top;
        }
        .sigap-visual-editor td.sigap-kv-label {
            width: 34%;
        }
        .sigap-visual-editor td.sigap-kv-sep {
            width: 16px;
        }
        .sigap-visual-editor ul,
        .sigap-visual-editor ol {
            margin: 0.4rem 0 0.8rem 1.4rem;
            list-style: revert;
        }
    </style>

    <script>
        window.sigapDompdfStudio = function (config) {
            return {
                previewUrl: config.previewUrl,
                csrfToken: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || config.csrfToken,
                tokenLabels: config.tokenLabels || {},
                pdfBlobUrl: null,
                previewLoading: false,
                previewError: '',
                savedRange: null,
                debounceTimer: null,

                init() {
                    this.loadHtml(config.initialHtml || '');
                    this.$nextTick(() => {
                        if (window.lucide) window.lucide.createIcons();
                        this.refreshPreview();
                    });
                },

                escapeHtml(str) {
                    const div = document.createElement('div');
                    div.textContent = str;
                    return div.innerHTML;
                },

                resolveTokenLabel(tokenKey) {
                    if (this.tokenLabels[tokenKey]) return this.tokenLabels[tokenKey];
                    if (tokenKey.startsWith('isian:')) {
                        const fieldKey = tokenKey.slice(6);
                        const found = (this.$wire.formFields || []).find(f => f && f.key === fieldKey);
                        if (found && found.label) return found.label;
                        return fieldKey.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
                    }
                    return tokenKey;
                },

                tokensToVisualHtml(rawHtml) {
                    return (rawHtml || '').replace(/\[\[([a-z0-9_:-]+)\]\]/gi, (_, key) => {
                        const label = this.escapeHtml(this.resolveTokenLabel(key));
                        return `<span class="sigap-editor-chip inline-flex items-center px-2 py-0.5 mx-0.5 rounded-full bg-primary-light text-primary text-[11px] font-sans font-semibold ring-1 ring-primary/20 select-none" contenteditable="false" data-token="${this.escapeHtml(key)}">${label}</span>`;
                    });
                },

                loadHtml(rawHtml) {
                    const editor = this.$refs.visualEditor;
                    if (!editor) return;
                    editor.innerHTML = this.tokensToVisualHtml(rawHtml);
                },

                serializeEditor() {
                    const editor = this.$refs.visualEditor;
                    if (!editor) return '';
                    const clone = editor.cloneNode(true);
                    clone.querySelectorAll('[data-token]').forEach((el) => {
                        const key = el.getAttribute('data-token');
                        el.replaceWith(document.createTextNode(`[[${key}]]`));
                    });
                    return clone.innerHTML;
                },

                onEditorInput() {
                    const clean = this.serializeEditor();
                    this.$wire.set('templateHtml', clean, false);
                    this.schedulePreview(650);
                },

                saveSelection() {
                    const sel = window.getSelection();
                    if (sel && sel.rangeCount > 0 && this.$refs.visualEditor?.contains(sel.anchorNode)) {
                        this.savedRange = sel.getRangeAt(0).cloneRange();
                    }
                },

                execFmt(cmd) {
                    const editor = this.$refs.visualEditor;
                    if (!editor) return;
                    editor.focus();
                    if (this.savedRange) {
                        const sel = window.getSelection();
                        sel.removeAllRanges();
                        sel.addRange(this.savedRange);
                    }
                    document.execCommand(cmd, false, null);
                    this.onEditorInput();
                },

                insertChip(tokenKey, label) {
                    const editor = this.$refs.visualEditor;
                    if (!editor) return;
                    editor.focus();

                    const chip = document.createElement('span');
                    chip.className = 'sigap-editor-chip inline-flex items-center px-2 py-0.5 mx-0.5 rounded-full bg-primary-light text-primary text-[11px] font-sans font-semibold ring-1 ring-primary/20 select-none';
                    chip.setAttribute('contenteditable', 'false');
                    chip.setAttribute('data-token', tokenKey);
                    chip.textContent = label || this.resolveTokenLabel(tokenKey);

                    const sel = window.getSelection();
                    if (this.savedRange && editor.contains(this.savedRange.commonAncestorContainer)) {
                        sel.removeAllRanges();
                        sel.addRange(this.savedRange);
                    }

                    if (sel && sel.rangeCount > 0 && editor.contains(sel.getRangeAt(0).commonAncestorContainer)) {
                        const range = sel.getRangeAt(0);
                        range.deleteContents();
                        range.insertNode(chip);
                        const space = document.createTextNode('\u00A0');
                        chip.after(space);
                        range.setStartAfter(space);
                        range.collapse(true);
                        sel.removeAllRanges();
                        sel.addRange(range);
                    } else {
                        const p = document.createElement('p');
                        p.appendChild(chip);
                        editor.appendChild(p);
                    }

                    this.saveSelection();
                    this.onEditorInput();
                },

                insertKvRow() {
                    const editor = this.$refs.visualEditor;
                    if (!editor) return;
                    let table = editor.querySelector('table.sigap-kv-table');
                    if (!table) {
                        table = document.createElement('table');
                        table.className = 'sigap-kv-table';
                        table.innerHTML = '<tbody></tbody>';
                        editor.appendChild(table);
                    }
                    const tbody = table.querySelector('tbody') || table;
                    const tr = document.createElement('tr');
                    tr.innerHTML = '<td class="sigap-kv-label">Keterangan</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">Isi di sini</td>';
                    tbody.appendChild(tr);
                    this.onEditorInput();
                },

                schedulePreview(delay = 450) {
                    clearTimeout(this.debounceTimer);
                    this.debounceTimer = setTimeout(() => this.refreshPreview(), delay);
                },

                async refreshPreview() {
                    this.previewLoading = true;
                    this.previewError = '';

                    const html = this.serializeEditor();
                    this.$wire.set('templateHtml', html, false);

                    const payload = {
                        jenis_id: this.$wire.jenisId,
                        nama: this.$wire.nama,
                        kode_klasifikasi: this.$wire.kode_klasifikasi,
                        template_html: html,
                        template_settings: {
                            use_kop_desa: Boolean(this.$wire.useKopDesa),
                            use_header_judul: Boolean(this.$wire.useHeaderJudul),
                            use_biodata_table: Boolean(this.$wire.useBiodataTable),
                            use_ttd_kades: Boolean(this.$wire.useTtdKades),
                            use_ttd_pemohon: Boolean(this.$wire.useTtdPemohon),
                            paper_size: this.$wire.paperSize || 'a4',
                        },
                        form_fields: this.$wire.formFields || [],
                        sample_pemohon: this.$wire.samplePemohon || {},
                        sample_isian: this.$wire.sampleIsian || {},
                    };

                    try {
                        const liveCsrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || this.csrfToken;
                        const response = await fetch(this.previewUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/pdf',
                                'X-CSRF-TOKEN': liveCsrf,
                            },
                            body: JSON.stringify(payload),
                        });

                        if (!response.ok) {
                            throw new Error('Gagal menghasilkan pratinjau PDF DomPDF.');
                        }

                        const blob = await response.blob();
                        if (this.pdfBlobUrl) {
                            URL.revokeObjectURL(this.pdfBlobUrl);
                        }
                        this.pdfBlobUrl = URL.createObjectURL(blob);
                    } catch (err) {
                        this.previewError = err?.message || 'Terjadi kesalahan saat merender PDF.';
                    } finally {
                        this.previewLoading = false;
                    }
                },

                async submitStudio() {
                    const cleanHtml = this.serializeEditor();
                    await this.$wire.saveStudio(cleanHtml);
                },
            };
        };
    </script>
@endassets
