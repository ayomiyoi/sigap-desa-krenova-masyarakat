@extends('layouts.admin')

@section('title', isset($warga) ? 'Edit Warga — Admin SIGAP' : 'Tambah Warga — Admin SIGAP')
@section('page-title', isset($warga) ? 'Edit Data Warga' : 'Tambah Data Warga')

@section('content')
    <div class="max-w-3xl" data-gsap="fade-up">
        <x-card title="{{ isset($warga) ? 'Perbarui Data Penduduk' : 'Formulir Penduduk Baru' }}">
            <form
                method="POST"
                action="{{ isset($warga) ? route('admin.masyarakat.warga.update', $warga) : route('admin.masyarakat.warga.store') }}"
                class="space-y-5"
            >
                @csrf
                @if (isset($warga)) @method('PUT') @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-input label="NIK (16 Digit)" name="nik" :value="isset($warga) ? $warga->nik : ''" required />
                    <x-input label="Nama Lengkap" name="nama_lengkap" :value="$warga->nama_lengkap ?? ''" required />

                    <x-select label="Jenis Kelamin" name="jenis_kelamin" required>
                        <option value="L" @selected(old('jenis_kelamin', $warga->jenis_kelamin ?? 'L') === 'L')>Laki-laki</option>
                        <option value="P" @selected(old('jenis_kelamin', $warga->jenis_kelamin ?? '') === 'P')>Perempuan</option>
                    </x-select>

                    <x-input label="Tanggal Lahir" name="tanggal_lahir" type="date" :value="isset($warga) ? $warga->tanggal_lahir?->format('Y-m-d') : ''" required />
                    <x-input label="Tempat Lahir" name="tempat_lahir" :value="$warga->tempat_lahir ?? ''" />
                    <x-input label="Agama" name="agama" :value="$warga->agama ?? 'Islam'" />
                    <x-input label="Pekerjaan" name="pekerjaan" :value="$warga->pekerjaan ?? ''" />

                    <x-select label="Status Hubungan Keluarga" name="status_keluarga" required>
                        @foreach (['kepala_keluarga' => 'Kepala Keluarga', 'istri' => 'Istri', 'anak' => 'Anak', 'lainnya' => 'Lainnya'] as $k => $lbl)
                            <option value="{{ $k }}" @selected(old('status_keluarga', $warga->status_keluarga ?? 'kepala_keluarga') === $k)>{{ $lbl }}</option>
                        @endforeach
                    </x-select>

                    <x-select label="Wilayah RT" name="rt_id">
                        <option value="">Pilih RT...</option>
                        @foreach ($rtList as $rt)
                            <option value="{{ $rt->id }}" @selected((string) old('rt_id', $warga->rt_id ?? '') === (string) $rt->id)>{{ $rt->nama }}</option>
                        @endforeach
                    </x-select>

                    <x-select label="Kartu Keluarga" name="keluarga_id">
                        <option value="">Tanpa KK</option>
                        @foreach ($keluargaList as $kk)
                            <option value="{{ $kk->id }}" @selected((string) old('keluarga_id', $warga->keluarga_id ?? '') === (string) $kk->id)>{{ $kk->masked_no_kk }}</option>
                        @endforeach
                    </x-select>
                </div>

                <x-textarea label="Alamat Lengkap" name="alamat" rows="2" :value="$warga->alamat ?? ''" />

                <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                    <x-button :href="route('admin.masyarakat.index')" :navigate="true" variant="outline" size="md">Batal</x-button>
                    <x-button type="submit" variant="primary" size="md" icon="save">Simpan Data</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
