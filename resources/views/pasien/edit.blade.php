@extends('layouts.app')

@section('title', 'Edit Pasien')

@section('content')
    <x-page-header judul="Edit Pasien" deskripsi="Perbarui biodata pasien {{ $pasien->nomor_rekam_medis }}." />

    @include('pasien._form', ['pasien' => $pasien])
@endsection
