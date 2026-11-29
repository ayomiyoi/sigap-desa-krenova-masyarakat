@extends('layouts.admin')

@section('title', 'Tambah Wilayah (Studio Peta) — Admin SIGAP')
@section('page-title', 'Tambah Wilayah & Batas Peta')
@section('page-subtitle', 'Tentukan batas poligon melalui GPS, Template/Shapefile RT-RW, atau titik langsung di peta')

@section('content')
    @include('admin.wilayah._studio')
@endsection
