@php
    $pengaturan = $pengaturanSistem ?? [];
    $logoIkon = $pengaturan['logo_ikon'] ?? 'activity';
    $namaPraktik = $pengaturan['nama_praktik'] ?? 'Praktik Dokter Umum dr. Sumarwanto';
    $alamatPraktik = $pengaturan['alamat_praktik'] ?? 'Jl. Kesehatan No. 10, Yogyakarta';
    $jamPraktik = $pengaturan['jam_operasional'] ?? 'Senin-Sabtu, 08.00-20.00 WIB';

    $kembali = $konteks === 'pemeriksaan'
        ? route('pemeriksaan.show', ['kunjungan' => $surat->id_kunjungan, 'tab' => 'surat'], false)
        : route('kunjungan.show', $surat->id_kunjungan, false);

    $pasien = $surat->kunjungan->pasien;
    $dokterNama = $surat->dokter?->pengguna?->nama_lengkap ?? 'dr. Sumarwanto';
    $nomorSip = $surat->dokter?->nomor_sip;
    $dicetakOleh = auth()->user()?->nama_lengkap ?? $dokterNama;
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Surat Keterangan Sakit · {{ $surat->nomor_surat }}</title>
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

        body {
            background: #eef2f1;
        }

        .lembar {
            max-width: 760px;
            margin: 0 auto;
        }

        @media print {
            body {
                background: #fff;
            }

            .no-print {
                display: none !important;
            }

            .lembar {
                max-width: none;
                border-radius: 0;
                box-shadow: none;
                animation: none !important;
            }

            @page {
                size: A4;
                margin: 14mm;
            }
        }
    </style>
</head>

<body class="min-h-screen antialiased">
    {{-- Bar aksi --}}
    <div class="no-print sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-[920px] items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <a href="{{ $kembali }}"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15 18-6-6 6-6" />
                    </svg>
                    Kembali
                </a>
                <p class="truncate text-[12.5px] font-semibold text-slate-700">Surat Keterangan Sakit
                    {{ $surat->nomor_surat }}</p>
            </div>
            <button type="button" onclick="window.print()"
                class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-teal-solid px-4 py-2 text-[12px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep">
                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 9V2h12v7" />
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                    <rect x="6" y="14" width="12" height="8" />
                </svg>
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <div class="px-4 py-6 sm:px-6 sm:py-9">
        <div class="lembar animate-rise overflow-hidden rounded-2xl bg-white shadow-[0_18px_50px_rgba(15,40,35,.14)]">
            <div class="px-6 py-7 sm:px-10 sm:py-9">
                {{-- Kop praktik --}}
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-teal-solid text-teal-50">
                            <x-logo-ikon-cetak :ikon="$logoIkon" kelas="size-5" />
                        </span>
                        <div class="min-w-0">
                            <h1 class="text-[17px] font-bold leading-tight text-slate-800 sm:text-[19px]">{{ $namaPraktik }}</h1>
                            <p class="mt-0.5 text-[11px] leading-4 text-slate-500">{{ $alamatPraktik }}</p>
                            <p class="text-[11px] leading-4 text-slate-500">{{ $jamPraktik }}</p>
                        </div>
                    </div>
                    <div class="shrink-0 text-left sm:text-right">
                        <p class="font-mono text-[13px] font-bold text-teal-700">{{ $surat->nomor_surat }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-500">{{ now()->translatedFormat('j F Y') }}</p>
                        <p class="text-[11px] text-slate-500">Antrean {{ $surat->kunjungan->kodeAntrean() }}</p>
                    </div>
                </div>

                <div class="mt-4 h-[2px] bg-teal-solid"></div>

                {{-- Isi surat --}}
                <h2 class="mt-6 text-center text-[17px] font-bold uppercase tracking-[.08em] text-slate-800">Surat Keterangan Sakit</h2>
                <p class="mt-1 text-center text-[12px] text-slate-500">Nomor: {{ $surat->nomor_surat }}</p>

                <div class="mt-7 text-[13px] leading-7 text-slate-700">
                    <p>Yang bertanda tangan di bawah ini, dokter pemeriksa pada {{ $namaPraktik }}, menerangkan bahwa:
                    </p>

                    <table class="mt-4 w-full text-[13px]">
                        <tbody>
                            <tr>
                                <td class="w-44 py-1 align-top text-slate-600">Nama</td>
                                <td class="py-1 font-semibold text-slate-800">: {{ $pasien->nama_lengkap }}</td>
                            </tr>
                            <tr>
                                <td class="py-1 align-top text-slate-600">No. Rekam Medis</td>
                                <td class="py-1 font-mono">: {{ $pasien->nomor_rekam_medis }}</td>
                            </tr>
                            <tr>
                                <td class="py-1 align-top text-slate-600">Tanggal Lahir</td>
                                <td class="py-1">:
                                    {{ $pasien->tanggal_lahir?->translatedFormat('j F Y') ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td class="py-1 align-top text-slate-600">Jenis Kelamin</td>
                                <td class="py-1">: {{ $pasien->jenis_kelamin?->label() ?? '-' }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <p class="mt-5">Berdasarkan hasil pemeriksaan, yang bersangkutan dinyatakan <strong>sakit</strong>
                        dan memerlukan istirahat selama <strong>{{ $surat->jumlahHari() }} hari</strong>, terhitung
                        sejak
                        <strong>{{ $surat->tanggal_mulai->translatedFormat('j F Y') }}</strong> sampai dengan
                        <strong>{{ $surat->tanggal_selesai->translatedFormat('j F Y') }}</strong>.
                    </p>

                    @if ($surat->diagnosa_ringkas)
                        <p class="mt-3">Diagnosa ringkas: <strong>{{ $surat->diagnosa_ringkas }}</strong>.</p>
                    @endif

                    @if ($surat->keterangan)
                        <p class="mt-3">{{ $surat->keterangan }}</p>
                    @endif

                    <p class="mt-5">Demikian surat keterangan ini dibuat dengan sebenarnya untuk dipergunakan
                        sebagaimana mestinya.</p>
                </div>

                <div class="mt-10 flex justify-end">
                    <div class="text-center">
                        <p class="text-[12px] text-slate-500">{{ now()->translatedFormat('j F Y') }}</p>
                        <p class="mt-1 text-[12px] font-semibold text-slate-700">Dokter Pemeriksa</p>
                        <div class="mt-16 border-t border-slate-300 pt-1 text-[11px] font-semibold text-slate-700">
                            {{ $dokterNama }}</div>
                        <p class="mt-0.5 text-[10px] text-slate-600">{{ $nomorSip ? 'SIP: '.$nomorSip : '' }}</p>
                    </div>
                </div>

                <p class="mt-10 border-t border-slate-100 pt-4 text-[10.5px] leading-relaxed text-slate-600">Dicetak oleh
                    {{ $dicetakOleh }} pada {{ now()->translatedFormat('j F Y, H:i') }} WIB. Dokumen internal praktik -
                    memuat data pribadi pasien; simpan dan musnahkan sesuai ketentuan kerahasiaan.</p>
            </div>
        </div>
    </div>
</body>

</html>
