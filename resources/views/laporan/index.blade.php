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
        <a href="{{ route('laporan.cetak', request()->except('page')) }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[12.5px] font-semibold text-slate-600 transition-colors hover:bg-slate-50">
            <i data-lucide="printer" class="size-4"></i>Cetak / PDF
        </a>
        <a href="{{ route('laporan.ekspor', request()->except('page')) }}" class="inline-flex items-center gap-2 rounded-xl bg-teal-solid px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-all hover:-translate-y-0.5 hover:bg-teal-deep">
            <i data-lucide="download" class="size-4"></i>Ekspor CSV
        </a>
    </x-page-header>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
        <form method="GET" action="{{ route('laporan.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1.1fr)_auto] lg:items-end">
            <div>
                <label for="dari" class="mb-1.5 block text-[11px] font-semibold text-slate-500">Dari tanggal</label>
                <x-date-picker id="dari" name="dari" :value="$dari" range-end="#sampai" format="pendek" />
            </div>
            <div>
                <label for="sampai" class="mb-1.5 block text-[11px] font-semibold text-slate-500">Sampai tanggal</label>
                <x-date-picker id="sampai" name="sampai" :value="$sampai" range-start="#dari" format="pendek" />
            </div>
            <div>
                <label for="status" class="mb-1.5 block text-[11px] font-semibold text-slate-500">Status kunjungan</label>
                <select id="status" name="status" class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-[13px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                    <option value="">Semua status</option>
                    @foreach (\App\Enums\StatusKunjungan::cases() as $s)
                        <option value="{{ $s->value }}" @selected($status === $s->value)>{{ $s->label() }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-teal-solid px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep">
                <i data-lucide="filter" class="size-4"></i>Terapkan
            </button>
        </form>

        <div class="mt-3 flex flex-wrap items-center gap-1.5 border-t border-slate-100 pt-3">
            <span class="mr-1 text-[10px] font-semibold uppercase tracking-[.08em] text-slate-400">Periode cepat</span>
            @foreach ($rentang as $kunci => $r)
                <a href="{{ route('laporan.index', array_merge(request()->except(['page', 'dari', 'sampai']), ['dari' => $r['dari'], 'sampai' => $r['sampai']])) }}" class="rounded-full px-3 py-1.5 text-[11px] font-semibold transition-colors {{ $periodeAktif === $kunci ? 'bg-teal-solid text-white shadow-sm' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">{{ $r['label'] }}</a>
            @endforeach
        </div>
    </section>

    <div class="mt-4 grid grid-cols-2 gap-3 stagger sm:grid-cols-3 xl:grid-cols-6">
        <x-stat-card icon="clipboard-list" label="Total kunjungan" :value="$ringkasan['total_kunjungan']" warna="teal" />
        <x-stat-card icon="check-circle-2" label="Kunjungan selesai" :value="$ringkasan['selesai']" warna="ungu" />
        <x-stat-card icon="x-circle" label="Dibatalkan" :value="$ringkasan['dibatalkan']" warna="merah" />
        <x-stat-card icon="users" label="Pasien unik" :value="$ringkasan['pasien_unik']" warna="biru" />
        <x-stat-card icon="clock" label="Rata-rata tunggu" :value="$ringkasan['rata_tunggu'] !== null ? $ringkasan['rata_tunggu'].' menit' : '-'" warna="amber" />
        <x-stat-card icon="stethoscope" label="Rata-rata konsultasi" :value="$ringkasan['rata_konsultasi'] !== null ? $ringkasan['rata_konsultasi'].' menit' : '-'" warna="teal" />
    </div>

    <div class="mt-4 grid gap-4 xl:grid-cols-[minmax(0,1.55fr)_minmax(0,1fr)]">
        <section class="flex flex-col rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-[13px] font-semibold text-slate-800">Kunjungan per hari</h2>
                    <p class="mt-0.5 text-[10.5px] text-slate-400">Jumlah kunjungan bertumpuk menurut status akhir.</p>
                </div>
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-500">{{ $dariLabel }} - {{ $sampaiLabel }}</span>
            </div>
            <div class="mt-4 min-h-[280px] flex-1">
                <canvas data-grafik-laporan="harian" data-data="{{ json_encode($grafikHarian) }}"></canvas>
            </div>

            <div class="mt-4 border-t border-slate-100 pt-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-slate-400">Ringkasan periode</p>
                    <p class="text-[10.5px] text-slate-400">{{ $hariAktif }} hari aktif dari {{ count($grafikHarian['label']) }} hari</p>
                </div>

                <div class="mt-2.5 grid grid-cols-3 gap-2">
                    <div class="rounded-lg bg-slate-50/80 px-3 py-2">
                        <p class="text-[10px] text-slate-400">Total</p>
                        <p class="mt-0.5 text-[15px] font-semibold leading-none text-slate-700">{{ number_format($totalPeriode, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-lg bg-slate-50/80 px-3 py-2">
                        <p class="text-[10px] text-slate-400">Rata-rata/hari</p>
                        <p class="mt-0.5 text-[15px] font-semibold leading-none text-slate-700">{{ number_format($rataHarian, 1, ',', '.') }}</p>
                    </div>
                    <div class="rounded-lg bg-slate-50/80 px-3 py-2">
                        <p class="text-[10px] text-slate-400">Selesai</p>
                        <p class="mt-0.5 text-[15px] font-semibold leading-none text-slate-700">{{ number_format($persenSelesai, 1, ',', '.') }}%</p>
                    </div>
                </div>

                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-[.06em] text-slate-400">Hari terpadat</p>
                        <div class="mt-1.5 space-y-1">
                            @forelse ($hariTerpadat as $hari)
                                <div class="flex items-center justify-between gap-2 rounded-md bg-white px-2.5 py-1.5 ring-1 ring-slate-100">
                                    <span class="flex items-center gap-1.5 text-[11px] text-slate-600"><span class="size-1.5 rounded-full bg-teal-500"></span>{{ $hari['label'] }}</span>
                                    <span class="text-[11px] font-semibold text-slate-700">{{ number_format($hari['jumlah'], 0, ',', '.') }} kunjungan</span>
                                </div>
                            @empty
                                <p class="text-[11px] text-slate-400">Belum ada kunjungan pada periode ini.</p>
                            @endforelse
                        </div>
                    </div>

                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-[.06em] text-slate-400">Status dominan</p>
                        <div class="mt-1.5 rounded-md bg-white px-3 py-2.5 ring-1 ring-slate-100">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[12px] font-semibold text-slate-700">{{ $statusDominan }}</span>
                                <span class="rounded-full bg-teal-50 px-2 py-0.5 text-[10px] font-semibold text-teal-700">{{ number_format($statusDominanJumlah, 0, ',', '.') }} kunjungan</span>
                            </div>
                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-teal-solid" style="width: {{ $totalPeriode > 0 ? round(($statusDominanJumlah / $totalPeriode) * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="grid gap-4">
            <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <h2 class="text-[13px] font-semibold text-slate-800">Komposisi status</h2>
                <p class="mt-0.5 text-[10.5px] text-slate-400">Distribusi kunjungan berdasarkan status.</p>
                <div class="mt-3 h-[230px]">
                    <canvas data-grafik-laporan="komposisi" data-data="{{ json_encode($komposisiStatus) }}"></canvas>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <h2 class="text-[13px] font-semibold text-slate-800">Diagnosa terbanyak</h2>
                <p class="mt-0.5 text-[10.5px] text-slate-400">Enam diagnosa yang paling sering dicatat.</p>
                @if (empty($diagnosaTerbanyak['label']))
                    <div class="mt-3 flex h-[200px] items-center justify-center rounded-xl bg-slate-50/60 text-[11.5px] text-slate-400">Belum ada diagnosa pada periode ini.</div>
                @else
                    <div class="mt-3 h-[200px]">
                        <canvas data-grafik-laporan="diagnosa" data-data="{{ json_encode($diagnosaTerbanyak) }}"></canvas>
                    </div>
                @endif
            </section>
        </div>
    </div>

    <section class="mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3.5 sm:px-5">
            <div>
                <h2 class="text-[13px] font-semibold text-slate-800">Rincian kunjungan</h2>
                <p class="mt-0.5 text-[10.5px] text-slate-400">Keluhan awal, diagnosa utama, waktu, dan status setiap kunjungan.</p>
            </div>
            <span class="rounded-full bg-teal-50 px-2.5 py-1 text-[10.5px] font-semibold text-teal-700">{{ $kunjungan->total() }} data</span>
        </div>

        @if ($kunjungan->isEmpty())
            <x-empty-state icon="bar-chart-3" title="Tidak ada data" description="Tidak ada kunjungan pada rentang tanggal yang dipilih." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1180px] text-left">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/60 text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">
                            <x-sortable-th kunci="tanggal_kunjungan" label="Tanggal" />
                            <x-sortable-th kunci="nomor_antrean" label="Antrean" />
                            <th class="px-5 py-3">Pasien</th>
                            <th class="px-5 py-3">Keluhan awal</th>
                            <th class="px-5 py-3">Diagnosa utama</th>
                            <x-sortable-th kunci="dibuat_pada" label="Waktu" />
                            <th class="px-5 py-3">Dokter</th>
                            <x-sortable-th kunci="status_kunjungan" label="Status" />
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @foreach ($kunjungan as $item)
                            @php $diagnosaUtama = $item->diagnosaUtama(); @endphp
                            <tr class="transition-colors hover:bg-slate-50/60">
                                <td class="whitespace-nowrap px-5 py-3.5 text-[12px] text-slate-600">{{ $item->tanggal_kunjungan?->translatedFormat('j M Y') }}</td>
                                <td class="px-5 py-3.5"><span class="rounded-md bg-teal-50 px-2 py-1 font-mono text-[11px] font-bold text-teal-700">{{ $item->kodeAntrean() }}</span></td>
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('pasien.show', $item->pasien) }}" class="font-semibold text-slate-700 hover:text-teal-700 hover:underline">{{ $item->pasien?->nama_lengkap ?? '-' }}</a>
                                    <span class="mt-0.5 block text-[10px] text-slate-400">{{ $item->pasien?->nomor_rekam_medis }}</span>
                                </td>
                                <td class="max-w-[220px] px-5 py-3.5 text-[11.5px] leading-5 text-slate-500">{{ $item->keluhan_awal ? Str::limit($item->keluhan_awal, 60) : '-' }}</td>
                                <td class="max-w-[220px] px-5 py-3.5">
                                    @if ($diagnosaUtama)
                                        <span class="inline-block rounded bg-teal-50 px-1.5 py-0.5 font-mono text-[9.5px] font-semibold text-teal-700">{{ $diagnosaUtama->kode_diagnosa ?: '-' }}</span>
                                        <span class="mt-0.5 block text-[11.5px] leading-5 text-slate-600">{{ $diagnosaUtama->nama_diagnosa }}</span>
                                    @else
                                        <span class="text-[11.5px] text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <span class="block text-[11.5px] font-medium text-slate-600">Daftar {{ $item->dibuat_pada?->format('H:i') ?? '-' }}</span>
                                    <span class="mt-0.5 block text-[10px] text-slate-400">{{ $item->dipanggil_pada ? 'Dipanggil '.$item->dipanggil_pada->format('H:i') : 'Belum dipanggil' }}</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-[12px] text-slate-500">{{ $item->dokter?->pengguna?->nama_lengkap ?? '-' }}</td>
                                <td class="px-5 py-3.5">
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
