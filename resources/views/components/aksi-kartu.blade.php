@props(['ikon', 'label', 'warna' => 'slate'])

@php
    $peta = [
        'slate' => 'border-slate-200 bg-white text-slate-600 hover:border-teal-300 hover:bg-teal-50/60 hover:text-teal-700',
        'sky' => 'border-sky-200/80 bg-sky-50/70 text-sky-700 hover:bg-sky-100',
        'amber' => 'border-amber-200/80 bg-amber-50/70 text-amber-700 hover:bg-amber-100',
        'violet' => 'border-violet-200/80 bg-violet-50/70 text-violet-700 hover:bg-violet-100',
        'rose' => 'border-rose-200/80 bg-rose-50/70 text-rose-600 hover:bg-rose-100',
        'primary' => 'border-transparent bg-teal-solid text-white shadow-sm hover:bg-teal-deep',
    ];

    $kelas = 'inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-lg border px-3 text-[12px] font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-500 '.($peta[$warna] ?? $peta['slate']);
@endphp

@if ($attributes->has('href'))
    <a {{ $attributes->merge(['class' => $kelas]) }}><i data-lucide="{{ $ikon }}" class="size-4 shrink-0"></i><span>{{ $label }}</span></a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $kelas]) }}><i data-lucide="{{ $ikon }}" class="size-4 shrink-0"></i><span>{{ $label }}</span></button>
@endif
