@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Alamat & Wilayah — SIGAP')
@section('page-title', 'Alamat & Wilayah RT/RW')
@section('page-subtitle', 'Alamat lengkap dan default wilayah RT untuk pelaporan')

@section('content')
    <div class="max-w-3xl space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button :href="route('masyarakat.dashboard')" :navigate="true" variant="outline" size="md" icon="arrow-left">
                Dashboard
            </x-button>
        </div>

        <form method="POST" action="{{ route('masyarakat.profil.alamat.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <x-card title="Alamat Lengkap" subtitle="Alamat domisili untuk keperluan pengantar, domisili, dan pelaporan">
                <x-textarea label="Alamat Lengkap" name="alamat" rows="3" :value="$warga?->alamat" required />
            </x-card>

            <x-card title="Wilayah RT / RW" subtitle="Default RT tujuan laporan yang ditindaklanjuti">
                <x-select label="Wilayah RT" name="rt_id" required>
                    <option value="">Pilih RT...</option>
                    @foreach ($rtList as $rt)
                        <option value="{{ $rt->id }}" @selected((string) old('rt_id', $user->rt_id) === (string) $rt->id)>{{ $rt->nama }}{{ $rt->parent ? ' (RW '.$rt->parent->nama.')' : '' }}</option>
                    @endforeach
                </x-select>
            </x-card>

            <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                <x-button :href="route('masyarakat.dashboard')" :navigate="true" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" variant="primary" size="md" icon="save">Simpan Alamat</x-button>
            </div>
        </form>
    </div>
@endsection
