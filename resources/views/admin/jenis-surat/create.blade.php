@extends('layouts.admin')

@section('title', 'Buat Template Jenis Surat — Admin SIGAP')
@section('page-title', 'Editor Visual DomPDF — Buat Surat Baru')
@section('page-subtitle', 'Unggah contoh PDF atau susun template surat visual tanpa kode dengan pratinjau PDF live')

@section('content')
    <div data-gsap="fade-up">
        <livewire:admin.jenis-surat-studio />
    </div>
@endsection
