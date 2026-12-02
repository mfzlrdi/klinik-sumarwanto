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
        <a href="{{ route('laporan.index', ['dari' => $mulaiTanggal, 'sampai' => $akhirTanggal]) }}" class="no-print inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-[12px] font-semibold text-slate-600 transition-colors hover:bg-slate-50">
            <i data-lucide="external-link" class="size-3.5"></i>Rincian di Laporan
        </a>
        <a href="{{ route('analitik.csv', request()->query()) }}" class="no-print inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-[12px] font-semibold text-slate-600 transition-colors hover:bg-slate-50">
            <i data-lucide="file-text" class="size-3.5"></i>CSV
        </a>
        <a href="{{ route('analitik.excel', request()->query()) }}" class="no-print inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-[12px] font-semibold text-slate-600 transition-colors hover:bg-slate-50">
            <i data-lucide="table-2" class="size-3.5"></i>Excel (.xlsx)
        </a>
        <button type="button" data-cetak class="no-print inline-flex items-center gap-1.5 rounded-xl bg-teal-solid px-3.5 py-2.5 text-[12px] font-semibold text-white shadow-sm transition-all hover:-translate-y-0.5 hover:bg-teal-deep">
            <i data-lucide="printer" class="size-3.5"></i>Cetak / PDF
        </button>
    </x-page-header>

    <section class="no-print rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
        <form method="GET" action="{{ route('analitik.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[180px_220px_auto_minmax(0,1fr)] lg:items-end">
            <div>
                <label for="tahun" class="mb-1.5 block text-[11px] font-semibold text-slate-500">Tahun</label>
                <select id="tahun" name="tahun" class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-[13px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                    @foreach ($tahunTersedia as $t)
                        <option value="{{ $t }}" @selected((int) $t === $tahun)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="bulan" class="mb-1.5 block text-[11px] font-semibold text-slate-500">Bulan</label>
                <select id="bulan" name="bulan" class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-[13px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                    <option value="">Sepanjang tahun</option>
                    @foreach ($bulanNama as $nomor => $nama)
                        <option value="{{ $nomor }}" @selected($bulan === $nomor)>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-teal-solid px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep">
                <i data-lucide="filter" class="size-4"></i>Terapkan
            </button>
            <p class="text-[11px] text-slate-400 lg:text-right">Dibandingkan dengan tahun {{ $tahun - 1 }}</p>
        </form>
    </section>

    <div class="mt-4 grid grid-cols-1 gap-3 stagger sm:grid-cols-2 xl:grid-cols-4">
        <article class="group rounded-2xl border border-slate-200 bg-white p-4 transition-all hover:-translate-y-0.5 hover:border-teal-200 hover:shadow-[0_12px_28px_rgba(15,40,35,.08)] sm:p-5">
            <p class="text-[11.5px] font-medium text-slate-500">Kunjungan dilayani</p>
            <p class="mt-2 text-[30px] font-semibold leading-none tracking-[-.04em] text-slate-800">{{ $format($ringkasan['dilayani']) }}</p>
            @if ($ringkasan['perubahan'] !== null)
                <p class="mt-1.5 inline-flex items-center gap-1 text-[11px] font-semibold {{ $ringkasan['perubahan'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                    <i data-lucide="{{ $ringkasan['perubahan'] >= 0 ? 'trending-up' : 'trending-down' }}" class="size-3.5"></i>
                    {{ $ringkasan['perubahan'] >= 0 ? '+' : '' }}{{ $format($ringkasan['perubahan'], 1) }}% vs tahun {{ $tahun - 1 }} ({{ $format($ringkasan['sebelumnya']) }})
                </p>
            @else
                <p class="mt-1.5 text-[11px] text-slate-400">Belum ada data tahun {{ $tahun - 1 }}</p>
            @endif
        </article>

        <article class="group rounded-2xl border border-slate-200 bg-white p-4 transition-all hover:-translate-y-0.5 hover:border-teal-200 hover:shadow-[0_12px_28px_rgba(15,40,35,.08)] sm:p-5">
            <p class="text-[11.5px] font-medium text-slate-500">Pasien unik</p>
            <p class="mt-2 text-[30px] font-semibold leading-none tracking-[-.04em] text-slate-800">{{ $format($ringkasan['pasien_unik']) }}</p>
            <p class="mt-1.5 text-[11px] text-slate-400">{{ $format($ringkasan['pasien_baru']) }} pasien baru (kunjungan pertama)</p>
        </article>

        <article class="group rounded-2xl border border-slate-200 bg-white p-4 transition-all hover:-translate-y-0.5 hover:border-teal-200 hover:shadow-[0_12px_28px_rgba(15,40,35,.08)] sm:p-5">
            <p class="text-[11.5px] font-medium text-slate-500">Rata-rata pasien/hari praktik</p>
            <p class="mt-2 text-[30px] font-semibold leading-none tracking-[-.04em] text-slate-800">{{ $format($ringkasan['rata_pasien_per_hari'], 1) }}</p>
            <p class="mt-1.5 text-[11px] text-slate-400">{{ $format($ringkasan['hari_praktik']) }} hari praktik</p>
        </article>

        <article class="group rounded-2xl border border-slate-200 bg-white p-4 transition-all hover:-translate-y-0.5 hover:border-teal-200 hover:shadow-[0_12px_28px_rgba(15,40,35,.08)] sm:p-5">
            <p class="text-[11.5px] font-medium text-slate-500">Waktu layanan rata-rata</p>
            <p class="mt-2 flex items-baseline gap-1.5">
                <span class="text-[30px] font-semibold leading-none tracking-[-.04em] text-slate-800">{{ $ringkasan['rata_tunggu'] ?? '-' }}</span>
                <span class="text-[11px] font-medium text-slate-400">mnt tunggu</span>
            </p>
            <p class="mt-1.5 text-[11px] text-slate-400">{{ $ringkasan['rata_konsultasi'] ?? '-' }} mnt konsultasi · {{ $format($ringkasan['resep_total']) }} resep, {{ $format($ringkasan['persen_tuntas'], 1) }}% tuntas diserahkan</p>
        </article>
    </div>

    <div class="mt-4 grid gap-4 xl:grid-cols-[minmax(0,1.55fr)_minmax(0,1fr)]">
        <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-[13px] font-semibold text-slate-800">Tren kunjungan bulanan</h2>
                    <p class="mt-0.5 text-[10.5px] text-slate-400">Batang: dilayani & dibatalkan · garis: pasien baru</p>
                </div>
            </div>
            <div class="mt-4 h-[300px]">
                <canvas data-grafik-analitik="tren" data-data="{{ json_encode($tren) }}"></canvas>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <h2 class="text-[13px] font-semibold text-slate-800">Demografi pasien</h2>
            <p class="mt-0.5 text-[10.5px] text-slate-400">Pasien unik yang dilayani pada periode ini</p>
            <div class="mt-3 space-y-3">
                <div class="h-[170px]">
                    <canvas data-grafik-analitik="demografi_jenis" data-data="{{ json_encode($demografi['jenis']) }}"></canvas>
                </div>
                <div class="h-[170px]">
                    <canvas data-grafik-analitik="demografi_usia" data-data="{{ json_encode($demografi['usia']) }}"></canvas>
                </div>
            </div>
        </section>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <h2 class="text-[13px] font-semibold text-slate-800">Pola hari praktik</h2>
            <p class="mt-0.5 text-[10.5px] text-slate-400">Rata-rata pasien per hari</p>
            <div class="mt-3 h-[220px]">
                <canvas data-grafik-analitik="pola_hari" data-data="{{ json_encode($pola_hari) }}"></canvas>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <h2 class="text-[13px] font-semibold text-slate-800">Jam kedatangan</h2>
            <p class="mt-0.5 text-[10.5px] text-slate-400">Berdasarkan waktu pendaftaran</p>
            <div class="mt-3 h-[220px]">
                <canvas data-grafik-analitik="jam" data-data="{{ json_encode($jam) }}"></canvas>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <h2 class="text-[13px] font-semibold text-slate-800">Waktu tunggu & konsultasi</h2>
            <p class="mt-0.5 text-[10.5px] text-slate-400">Rata-rata menit per bulan</p>
            <div class="mt-3 h-[220px]">
                <canvas data-grafik-analitik="waktu" data-data="{{ json_encode($waktu) }}"></canvas>
            </div>
        </section>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <h2 class="text-[13px] font-semibold text-slate-800">Obat paling sering diresepkan</h2>
            <p class="mt-0.5 text-[10.5px] text-slate-400">Jumlah resep final yang memuat obat tersebut - bukan data stok</p>
            <div class="mt-3 h-[280px]">
                <canvas data-grafik-analitik="obat" data-data="{{ json_encode($obat) }}"></canvas>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <h2 class="text-[13px] font-semibold text-slate-800">Diagnosa utama terbanyak</h2>
            <p class="mt-0.5 text-[10.5px] text-slate-400">Dari rekam medis yang telah difinalisasi dokter</p>
            <div class="mt-3 h-[280px]">
                <canvas data-grafik-analitik="diagnosa" data-data="{{ json_encode($diagnosa) }}"></canvas>
            </div>
        </section>
    </div>

    <section id="status-tindak-lanjut" class="mt-4 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
        <div class="grid items-center gap-5 sm:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)]">
            <div>
                <h2 class="text-[13px] font-semibold text-slate-800">Status tindak lanjut obat</h2>
                <p class="mt-0.5 max-w-md text-[10.5px] leading-5 text-slate-400">Status akhir pemenuhan resep final pada periode ini. Membantu memantau obat yang belum tuntas diserahkan.</p>
            </div>
            <div class="relative mx-auto h-[190px] w-[190px] shrink-0">
                <canvas data-grafik-analitik="status_obat" data-data="{{ json_encode($status_obat) }}"></canvas>
            </div>
            <ul data-legenda-status-obat
                class="flex flex-col items-start gap-2 text-[10.5px] leading-4 text-slate-500 sm:justify-self-end"
                aria-label="Keterangan status tindak lanjut obat"></ul>
        </div>
    </section>
@endsection
