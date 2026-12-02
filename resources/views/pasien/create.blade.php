@extends('layouts.app')

@section('title', 'Tambah Pasien')

@section('content')
    <x-page-header judul="Tambah Pasien" deskripsi="Daftarkan pasien baru ke dalam sistem." />

    @include('pasien._form', ['pasien' => null])
@endsection
