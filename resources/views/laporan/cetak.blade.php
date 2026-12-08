@php
    $pengaturan = $pengaturanSistem ?? [];
    $logoIkon = $pengaturan['logo_ikon'] ?? 'activity';
    $namaPraktik = $pengaturan['nama_praktik'] ?? 'Praktik Dokter Umum dr. Sumarwanto';
    $alamatPraktik = $pengaturan['alamat_praktik'] ?? 'Jl. Kesehatan No. 10, Yogyakarta';
    $teleponPraktik = $pengaturan['nomor_telepon'] ?? '';
    $jamPraktik = $pengaturan['jam_operasional'] ?? 'Senin-Sabtu, 08.00-20.00 WIB';

    $dariLabel = \Illuminate\Support\Carbon::parse($dari)->translatedFormat('d M Y');
    $sampaiLabel = \Illuminate\Support\Carbon::parse($sampai)->translatedFormat('d M Y');
    $statusLabel = $status !== ''
        ? (\App\Enums\StatusKunjungan::tryFrom($status)?->label() ?? ucfirst($status))
        : 'Semua';

    $diagnosa = collect($diagnosaTerbanyak['label'] ?? [])
        ->map(fn ($label, $i) => ['label' => $label, 'jumlah' => $diagnosaTerbanyak['nilai'][$i] ?? 0])
        ->take(5);

    $statistik = [
        ['label' => 'Total', 'nilai' => number_format($ringkasan['total_kunjungan'], 0, ',', '.')],
        ['label' => 'Selesai', 'nilai' => number_format($ringkasan['selesai'], 0, ',', '.')],
        ['label' => 'Dibatalkan', 'nilai' => number_format($ringkasan['dibatalkan'], 0, ',', '.')],
        ['label' => 'Pasien Unik', 'nilai' => number_format($ringkasan['pasien_unik'], 0, ',', '.')],
        ['label' => 'Rata Tunggu', 'nilai' => $ringkasan['rata_tunggu'] !== null ? $ringkasan['rata_tunggu'].' mnt' : '-'],
        ['label' => 'Rata Konsultasi', 'nilai' => $ringkasan['rata_konsultasi'] !== null ? $ringkasan['rata_konsultasi'].' mnt' : '-'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Kunjungan Pasien</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400..800&display=swap">
    @vite(['resources/css/app.css'])
    <style>
        :root {
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-optical-sizing: auto;
        }
        body { background: #eef2f1; }
        .lembar { max-width: 210mm; margin: 0 auto; }
        .tabel-laporan { table-layout: fixed; }
        .tabel-laporan th,
        .tabel-laporan td { overflow-wrap: anywhere; }
        @media print {
            body { background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            .lembar { max-width: none; margin: 0; border-radius: 0; box-shadow: none; }
            .lembar-wrap { padding: 0 !important; }
            .lembar-isi { padding: 0 !important; }
            @page { size: A4 portrait; margin: 12mm 10mm; }
            thead { display: table-header-group; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body class="min-h-screen antialiased">
    <div class="no-print sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-[1100px] items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <a href="{{ route('laporan.index', request()->query()) }}" class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    Kembali
                </a>
                <p class="truncate text-[12.5px] font-semibold text-slate-700">Laporan Kunjungan</p>
            </div>
            <button type="button" onclick="window.print()" class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-teal-solid px-4 py-2 text-[12px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep">
                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <div class="lembar-wrap px-3 py-5 sm:px-6 sm:py-8">
        <div class="lembar overflow-hidden rounded-lg bg-white shadow-[0_18px_50px_rgba(15,40,35,.14)]">
            <div class="lembar-isi px-5 py-6 sm:px-10 sm:py-8">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-teal-solid text-teal-50">
                            <x-logo-ikon-cetak :ikon="$logoIkon" kelas="size-6" />
                        </span>
                        <div class="min-w-0">
                            <h1 class="text-[17px] font-bold leading-tight text-slate-800">{{ $namaPraktik }}</h1>
                            <p class="mt-0.5 text-[10.5px] leading-4 text-slate-500">{{ $alamatPraktik }}@if ($teleponPraktik) · {{ $teleponPraktik }}@endif</p>
                            <p class="text-[10.5px] leading-4 text-slate-500">{{ $jamPraktik }}</p>
                        </div>
                    </div>
                    <div class="shrink-0 text-left sm:text-right">
                        <p class="text-[10px] font-semibold uppercase tracking-[.12em] text-teal-700">Laporan Kunjungan Pasien</p>
                        <p class="mt-1 text-[11.5px] font-medium text-slate-600">{{ $dariLabel }} - {{ $sampaiLabel }}</p>
                        <p class="text-[10.5px] text-slate-500">Status: {{ $statusLabel }}</p>
                    </div>
                </div>

                <div class="mt-4 h-[2px] bg-teal-solid"></div>

                <div class="mt-4 grid grid-cols-3 gap-2 sm:grid-cols-6">
                    @foreach ($statistik as $stat)
                        <div class="rounded-md border border-slate-200 px-2.5 py-2">
                            <p class="text-[10px] font-semibold uppercase tracking-[.05em] text-slate-600">{{ $stat['label'] }}</p>
                            <p class="mt-0.5 text-[13px] font-bold leading-tight text-slate-900 tabular-nums">{{ $stat['nilai'] }}</p>
                        </div>
                    @endforeach
                </div>

                <p class="mt-3.5 text-[10.5px] leading-5 text-slate-600">
                    <span class="font-semibold text-slate-800">Diagnosa terbanyak:</span>
                    @forelse ($diagnosa as $d)
                        {{ $d['label'] }} ({{ number_format($d['jumlah'], 0, ',', '.') }})@if (! $loop->last) · @endif
                    @empty
                        Belum ada diagnosa pada periode ini.
                    @endforelse
                </p>

                <table class="tabel-laporan mt-3 w-full border-collapse text-left text-[10px] leading-4">
                    <colgroup>
                        <col style="width: 5%">
                        <col style="width: 9%">
                        <col style="width: 7%">
                        <col style="width: 16%">
                        <col style="width: 21%">
                        <col style="width: 17%">
                        <col style="width: 11%">
                        <col style="width: 14%">
                    </colgroup>
                    <thead>
                        <tr class="border-y border-slate-300 text-[11px] font-semibold uppercase tracking-[.04em] text-slate-500">
                            <th class="py-1.5 pr-1.5">No.</th>
                            <th class="py-1.5 pr-1.5">Tanggal</th>
                            <th class="py-1.5 pr-1.5">Antrean</th>
                            <th class="py-1.5 pr-1.5">Pasien</th>
                            <th class="py-1.5 pr-1.5">Keluhan awal</th>
                            <th class="py-1.5 pr-1.5">Diagnosa utama</th>
                            <th class="py-1.5 pr-1.5">Status</th>
                            <th class="py-1.5">Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($kunjungan as $i => $item)
                            @php
                                $diagnosaUtama = $item->diagnosaUtama();
                                $jamMulai = $item->dibuat_pada?->format('H:i');
                                $jamSelesai = $item->selesai_pada?->format('H:i');
                            @endphp
                            <tr class="border-b border-slate-100 align-top">
                                <td class="py-1.5 pr-1.5 text-slate-600">{{ $i + 1 }}</td>
                                <td class="whitespace-nowrap py-1.5 pr-1.5 text-slate-600">{{ $item->tanggal_kunjungan?->format('d/m/Y') }}</td>
                                <td class="py-1.5 pr-1.5 font-mono text-[11px] font-semibold text-teal-700">{{ $item->kodeAntrean() }}</td>
                                <td class="py-1.5 pr-1.5">
                                    <span class="block font-semibold text-slate-800">{{ $item->pasien?->nama_lengkap ?? '-' }}</span>
                                    <span class="block text-[8px] text-slate-600">{{ $item->pasien?->nomor_rekam_medis }}</span>
                                </td>
                                <td class="py-1.5 pr-1.5 text-slate-600">{{ $item->keluhan_awal ? Str::limit($item->keluhan_awal, 60) : '-' }}</td>
                                <td class="py-1.5 pr-1.5 text-slate-600">{{ $diagnosaUtama?->nama_diagnosa ?? '-' }}</td>
                                <td class="py-1.5 pr-1.5 text-slate-600">{{ $item->status_kunjungan?->label() ?? '-' }}</td>
                                <td class="whitespace-nowrap py-1.5 text-slate-600">
                                    @if ($jamMulai && $jamSelesai)
                                        {{ $jamMulai }}-{{ $jamSelesai }}
                                    @else
                                        {{ $jamMulai ?? '-' }}
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-6 text-center text-slate-600">Tidak ada kunjungan pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-1 border-t border-slate-200 pt-2 text-[11px] text-slate-600">
                    <span>Dicetak pada {{ now()->translatedFormat('j F Y H:i') }} WIB</span>
                    <span>Total {{ number_format($kunjungan->count(), 0, ',', '.') }} kunjungan</span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
