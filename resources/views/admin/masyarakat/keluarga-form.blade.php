@extends('layouts.admin')

@section('title', isset($keluarga) ? 'Edit KK — Admin SIGAP' : 'Tambah KK — Admin SIGAP')
@section('page-title', isset($keluarga) ? 'Edit Kartu Keluarga' : 'Tambah Kartu Keluarga')

@section('content')
    <div class="max-w-2xl" data-gsap="fade-up">
        <x-card title="{{ isset($keluarga) ? 'Perbarui Kartu Keluarga' : 'Kartu Keluarga Baru' }}">
            <form
                method="POST"
                action="{{ isset($keluarga) ? route('admin.masyarakat.keluarga.update', $keluarga) : route('admin.masyarakat.keluarga.store') }}"
                class="space-y-5"
            >
                @csrf
                @if (isset($keluarga)) @method('PUT') @endif

                <x-input label="Nomor KK (16 Digit)" name="no_kk" :value="isset($keluarga) ? $keluarga->no_kk : ''" required />

                <x-select label="Wilayah RT" name="rt_id">
                    <option value="">Pilih RT...</option>
                    @foreach ($rtList as $rt)
                        <option value="{{ $rt->id }}" @selected((string) old('rt_id', $keluarga->rt_id ?? '') === (string) $rt->id)>{{ $rt->nama }}</option>
                    @endforeach
                </x-select>

                <x-textarea label="Alamat Kartu Keluarga" name="alamat" rows="2" :value="$keluarga->alamat ?? ''" />

                <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                    <x-button :href="route('admin.masyarakat.index', ['tab' => 'keluarga'])" :navigate="true" variant="outline" size="md">Batal</x-button>
                    <x-button type="submit" variant="primary" size="md" icon="save">Simpan KK</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
