@extends('layouts.admin')

@section('title', 'Edit Template DomPDF — ' . $jenis->nama)
@section('page-title', 'Editor Visual DomPDF — ' . $jenis->nama)
@section('page-subtitle', 'Ubah naskah surat, kolom formulir pemohon, dan tata letak PDF secara visual & live')

@section('content')
    <div data-gsap="fade-up">
        <livewire:admin.jenis-surat-studio :jenis="$jenis" />
    </div>
@endsection
