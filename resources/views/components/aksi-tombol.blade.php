@props(['ikon', 'warna' => 'teal', 'judul' => null])

@php
    $peta = [
        'teal' => 'bg-teal-50 text-teal-600 ring-teal-200/70 hover:bg-teal-100 hover:text-teal-700',
        'sky' => 'bg-sky-50 text-sky-600 ring-sky-200/70 hover:bg-sky-100 hover:text-sky-700',
        'amber' => 'bg-amber-50 text-amber-600 ring-amber-200/70 hover:bg-amber-100 hover:text-amber-700',
        'violet' => 'bg-violet-50 text-violet-600 ring-violet-200/70 hover:bg-violet-100 hover:text-violet-700',
        'rose' => 'bg-rose-50 text-rose-600 ring-rose-200/70 hover:bg-rose-100 hover:text-rose-700',
        'emerald' => 'bg-emerald-50 text-emerald-600 ring-emerald-200/70 hover:bg-emerald-100 hover:text-emerald-700',
        'indigo' => 'bg-indigo-50 text-indigo-600 ring-indigo-200/70 hover:bg-indigo-100 hover:text-indigo-700',
    ];

    $kelas = 'flex size-8 shrink-0 items-center justify-center rounded-lg ring-1 ring-inset transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-500 '.($peta[$warna] ?? $peta['teal']);

    $atribut = ['class' => $kelas];

    if ($judul) {
        $atribut['title'] = $judul;
        $atribut['aria-label'] = $judul;
    }
@endphp

@if ($attributes->has('href'))
    <a {{ $attributes->merge($atribut) }}><i data-lucide="{{ $ikon }}" class="size-4"></i></a>
@else
    <button {{ $attributes->merge(['type' => 'button'] + $atribut) }}><i data-lucide="{{ $ikon }}" class="size-4"></i></button>
@endif
