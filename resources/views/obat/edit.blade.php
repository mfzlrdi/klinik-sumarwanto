@extends('layouts.app')

@section('title', 'Edit Obat')

@section('content')
    <x-page-header judul="Edit Obat" deskripsi="Perbarui data obat {{ $obat->nama_obat }}." />

    @include('obat._form', ['obat' => $obat])
@endsection
