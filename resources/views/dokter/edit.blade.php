@extends('layouts.app')

@section('title', 'Edit Dokter')

@section('content')
    <x-page-header judul="Edit Dokter" deskripsi="Perbarui profil {{ $dokter->pengguna?->nama_lengkap }}." />

    @include('dokter._form', ['dokter' => $dokter])
@endsection
