@extends('layouts.app')

@section('title', 'Tiket Antrean')

@section('content')
    @php
        $pengaturan = $pengaturanSistem ?? [];
        $namaPraktik = $pengaturan['nama_praktik'] ?? 'Praktik Dokter Umum dr. Sumarwanto';
        $logoIkon = $pengaturan['logo_ikon'] ?? 'activity';
        $antreanDiDepan = $antreanDiDepan ?? 0;
    @endphp

    <div class="no-print">
        <x-page-header judul="Tiket Antrean" deskripsi="Cetak tiket dan serahkan kepada pasien.">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('kunjungan.create') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3.5 py-2 text-[12px] font-semibold text-slate-600 transition-colors hover:bg-slate-50"><i data-lucide="user-plus" class="size-4"></i>Daftarkan Pasien Lain</a>
                <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 rounded-lg bg-teal-solid px-3.5 py-2 text-[12px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep"><i data-lucide="printer" class="size-4"></i>Cetak Tiket</button>
            </div>
        </x-page-header>
    </div>

    <div class="tiket-cetak mx-auto w-full max-w-[360px] overflow-hidden rounded-2xl border-2 border-dashed border-slate-300 bg-white shadow-[0_14px_40px_rgba(15,40,35,.10)]">
        <div class="px-6 py-6 text-center">
            <span class="mx-auto flex size-10 items-center justify-center rounded-xl bg-teal-solid text-teal-50">
                <x-logo-ikon :ikon="$logoIkon" kelas="size-5" />
            </span>
            <p class="mt-2 text-[10px] font-semibold uppercase tracking-[.18em] text-teal-700">Tiket Antrean</p>
            <p class="mt-0.5 text-[13px] font-bold leading-tight text-slate-800">{{ $namaPraktik }}</p>
        </div>

        <div class="border-t border-dashed border-slate-300"></div>

        <div class="px-6 py-5 text-center">
            <p class="text-[11px] font-semibold uppercase tracking-[.14em] text-slate-600">Nomor antrean</p>
            <p class="mt-1 text-[52px] font-black leading-none tracking-tighter text-[#0f5c52] tabular-nums">{{ $kunjungan->kodeAntrean() }}</p>
            <p class="mt-3 text-[13px] font-semibold text-slate-900">{{ $kunjungan->pasien->nama_lengkap }}</p>
            <p class="mt-0.5 font-mono text-xs text-slate-600 tabular-nums">{{ $kunjungan->pasien->nomor_rekam_medis }}</p>
        </div>

        <div class="border-t border-dashed border-slate-300"></div>

        <div class="px-6 py-4">
            <dl class="space-y-2 text-xs">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-slate-600">Tanggal</dt>
                    <dd class="font-semibold text-slate-900 tabular-nums">{{ $kunjungan->tanggal_kunjungan->translatedFormat('j F Y') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-slate-600">Waktu daftar</dt>
                    <dd class="font-semibold text-slate-900 tabular-nums">{{ $kunjungan->dibuat_pada?->format('H:i') }} WIB</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-slate-600">Antrean di depan</dt>
                    <dd class="font-semibold text-slate-900 tabular-nums">{{ $antreanDiDepan }} pasien</dd>
                </div>
            </dl>
        </div>

        <div class="border-t border-dashed border-slate-300"></div>

        <div class="px-6 py-4 text-center text-xs leading-5 text-slate-700">
            Mohon menunggu hingga nomor Anda dipanggil. Simpan tiket ini selama berada di praktik.
        </div>

        <div class="border-t border-dashed border-slate-300"></div>

        <div class="px-6 py-3 text-center text-[11px] text-slate-600 tabular-nums">
            {{ now()->translatedFormat('j F Y H:i') }} · Sistem Informasi Praktik Dokter
        </div>
    </div>

    <style>
        @media print {
            .app-shell main { padding: 0 !important; }
            .konten-utama { padding-left: 0 !important; }
            body { background: #fff; }
            .no-print { display: none !important; }
            .tiket-cetak {
                width: 80mm;
                max-width: 80mm;
                margin: 0 auto;
                border: 0;
                border-radius: 0;
                box-shadow: none;
            }
            .tiket-cetak .border-dashed { border-color: #000 !important; }
            @page { size: 80mm auto; margin: 4mm; }
        }
    </style>
@endsection
