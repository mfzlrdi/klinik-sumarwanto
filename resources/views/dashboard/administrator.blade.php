@extends('layouts.app')

@section('title', 'Dashboard Administrator')
@include('dashboard.partials.font-inter')

@section('content')
    <div class="dashboard-inter" data-page="dashboard">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[.12em] text-teal-600">
                    {{ now()->locale('id')->translatedFormat('l, j F Y') }}</p>
                <h1 class="mt-1.5 text-[27px] font-semibold tracking-[-.03em] text-slate-800">{{ $sapaan }},
                    {{ $pengguna->nama_lengkap }}</h1>
                <p class="mt-1 text-[12.5px] text-slate-500">Ringkasan operasional dan aktivitas sistem praktik.</p>
            </div>
            <x-peran-switcher :pengguna="$pengguna" :peran-aktif="$peranAktif" />
        </div>

        <div class="mt-6 grid grid-cols-1 gap-3 stagger sm:grid-cols-2 xl:grid-cols-4">
            <x-dashboard.kpi-card icon="users" watermark-icon="users" title="Total pasien" :value="$totalPasien" theme="sky"
                :delta="$deltaPasien" comparison="vs bulan lalu" :sparkline="$pasienHarian" :subtitle="$pasienBaruBulanIni . ' pasien baru bulan ini'" :href="route('pasien.index')" />
            <x-dashboard.kpi-card icon="clipboard-list" watermark-icon="calendar-check" title="Kunjungan hari ini"
                :value="$kunjunganHariIni" theme="teal" :delta="$deltaKunjungan" :sparkline="$kunjunganHarian" :subtitle="$kunjunganMenunggu . ' menunggu · ' . $kunjunganSelesaiHariIni . ' selesai'"
                :href="route('kunjungan.index', ['tanggal' => today()->format('Y-m-d')])" />
            <x-dashboard.kpi-card icon="user-cog" watermark-icon="shield-check" title="Total pengguna" :value="$totalPengguna"
                theme="amber" :delta="$deltaPengguna" comparison="vs bulan lalu" :sparkline="$penggunaHarian" :progress="$totalPengguna > 0 ? (int) round(($penggunaAktif / $totalPengguna) * 100) : 0"
                :subtitle="$penggunaDokter . ' dokter · ' . $penggunaResepsionis . ' resepsionis'" :href="route('pengguna.index')" />
            <x-dashboard.kpi-card icon="pill" watermark-icon="pill" title="Resep difinalisasi" :value="$resepHariIni"
                theme="violet" :delta="$deltaResep" :sparkline="$resepHarian" :subtitle="$resepTindakLanjut . ' menunggu tindak lanjut'" :href="route('resep.index', ['status' => 'difinalisasi'])" />
        </div>

        <div class="mt-6 space-y-4">
            {{-- Baris 1: Kunjungan praktik & Aktivitas terbaru --}}
            <div class="grid items-stretch gap-4 xl:grid-cols-[minmax(0,1.7fr)_minmax(280px,1fr)]">
                <div class="flex h-full min-w-0 flex-col animate-rise">
                    @include('dashboard.partials.grafik-area', ['grafikArea' => $grafikArea])
                </div>

                <section
                    class="dashboard-widget-card flex h-[420px] min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    <div class="flex shrink-0 items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div>
                            <h2 class="text-[13.5px] font-semibold text-slate-800">Aktivitas terbaru</h2>
                            <p class="mt-0.5 text-[11px] text-slate-400">Jejak perubahan penting sistem.</p>
                        </div>
                        <a href="{{ route('catatan-aktivitas.index') }}"
                            class="inline-flex items-center gap-1 text-[11.5px] font-semibold text-teal-700 hover:underline">Semua</a>
                    </div>

                    @if ($aktivitasTerbaru->isEmpty())
                        <div class="flex flex-1 items-center justify-center">
                            <x-empty-state icon="scroll-text" title="Belum ada aktivitas"
                                description="Aktivitas penting akan tercatat di sini." />
                        </div>
                    @else
                        <ul
                            class="dashboard-scrollbar min-h-0 flex-1 divide-y divide-slate-50 overflow-y-auto overscroll-contain">
                            @foreach ($aktivitasTerbaru as $aktivitas)
                                <li class="flex items-start gap-3 px-5 py-3">
                                    <span
                                        class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-teal-50 text-teal-600"><i
                                            data-lucide="history" class="size-4"></i></span>
                                    <span class="min-w-0 flex-1">
                                        <span
                                            class="block text-[12px] font-medium text-slate-700">{{ $aktivitas->jenis_aktivitas?->label() ?? '-' }}
                                            · <span
                                                class="text-slate-500">{{ \App\Services\PenyelesaiCatatanAktivitas::labelEntitas($aktivitas->nama_entitas) }}</span></span>
                                        <span
                                            class="mt-0.5 block text-[10.5px] text-slate-400">{{ $aktivitas->pengguna?->nama_lengkap ?? 'Sistem' }}
                                            · {{ $aktivitas->dibuat_pada?->diffForHumans() }}</span>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>

            {{-- Baris 2: Grafik Kunjungan & Stok obat perlu dipantau --}}
            <div class="grid items-stretch gap-4 xl:grid-cols-[minmax(0,1.7fr)_minmax(280px,1fr)]">
                <section class="dashboard-widget-card flex h-[420px] min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-[13.5px] font-semibold text-slate-800">Kunjungan</h2>
                            <p class="mt-0.5 text-[11px] text-slate-400" data-bar-deskripsi>Jumlah kunjungan selama 7 hari
                                terakhir.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <div class="inline-flex rounded-lg bg-slate-100 p-1" data-bar-periode-group role="group"
                                aria-label="Pilih rentang kunjungan">
                                <button type="button" data-bar-periode="7" aria-pressed="true"
                                    class="rounded-md bg-white px-2.5 py-1 text-[10.5px] font-semibold text-slate-800 shadow-sm transition-colors">7
                                    hari</button>
                                <button type="button" data-bar-periode="30" aria-pressed="false"
                                    class="rounded-md px-2.5 py-1 text-[10.5px] font-semibold text-slate-500 transition-colors hover:text-slate-700">30
                                    hari</button>
                                <button type="button" data-bar-periode="90" aria-pressed="false"
                                    class="rounded-md px-2.5 py-1 text-[10.5px] font-semibold text-slate-500 transition-colors hover:text-slate-700">3
                                    bulan</button>
                            </div>
                            <a href="{{ route('laporan.index') }}"
                                class="inline-flex shrink-0 items-center gap-1 text-[11.5px] font-semibold text-teal-700 hover:underline">Laporan
                                <i data-lucide="arrow-right" class="size-3.5"></i></a>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-end gap-x-4 gap-y-1">
                        <p class="text-[26px] font-bold leading-none tracking-tight text-slate-800" data-bar-total>
                            {{ $grafikKunjungan['tujuh']['total'] }}</p>
                        <p class="text-[11px] text-slate-400"><span class="font-semibold text-slate-600"
                                data-bar-rata>{{ $grafikKunjungan['tujuh']['rata'] }}</span> rata-rata/hari</p>
                    </div>

                    <div class="relative mt-3 min-h-0 w-full flex-1">
                        <canvas data-grafik-kunjungan class="h-full! w-full!"
                            data-tujuh="{{ json_encode($grafikKunjungan['tujuh']) }}"
                            data-tiga-puluh="{{ json_encode($grafikKunjungan['tigaPuluh']) }}"
                            data-sembilan-puluh="{{ json_encode($grafikKunjungan['sembilanPuluh']) }}"></canvas>
                    </div>
                </section>

                @include('dashboard.partials.stok-obat', [
                    'obatMenipis' => $obatMenipis,
                    'bolehKelolaStok' => true,
                ])
            </div>

            {{-- Baris 3: Tindak lanjut resep & Tim praktik hari ini (sejajar atas & bawah) --}}
            <div class="grid items-stretch gap-4 xl:grid-cols-[minmax(0,1.7fr)_minmax(280px,1fr)]">
                <div class="flex h-full min-w-0 flex-col animate-rise">
                    @include('dashboard.partials.tindak-lanjut-resep', [
                        'tindakLanjutResep' => $tindakLanjutResep,
                    ])
                </div>

                @include('dashboard.partials.tim-praktik', [
                    'timPraktik' => $timPraktik,
                    'bolehKelolaTim' => true,
                ])
            </div>
        </div>
    </div>
@endsection
