@extends('layouts.admin')

@section('title', 'Potensi Desa — Admin SIGAP')
@section('page-title', 'Potensi Desa')
@section('page-subtitle', 'Kelola direktori wisata, UMKM, pertanian, dan budaya lokal lengkap dengan koordinat lokasi')

@section('content')
    <div data-gsap="fade-up">
        <livewire:admin.potensi-table />
    </div>
@endsection
