@props(['nomor' => null, 'salin' => true])

@php
    $kode = (string) ($nomor ?? '-');
    $prefix = str_starts_with($kode, 'RM-') ? 'RM-' : '';
    $digit = $prefix !== '' ? substr($kode, strlen($prefix)) : $kode;
@endphp

<span class="group inline-flex items-center gap-1.5 whitespace-nowrap">
    <i data-lucide="id-card" class="size-3.5 shrink-0 text-slate-500 transition-colors duration-200 group-hover:text-[#0f5c52]"></i>
    <span class="whitespace-nowrap font-mono text-xs leading-none tracking-tight tabular-nums">
        @if ($prefix !== '')
            <span class="font-medium text-slate-600">{{ $prefix }}</span>
        @endif
        <span class="font-semibold text-slate-900">{{ $digit }}</span>
    </span>

    @if ($salin)
        <button type="button" data-salin="{{ $kode }}" aria-label="Salin nomor rekam medis {{ $kode }}" title="Salin nomor rekam medis"
            class="flex size-6 shrink-0 items-center justify-center rounded-md text-slate-500 opacity-0 transition-all duration-200 hover:bg-teal-50 hover:text-[#0f5c52] focus-visible:opacity-100 focus-visible:outline-2 focus-visible:outline-teal-500 group-hover:opacity-100">
            <i data-lucide="copy" data-ikon-salin class="size-3.5"></i>
            <i data-lucide="check" data-ikon-tersalin class="hidden size-3.5 text-emerald-600"></i>
        </button>
    @endif
</span>
