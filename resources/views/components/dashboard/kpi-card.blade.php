@props([
    'icon',
    'watermarkIcon' => null,
    'title' => null,
    'label' => null,
    'value',
    'theme' => null,
    'warna' => null,
    'delta' => null,
    'comparison' => null,
    'deltaLabel' => 'vs kemarin',
    'sparkline' => null,
    'tren' => [],
    'subtitle' => null,
    'rincian' => null,
    'keterangan' => null,
    'progress' => null,
    'progres' => null,
    'href' => null,
])

@php
    $judul = (string) ($title ?? $label ?? '');
    $temaRaw = (string) ($theme ?? $warna ?? 'teal');
    $tema = match ($temaRaw) {
        'biru', 'sky' => 'sky',
        'ungu', 'violet' => 'violet',
        'amber' => 'amber',
        default => 'teal',
    };

    $ikonWatermark = (string) ($watermarkIcon ?? $icon ?? 'activity');
    $subteks = $subtitle ?? $rincian ?? $keterangan;
    $labelBanding = $comparison ?? $deltaLabel ?? 'vs kemarin';
    $dataSparkline = $sparkline ?? $tren ?? [];
    $progresMentah = $progress ?? $progres;
    $nilaiProgres = $progresMentah !== null ? max(0, min(100, (int) $progresMentah)) : null;

    $nilaiTren = array_values(array_map(fn ($nilai): int => (int) $nilai, (array) $dataSparkline));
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

    $nilaiDelta = $delta !== null ? (float) $delta : null;
    $deltaClass = match (true) {
        $nilaiDelta === null, $nilaiDelta == 0.0 => 'kpi-card-delta--flat',
        $nilaiDelta > 0 => 'kpi-card-delta--up',
        default => 'kpi-card-delta--down',
    };
    $deltaIkon = match (true) {
        $nilaiDelta === null, $nilaiDelta == 0.0 => 'minus',
        $nilaiDelta > 0 => 'trending-up',
        default => 'trending-down',
    };

    $tag = $href ? 'a' : 'article';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->merge([
        'class' => "kpi-card kpi-card--{$tema} group relative isolate flex h-full flex-col overflow-hidden rounded-2xl border p-4 sm:p-5",
    ]) }}>
    {{-- Lapisan warna bermekar (radial solid bloom) berpusat di kotak ikon kanan atas --}}
    <span class="kpi-card-bloom" aria-hidden="true"></span>

    {{-- Watermark SVG kontekstual di pojok kanan bawah --}}
    <div class="kpi-card-backdrop" aria-hidden="true">
        <svg data-watermark-icon="{{ $ikonWatermark }}" class="kpi-card-motif size-28 sm:size-32" viewBox="0 0 24 24"
            fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round">
            @switch($ikonWatermark)
                @case('clock')
                    <circle cx="12" cy="12" r="10" />
                    <path d="M12 6v6l4 2" />
                    @break
                @case('clipboard-list')
                    <rect width="8" height="4" x="8" y="2" rx="1" ry="1" />
                    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                    <path d="M12 11h4" />
                    <path d="M12 16h4" />
                    <path d="M8 11h.01" />
                    <path d="M8 16h.01" />
                    @break
                @case('users')
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                    <path d="M16 3.128a4 4 0 0 1 0 7.744" />
                    <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                    <circle cx="9" cy="7" r="4" />
                    @break
                @case('stethoscope')
                    <path d="M11 2v2" />
                    <path d="M5 2v2" />
                    <path d="M5 3H4a2 2 0 0 0-2 2v4a6 6 0 0 0 12 0V5a2 2 0 0 0-2-2h-1" />
                    <path d="M8 15a6 6 0 0 0 12 0v-3" />
                    <circle cx="20" cy="10" r="2" />
                    @break
                @case('heart-pulse')
                    <path d="M2 9.5a5.5 5.5 0 0 1 9.591-3.676.56.56 0 0 0 .818 0A5.49 5.49 0 0 1 22 9.5c0 2.29-1.5 4-3 5.5l-5.492 5.313a2 2 0 0 1-3 .019L5 15c-1.5-1.5-3-3.2-3-5.5" />
                    <path d="M3.22 13H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27" />
                    @break
                @case('check-circle-2')
                    <circle cx="12" cy="12" r="10" />
                    <path d="m16 9-5.5 5.5L8 12" />
                    @break
                @case('calendar-check')
                    <path d="M8 2v3" />
                    <path d="M16 2v3" />
                    <rect x="3" y="3" width="18" height="18" rx="2" />
                    <path d="M3 9h18" />
                    <path d="m9 15 2 2 4-4" />
                    @break
                @case('shield-check')
                    <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" />
                    <path d="m9 12 2 2 4-4" />
                    @break
                @case('user-cog')
                    <path d="M10 15H6a4 4 0 0 0-4 4v2" />
                    <path d="m14.305 16.53.923-.382" />
                    <path d="m15.228 13.852-.923-.383" />
                    <path d="m16.852 12.228-.383-.923" />
                    <path d="m16.852 17.772-.383.924" />
                    <path d="m19.148 12.228.383-.923" />
                    <path d="m19.53 18.696-.382-.924" />
                    <path d="m20.772 13.852.924-.383" />
                    <path d="m20.772 16.148.924.383" />
                    <circle cx="18" cy="15" r="3" />
                    <circle cx="9" cy="7" r="4" />
                    @break
                @case('pill')
                    <path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z" />
                    <path d="m8.5 8.5 7 7" />
                    @break
                @case('file-text')
                    <path d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z" />
                    <path d="M14 2v5a1 1 0 0 0 1 1h5" />
                    <path d="M10 9H8" />
                    <path d="M16 13H8" />
                    <path d="M16 17H8" />
                    @break
                @default
                    <path d="M22 12h-2.48a2 2 0 0 0-1.93 1.46l-2.35 8.36a.25.25 0 0 1-.48 0L9.24 2.18a.25.25 0 0 0-.48 0l-2.35 8.36A2 2 0 0 1 4.49 12H2" />
            @endswitch
        </svg>
    </div>

    {{-- Konten KPI utama --}}
    <div class="relative z-10 flex flex-1 flex-col">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <span class="kpi-card-title block text-[12.5px] font-medium">{{ $judul }}</span>
                <div class="mt-2 flex flex-wrap items-end gap-x-2 gap-y-1">
                    <span class="kpi-card-value text-[30px] font-semibold leading-none tracking-[-.04em] tabular-nums">{{ $value }}</span>
                    @if ($nilaiDelta !== null)
                        <span class="kpi-card-delta mb-0.5 inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 text-[10px] font-bold tabular-nums {{ $deltaClass }}">
                            <i data-lucide="{{ $deltaIkon }}" class="size-3 shrink-0" aria-hidden="true"></i>
                            {{ $nilaiDelta > 0 ? '+' : '' }}{{ number_format($nilaiDelta, 1, ',', '.') }}%
                        </span>
                    @endif
                </div>
            </div>

            <span class="kpi-card-icon flex size-10 shrink-0 items-center justify-center rounded-xl" aria-hidden="true">
                <i data-lucide="{{ $icon }}" class="size-5"></i>
            </span>
        </div>

        {{-- Area visual seragam setinggi 36px agar ritme 4 kartu selalu sejajar --}}
        <div class="mt-3 flex h-9 w-full items-end">
            @if ($garis !== '')
                <svg class="kpi-card-sparkline h-9 w-full" viewBox="0 0 120 36" preserveAspectRatio="none" aria-hidden="true">
                    <path class="kpi-card-sparkline-area" d="{{ $area }}" fill="currentColor" />
                    <polyline points="{{ $garis }}" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                </svg>
            @else
                <div class="flex w-full items-center gap-2 pb-1" aria-hidden="true">
                    <span class="kpi-card-status-dot size-1.5 shrink-0 rounded-full"></span>
                    <span class="kpi-card-status-text shrink-0 text-[10.5px] font-medium tabular-nums">
                        {{ $nilaiProgres !== null ? $nilaiProgres.'% proporsi hari ini' : 'Pantauan real-time' }}
                    </span>
                    <span class="kpi-card-status-line h-px flex-1"></span>
                </div>
            @endif
        </div>

        {{-- Footer kartu + progress bar rata bawah --}}
        <div class="mt-auto pt-3">
            <div class="flex items-center justify-between gap-2">
                <span class="kpi-card-subtitle min-w-0 flex-1 truncate text-[10.5px] leading-4">{{ $subteks }}</span>
                <div class="flex shrink-0 items-center gap-1.5">
                    @if ($nilaiDelta !== null)
                        <span class="kpi-card-comparison text-[9.5px] font-medium uppercase tracking-[.08em]">{{ $labelBanding }}</span>
                    @endif
                    @if ($href)
                        <i data-lucide="arrow-right" class="kpi-card-arrow size-3.5 shrink-0" aria-hidden="true"></i>
                    @endif
                </div>
            </div>

            @if ($nilaiProgres !== null)
                <div class="kpi-card-track mt-2 h-1.5 overflow-hidden rounded-full">
                    <div class="kpi-card-bar h-full rounded-full" style="width: {{ $nilaiProgres }}%;"></div>
                </div>
            @else
                <div class="mt-2 h-1.5" aria-hidden="true"></div>
            @endif
        </div>
    </div>
</{{ $tag }}>
