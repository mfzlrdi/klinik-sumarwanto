@props([
    'opsi' => [],
    'defaultSort' => 'dibuat_pada',
    'defaultDirection' => 'desc',
    'breakpoint' => 'md',
])

@php
    /** @var array<string, string> $opsi */
    $kolomAktif = array_key_exists((string) request('sort'), $opsi) ? (string) request('sort') : $defaultSort;
    $arahMentah = strtolower((string) request('direction', $defaultDirection));
    $arahAktif = in_array($arahMentah, ['asc', 'desc'], true) ? $arahMentah : $defaultDirection;
    $arahBerikut = $arahAktif === 'asc' ? 'desc' : 'asc';
    $kelasTersembunyi = $breakpoint === 'lg' ? 'lg:hidden' : 'md:hidden';
    $idSelect = 'urutkan-mobile-'.Str::slug(request()->path() ?: 'beranda');
@endphp

<div {{ $attributes->merge(['class' => "$kelasTersembunyi border-b border-slate-100 bg-slate-50/55 px-4 py-2.5"]) }} data-mobile-sort>
    <form method="GET" action="{{ request()->url() }}" data-mobile-sort-form class="flex items-center gap-2">
        @foreach (request()->except(['sort', 'direction', 'page']) as $kunci => $nilai)
            @if (is_array($nilai))
                @foreach ($nilai as $sub)
                    <input type="hidden" name="{{ $kunci }}[]" value="{{ $sub }}">
                @endforeach
            @else
                <input type="hidden" name="{{ $kunci }}" value="{{ $nilai }}">
            @endif
        @endforeach
        <input type="hidden" name="direction" value="{{ $arahAktif }}">

        <label for="{{ $idSelect }}" class="inline-flex shrink-0 items-center gap-1.5 text-[11px] font-semibold uppercase tracking-[.06em] text-slate-400">
            <i data-lucide="arrow-up-down" class="size-3.5"></i>
            <span>Urutkan</span>
        </label>

        <select id="{{ $idSelect }}" name="sort" data-mobile-sort-select
            onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()"
            class="min-h-10 min-w-0 flex-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[12.5px] font-medium text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
            @foreach ($opsi as $kunci => $label)
                <option value="{{ $kunci }}" @selected($kunci === $kolomAktif)>{{ $label }}</option>
            @endforeach
        </select>

        <a href="{{ request()->fullUrlWithQuery(['sort' => $kolomAktif, 'direction' => $arahBerikut, 'page' => null]) }}"
            data-mobile-sort-direction
            title="Ubah arah urutan ({{ $arahBerikut === 'asc' ? 'menaik' : 'menurun' }})"
            aria-label="Arah urutan saat ini {{ $arahAktif === 'asc' ? 'menaik' : 'menurun' }}. Ketuk untuk membalik."
            class="inline-flex min-h-10 shrink-0 items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 text-[12px] font-semibold text-slate-600 transition-colors hover:border-teal-300 hover:text-teal-700 focus-visible:outline-2 focus-visible:outline-teal-500">
            <i data-lucide="{{ $arahAktif === 'asc' ? 'arrow-up' : 'arrow-down' }}" class="size-3.5"></i>
            <span>{{ $arahAktif === 'asc' ? 'Naik' : 'Turun' }}</span>
        </a>
    </form>
</div>
