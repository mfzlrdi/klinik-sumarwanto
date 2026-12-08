@props(['nomor' => null])

@php
    $kode = (string) ($nomor ?? '-');
    $bagian = explode('-', $kode, 2);
    $prefix = $bagian[0] ?? '';
    $angka = $bagian[1] ?? '';
@endphp

<span class="group inline-flex items-baseline gap-0.5 whitespace-nowrap" title="Nomor antrean {{ $kode }}">
    <span class="text-[10px] font-bold uppercase tracking-[.1em] text-teal-600 transition-colors duration-200 group-hover:text-teal-700">{{ $prefix }}</span>
    <span class="font-mono text-[13px] font-bold leading-none tracking-tight tabular-nums text-slate-800 transition-colors duration-200 group-hover:text-teal-700">{{ $angka }}</span>
</span>
