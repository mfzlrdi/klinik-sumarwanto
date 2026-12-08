@php
    $pengaturan = $pengaturanSistem ?? [];
    $logoIkon = $pengaturan['logo_ikon'] ?? 'activity';
    $namaPraktik = $pengaturan['nama_praktik'] ?? 'Praktik Dokter Umum dr. Sumarwanto';
    $alamatPraktik = $pengaturan['alamat_praktik'] ?? 'Jl. Kesehatan No. 10, Yogyakarta';
    $jamPraktik = $pengaturan['jam_operasional'] ?? 'Senin-Sabtu, 08.00-20.00 WIB';

    $kembali = (string) request()->query('kembali', route('resep.show', $resep, false));
    if ($kembali === '' || ! str_starts_with($kembali, '/') || str_starts_with($kembali, '//')) {
        $kembali = route('resep.show', $resep, false);
    }

    $pasien = $resep->kunjungan->pasien;
    $dokterNama = $resep->dokter?->pengguna?->nama_lengkap ?? 'dr. Sumarwanto';
    $nomorSip = $resep->dokter?->nomor_sip;
    $dicetakOleh = auth()->user()?->nama_lengkap ?? $dokterNama;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Resep {{ $resep->nomor_resep }}</title>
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
        .lembar { max-width: 760px; margin: 0 auto; }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .lembar { max-width: none; border-radius: 0; box-shadow: none; }
            @page { size: A4; margin: 14mm; }
        }
    </style>
</head>
<body class="min-h-screen antialiased">
    {{-- Bar aksi --}}
    <div class="no-print sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-[920px] items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <a href="{{ $kembali }}" class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    Kembali
                </a>
                <p class="truncate text-[12.5px] font-semibold text-slate-700">Resep {{ $resep->nomor_resep }}</p>
            </div>
            <button type="button" onclick="window.print()" class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-teal-solid px-4 py-2 text-[12px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep">
                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <div class="px-4 py-6 sm:px-6 sm:py-9">
        <div class="lembar overflow-hidden rounded-2xl bg-white shadow-[0_18px_50px_rgba(15,40,35,.14)]">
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
                        <p class="font-mono text-[13px] font-bold text-teal-700">{{ $resep->nomor_resep }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-500">{{ $resep->dibuat_pada?->translatedFormat('j F Y') }}</p>
                        <p class="text-[11px] text-slate-500">Antrean {{ $resep->kunjungan->kodeAntrean() }}</p>
                    </div>
                </div>

                <div class="mt-4 h-[2px] bg-teal-solid"></div>

                {{-- Identitas pasien --}}
                <div class="mt-5 grid grid-cols-1 gap-x-10 gap-y-2.5 text-[12px] sm:grid-cols-2">
                    <div class="flex items-baseline justify-between gap-4 border-b border-dotted border-slate-200 pb-1.5">
                        <span class="text-slate-500">Nama pasien</span>
                        <span class="text-right font-semibold text-slate-800">{{ $pasien->nama_lengkap }}</span>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 border-b border-dotted border-slate-200 pb-1.5">
                        <span class="text-slate-500">No. rekam medis</span>
                        <span class="text-right font-mono font-semibold text-slate-800">{{ $pasien->nomor_rekam_medis }}</span>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 border-b border-dotted border-slate-200 pb-1.5">
                        <span class="text-slate-500">Jenis kelamin</span>
                        <span class="text-right font-semibold text-slate-800">{{ $pasien->jenis_kelamin?->label() ?? '-' }}</span>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 border-b border-dotted border-slate-200 pb-1.5">
                        <span class="text-slate-500">Usia</span>
                        <span class="text-right font-semibold text-slate-800">{{ $pasien->usia() !== null ? $pasien->usia().' th' : '-' }}</span>
                    </div>
                </div>

                {{-- Daftar obat --}}
                <div class="mt-6">
                    @forelse ($resep->rincianResep as $rincian)
                        <div class="border-b border-slate-100 py-4 first:pt-0 last:border-0">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="flex min-w-0 items-start gap-2">
                                    <span class="mt-0.5 shrink-0 text-[15px] font-bold italic text-teal-700">R/</span>
                                    <div class="min-w-0">
                                        <p class="text-[13px] font-semibold text-slate-800">
                                            {{ $rincian->nama_obat_saat_diresepkan }}
                                            @if ($rincian->kekuatan_saat_diresepkan || $rincian->bentuk_sediaan_saat_diresepkan)
                                                <span class="font-normal text-slate-500">{{ collect([$rincian->kekuatan_saat_diresepkan, $rincian->bentuk_sediaan_saat_diresepkan])->filter()->implode(' · ') }}</span>
                                            @endif
                                        </p>
                                        <p class="mt-1 text-[12px] text-slate-600">
                                            S. {{ collect([$rincian->dosis, $rincian->frekuensi_pemberian, $rincian->cara_pemberian, $rincian->lama_penggunaan_hari ? 'selama '.$rincian->lama_penggunaan_hari.' hari' : null])->filter()->implode(', ') ?: '-' }}
                                        </p>
                                        @if ($rincian->petunjuk_penggunaan)
                                            <p class="mt-0.5 text-[11px] text-amber-700">{{ $rincian->petunjuk_penggunaan }}</p>
                                        @endif
                                    </div>
                                </div>
                                <p class="shrink-0 text-[12px] font-semibold text-slate-700">No. {{ $rincian->jumlah_diresepkan }} {{ $rincian->satuan_jumlah }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="text-[12px] text-slate-600">Belum ada rincian obat.</p>
                    @endforelse
                </div>

                @if ($resep->catatan_resep)
                    <div class="mt-4 rounded-xl bg-slate-50 px-4 py-3">
                        <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-slate-600">Catatan resep</p>
                        <p class="mt-1 text-[12px] leading-5 text-slate-600">{{ $resep->catatan_resep }}</p>
                    </div>
                @endif

                {{-- Finalisasi & tanda tangan --}}
                <div class="mt-6 flex flex-col items-end gap-1">
                    @if ($resep->difinalisasi_pada)
                        <p class="text-[11px] text-slate-500">Diformalkan {{ $resep->difinalisasi_pada->translatedFormat('j F Y, H:i') }} WIB</p>
                    @endif
                    <div class="mt-4 w-52 text-center">
                        <p class="text-[12px] font-semibold text-slate-800">{{ $dokterNama }}</p>
                        @if ($nomorSip)
                            <p class="text-[10.5px] text-slate-500">SIP. {{ $nomorSip }}</p>
                        @endif
                        <div class="mt-9 border-t border-slate-300 pt-1 text-[10px] text-slate-600">Tanda tangan</div>
                    </div>
                </div>

                <p class="mt-8 border-t border-slate-100 pt-3 text-[10px] leading-4 text-slate-600">
                    Dicetak oleh {{ $dicetakOleh }} pada {{ now()->translatedFormat('j F Y, H:i') }} WIB. Dokumen internal praktik - memuat data pribadi pasien; simpan dan musnahkan sesuai ketentuan kerahasiaan.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
