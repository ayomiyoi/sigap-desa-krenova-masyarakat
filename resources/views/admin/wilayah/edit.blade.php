@extends('layouts.admin')

@section('title', 'Edit Wilayah (Studio Peta) — Admin SIGAP')
@section('page-title', 'Edit Wilayah & Batas Peta')
@section('page-subtitle', $wilayah->nama)

@section('content')
    @include('admin.wilayah._studio', ['wilayah' => $wilayah])
@endsection
