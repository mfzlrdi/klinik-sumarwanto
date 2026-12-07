@props([
    'icon',
    'label',
    'value',
    'warna' => 'teal',
    'keterangan' => null,
    'delta' => null,
    'deltaLabel' => 'vs kemarin',
    'tren' => [],
    'rincian' => null,
    'progres' => null,
])

@php
    $petaWarna = [
        'teal' => ['ikon' => 'bg-teal-50 text-teal-600', 'garis' => 'text-teal-500', 'bar' => 'bg-teal-500'],
        'biru' => ['ikon' => 'bg-sky-50 text-sky-600', 'garis' => 'text-sky-500', 'bar' => 'bg-sky-500'],
        'amber' => ['ikon' => 'bg-amber-50 text-amber-600', 'garis' => 'text-amber-500', 'bar' => 'bg-amber-500'],
        'ungu' => ['ikon' => 'bg-violet-50 text-violet-600', 'garis' => 'text-violet-500', 'bar' => 'bg-violet-500'],
        'merah' => ['ikon' => 'bg-rose-50 text-rose-600', 'garis' => 'text-rose-500', 'bar' => 'bg-rose-500'],
    ];
    $peta = $petaWarna[$warna] ?? $petaWarna['teal'];

    $nilaiTren = array_values(array_map(fn ($nilai): int => (int) $nilai, (array) $tren));
    $garis = '';
    $area = '';
    if (count($nilaiTren) > 1) {
        $maks = max($nilaiTren);
        $min = min($nilaiTren);
        $rentang = max(1, $maks - $min);
        $titik = [];
        foreach ($nilaiTren as $indeks => $nilai) {
            $x = round($indeks / (count($nilaiTren) - 1) * 120, 1);
            $y = round(34 - (($nilai - $min) / $rentang) * 28, 1);
            $titik[] = $x.','.$y;
        }
        $garis = implode(' ', $titik);
        $area = 'M'.$titik[0].' L'.implode(' L', array_slice($titik, 1)).' L120,36 L0,36 Z';
    }

    $delta = $delta !== null ? (float) $delta : null;
    $deltaClass = match (true) {
        $delta === null => 'bg-slate-100 text-slate-500',
        $delta > 0 => 'bg-emerald-50 text-emerald-600',
        $delta < 0 => 'bg-rose-50 text-rose-600',
        default => 'bg-slate-100 text-slate-500',
    };
    $deltaIkon = match (true) {
        $delta === null, $delta == 0.0 => 'minus',
        $delta > 0 => 'trending-up',
        default => 'trending-down',
    };
@endphp

<article {{ $attributes->merge(['class' => 'group relative flex h-full flex-col justify-between overflow-hidden rounded-2xl border border-slate-200 bg-white p-3.5 transition-all sm:p-4 xl:p-4.5 hover:-translate-y-0.5 hover:border-teal-200 hover:shadow-[0_12px_28px_rgba(15,40,35,.08)]']) }}>
    <div class="flex items-start justify-between gap-2.5">
        <div class="min-w-0 flex-1">
            <span class="block text-[11.5px] font-medium leading-snug text-slate-500 sm:text-[12px]">{{ $label }}</span>
            <div class="mt-2 flex flex-wrap items-end gap-x-2 gap-y-1">
                <span class="text-[22px] font-semibold leading-none tracking-[-.03em] text-slate-800 tabular-nums sm:text-[26px] xl:text-[27px]">{{ $value }}</span>
                @if ($delta !== null)
                    <span class="mb-0.5 inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 text-[10px] font-bold tabular-nums {{ $deltaClass }}">
                        <i data-lucide="{{ $deltaIkon }}" class="size-3"></i>
                        {{ $delta > 0 ? '+' : '' }}{{ number_format($delta, 1, ',', '.') }}%
                    </span>
                @endif
            </div>
        </div>
        <span class="flex size-8 shrink-0 items-center justify-center rounded-xl sm:size-9 xl:size-10 {{ $peta['ikon'] }} transition-transform group-hover:scale-105">
            <i data-lucide="{{ $icon }}" class="size-4 sm:size-[18px] xl:size-5"></i>
        </span>
    </div>

    @if ($garis !== '')
        <svg class="mt-3 h-9 w-full {{ $peta['garis'] }}" viewBox="0 0 120 36" preserveAspectRatio="none" aria-hidden="true">
            <path d="{{ $area }}" class="fill-current opacity-10" />
            <polyline points="{{ $garis }}" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
        </svg>
    @endif

    @if ($rincian || $keterangan || $delta !== null)
        <div class="mt-3 flex items-end justify-between gap-2">
            <span class="min-w-0 flex-1 text-[10.5px] leading-4 text-slate-400">{{ $rincian ?? $keterangan }}</span>
            @if ($delta !== null)
                <span class="shrink-0 text-[9.5px] font-medium uppercase tracking-[.08em] text-slate-400">{{ $deltaLabel }}</span>
            @endif
        </div>
    @endif

    @if ($progres !== null)
        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
            <div class="h-full rounded-full {{ $peta['bar'] }} transition-all duration-700" style="width: {{ max(0, min(100, (int) $progres)) }}%"></div>
        </div>
    @endif
</article>
