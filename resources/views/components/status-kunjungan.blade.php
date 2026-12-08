@props(['status'])

@php
    $nilai = $status instanceof \BackedEnum ? $status->value : (string) $status;

    $peta = [
        'menunggu' => ['label' => 'Menunggu', 'kelas' => 'bg-amber-50 text-amber-900 ring-amber-200/90', 'ikon' => 'clock'],
        'dipanggil' => ['label' => 'Dipanggil', 'kelas' => 'bg-sky-50 text-sky-800 ring-sky-200/90', 'ikon' => 'volume-2'],
        'sedang_konsultasi' => ['label' => 'Sedang Konsultasi', 'kelas' => 'bg-teal-50 text-[#0f5c52] ring-teal-200/90', 'ikon' => 'stethoscope'],
        'selesai' => ['label' => 'Selesai', 'kelas' => 'bg-emerald-50 text-emerald-800 ring-emerald-200/80', 'ikon' => 'circle-check'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'kelas' => 'bg-rose-50 text-rose-800 ring-rose-200/90', 'ikon' => 'circle-x'],
    ];

    $info = $peta[$nilai] ?? ['label' => ucwords(str_replace('_', ' ', $nilai)), 'kelas' => 'bg-slate-100 text-slate-700 ring-slate-200', 'ikon' => 'info'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset '.$info['kelas']]) }}>
    <i data-lucide="{{ $info['ikon'] }}" class="size-3.5 shrink-0" aria-hidden="true"></i>
    {{ $info['label'] }}
</span>
