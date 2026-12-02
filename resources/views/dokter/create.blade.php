@extends('layouts.app')

@section('title', 'Tambah Dokter')

@section('content')
    <x-page-header judul="Tambah Dokter" deskripsi="Hubungkan akun pengguna berperan dokter dengan profil profesi." />

    @include('dokter._form')
@endsection
