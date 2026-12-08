@props(['nomor' => null])

@php
    $kode = (string) ($nomor ?? '-');
    $bagian = explode('-', $kode, 2);
    $prefix = $bagian[0] ?? '';
    $angka = $bagian[1] ?? '';
@endphp

<span class="group inline-flex items-baseline gap-0.5 whitespace-nowrap" title="Nomor antrean {{ $kode }}">
    <span class="text-[11px] font-bold uppercase tracking-[.08em] text-[#0f5c52] transition-colors duration-200 group-hover:text-[#0b4a42]">{{ $prefix }}</span>
    <span class="font-mono text-[13px] font-bold leading-none tracking-tight tabular-nums text-slate-900 transition-colors duration-200 group-hover:text-[#0f5c52]">{{ $angka }}</span>
</span>
