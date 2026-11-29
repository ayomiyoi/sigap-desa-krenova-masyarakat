@php
    $isEdit = isset($berita);
    $currentTipe = old('tipe', $isEdit ? $berita->tipe : 'berita');
    $publishedValue = old('published_at', ($isEdit && $berita->published_at) ? $berita->published_at->format('Y-m-d\TH:i') : '');
@endphp

<div class="space-y-5">
    <x-input label="Judul Konten" name="judul" :value="$berita->judul ?? null" placeholder="Judul berita, pengumuman, atau agenda desa" required />

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <x-select label="Jenis Konten" name="tipe" required>
            @foreach (['berita' => 'Berita', 'pengumuman' => 'Pengumuman', 'agenda' => 'Agenda'] as $val => $label)
                <option value="{{ $val }}" @selected($currentTipe === $val)>{{ $label }}</option>
            @endforeach
        </x-select>

        <x-input
            label="Waktu Publikasi (Opsional)"
            name="published_at"
            type="datetime-local"
            :value="$publishedValue"
            helper="Kosongkan untuk menyimpan sebagai draf."
        />
    </div>

    <div>
        <label for="foto" class="block text-xs font-semibold text-ink mb-1.5">Foto Sampul (Opsional)</label>
        @if ($isEdit && $berita->foto && \Illuminate\Support\Facades\Storage::disk('public')->exists($berita->foto))
            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($berita->foto) }}" alt="Sampul {{ $berita->judul }}" class="mb-2.5 max-h-36 rounded-2xl object-cover ring-1 ring-primary/[0.08]">
        @endif
        <input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:ring-1 file:ring-primary/15 file:text-xs file:font-semibold file:bg-primary-light/70 file:text-primary">
        @error('foto') <p class="mt-1 text-xs text-danger font-medium">{{ $message }}</p> @enderror
    </div>

    <x-textarea label="Ringkasan (Opsional)" name="ringkasan" rows="2" :value="$berita->ringkasan ?? null" placeholder="Ringkasan singkat yang tampil di halaman daftar..." />

    <x-textarea label="Isi Lengkap" name="isi" rows="8" :value="$berita->isi ?? null" placeholder="Tulis isi informasi desa secara lengkap dan jelas..." required />
</div>
