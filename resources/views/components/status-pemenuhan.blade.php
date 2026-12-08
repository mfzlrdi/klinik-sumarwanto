@props(['status'])

@php
    $nilai = $status instanceof \BackedEnum ? $status->value : (string) $status;

    $peta = [
        'menunggu' => ['label' => 'Menunggu', 'kelas' => 'bg-amber-50 text-amber-900 ring-amber-200/90'],
        'sedang_diproses' => ['label' => 'Sedang Diproses', 'kelas' => 'bg-sky-50 text-sky-800 ring-sky-200/90'],
        'siap_diserahkan' => ['label' => 'Siap Diserahkan', 'kelas' => 'bg-teal-50 text-[#0f5c52] ring-teal-200/90'],
        'diserahkan_sebagian' => ['label' => 'Diserahkan Sebagian', 'kelas' => 'bg-indigo-50 text-indigo-800 ring-indigo-200/90'],
        'selesai_diserahkan' => ['label' => 'Selesai Diserahkan', 'kelas' => 'bg-emerald-50 text-emerald-800 ring-emerald-200/80'],
        'dirujuk_ke_apotek_luar' => ['label' => 'Dirujuk ke Apotek Luar', 'kelas' => 'bg-violet-50 text-violet-800 ring-violet-200/90'],
        'terhambat' => ['label' => 'Terhambat', 'kelas' => 'bg-rose-50 text-rose-800 ring-rose-200/90'],
    ];

    $info = $peta[$nilai] ?? ['label' => ucwords(str_replace('_', ' ', $nilai)), 'kelas' => 'bg-slate-100 text-slate-700 ring-slate-200'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset '.$info['kelas']]) }}>
    <span class="size-1.5 rounded-full bg-current opacity-70"></span>
    {{ $info['label'] }}
</span>
