@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('content')
    <x-page-header judul="Tambah Akun Petugas" deskripsi="Satu akun dapat memiliki lebih dari satu peran. Peran menentukan menu dan aksi yang tersedia." />

    @include('pengguna._form', ['akun' => null, 'peran' => $peran])
@endsection
