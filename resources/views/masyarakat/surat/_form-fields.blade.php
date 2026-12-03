@php
    $existingBerkas = $existingBerkas ?? [];
@endphp

<x-card id="bagian-data-diri" class="scroll-mt-36" title="1. Data Diri Pemohon" subtitle="Terisi otomatis dari profil Anda; pastikan NIK (16 digit) dan alamat terisi lengkap">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-input label="Nama Lengkap" name="pemohon[nama]" :value="$prefillPemohon['nama']" required />
        <div class="space-y-1.5">
            <x-input label="NIK (16 Digit)" name="pemohon[nik]" :value="$prefillPemohon['nik']" placeholder="3301xxxxxxxxxxxx" maxlength="16" inputmode="numeric" helper="Masukkan NIK terdaftar untuk mengisi data diri otomatis." required />
            <p id="sigap-nik-status" class="hidden text-[11px] font-medium text-ink-soft" role="status" aria-live="polite"></p>
        </div>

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
        <x-input label="Alamat Lengkap" name="pemohon[alamat]" :value="$prefillPemohon['alamat']" placeholder="Jl. Melati No. 5" required />
    </div>
</x-card>

<x-card id="bagian-data-khusus" class="scroll-mt-36" title="2. Data Khusus {{ $jenis->nama }}" subtitle="Lengkapi keperluan serta data tambahan untuk keperluan surat">
    <div class="space-y-4">
        @foreach ($formFields as $field)
            @php
                $fKey = $field['key'];
                $fName = "isian[{$fKey}]";
                $fDot = "isian.{$fKey}";
                $fRequired = (bool) ($field['required'] ?? true);
                $fVal = old($fDot, $existingIsian[$fKey] ?? null);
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
</x-card>

<x-card id="bagian-berkas" class="scroll-mt-36" title="3. Checklist &amp; Unggah Berkas Persyaratan" subtitle="Format berkas PDF, JPG, atau PNG dengan ukuran maksimal 5 MB per file">
    @if (count($persyaratanList) === 0)
        <p class="text-xs text-ink-soft">Jenis surat ini tidak memerlukan unggahan dokumen tambahan.</p>
    @else
        @error('checklist')
            <div class="mb-3 p-3 rounded-xl bg-danger/10 text-xs text-danger font-medium">{{ $message }}</div>
        @enderror
        @error('berkas')
            <div class="mb-3 p-3 rounded-xl bg-danger/10 text-xs text-danger font-medium">{{ $message }}</div>
        @enderror

        <div class="space-y-4">
            @foreach ($persyaratanList as $syarat)
                @php
                    $idx = $syarat['index'];
                    $savedFile = $existingBerkas[$idx] ?? null;
                    $hasSavedFile = is_array($savedFile) && filled($savedFile['path'] ?? null);
                    $needRequired = $syarat['wajib'] && ! $hasSavedFile;
                @endphp
                <div
                    class="p-4 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] space-y-2.5 transition-all duration-200"
                    data-berkas-row
                >
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input
                            type="checkbox"
                            name="checklist[{{ $idx }}]"
                            value="1"
                            @checked(old("checklist.{$idx}") || $hasSavedFile)
                            @if ($syarat['wajib']) required @endif
                            class="mt-0.5 rounded border-primary/30 text-primary focus:ring-primary/30"
                            data-berkas-check
                        >
                        <span class="text-sm font-semibold text-ink">
                            {{ $syarat['nama'] }}
                            @if ($syarat['wajib'])
                                <span class="text-danger">*</span>
                            @endif
                        </span>
                    </label>

                    @error("checklist.{$idx}")
                        <p class="text-xs text-danger font-medium">{{ $message }}</p>
                    @enderror

                    <div>
                        <label for="berkas_{{ $idx }}" class="block text-xs text-ink-soft mb-1.5">
                            @if ($hasSavedFile)
                                Berkas tersimpan: <strong class="text-ink">{{ $savedFile['original_name'] ?? 'Dokumen' }}</strong> (unggah baru jika ingin mengganti)
                            @else
                                Unggah {{ $syarat['nama'] }} (PDF/JPG/PNG, maks. 5 MB)
                            @endif
                        </label>
                        <input
                            id="berkas_{{ $idx }}"
                            name="berkas[{{ $idx }}]"
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                            @if ($needRequired) required @endif
                            class="w-full text-sm text-ink file:mr-4 file:rounded-full file:border-0 file:bg-primary-light/80 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-primary hover:file:bg-primary-light"
                            data-berkas-input
                        />

                        <div data-berkas-status class="hidden items-center gap-2.5 mt-2 rounded-xl bg-white/85 px-3 py-2 ring-1 ring-success/20">
                            <img data-berkas-thumb alt="" class="hidden w-10 h-10 rounded-lg object-cover ring-1 ring-primary/10">
                            <div class="min-w-0 flex-1">
                                <p data-berkas-name class="truncate text-[11px] font-semibold text-ink"></p>
                                <p data-berkas-meta class="text-[10px] text-ink-soft"></p>
                            </div>
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-success shrink-0"></i>
                        </div>

                        @error("berkas.{$idx}")
                            <p class="mt-1.5 text-xs text-danger font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-card>

@php
    $butuhTtdPemohon = (bool) ($jenis->effectiveTemplateSettings()['use_ttd_pemohon'] ?? false);
    $ttdTersimpan = filled($existingIsian['_ttd_pemohon']['path'] ?? null);
@endphp

@if ($butuhTtdPemohon)
    <x-card id="bagian-ttd" class="scroll-mt-36" title="Tanda Tangan Pemohon" subtitle="Buat tanda tangan langsung dengan mouse atau layar sentuh sebelum mengirim pengajuan">
        <div class="space-y-3">
            @if ($ttdTersimpan)
                <p class="text-[11px] text-ink-soft rounded-xl bg-primary-softer/70 px-3 py-2 ring-1 ring-primary/[0.08]">
                    Tanda tangan sebelumnya tersimpan. Buat tanda tangan baru di bawah ini untuk menggantinya, atau biarkan kosong untuk memakai tanda tangan tersimpan.
                </p>
            @endif

            <div>
                <label for="sigap-ttd-canvas" class="block text-xs font-semibold text-ink mb-1.5">
                    Area Tanda Tangan <span class="text-danger">*</span>
                </label>
                <div class="relative">
                    <canvas
                        id="sigap-ttd-canvas"
                        width="1000"
                        height="360"
                        class="w-full h-40 sm:h-44 rounded-xl bg-white ring-1 ring-primary/[0.12] touch-none cursor-crosshair"
                        role="img"
                        aria-label="Area menggambar tanda tangan pemohon"
                    ></canvas>
                    <span id="sigap-ttd-hint" class="pointer-events-none absolute inset-0 flex items-center justify-center text-[11px] text-ink-muted">
                        Goreskan tanda tangan Anda di sini
                    </span>
                </div>
            </div>

            <input type="hidden" name="ttd_pemohon" id="sigap-ttd-value" value="{{ old('ttd_pemohon') }}">

            <div class="flex flex-wrap items-center justify-between gap-2.5">
                <p class="text-[11px] text-ink-soft">Tanda tangan disimpan privat bersama pengajuan dan hanya dipakai pada dokumen surat ini.</p>
                <button
                    type="button"
                    id="sigap-ttd-clear"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-white text-xs font-semibold text-ink ring-1 ring-primary/15 hover:text-danger hover:bg-danger/10 cursor-pointer transition-colors"
                >
                    <i data-lucide="eraser" class="w-3.5 h-3.5"></i>
                    <span>Hapus &amp; Ulangi</span>
                </button>
            </div>

            @error('ttd_pemohon')
                <p class="text-xs text-danger font-medium">{{ $message }}</p>
            @enderror
        </div>
    </x-card>
@endif

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => initMasyarakatTtd());
        document.addEventListener('livewire:navigated', () => initMasyarakatTtd());

        function initMasyarakatTtd() {
            const canvas = document.getElementById('sigap-ttd-canvas');
            const hidden = document.getElementById('sigap-ttd-value');
            const clearBtn = document.getElementById('sigap-ttd-clear');
            const hint = document.getElementById('sigap-ttd-hint');
            if (!canvas || !hidden || canvas.dataset.ttdBound) return;
            canvas.dataset.ttdBound = '1';

            const ctx = canvas.getContext('2d');
            if (!ctx) return;

            ctx.lineWidth = 3;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.strokeStyle = '#0F1A14';

            let drawing = false;
            let hasInk = false;
            let last = null;

            const toggleHint = () => {
                if (hint) hint.classList.toggle('hidden', hasInk);
            };

            const point = (event) => {
                const rect = canvas.getBoundingClientRect();
                return {
                    x: (event.clientX - rect.left) * (canvas.width / rect.width),
                    y: (event.clientY - rect.top) * (canvas.height / rect.height),
                };
            };

            const store = () => {
                if (!hasInk) {
                    hidden.value = '';
                    return;
                }
                hidden.value = canvas.toDataURL('image/png');
            };

            canvas.addEventListener('pointerdown', (event) => {
                event.preventDefault();
                drawing = true;
                last = point(event);
                hasInk = true;
                toggleHint();
                ctx.beginPath();
                ctx.moveTo(last.x, last.y);
                canvas.setPointerCapture?.(event.pointerId);
            });

            canvas.addEventListener('pointermove', (event) => {
                if (!drawing) return;
                event.preventDefault();
                const current = point(event);
                ctx.lineTo(current.x, current.y);
                ctx.stroke();
                last = current;
            });

            const finish = () => {
                if (!drawing) return;
                drawing = false;
                ctx.closePath();
                store();
            };

            canvas.addEventListener('pointerup', finish);
            canvas.addEventListener('pointercancel', finish);
            canvas.addEventListener('pointerleave', finish);

            const clear = () => {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                hasInk = false;
                drawing = false;
                hidden.value = '';
                toggleHint();
            };

            if (clearBtn) clearBtn.addEventListener('click', clear);
        }

        document.addEventListener('DOMContentLoaded', () => initMasyarakatNikAutofill());
        document.addEventListener('livewire:navigated', () => initMasyarakatNikAutofill());

        function initMasyarakatNikAutofill() {
            const form = document.getElementById('sigap-masyarakat-surat-form');
            const nikInput = form?.querySelector('input[name="pemohon[nik]"]');
            const statusEl = document.getElementById('sigap-nik-status');
            if (!form || !nikInput || nikInput.dataset.autofillBound) return;
            nikInput.dataset.autofillBound = '1';

            const lookupUrl = @json(route('masyarakat.nik.lookup'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
            let timer = null;
            let controller = null;

            const showStatus = (message, tone = 'muted') => {
                if (!statusEl) return;
                statusEl.textContent = message;
                statusEl.classList.remove('hidden', 'text-ink-soft', 'text-success', 'text-danger');
                statusEl.classList.add(tone === 'success' ? 'text-success' : (tone === 'error' ? 'text-danger' : 'text-ink-soft'));
            };

            const setValue = (selector, value) => {
                if (value === null || value === undefined || value === '') return;
                const el = form.querySelector(selector);
                if (!el) return;
                el.value = String(value);
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            };

            const lookup = async () => {
                const nik = nikInput.value.replace(/\D+/g, '');
                if (nik.length !== 16) {
                    if (statusEl) statusEl.classList.add('hidden');
                    return;
                }

                if (controller) controller.abort();
                controller = new AbortController();
                showStatus('Mencari data NIK...');

                try {
                    const response = await fetch(lookupUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ nik }),
                        signal: controller.signal,
                    });

                    if (!response.ok) throw new Error('lookup gagal');
                    const result = await response.json();

                    if (!result.found) {
                        showStatus(result.message || 'NIK belum terdaftar. Lengkapi data secara manual.', 'error');
                        return;
                    }

                    const data = result.data || {};
                    setValue('input[name="pemohon[nama]"]', data.nama);
                    setValue('input[name="pemohon[tempat_lahir]"]', data.tempat_lahir);
                    setValue('input[name="pemohon[tanggal_lahir]"]', data.tanggal_lahir);
                    setValue('select[name="pemohon[jenis_kelamin]"]', data.jenis_kelamin);
                    setValue('input[name="pemohon[agama]"]', data.agama);
                    setValue('input[name="pemohon[pekerjaan]"]', data.pekerjaan);
                    setValue('input[name="pemohon[alamat]"]', data.alamat);
                    setValue('select[name="rt_id"]', data.rt_id);

                    showStatus(
                        'Data diri terisi dari NIK terdaftar' + (data.rt_nama ? ` (${data.rt_nama})` : '') + '. Periksa kembali sebelum mengirim.',
                        'success'
                    );
                } catch (error) {
                    if (error?.name === 'AbortError') return;
                    showStatus('Gagal memeriksa NIK. Periksa koneksi lalu coba lagi.', 'error');
                }
            };

            nikInput.addEventListener('input', () => {
                const digits = nikInput.value.replace(/\D+/g, '').slice(0, 16);
                if (digits !== nikInput.value) nikInput.value = digits;
                clearTimeout(timer);
                if (digits.length !== 16) {
                    if (statusEl) statusEl.classList.add('hidden');
                    return;
                }
                timer = setTimeout(lookup, 500);
            });

            nikInput.addEventListener('blur', () => {
                clearTimeout(timer);
                if (nikInput.value.replace(/\D+/g, '').length === 16) lookup();
            });
        }

        document.addEventListener('DOMContentLoaded', () => initMasyarakatBerkasUpload());
        document.addEventListener('livewire:navigated', () => initMasyarakatBerkasUpload());

        function initMasyarakatBerkasUpload() {
            const formatSize = (bytes) => {
                if (bytes < 1024) return `${bytes} B`;
                if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`;
                return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
            };

            document.querySelectorAll('[data-berkas-row]').forEach((row) => {
                if (row.dataset.uploadBound) return;
                row.dataset.uploadBound = '1';

                const input = row.querySelector('[data-berkas-input]');
                const status = row.querySelector('[data-berkas-status]');
                const nameEl = row.querySelector('[data-berkas-name]');
                const metaEl = row.querySelector('[data-berkas-meta]');
                const thumb = row.querySelector('[data-berkas-thumb]');
                const check = row.querySelector('[data-berkas-check]');
                if (!input || !status || !nameEl || !metaEl) return;

                const resetThumb = () => {
                    if (!thumb) return;
                    if (thumb.dataset.url) {
                        URL.revokeObjectURL(thumb.dataset.url);
                        delete thumb.dataset.url;
                    }
                    thumb.removeAttribute('src');
                    thumb.classList.add('hidden');
                };

                const showStatus = (file) => {
                    if (!file) {
                        status.classList.add('hidden');
                        status.classList.remove('flex');
                        row.classList.remove('ring-success/40', 'ring-danger/40');
                        resetThumb();
                        return;
                    }

                    const tooBig = file.size > 5 * 1024 * 1024;
                    status.classList.remove('hidden');
                    status.classList.add('flex');
                    nameEl.textContent = file.name;
                    nameEl.classList.toggle('text-danger', tooBig);
                    metaEl.textContent = tooBig
                        ? 'Ukuran melebihi 5 MB. Pilih berkas lain.'
                        : `${formatSize(file.size)} · siap diunggah`;
                    metaEl.classList.toggle('text-danger', tooBig);
                    status.classList.toggle('ring-danger/25', tooBig);
                    status.classList.toggle('ring-success/20', !tooBig);
                    row.classList.toggle('ring-danger/40', tooBig);
                    row.classList.toggle('ring-success/40', !tooBig);
                    resetThumb();

                    if (tooBig) {
                        input.value = '';
                        if (check) check.checked = false;
                        return;
                    }

                    if (check) check.checked = true;

                    if (thumb && file.type.startsWith('image/')) {
                        const url = URL.createObjectURL(file);
                        thumb.dataset.url = url;
                        thumb.src = url;
                        thumb.classList.remove('hidden');
                    }
                };

                input.addEventListener('change', () => showStatus(input.files && input.files[0]));

                ['dragenter', 'dragover'].forEach((eventName) => {
                    row.addEventListener(eventName, (event) => {
                        event.preventDefault();
                        row.classList.add('ring-primary/40', 'bg-primary-light/40');
                    });
                });

                ['dragleave', 'dragend'].forEach((eventName) => {
                    row.addEventListener(eventName, () => {
                        row.classList.remove('ring-primary/40', 'bg-primary-light/40');
                    });
                });

                row.addEventListener('drop', (event) => {
                    event.preventDefault();
                    row.classList.remove('ring-primary/40', 'bg-primary-light/40');
                    const file = event.dataTransfer?.files?.[0];
                    if (!file) return;

                    try {
                        const transfer = new DataTransfer();
                        transfer.items.add(file);
                        input.files = transfer.files;
                    } catch (_) {
                        return;
                    }

                    showStatus(file);
                });
            });
        }
    </script>
@endpush
