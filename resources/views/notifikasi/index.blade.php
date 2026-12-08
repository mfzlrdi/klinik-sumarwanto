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
            'stok_obat_menipis' => ['ikon' => 'package', 'warna' => 'bg-amber-50 text-amber-600'],
            'administratif' => ['ikon' => 'settings', 'warna' => 'bg-slate-100 text-slate-600'],
        ];
    @endphp

    <div data-halaman-notifikasi data-filter="{{ $filter }}" data-total-awal="{{ $notifikasi->total() }}">
        <div class="sr-only" role="status" aria-live="polite" aria-atomic="true" data-notif-live-region></div>

        <x-page-header judul="Riwayat Notifikasi" deskripsi="Notifikasi tersimpan permanen sehingga tetap dapat dibaca meskipun Anda sedang tidak masuk saat dikirim.">
            <form method="POST" action="{{ route('notifikasi.tandai-semua') }}" data-notif-form-semua>
                @csrf
                <button type="submit"
                    data-notif-btn-semua
                    data-label-awal="Tandai semua dibaca"
                    data-label-sukses="Semua dibaca"
                    data-label-selesai="Semua notifikasi sudah dibaca"
                    data-state="{{ $belumDibaca > 0 ? 'idle' : 'settled' }}"
                    @disabled($belumDibaca === 0)
                    class="notif-action-btn notif-action-btn--header inline-flex items-center gap-2 rounded-xl border border-teal-200 bg-teal-50 px-4 py-2.5 text-[12.5px] font-semibold text-teal-700 shadow-sm hover:bg-teal-100 focus-visible:outline-2 focus-visible:outline-teal-600">
                    <x-ikon-centang-animasi varian="ganda" kelas="size-4" />
                    <span data-notif-btn-label>{{ $belumDibaca > 0 ? 'Tandai semua dibaca' : 'Semua notifikasi sudah dibaca' }}</span>
                </button>
            </form>
        </x-page-header>

        <div class="mb-4 flex flex-wrap items-center gap-1 rounded-xl border border-slate-200 bg-white p-1 shadow-sm" role="tablist" aria-label="Filter notifikasi">
            @foreach (['' => 'Semua', 'belum' => 'Belum dibaca', 'dibaca' => 'Sudah dibaca'] as $nilai => $label)
                <a href="{{ route('notifikasi.index', $nilai === '' ? [] : ['filter' => $nilai]) }}" @class(['inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-[12px] font-semibold transition-colors', 'bg-teal-solid text-white shadow-sm' => $filter === $nilai, 'text-slate-500 hover:bg-slate-100 hover:text-slate-700' => $filter !== $nilai]) aria-selected="{{ $filter === $nilai ? 'true' : 'false' }}">
                    {{ $label }}
                    @if ($nilai === 'belum')
                        <span data-notif-tab-badge class="inline-flex min-w-[18px] items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold leading-[18px] text-white tabular-nums {{ $belumDibaca > 0 ? '' : 'hidden' }}">{{ $belumDibaca }}</span>
                    @endif
                </a>
            @endforeach
        </div>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white" data-notif-kontainer-daftar>
            @if ($notifikasi->isEmpty())
                <x-empty-state icon="bell" title="{{ $filter === 'belum' ? 'Tidak ada notifikasi belum dibaca' : 'Belum ada notifikasi' }}" description="{{ $filter === 'belum' ? 'Semua pemberitahuan Anda sudah dibaca.' : 'Notifikasi tentang pendaftaran, antrean, resep, dan tindak lanjut akan muncul di sini.' }}" />
            @else
                <ul class="divide-y divide-slate-100" data-notif-list>
                    @foreach ($notifikasi as $item)
                        @php $gaya = $ikonPeta[$item->jenis_notifikasi?->value] ?? ['ikon' => 'bell', 'warna' => 'bg-slate-100 text-slate-600']; @endphp
                        <li class="notif-card-row" data-notif-card="{{ $item->id_notifikasi }}" data-dibaca="{{ $item->dibaca_pada ? '1' : '0' }}">
                            <div class="notif-card-row-inner">
                                <div class="notif-card-surface flex items-start gap-3 px-5 py-4 {{ $item->dibaca_pada ? '' : 'bg-teal-50/30' }}" data-notif-card-surface>
                                    <span class="mt-0.5 flex size-10 shrink-0 items-center justify-center rounded-xl {{ $gaya['warna'] }}"><i data-lucide="{{ $gaya['ikon'] }}" class="size-5"></i></span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <p class="text-[13.5px] font-semibold text-slate-900">{{ $item->judul_notifikasi }}</p>
                                                <p class="mt-1 text-[12.5px] leading-6 text-slate-700">{{ $item->pesan_notifikasi }}</p>
                                                <p class="mt-1.5 text-xs text-slate-600 tabular-nums">{{ $item->dibuat_pada?->translatedFormat('j F Y H:i') }} · {{ $item->dibuat_pada?->diffForHumans() }}</p>
                                            </div>
                                            @if ($item->dibaca_pada === null)
                                                <span class="notif-unread-dot mt-1.5 size-2 shrink-0 rounded-full bg-teal-500" data-notif-card-dot title="Belum dibaca"></span>
                                            @endif
                                        </div>
                                        <div class="mt-3 flex flex-wrap items-center gap-2">
                                            @if ($item->tautan())
                                                <a href="{{ $item->tautan() }}" class="inline-flex items-center gap-1.5 rounded-lg border border-teal-200 bg-teal-50 px-3 py-1.5 text-[11.5px] font-semibold text-teal-700 transition-colors hover:bg-teal-100"><i data-lucide="arrow-right" class="size-3.5"></i>Buka</a>
                                            @endif
                                            @if ($item->dibaca_pada === null)
                                                <form method="POST" action="{{ route('notifikasi.baca', $item) }}" data-notif-form-baca data-notif-id="{{ $item->id_notifikasi }}">
                                                    @csrf
                                                    <button type="submit"
                                                        data-notif-btn-baca
                                                        data-label-awal="Tandai dibaca"
                                                        data-label-sukses="Dibaca"
                                                        data-label-selesai="Sudah dibaca"
                                                        data-state="idle"
                                                        class="notif-action-btn notif-action-btn--item inline-flex items-center gap-1.5 rounded-lg border border-transparent px-3 py-1.5 text-[11.5px] font-semibold text-slate-500 hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-teal-600">
                                                        <x-ikon-centang-animasi varian="tunggal" kelas="size-3.5" />
                                                        <span data-notif-btn-label>Tandai dibaca</span>
                                                    </button>
                                                </form>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-[11.5px] font-medium text-slate-600">
                                                    <i data-lucide="check" class="size-3.5"></i>Sudah dibaca
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div data-notif-pagination-wrap>
                    <x-pagination :paginator="$notifikasi" />
                </div>
            @endif
        </section>

        <template data-notif-empty-template>
            <x-empty-state icon="bell" title="Tidak ada notifikasi belum dibaca" description="Semua pemberitahuan Anda sudah dibaca." />
        </template>
    </div>
@endsection
