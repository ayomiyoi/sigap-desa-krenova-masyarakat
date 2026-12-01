@php
    $existingBerkas = $existingBerkas ?? [];
@endphp

<x-card title="1. Data Diri Pemohon" subtitle="Terisi otomatis dari profil Anda; pastikan NIK (16 digit) dan alamat terisi lengkap">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-input label="Nama Lengkap" name="pemohon[nama]" :value="$prefillPemohon['nama']" required />
        <x-input label="NIK (16 Digit)" name="pemohon[nik]" :value="$prefillPemohon['nik']" placeholder="3301xxxxxxxxxxxx" maxlength="16" required />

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

<x-card title="2. Data Khusus {{ $jenis->nama }}" subtitle="Lengkapi keperluan serta data tambahan untuk keperluan surat">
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

<x-card title="3. Checklist &amp; Unggah Berkas Persyaratan" subtitle="Format berkas PDF, JPG, atau PNG dengan ukuran maksimal 5 MB per file">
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
                <div class="p-4 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] space-y-2.5">
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input
                            type="checkbox"
                            name="checklist[{{ $idx }}]"
                            value="1"
                            @checked(old("checklist.{$idx}") || $hasSavedFile)
                            @if ($syarat['wajib']) required @endif
                            class="mt-0.5 rounded border-primary/30 text-primary focus:ring-primary/30"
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
                        />
                        @error("berkas.{$idx}")
                            <p class="mt-1.5 text-xs text-danger font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-card>
