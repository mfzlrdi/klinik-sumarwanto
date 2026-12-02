@props(['status'])

@php
    $nilai = $status instanceof \BackedEnum ? $status->value : (string) $status;

    $peta = [
        'menunggu' => ['label' => 'Menunggu', 'kelas' => 'bg-amber-50 text-amber-700 ring-amber-200', 'ikon' => 'clock'],
        'dipanggil' => ['label' => 'Dipanggil', 'kelas' => 'bg-sky-50 text-sky-700 ring-sky-200', 'ikon' => 'volume-2'],
        'sedang_konsultasi' => ['label' => 'Sedang Konsultasi', 'kelas' => 'bg-teal-50 text-teal-700 ring-teal-200', 'ikon' => 'stethoscope'],
        'selesai' => ['label' => 'Selesai', 'kelas' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'ikon' => 'circle-check'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'kelas' => 'bg-rose-50 text-rose-700 ring-rose-200', 'ikon' => 'circle-x'],
    ];

    $info = $peta[$nilai] ?? ['label' => ucwords(str_replace('_', ' ', $nilai)), 'kelas' => 'bg-slate-100 text-slate-600 ring-slate-200', 'ikon' => 'info'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset '.$info['kelas']]) }}>
    <i data-lucide="{{ $info['ikon'] }}" class="size-3.5 shrink-0" aria-hidden="true"></i>
    {{ $info['label'] }}
</span>
