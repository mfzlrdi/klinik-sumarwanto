@extends('layouts.app')

@section('title', 'Riwayat Notifikasi')

@section('content')
    @php
        $ikonPeta = [
            'kunjungan_baru' => ['ikon' => 'user-plus', 'warna' => 'bg-sky-50 text-sky-600'],
            'status_antrean' => ['ikon' => 'clipboard-list', 'warna' => 'bg-teal-50 text-teal-600'],
            'resep_difinalisasi' => ['ikon' => 'pill', 'warna' => 'bg-violet-50 text-violet-600'],
            'tindak_lanjut_obat' => ['ikon' => 'package-check', 'warna' => 'bg-amber-50 text-amber-600'],
            'penyerahan_obat' => ['ikon' => 'package-check', 'warna' => 'bg-emerald-50 text-emerald-600'],
            'administratif' => ['ikon' => 'settings', 'warna' => 'bg-slate-100 text-slate-600'],
        ];
    @endphp

    <x-page-header judul="Riwayat Notifikasi" deskripsi="Notifikasi tersimpan permanen sehingga tetap dapat dibaca meskipun Anda sedang tidak masuk saat dikirim.">
        @if ($belumDibaca > 0)
            <form method="POST" action="{{ route('notifikasi.tandai-semua') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-teal-200 bg-teal-50 px-4 py-2.5 text-[12.5px] font-semibold text-teal-700 shadow-sm transition-colors hover:bg-teal-100">
                    <i data-lucide="check" class="size-4"></i>Tandai semua dibaca
                </button>
            </form>
        @else
            <span class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[12.5px] font-semibold text-slate-500 shadow-sm">
                <i data-lucide="check" class="size-4 text-emerald-500"></i>Semua notifikasi sudah dibaca
            </span>
        @endif
    </x-page-header>

    <div class="mb-4 flex flex-wrap items-center gap-1 rounded-xl border border-slate-200 bg-white p-1 shadow-sm" role="tablist" aria-label="Filter notifikasi">
        @foreach (['' => 'Semua', 'belum' => 'Belum dibaca', 'dibaca' => 'Sudah dibaca'] as $nilai => $label)
            <a href="{{ route('notifikasi.index', $nilai === '' ? [] : ['filter' => $nilai]) }}" @class(['inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-[12px] font-semibold transition-colors', 'bg-teal-solid text-white shadow-sm' => $filter === $nilai, 'text-slate-500 hover:bg-slate-100 hover:text-slate-700' => $filter !== $nilai]) aria-selected="{{ $filter === $nilai ? 'true' : 'false' }}">
                {{ $label }}
                @if ($nilai === 'belum' && $belumDibaca > 0)
                    <span class="inline-flex min-w-[18px] items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold leading-[18px] text-white">{{ $belumDibaca }}</span>
                @endif
            </a>
        @endforeach
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        @if ($notifikasi->isEmpty())
            <x-empty-state icon="bell" title="Belum ada notifikasi" description="{{ $filter === 'belum' ? 'Tidak ada notifikasi yang belum dibaca.' : 'Notifikasi tentang pendaftaran, antrean, resep, dan tindak lanjut akan muncul di sini.' }}" />
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($notifikasi as $item)
                    @php $gaya = $ikonPeta[$item->jenis_notifikasi?->value] ?? ['ikon' => 'bell', 'warna' => 'bg-slate-100 text-slate-600']; @endphp
                    <li class="flex items-start gap-3 px-5 py-4 transition-colors {{ $item->dibaca_pada ? '' : 'bg-teal-50/30' }}">
                        <span class="mt-0.5 flex size-10 shrink-0 items-center justify-center rounded-xl {{ $gaya['warna'] }}"><i data-lucide="{{ $gaya['ikon'] }}" class="size-5"></i></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-[13.5px] font-semibold text-slate-800">{{ $item->judul_notifikasi }}</p>
                                    <p class="mt-1 text-[12.5px] leading-6 text-slate-500">{{ $item->pesan_notifikasi }}</p>
                                    <p class="mt-1.5 text-[11px] text-slate-400">{{ $item->dibuat_pada?->translatedFormat('j F Y H:i') }} · {{ $item->dibuat_pada?->diffForHumans() }}</p>
                                </div>
                                @if ($item->dibaca_pada === null)
                                    <span class="mt-1.5 size-2 shrink-0 rounded-full bg-teal-500" title="Belum dibaca"></span>
                                @endif
                            </div>
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                @if ($item->tautan())
                                    <a href="{{ $item->tautan() }}" class="inline-flex items-center gap-1.5 rounded-lg border border-teal-200 bg-teal-50 px-3 py-1.5 text-[11.5px] font-semibold text-teal-700 transition-colors hover:bg-teal-100"><i data-lucide="arrow-right" class="size-3.5"></i>Buka</a>
                                @endif
                                @if ($item->dibaca_pada === null)
                                    <form method="POST" action="{{ route('notifikasi.baca', $item) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-[11.5px] font-semibold text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-700"><i data-lucide="check" class="size-3.5"></i>Tandai dibaca</button>
                                    </form>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-[11.5px] font-medium text-slate-400"><i data-lucide="check" class="size-3.5"></i>Sudah dibaca</span>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
            <x-pagination :paginator="$notifikasi" />
        @endif
    </section>
@endsection
