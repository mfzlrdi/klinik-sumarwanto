@extends('layouts.app')

@section('title', 'Dashboard Dokter')
@include('dashboard.partials.font-inter')

@section('content')
<div class="dashboard-inter" data-page="dashboard">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[.1em] text-[#0f5c52]">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</p>
            <h1 class="mt-1.5 text-[27px] font-bold leading-tight tracking-[-0.025em] text-slate-900">{{ $sapaan }}, {{ $pengguna->nama_lengkap }}</h1>
            <p class="mt-1 text-sm text-slate-600">Pantau antrean konsultasi dan proses pemeriksaan pasien.</p>
        </div>
        <x-peran-switcher :pengguna="$pengguna" :peran-aktif="$peranAktif" />
    </div>

    <div class="mt-6 grid grid-cols-1 gap-3 stagger sm:grid-cols-2 xl:grid-cols-4">
        <x-dashboard.kpi-card icon="clipboard-list" watermark-icon="clock" title="Menunggu dipanggil" :value="$antreanMenunggu" theme="amber"
            :sparkline="$pasienHarian"
            :progress="$pasienHariIni > 0 ? (int) round($antreanMenunggu / $pasienHariIni * 100) : 0"
            :subtitle="$antreanMenunggu.' menunggu · '.$sedangKonsultasi.' sedang konsultasi'"
            :href="route('kunjungan.index', ['tanggal' => today()->format('Y-m-d'), 'status' => 'menunggu'])" />
        <x-dashboard.kpi-card icon="users" watermark-icon="users" title="Pasien hari ini" :value="$pasienHariIni" theme="sky"
            :delta="$deltaPasien" :sparkline="$pasienHarian"
            :subtitle="$selesaiHariIni.' selesai · '.$antreanMenunggu.' menunggu'"
            :href="route('kunjungan.index', ['tanggal' => today()->format('Y-m-d')])" />
        <x-dashboard.kpi-card icon="heart-pulse" watermark-icon="stethoscope" title="Sedang konsultasi" :value="$sedangKonsultasi" theme="teal"
            :progress="$persenKonsultasi" :subtitle="$persenKonsultasi.'% dari pasien hari ini'"
            :href="route('kunjungan.index', ['tanggal' => today()->format('Y-m-d'), 'status' => 'sedang_konsultasi'])" />
        <x-dashboard.kpi-card icon="check-circle-2" watermark-icon="check-circle-2" title="Selesai hari ini" :value="$selesaiHariIni" theme="violet"
            :delta="$deltaSelesai" :sparkline="$selesaiHarian"
            :progress="$persenSelesai" :subtitle="$persenSelesai.'% dari pasien hari ini'"
            :href="route('kunjungan.index', ['tanggal' => today()->format('Y-m-d'), 'status' => 'selesai'])" />
    </div>

    @include('dashboard.partials.ruang-periksa-dokter')

    <div class="mt-6 min-w-0 animate-rise">
        @include('dashboard.partials.grafik-area', ['grafikArea' => $grafikArea, 'tinggiCanvas' => 'h-[240px]'])
    </div>
</div>
@endsection
