@extends('layouts.app')

@section('title', 'Laporan Kunjungan')

@section('content')
    @php
        $rentang = [
            'hari_ini' => ['label' => 'Hari ini', 'dari' => today()->toDateString(), 'sampai' => today()->toDateString()],
            'tujuh_hari' => ['label' => '7 hari', 'dari' => today()->subDays(6)->toDateString(), 'sampai' => today()->toDateString()],
            'bulan_ini' => ['label' => 'Bulan ini', 'dari' => today()->startOfMonth()->toDateString(), 'sampai' => today()->toDateString()],
            'bulan_lalu' => ['label' => 'Bulan lalu', 'dari' => today()->subMonthNoOverflow()->startOfMonth()->toDateString(), 'sampai' => today()->subMonthNoOverflow()->endOfMonth()->toDateString()],
        ];
        $periodeAktif = collect($rentang)->search(fn ($r) => $r['dari'] === $dari && $r['sampai'] === $sampai);
        $dariLabel = \Illuminate\Support\Carbon::parse($dari)->translatedFormat('d F Y');
        $sampaiLabel = \Illuminate\Support\Carbon::parse($sampai)->translatedFormat('d F Y');

        $totalPerHari = array_map(
            fn ($i) => ($grafikHarian['selesai'][$i] ?? 0) + ($grafikHarian['proses'][$i] ?? 0) + ($grafikHarian['batal'][$i] ?? 0),
            array_keys($grafikHarian['label'])
        );
        $totalPeriode = array_sum($totalPerHari);
        $hariAktif = count(array_filter($totalPerHari));
        $rataHarian = $hariAktif > 0 ? round($totalPeriode / $hariAktif, 1) : 0.0;
        $selesaiPeriode = array_sum($grafikHarian['selesai']);
        $prosesPeriode = array_sum($grafikHarian['proses']);
        $batalPeriode = array_sum($grafikHarian['batal']);
        $persenSelesai = $totalPeriode > 0 ? round(($selesaiPeriode / $totalPeriode) * 100, 1) : 0.0;
        $hariTerpadat = collect($grafikHarian['label'])
            ->map(fn ($label, $i) => ['label' => $label, 'jumlah' => $totalPerHari[$i]])
            ->filter(fn ($h) => $h['jumlah'] > 0)
            ->sortByDesc('jumlah')
            ->take(3)
            ->values();
        $statusDominan = $selesaiPeriode >= $prosesPeriode && $selesaiPeriode >= $batalPeriode
            ? 'Selesai'
            : ($prosesPeriode >= $batalPeriode ? 'Dalam proses' : 'Dibatalkan');
        $statusDominanJumlah = max($selesaiPeriode, $prosesPeriode, $batalPeriode);
    @endphp

    <x-page-header judul="Laporan Kunjungan" :deskripsi="'Periode '.$dariLabel.' - '.$sampaiLabel">
        <a href="{{ route('laporan.cetak', request()->except('page')) }}"
            class="inline-flex min-h-[42px] flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-[12.5px] font-semibold text-slate-600 transition-colors hover:bg-slate-50 sm:flex-none sm:px-4">
            <i data-lucide="printer" class="size-4 shrink-0"></i><span>Cetak / PDF</span>
        </a>
        <a href="{{ route('laporan.ekspor', request()->except('page')) }}"
            class="inline-flex min-h-[42px] flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-xl bg-teal-solid px-3.5 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-all hover:-translate-y-0.5 hover:bg-teal-deep sm:flex-none sm:px-4">
            <i data-lucide="download" class="size-4 shrink-0"></i><span>Ekspor CSV</span>
        </a>
    </x-page-header>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
        <form method="GET" action="{{ route('laporan.index') }}"
            class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:items-end lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1.1fr)_auto]">
            <div class="min-w-0">
                <label for="dari" class="mb-1.5 block text-[11px] font-semibold text-slate-500">Dari tanggal</label>
                <x-date-picker id="dari" name="dari" :value="$dari" range-end="#sampai" format="pendek" />
            </div>
            <div class="min-w-0">
                <label for="sampai" class="mb-1.5 block text-[11px] font-semibold text-slate-500">Sampai tanggal</label>
                <x-date-picker id="sampai" name="sampai" :value="$sampai" range-start="#dari" format="pendek" />
            </div>
            <div class="min-w-0">
                <label for="status" class="mb-1.5 block text-[11px] font-semibold text-slate-500">Status kunjungan</label>
                <select id="status" name="status"
                    class="h-[42px] w-full rounded-lg border border-slate-200 bg-white px-3.5 text-[13px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                    <option value="">Semua status</option>
                    @foreach (\App\Enums\StatusKunjungan::cases() as $s)
                        <option value="{{ $s->value }}" @selected($status === $s->value)>{{ $s->label() }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit"
                class="inline-flex h-[42px] w-full items-center justify-center gap-2 rounded-lg bg-teal-solid px-4 text-[12.5px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep lg:w-auto lg:px-5">
                <i data-lucide="filter" class="size-4 shrink-0"></i><span>Terapkan</span>
            </button>
        </form>

        <div class="mt-3.5 flex flex-col gap-2 border-t border-slate-100 pt-3 sm:flex-row sm:flex-wrap sm:items-center sm:gap-1.5">
            <span class="text-[10px] font-semibold uppercase tracking-[.08em] text-slate-400 sm:mr-1">Periode cepat</span>
            <div class="grid grid-cols-2 gap-1.5 sm:flex sm:flex-wrap sm:items-center">
                @foreach ($rentang as $kunci => $r)
                    <a href="{{ route('laporan.index', array_merge(request()->except(['page', 'dari', 'sampai']), ['dari' => $r['dari'], 'sampai' => $r['sampai']])) }}"
                        class="inline-flex min-h-[34px] items-center justify-center rounded-full px-3 py-1.5 text-[11px] font-semibold transition-colors {{ $periodeAktif === $kunci ? 'bg-teal-solid text-white shadow-sm' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">
                        {{ $r['label'] }}
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <div class="@container mt-4">
        <div class="grid grid-cols-2 gap-2.5 stagger sm:gap-3 @[600px]:grid-cols-3 @[1080px]:grid-cols-6">
            <x-stat-card icon="clipboard-list" label="Total kunjungan" :value="$ringkasan['total_kunjungan']" warna="teal" />
            <x-stat-card icon="check-circle-2" label="Kunjungan selesai" :value="$ringkasan['selesai']" warna="ungu" />
            <x-stat-card icon="x-circle" label="Dibatalkan" :value="$ringkasan['dibatalkan']" warna="merah" />
            <x-stat-card icon="users" label="Pasien unik" :value="$ringkasan['pasien_unik']" warna="biru" />
            <x-stat-card icon="clock" label="Rata-rata tunggu" :value="$ringkasan['rata_tunggu'] !== null ? $ringkasan['rata_tunggu'].' menit' : '-'" warna="amber" />
            <x-stat-card icon="stethoscope" label="Rata-rata konsultasi" :value="$ringkasan['rata_konsultasi'] !== null ? $ringkasan['rata_konsultasi'].' menit' : '-'" warna="teal" />
        </div>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1.55fr)_minmax(0,1fr)] xl:items-stretch">
        <section class="flex min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0">
                    <h2 class="text-[13px] font-semibold text-slate-800">Kunjungan per hari</h2>
                    <p class="mt-0.5 text-[10.5px] text-slate-400">Jumlah kunjungan bertumpuk menurut status akhir.</p>
                </div>
                <span class="max-w-full truncate rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-semibold text-slate-500 tabular-nums">{{ $dariLabel }} - {{ $sampaiLabel }}</span>
            </div>
            <div class="relative mt-4 h-[220px] w-full min-w-0 sm:h-[260px] xl:h-auto xl:min-h-[280px] xl:flex-1">
                <canvas data-grafik-laporan="harian" data-data="{{ json_encode($grafikHarian) }}"></canvas>
            </div>

            <div class="mt-4 border-t border-slate-100 pt-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-slate-400">Ringkasan periode</p>
                    <p class="text-[10.5px] text-slate-400 tabular-nums">{{ $hariAktif }} hari aktif dari {{ count($grafikHarian['label']) }} hari</p>
                </div>

                <div class="mt-2.5 grid grid-cols-3 gap-2">
                    <div class="min-w-0 rounded-lg bg-slate-50/80 px-2.5 py-2 sm:px-3">
                        <p class="truncate text-[10px] text-slate-400">Total</p>
                        <p class="mt-0.5 text-[14px] font-semibold leading-none text-slate-700 tabular-nums sm:text-[15px]">{{ number_format($totalPeriode, 0, ',', '.') }}</p>
                    </div>
                    <div class="min-w-0 rounded-lg bg-slate-50/80 px-2.5 py-2 sm:px-3">
                        <p class="truncate text-[10px] text-slate-400">Rata-rata/hari</p>
                        <p class="mt-0.5 text-[14px] font-semibold leading-none text-slate-700 tabular-nums sm:text-[15px]">{{ number_format($rataHarian, 1, ',', '.') }}</p>
                    </div>
                    <div class="min-w-0 rounded-lg bg-slate-50/80 px-2.5 py-2 sm:px-3">
                        <p class="truncate text-[10px] text-slate-400">Selesai</p>
                        <p class="mt-0.5 text-[14px] font-semibold leading-none text-slate-700 tabular-nums sm:text-[15px]">{{ number_format($persenSelesai, 1, ',', '.') }}%</p>
                    </div>
                </div>

                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-2.5">
                    <div class="min-w-0">
                        <p class="text-[10px] font-semibold uppercase tracking-[.06em] text-slate-400">Hari terpadat</p>
                        <div class="mt-1.5 space-y-1.5">
                            @forelse ($hariTerpadat as $hari)
                                <div class="flex items-center justify-between gap-2 rounded-md bg-white px-2.5 py-1.5 ring-1 ring-slate-100">
                                    <span class="flex min-w-0 items-center gap-1.5 truncate text-[11px] text-slate-600"><span class="size-1.5 shrink-0 rounded-full bg-teal-500"></span><span class="truncate">{{ $hari['label'] }}</span></span>
                                    <span class="shrink-0 text-[11px] font-semibold text-slate-700 tabular-nums">{{ number_format($hari['jumlah'], 0, ',', '.') }} kunjungan</span>
                                </div>
                            @empty
                                <p class="text-[11px] text-slate-400">Belum ada kunjungan pada periode ini.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="min-w-0">
                        <p class="text-[10px] font-semibold uppercase tracking-[.06em] text-slate-400">Status dominan</p>
                        <div class="mt-1.5 rounded-md bg-white px-3 py-2.5 ring-1 ring-slate-100">
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate text-[12px] font-semibold text-slate-700">{{ $statusDominan }}</span>
                                <span class="shrink-0 rounded-full bg-teal-50 px-2 py-0.5 text-[10px] font-semibold text-teal-700 tabular-nums">{{ number_format($statusDominanJumlah, 0, ',', '.') }} kunjungan</span>
                            </div>
                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-teal-solid" style="width: {{ $totalPeriode > 0 ? round(($statusDominanJumlah / $totalPeriode) * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="grid min-w-0 grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-1">
            <section class="flex min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <h2 class="text-[13px] font-semibold text-slate-800">Komposisi status</h2>
                <p class="mt-0.5 text-[10.5px] text-slate-400">Distribusi kunjungan berdasarkan status.</p>
                <div class="relative mt-3 h-[210px] w-full min-w-0 sm:h-[230px]">
                    <canvas data-grafik-laporan="komposisi" data-data="{{ json_encode($komposisiStatus) }}"></canvas>
                </div>
            </section>

            <section class="flex min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <h2 class="text-[13px] font-semibold text-slate-800">Diagnosa terbanyak</h2>
                <p class="mt-0.5 text-[10.5px] text-slate-400">Enam diagnosa yang paling sering dicatat.</p>
                @if (empty($diagnosaTerbanyak['label']))
                    <div class="mt-3 flex h-[185px] flex-1 items-center justify-center rounded-xl bg-slate-50/60 px-4 text-center text-[11.5px] text-slate-400 sm:h-[200px]">Belum ada diagnosa pada periode ini.</div>
                @else
                    <div class="relative mt-3 h-[190px] w-full min-w-0 flex-1 sm:h-[200px]">
                        <canvas data-grafik-laporan="diagnosa" data-data="{{ json_encode($diagnosaTerbanyak) }}"></canvas>
                    </div>
                @endif
            </section>
        </div>
    </div>

    <section class="mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3.5 sm:px-5">
            <div class="min-w-0">
                <h2 class="text-[13px] font-semibold text-slate-800">Rincian kunjungan</h2>
                <p class="mt-0.5 text-[10.5px] text-slate-400">Keluhan awal, diagnosa utama, waktu, dan status setiap kunjungan.</p>
            </div>
            <span class="shrink-0 rounded-full bg-teal-50 px-2.5 py-1 text-[10.5px] font-semibold text-teal-700 tabular-nums">{{ $kunjungan->total() }} data</span>
        </div>

        @if ($kunjungan->isEmpty())
            <x-empty-state icon="bar-chart-3" title="Tidak ada data" description="Tidak ada kunjungan pada rentang tanggal yang dipilih." />
        @else
            {{-- Tampilan Kartu Klinis untuk Mobile & Tablet (< lg): tanpa horizontal scroll --}}
            <div class="divide-y divide-slate-100 lg:hidden">
                @foreach ($kunjungan as $item)
                    @php $diagnosaUtama = $item->diagnosaUtama(); @endphp
                    <article class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex min-w-0 items-start gap-2.5">
                                <span class="mt-0.5 inline-flex shrink-0 rounded-md bg-teal-50 px-2 py-1 font-mono text-[11px] font-bold text-teal-700 tabular-nums">
                                    {{ $item->kodeAntrean() }}
                                </span>
                                <div class="min-w-0">
                                    <a href="{{ route('pasien.show', $item->pasien) }}"
                                        class="block truncate text-[13.5px] font-semibold text-slate-800 hover:text-teal-700 hover:underline">
                                        {{ $item->pasien?->nama_lengkap ?? '-' }}
                                    </a>
                                    <p class="mt-0.5 text-[11px] text-slate-400 tabular-nums">
                                        {{ $item->pasien?->nomor_rekam_medis ?: '-' }} · {{ $item->tanggal_kunjungan?->translatedFormat('j M Y') }}
                                    </p>
                                </div>
                            </div>
                            <div class="shrink-0">
                                <x-status-kunjungan :status="$item->status_kunjungan" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-2 rounded-xl bg-slate-50/80 p-3 text-[11.5px] sm:grid-cols-2">
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold uppercase tracking-[.06em] text-slate-400">Keluhan awal</p>
                                <p class="mt-0.5 leading-5 text-slate-600">{{ $item->keluhan_awal ? Str::limit($item->keluhan_awal, 80) : '-' }}</p>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold uppercase tracking-[.06em] text-slate-400">Diagnosa utama</p>
                                @if ($diagnosaUtama)
                                    <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                                        <span class="inline-block rounded bg-teal-50 px-1.5 py-0.5 font-mono text-[9.5px] font-semibold text-teal-700">{{ $diagnosaUtama->kode_diagnosa ?: '-' }}</span>
                                        <span class="leading-5 text-slate-700">{{ $diagnosaUtama->nama_diagnosa }}</span>
                                    </div>
                                @else
                                    <p class="mt-0.5 text-slate-400">-</p>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5 text-[11px] text-slate-500">
                            <span class="tabular-nums">
                                <span class="font-medium text-slate-600">Daftar {{ $item->dibuat_pada?->format('H:i') ?? '-' }}</span>
                                · {{ $item->dipanggil_pada ? 'Dipanggil '.$item->dipanggil_pada->format('H:i') : 'Belum dipanggil' }}
                            </span>
                            <span class="truncate text-slate-500">{{ $item->dokter?->pengguna?->nama_lengkap ?? '-' }}</span>
                        </div>

                        @if ($item->lewatHariBelumSelesai())
                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-[10px] font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">
                                Lewat Hari · Perlu Diselesaikan
                            </span>
                        @elseif ($item->status_kunjungan === \App\Enums\StatusKunjungan::Dibatalkan && $item->catatan_administratif)
                            <p class="text-[10.5px] leading-4 text-rose-600/90">
                                {{ $item->dibatalkanOtomatis() ? 'Otomatis · lewat tanggal' : Str::limit($item->catatan_administratif, 60) }}
                            </p>
                        @endif
                    </article>
                @endforeach
            </div>

            {{-- Tampilan Tabel Sortable untuk Laptop & Desktop (lg+) --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="w-full min-w-[920px] text-left">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/60 text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">
                            <x-sortable-th kunci="tanggal_kunjungan" label="Tanggal" />
                            <x-sortable-th kunci="nomor_antrean" label="Antrean" />
                            <th class="px-3.5 py-3 xl:px-5">Pasien</th>
                            <th class="px-3.5 py-3 xl:px-5">Keluhan awal</th>
                            <th class="px-3.5 py-3 xl:px-5">Diagnosa utama</th>
                            <x-sortable-th kunci="dibuat_pada" label="Waktu" />
                            <th class="px-3.5 py-3 xl:px-5">Dokter</th>
                            <x-sortable-th kunci="status_kunjungan" label="Status" />
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @foreach ($kunjungan as $item)
                            @php $diagnosaUtama = $item->diagnosaUtama(); @endphp
                            <tr class="transition-colors hover:bg-slate-50/60">
                                <td class="whitespace-nowrap px-3.5 py-3.5 text-[12px] text-slate-600 tabular-nums xl:px-5">{{ $item->tanggal_kunjungan?->translatedFormat('j M Y') }}</td>
                                <td class="whitespace-nowrap px-3.5 py-3.5 xl:px-5"><span class="rounded-md bg-teal-50 px-2 py-1 font-mono text-[11px] font-bold text-teal-700 tabular-nums">{{ $item->kodeAntrean() }}</span></td>
                                <td class="px-3.5 py-3.5 xl:px-5">
                                    <a href="{{ route('pasien.show', $item->pasien) }}" class="font-semibold text-slate-700 hover:text-teal-700 hover:underline">{{ $item->pasien?->nama_lengkap ?? '-' }}</a>
                                    <span class="mt-0.5 block text-[10px] text-slate-400 tabular-nums">{{ $item->pasien?->nomor_rekam_medis }}</span>
                                </td>
                                <td class="max-w-[200px] px-3.5 py-3.5 text-[11.5px] leading-5 text-slate-500 xl:max-w-[220px] xl:px-5">{{ $item->keluhan_awal ? Str::limit($item->keluhan_awal, 60) : '-' }}</td>
                                <td class="max-w-[200px] px-3.5 py-3.5 xl:max-w-[220px] xl:px-5">
                                    @if ($diagnosaUtama)
                                        <span class="inline-block rounded bg-teal-50 px-1.5 py-0.5 font-mono text-[9.5px] font-semibold text-teal-700">{{ $diagnosaUtama->kode_diagnosa ?: '-' }}</span>
                                        <span class="mt-0.5 block text-[11.5px] leading-5 text-slate-600">{{ $diagnosaUtama->nama_diagnosa }}</span>
                                    @else
                                        <span class="text-[11.5px] text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-3.5 py-3.5 tabular-nums xl:px-5">
                                    <span class="block text-[11.5px] font-medium text-slate-600">Daftar {{ $item->dibuat_pada?->format('H:i') ?? '-' }}</span>
                                    <span class="mt-0.5 block text-[10px] text-slate-400">{{ $item->dipanggil_pada ? 'Dipanggil '.$item->dipanggil_pada->format('H:i') : 'Belum dipanggil' }}</span>
                                </td>
                                <td class="whitespace-nowrap px-3.5 py-3.5 text-[12px] text-slate-500 xl:px-5">{{ $item->dokter?->pengguna?->nama_lengkap ?? '-' }}</td>
                                <td class="px-3.5 py-3.5 xl:px-5">
                                    <div class="flex flex-col items-start gap-1">
                                        <x-status-kunjungan :status="$item->status_kunjungan" />
                                        @if ($item->lewatHariBelumSelesai())
                                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">
                                                Lewat Hari · Perlu Diselesaikan
                                            </span>
                                        @elseif ($item->status_kunjungan === \App\Enums\StatusKunjungan::Dibatalkan && $item->catatan_administratif)
                                            <span class="max-w-[200px] truncate text-[10.5px] leading-4 text-rose-600/90" title="{{ $item->catatan_administratif }}">
                                                {{ $item->dibatalkanOtomatis() ? 'Otomatis · lewat tanggal' : Str::limit($item->catatan_administratif, 40) }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$kunjungan" />
        @endif
    </section>
@endsection
