@extends('layouts.app')

@section('title', 'Konsultasi '.$rekamMedis->kunjungan->kodeAntrean())

@section('content')
    @php
        $kunjungan = $rekamMedis->kunjungan;
        $pasien = $kunjungan->pasien;
        $resep = $rekamMedis->resep ?? $kunjungan->resep;
        $final = $rekamMedis->status_rekam_medis?->value === 'difinalisasi';
        $dokterNama = $rekamMedis->dokter?->pengguna?->nama_lengkap ?? $kunjungan->dokter?->pengguna?->nama_lengkap ?? 'dr. Sumarwanto';

        $vital = $rekamMedis->tanda_vital ?? [];
        $vitalTiles = [];
        if (! empty($vital['tekanan_darah'])) {
            $vitalTiles[] = ['Tekanan darah', $vital['tekanan_darah'], 'mmHg'];
        }
        if (! empty($vital['suhu'])) {
            $vitalTiles[] = ['Suhu tubuh', $vital['suhu'], '°C'];
        }
        if (! empty($vital['berat_badan'])) {
            $vitalTiles[] = ['Berat badan', $vital['berat_badan'], 'kg'];
        }
        if (! empty($vital['tinggi_badan'])) {
            $vitalTiles[] = ['Tinggi badan', $vital['tinggi_badan'], 'cm'];
        }

        $riwayat = $riwayat ?? collect();
    @endphp

    <x-page-header judul="Konsultasi {{ $kunjungan->kodeAntrean() }}" deskripsi="Ringkasan konsultasi, rekam medis, dan resep obat dalam satu halaman.">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('kunjungan.show', $kunjungan) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3.5 py-2 text-[12px] font-semibold text-slate-600 hover:bg-slate-50"><i data-lucide="arrow-left" class="size-4"></i>Kunjungan</a>
            @if (! $final)
                <a href="{{ route('rekam-medis.edit', $rekamMedis) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3.5 py-2 text-[12px] font-semibold text-slate-600 hover:bg-slate-50"><i data-lucide="pencil" class="size-4"></i>Edit</a>
                <form method="POST" action="{{ route('rekam-medis.finalisasi', $rekamMedis) }}" data-confirm data-confirm-title="Finalisasi catatan" data-confirm-message="Catatan yang difinalisasi tidak dapat diubah lagi. Lanjutkan?" data-confirm-label="Ya, finalisasi">
                    @csrf
                    <button class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-[12px] font-semibold text-white shadow-sm hover:bg-emerald-700"><i data-lucide="badge-check" class="size-4"></i>Finalisasi</button>
                </form>
            @endif
        </div>
    </x-page-header>

    {{-- Ringkasan pasien & kunjungan --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-3">
                <span class="flex size-14 shrink-0 items-center justify-center rounded-xl bg-teal-solid text-[13px] font-bold text-white">{{ $kunjungan->kodeAntrean() }}</span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-status-kunjungan :status="$kunjungan->status_kunjungan" />
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10.5px] font-semibold text-slate-500">{{ $pasien->nomor_rekam_medis }}</span>
                    </div>
                    <a href="{{ route('pasien.show', $pasien) }}" class="mt-1 block truncate text-[17px] font-semibold text-slate-800 hover:text-teal-700 hover:underline">{{ $pasien->nama_lengkap }}</a>
                    <p class="mt-0.5 text-[11.5px] text-slate-400">
                        {{ $pasien->jenis_kelamin?->label() ?? '-' }}
                        @if ($pasien->usia() !== null) · {{ $pasien->usia() }} th @endif
                        @if ($pasien->nomor_telepon) · {{ $pasien->nomor_telepon }} @endif
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-4 border-t border-slate-100 pt-3 text-left lg:border-0 lg:pt-0 lg:text-right">
                <div>
                    <p class="text-[10px] text-slate-400">Didaftarkan</p>
                    <p class="mt-0.5 text-[12px] font-semibold text-slate-700">{{ $kunjungan->dibuat_pada?->format('H:i') ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-[10px] text-slate-400">Diperbarui</p>
                    <p class="mt-0.5 text-[12px] font-semibold text-slate-700">{{ $kunjungan->diperbarui_pada?->format('H:i') ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-[10px] text-slate-400">Dokter</p>
                    <p class="mt-0.5 text-[12px] font-semibold text-slate-700">{{ $dokterNama }}</p>
                </div>
            </div>
        </div>

        @if ($kunjungan->keluhan_awal)
            <div class="mt-3 flex items-start gap-2 rounded-lg bg-amber-50 px-3.5 py-2.5 text-[12px] leading-5 text-amber-800">
                <i data-lucide="sticky-note" class="mt-0.5 size-3.5 shrink-0"></i>
                <p><span class="font-semibold">Keluhan awal (pendaftaran):</span> {{ $kunjungan->keluhan_awal }}</p>
            </div>
        @endif
    </section>

    @if ($final)
        <div class="mt-4 flex items-start gap-2.5 rounded-xl border border-teal-100 bg-teal-50/60 px-4 py-3 text-[12px] leading-5 text-teal-700">
            <i data-lucide="shield-check" class="mt-0.5 size-4 shrink-0"></i>
            <p>Konsultasi telah selesai. Rekam medis difinalisasi dan dikunci sehingga tidak dapat diubah.</p>
        </div>
    @endif

    <div class="mt-4 grid gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="space-y-4">
            {{-- Rekam Medis --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="flex size-8 items-center justify-center rounded-lg bg-teal-50 text-teal-600"><i data-lucide="heart-pulse" class="size-4"></i></span>
                        <h2 class="text-[13.5px] font-semibold text-slate-800">Rekam Medis</h2>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-status-resep :status="$rekamMedis->status_rekam_medis" />
                        @if ($rekamMedis->difinalisasi_pada)
                            <span class="text-[10.5px] text-slate-400">Difinalisasi {{ $rekamMedis->difinalisasi_pada->translatedFormat('j M Y H:i') }}</span>
                        @endif
                    </div>
                </div>

                @if (count($vitalTiles))
                    <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach ($vitalTiles as [$label, $nilai, $satuan])
                            <div class="rounded-lg bg-slate-50/80 px-3 py-2.5">
                                <p class="text-[10px] text-slate-400">{{ $label }}</p>
                                <p class="mt-1 text-[12.5px] font-semibold text-slate-700">{{ $nilai }} <span class="text-[10px] font-normal text-slate-400">{{ $satuan }}</span></p>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="mt-5 space-y-4">
                    <div>
                        <p class="text-[10.5px] font-semibold uppercase tracking-[.08em] text-slate-400">Hasil pemeriksaan</p>
                        <p class="mt-1 whitespace-pre-line text-[13px] leading-6 text-slate-600">{{ $rekamMedis->hasil_pemeriksaan ?: '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[10.5px] font-semibold uppercase tracking-[.08em] text-slate-400">Catatan klinis</p>
                        <p class="mt-1 whitespace-pre-line text-[13px] leading-6 text-slate-600">{{ $rekamMedis->catatan_klinis ?: '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[10.5px] font-semibold uppercase tracking-[.08em] text-slate-400">Rencana terapi</p>
                        <p class="mt-1 whitespace-pre-line text-[13px] leading-6 text-slate-600">{{ $rekamMedis->rencana_terapi ?: '-' }}</p>
                    </div>

                    <div>
                        <p class="text-[10.5px] font-semibold uppercase tracking-[.08em] text-slate-400">Diagnosa</p>
                        @forelse ($rekamMedis->diagnosa as $diagnosa)
                            <div class="mt-2 flex items-start gap-2.5 rounded-xl border border-slate-100 bg-slate-50/60 px-3.5 py-2.5">
                                <span class="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-lg bg-teal-50 text-teal-600"><i data-lucide="flask-conical" class="size-3.5"></i></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-full bg-slate-200/70 px-2 py-0.5 text-[9.5px] font-semibold uppercase tracking-[.04em] text-slate-600">{{ $diagnosa->jenis_diagnosa?->label() ?? 'Utama' }}</span>
                                        @if ($diagnosa->kode_diagnosa)<span class="font-mono text-[10.5px] text-slate-400">{{ $diagnosa->kode_diagnosa }}</span>@endif
                                        <span class="text-[12.5px] font-semibold text-slate-700">{{ $diagnosa->nama_diagnosa }}</span>
                                    </div>
                                    @if ($diagnosa->catatan_diagnosa)
                                        <p class="mt-0.5 text-[11px] leading-5 text-slate-500">{{ $diagnosa->catatan_diagnosa }}</p>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="mt-1 text-[12px] text-slate-400">-</p>
                        @endforelse
                    </div>

                    <div>
                        <p class="text-[10.5px] font-semibold uppercase tracking-[.08em] text-slate-400">Tindakan medis</p>
                        @forelse ($rekamMedis->tindakanMedis as $tindakan)
                            <p class="mt-1.5 text-[12.5px] text-slate-600">
                                {{ $tindakan->nama_tindakan }}
                                @if ($tindakan->catatan_tindakan)<span class="text-slate-400"> · {{ $tindakan->catatan_tindakan }}</span>@endif
                            </p>
                        @empty
                            <p class="mt-1 text-[12px] text-slate-400">-</p>
                        @endforelse
                    </div>
                </div>
            </section>

            {{-- Resep Obat --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
                    <div class="flex items-center gap-2">
                        <span class="flex size-8 items-center justify-center rounded-lg bg-violet-50 text-violet-600"><i data-lucide="pill" class="size-4"></i></span>
                        <h2 class="text-[13.5px] font-semibold text-slate-800">Resep Obat</h2>
                    </div>
                    @if ($resep)
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-[10.5px] text-slate-400">{{ $resep->nomor_resep }}</span>
                            <x-status-resep :status="$resep->status_resep" />
                            <a href="{{ route('resep.cetak', ['resep' => $resep, 'kembali' => request()->getRequestUri()]) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-[11.5px] font-semibold text-slate-600 hover:bg-slate-50"><i data-lucide="printer" class="size-3.5"></i>Cetak</a>
                        </div>
                    @endif
                </div>

                @if ($resep)
                    {{-- Kartu obat mobile (< md) --}}
                    <ul class="divide-y divide-slate-100 md:hidden">
                        @foreach ($resep->rincianResep as $rincian)
                            <li data-mobile-card class="px-4 py-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-[13px] font-semibold text-slate-800">{{ $rincian->nama_obat_saat_diresepkan }}</p>
                                        <p class="mt-0.5 text-[11px] text-slate-400">{{ collect([$rincian->kekuatan_saat_diresepkan, $rincian->bentuk_sediaan_saat_diresepkan])->filter()->implode(' · ') ?: '-' }}</p>
                                    </div>
                                    <span class="shrink-0 whitespace-nowrap rounded-md bg-slate-100 px-2 py-1 text-[11.5px] font-semibold text-slate-700 tabular-nums">{{ $rincian->jumlah_diresepkan }} {{ $rincian->satuan_jumlah }}</span>
                                </div>
                                <div class="mt-2 rounded-lg bg-slate-50/80 px-3 py-2">
                                    <p class="text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">Aturan pakai</p>
                                    <p class="mt-0.5 text-[12px] leading-5 text-slate-600">
                                        {{ collect([$rincian->dosis, $rincian->frekuensi_pemberian, $rincian->cara_pemberian])->filter()->implode(' · ') ?: '-' }}
                                        @if ($rincian->lama_penggunaan_hari)<span class="text-slate-400"> · {{ $rincian->lama_penggunaan_hari }} hari</span>@endif
                                    </p>
                                    @if ($rincian->petunjuk_penggunaan)<p class="mt-0.5 text-[11px] text-amber-700">{{ $rincian->petunjuk_penggunaan }}</p>@endif
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full min-w-[560px] text-left">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50/60 text-[10px] font-semibold uppercase tracking-[.06em] text-slate-400">
                                    <th class="px-5 py-2.5">Obat</th>
                                    <th class="px-5 py-2.5">Aturan pakai</th>
                                    <th class="px-5 py-2.5 text-right">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                @foreach ($resep->rincianResep as $rincian)
                                    <tr>
                                        <td class="px-5 py-3 align-top">
                                            <p class="text-[12.5px] font-semibold text-slate-700">{{ $rincian->nama_obat_saat_diresepkan }}</p>
                                            <p class="mt-0.5 text-[10.5px] text-slate-400">{{ collect([$rincian->kekuatan_saat_diresepkan, $rincian->bentuk_sediaan_saat_diresepkan])->filter()->implode(' · ') ?: '-' }}</p>
                                        </td>
                                        <td class="px-5 py-3 align-top text-[11.5px] leading-5 text-slate-600">
                                            {{ collect([$rincian->dosis, $rincian->frekuensi_pemberian, $rincian->cara_pemberian])->filter()->implode(' · ') ?: '-' }}
                                            @if ($rincian->lama_penggunaan_hari)<span class="text-slate-400"> · {{ $rincian->lama_penggunaan_hari }} hari</span>@endif
                                            @if ($rincian->petunjuk_penggunaan)<span class="mt-0.5 block text-[10.5px] text-amber-700">{{ $rincian->petunjuk_penggunaan }}</span>@endif
                                        </td>
                                        <td class="px-5 py-3 text-right align-top text-[11.5px] font-semibold text-slate-700">{{ $rincian->jumlah_diresepkan }} {{ $rincian->satuan_jumlah }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-5 py-3">
                        <div class="flex flex-wrap items-center gap-2 text-[11.5px]">
                            <span class="text-slate-400">Tindak lanjut obat:</span>
                            @if ($resep->pemenuhanResep)
                                <a href="{{ route('pemenuhan.show', $resep->pemenuhanResep) }}" class="transition-opacity hover:opacity-80"><x-status-pemenuhan :status="$resep->pemenuhanResep->status_pemenuhan" /></a>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-[10.5px] font-semibold text-slate-500">Belum dibuat</span>
                            @endif
                        </div>
                        @if ($resep->status_resep?->value === 'difinalisasi')
                            @can('batalkan', $resep)
                                <form method="POST" action="{{ route('resep.batalkan', $resep) }}" data-confirm data-confirm-title="Batalkan resep" data-confirm-message="Resep yang difinalisasi akan dibatalkan dan tercatat dalam riwayat. Lanjutkan?" data-confirm-label="Ya, batalkan">
                                    @csrf
                                    <input type="hidden" name="alasan_pembatalan" value="Dibatalkan dari halaman rekam medis.">
                                    <button class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-[11.5px] font-semibold text-rose-600 transition-colors hover:bg-rose-50"><i data-lucide="x-circle" class="size-3.5"></i>Batalkan Resep</button>
                                </form>
                            @endcan
                        @endif
                    </div>
                @else
                    <x-empty-state icon="pill" title="Belum ada resep" description="Resep obat untuk kunjungan ini belum dibuat.">
                        @can('create', \App\Models\Resep::class)
                            <a href="{{ route('resep.create', $kunjungan) }}" class="inline-flex items-center gap-2 rounded-lg bg-violet-600 px-4 py-2.5 text-[12px] font-semibold text-white hover:bg-violet-700"><i data-lucide="plus" class="size-4"></i>Buat Resep</a>
                        @endcan
                    </x-empty-state>
                @endif
            </section>
        </div>

        <aside class="space-y-4">
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="flex size-7 items-center justify-center rounded-lg bg-sky-50 text-sky-600"><i data-lucide="history" class="size-3.5"></i></span>
                        <h2 class="text-[13px] font-semibold text-slate-800">Riwayat kunjungan</h2>
                    </div>
                    <a href="{{ route('pasien.show', $pasien) }}" class="text-[11px] font-semibold text-teal-700 hover:underline">Profil</a>
                </div>

                @if ($riwayat->isEmpty())
                    <p class="mt-4 text-[11.5px] leading-5 text-slate-400">Belum ada rekam medis sebelumnya.</p>
                @else
                    <ul class="mt-2 divide-y divide-slate-50">
                        @foreach ($riwayat as $item)
                            @php $diagnosaRiwayat = $item->diagnosa->firstWhere('jenis_diagnosa', \App\Enums\JenisDiagnosa::Utama) ?? $item->diagnosa->first(); @endphp
                            <li>
                                <a href="{{ route('rekam-medis.show', $item) }}" class="block rounded-lg px-2 py-2.5 transition-colors hover:bg-slate-50">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[11px] font-semibold text-slate-700">{{ $item->kunjungan->tanggal_kunjungan->translatedFormat('j M Y') }}</span>
                                        <x-status-resep :status="$item->status_rekam_medis" />
                                    </div>
                                    <p class="mt-0.5 truncate text-[11px] text-slate-500">{{ $diagnosaRiwayat?->nama_diagnosa ?? 'Tanpa diagnosa' }}</p>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </aside>
    </div>
@endsection
