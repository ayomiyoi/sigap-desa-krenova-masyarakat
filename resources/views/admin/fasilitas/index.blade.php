@extends('layouts.admin')

@section('title', 'Fasilitas Desa — Admin SIGAP')
@section('page-title', 'Fasilitas Umum Desa')
@section('page-subtitle', 'Kelola sarana pendidikan, kesehatan, ibadah, olahraga, serta fasilitas umum desa')

@section('content')
    <div data-gsap="fade-up">
        <livewire:admin.fasilitas-table />
    </div>
@endsection
