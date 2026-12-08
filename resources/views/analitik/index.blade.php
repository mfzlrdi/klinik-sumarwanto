@extends('layouts.app')

@section('title', 'Analitik Praktik')

@section('content')
    @php
        $bulanNama = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
        $bulanLabel = $bulan ? $bulanNama[$bulan] : 'Sepanjang tahun';
        $mulaiTanggal = \Illuminate\Support\Carbon::create($tahun, $bulan ?? 1, 1)->toDateString();
        $akhirTanggal = $bulan
            ? \Illuminate\Support\Carbon::create($tahun, $bulan, 1)->endOfMonth()->toDateString()
            : \Illuminate\Support\Carbon::create($tahun, 12, 31)->toDateString();
        $format = fn ($nilai, $desimal = 0) => number_format((float) $nilai, $desimal, ',', '.');
    @endphp

    <x-page-header judul="Analitik Praktik" :deskripsi="'Tahun '.$tahun.' · '.$bulanLabel.' · agregat kunjungan, pasien, waktu layanan, obat, dan diagnosa. Tidak menampilkan identitas pasien.'">
        <div class="no-print grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto sm:flex-wrap sm:items-center">
            <a href="{{ route('laporan.index', ['dari' => $mulaiTanggal, 'sampai' => $akhirTanggal]) }}"
                class="inline-flex min-h-[42px] items-center justify-center gap-1.5 whitespace-nowrap rounded-xl border border-slate-200 bg-white px-3 py-2 text-[12px] font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                <i data-lucide="external-link" class="size-3.5 shrink-0"></i><span>Rincian di Laporan</span>
            </a>
            <a href="{{ route('analitik.csv', request()->query()) }}"
                class="inline-flex min-h-[42px] items-center justify-center gap-1.5 whitespace-nowrap rounded-xl border border-slate-200 bg-white px-3 py-2 text-[12px] font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                <i data-lucide="file-text" class="size-3.5 shrink-0"></i><span>CSV</span>
            </a>
            <a href="{{ route('analitik.excel', request()->query()) }}"
                class="inline-flex min-h-[42px] items-center justify-center gap-1.5 whitespace-nowrap rounded-xl border border-slate-200 bg-white px-3 py-2 text-[12px] font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                <i data-lucide="table-2" class="size-3.5 shrink-0"></i><span>Excel (.xlsx)</span>
            </a>
            <button type="button" data-cetak
                class="inline-flex min-h-[42px] items-center justify-center gap-1.5 whitespace-nowrap rounded-xl bg-teal-solid px-3.5 py-2 text-[12px] font-semibold text-white shadow-sm transition-all hover:-translate-y-0.5 hover:bg-teal-deep">
                <i data-lucide="printer" class="size-3.5 shrink-0"></i><span>Cetak / PDF</span>
            </button>
        </div>
    </x-page-header>

    <section class="no-print rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
        <form method="GET" action="{{ route('analitik.index') }}"
            class="grid grid-cols-2 gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-end lg:grid-cols-[180px_220px_auto_minmax(0,1fr)]">
            <div class="min-w-0">
                <label for="tahun" class="mb-1.5 block text-[11px] font-semibold text-slate-700">Tahun</label>
                <select id="tahun" name="tahun"
                    class="h-[42px] w-full rounded-lg border border-slate-200 bg-white px-3.5 text-[13px] text-slate-700 tabular-nums focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                    @foreach ($tahunTersedia as $t)
                        <option value="{{ $t }}" @selected((int) $t === $tahun)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label for="bulan" class="mb-1.5 block text-[11px] font-semibold text-slate-700">Bulan</label>
                <select id="bulan" name="bulan"
                    class="h-[42px] w-full rounded-lg border border-slate-200 bg-white px-3.5 text-[13px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                    <option value="">Sepanjang tahun</option>
                    @foreach ($bulanNama as $nomor => $nama)
                        <option value="{{ $nomor }}" @selected($bulan === $nomor)>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit"
                class="col-span-2 inline-flex h-[42px] w-full items-center justify-center gap-2 rounded-lg bg-teal-solid px-4 text-[12.5px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep sm:col-span-1 sm:w-auto sm:px-5">
                <i data-lucide="filter" class="size-4 shrink-0"></i><span>Terapkan</span>
            </button>
            <p class="col-span-2 text-[11px] text-slate-600 sm:col-span-3 lg:col-span-1 lg:self-center lg:text-right">
                Dibandingkan dengan tahun {{ $tahun - 1 }}
            </p>
        </form>
    </section>

    <div class="@container mt-4">
        <div class="grid grid-cols-1 gap-3 stagger @[480px]:grid-cols-2 @[960px]:grid-cols-4">
            <article class="group flex h-full min-w-0 flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4 transition-all hover:-translate-y-0.5 hover:border-teal-200 hover:shadow-[0_12px_28px_rgba(15,40,35,.08)] sm:p-5">
                <div>
                    <p class="text-[11.5px] font-medium text-slate-500">Kunjungan dilayani</p>
                    <p class="mt-2 text-[26px] font-semibold leading-none tracking-[-.03em] text-slate-800 tabular-nums sm:text-[28px] xl:text-[30px]">{{ $format($ringkasan['dilayani']) }}</p>
                </div>
                @if ($ringkasan['perubahan'] !== null)
                    <p class="mt-2 inline-flex flex-wrap items-center gap-1 text-[11px] font-semibold tabular-nums {{ $ringkasan['perubahan'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                        <i data-lucide="{{ $ringkasan['perubahan'] >= 0 ? 'trending-up' : 'trending-down' }}" class="size-3.5 shrink-0"></i>
                        <span>{{ $ringkasan['perubahan'] >= 0 ? '+' : '' }}{{ $format($ringkasan['perubahan'], 1) }}% vs tahun {{ $tahun - 1 }} ({{ $format($ringkasan['sebelumnya']) }})</span>
                    </p>
                @else
                    <p class="mt-2 text-[11px] text-slate-600">Belum ada data tahun {{ $tahun - 1 }}</p>
                @endif
            </article>

            <article class="group flex h-full min-w-0 flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4 transition-all hover:-translate-y-0.5 hover:border-teal-200 hover:shadow-[0_12px_28px_rgba(15,40,35,.08)] sm:p-5">
                <div>
                    <p class="text-[11.5px] font-medium text-slate-500">Pasien unik</p>
                    <p class="mt-2 text-[26px] font-semibold leading-none tracking-[-.03em] text-slate-800 tabular-nums sm:text-[28px] xl:text-[30px]">{{ $format($ringkasan['pasien_unik']) }}</p>
                </div>
                <p class="mt-2 text-[11px] leading-4.5 text-slate-600 tabular-nums">{{ $format($ringkasan['pasien_baru']) }} pasien baru (kunjungan pertama)</p>
            </article>

            <article class="group flex h-full min-w-0 flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4 transition-all hover:-translate-y-0.5 hover:border-teal-200 hover:shadow-[0_12px_28px_rgba(15,40,35,.08)] sm:p-5">
                <div>
                    <p class="text-[11.5px] font-medium text-slate-500">Rata-rata pasien/hari praktik</p>
                    <p class="mt-2 text-[26px] font-semibold leading-none tracking-[-.03em] text-slate-800 tabular-nums sm:text-[28px] xl:text-[30px]">{{ $format($ringkasan['rata_pasien_per_hari'], 1) }}</p>
                </div>
                <p class="mt-2 text-[11px] leading-4.5 text-slate-600 tabular-nums">{{ $format($ringkasan['hari_praktik']) }} hari praktik</p>
            </article>

            <article class="group flex h-full min-w-0 flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4 transition-all hover:-translate-y-0.5 hover:border-teal-200 hover:shadow-[0_12px_28px_rgba(15,40,35,.08)] sm:p-5">
                <div>
                    <p class="text-[11.5px] font-medium text-slate-500">Waktu layanan rata-rata</p>
                    <p class="mt-2 flex flex-wrap items-baseline gap-1.5">
                        <span class="text-[26px] font-semibold leading-none tracking-[-.03em] text-slate-800 tabular-nums sm:text-[28px] xl:text-[30px]">{{ $ringkasan['rata_tunggu'] ?? '-' }}</span>
                        <span class="text-[11px] font-medium text-slate-600">mnt tunggu</span>
                    </p>
                </div>
                <p class="mt-2 text-[11px] leading-4.5 text-slate-600 tabular-nums">{{ $ringkasan['rata_konsultasi'] ?? '-' }} mnt konsultasi · {{ $format($ringkasan['resep_total']) }} resep, {{ $format($ringkasan['persen_tuntas'], 1) }}% tuntas diserahkan</p>
            </article>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1.55fr)_minmax(0,1fr)] xl:items-stretch">
        <section class="flex min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0">
                    <h2 class="text-[13px] font-semibold text-slate-800">Tren kunjungan bulanan</h2>
                    <p class="mt-0.5 text-[10.5px] text-slate-600">Batang: dilayani &amp; dibatalkan · garis: pasien baru</p>
                </div>
            </div>
            <div class="relative mt-4 h-[230px] w-full min-w-0 sm:h-[280px] xl:h-auto xl:min-h-[320px] xl:flex-1">
                <canvas data-grafik-analitik="tren" data-data="{{ json_encode($tren) }}"></canvas>
            </div>
        </section>

        <section class="flex min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <h2 class="text-[13px] font-semibold text-slate-800">Demografi pasien</h2>
            <p class="mt-0.5 text-[10.5px] text-slate-600">Pasien unik yang dilayani pada periode ini</p>
            <div class="mt-3 grid flex-1 grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-1">
                <div class="relative h-[175px] w-full min-w-0 sm:h-[190px] xl:h-[170px]">
                    <canvas data-grafik-analitik="demografi_jenis" data-data="{{ json_encode($demografi['jenis']) }}"></canvas>
                </div>
                <div class="relative h-[175px] w-full min-w-0 sm:h-[190px] xl:h-[170px]">
                    <canvas data-grafik-analitik="demografi_usia" data-data="{{ json_encode($demografi['usia']) }}"></canvas>
                </div>
            </div>
        </section>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <h2 class="text-[13px] font-semibold text-slate-800">Pola hari praktik</h2>
            <p class="mt-0.5 text-[10.5px] text-slate-600">Rata-rata pasien per hari</p>
            <div class="relative mt-3 h-[200px] w-full min-w-0 sm:h-[220px]">
                <canvas data-grafik-analitik="pola_hari" data-data="{{ json_encode($pola_hari) }}"></canvas>
            </div>
        </section>

        <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <h2 class="text-[13px] font-semibold text-slate-800">Jam kedatangan</h2>
            <p class="mt-0.5 text-[10.5px] text-slate-600">Berdasarkan waktu pendaftaran</p>
            <div class="relative mt-3 h-[200px] w-full min-w-0 sm:h-[220px]">
                <canvas data-grafik-analitik="jam" data-data="{{ json_encode($jam) }}"></canvas>
            </div>
        </section>

        <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 md:col-span-2 xl:col-span-1">
            <h2 class="text-[13px] font-semibold text-slate-800">Waktu tunggu & konsultasi</h2>
            <p class="mt-0.5 text-[10.5px] text-slate-600">Rata-rata menit per bulan</p>
            <div class="relative mt-3 h-[200px] w-full min-w-0 sm:h-[220px]">
                <canvas data-grafik-analitik="waktu" data-data="{{ json_encode($waktu) }}"></canvas>
            </div>
        </section>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
        <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <h2 class="text-[13px] font-semibold text-slate-800">Obat paling sering diresepkan</h2>
            <p class="mt-0.5 text-[10.5px] text-slate-600">Jumlah resep final yang memuat obat tersebut - bukan data stok</p>
            <div class="relative mt-3 h-[240px] w-full min-w-0 sm:h-[280px]">
                <canvas data-grafik-analitik="obat" data-data="{{ json_encode($obat) }}"></canvas>
            </div>
        </section>

        <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <h2 class="text-[13px] font-semibold text-slate-800">Diagnosa utama terbanyak</h2>
            <p class="mt-0.5 text-[10.5px] text-slate-600">Dari rekam medis yang telah difinalisasi dokter</p>
            <div class="relative mt-3 h-[240px] w-full min-w-0 sm:h-[280px]">
                <canvas data-grafik-analitik="diagnosa" data-data="{{ json_encode($diagnosa) }}"></canvas>
            </div>
        </section>
    </div>

    <section id="status-tindak-lanjut" class="mt-4 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
        <div class="grid grid-cols-1 items-center gap-5 md:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)]">
            <div class="min-w-0">
                <h2 class="text-[13px] font-semibold text-slate-800">Status tindak lanjut obat</h2>
                <p class="mt-0.5 max-w-md text-[10.5px] leading-5 text-slate-600">Status akhir pemenuhan resep final pada periode ini. Membantu memantau obat yang belum tuntas diserahkan.</p>
            </div>
            <div class="relative mx-auto h-[175px] w-[175px] shrink-0 sm:h-[190px] sm:w-[190px]">
                <canvas data-grafik-analitik="status_obat" data-data="{{ json_encode($status_obat) }}"></canvas>
            </div>
            <ul data-legenda-status-obat
                class="grid grid-cols-2 gap-x-4 gap-y-2 text-[10.5px] leading-4 text-slate-500 sm:flex sm:flex-wrap sm:justify-center md:flex-col md:items-start md:justify-self-end"
                aria-label="Keterangan status tindak lanjut obat"></ul>
        </div>
    </section>
@endsection
