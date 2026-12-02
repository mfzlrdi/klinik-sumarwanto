@extends('layouts.app')

@section('title', 'Tambah Obat')

@section('content')
    <x-page-header judul="Tambah Obat" deskripsi="Tambahkan obat baru ke katalog." />

    @include('obat._form')
@endsection
