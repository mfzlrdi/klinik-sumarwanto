@extends('layouts.app')

@section('title', 'Edit Pengguna')

@section('content')
    <x-page-header judul="Edit Akun Petugas" deskripsi="Perbarui data akun {{ $akun->nama_lengkap }} beserta perannya." />

    @include('pengguna._form', ['akun' => $akun, 'peran' => $peran])
@endsection
