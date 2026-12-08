@props([
    'id' => null,
    'name',
    'value' => '',
    'min' => null,
    'max' => null,
    'required' => true,
    'disabled' => false,
    'placeholder' => 'Pilih tanggal…',
    'format' => 'lengkap',
    'rangeStart' => null,
    'rangeEnd' => null,
    'invalid' => false,
    'ariaDescribedby' => null,
    'rounded' => 'lg',
])

@php
    $nilaiMentah = trim((string) ($value ?? ''));
    $nilaiIso = '';
    $teksTampil = '';

    if ($nilaiMentah !== '') {
        try {
            $karbon = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', substr($nilaiMentah, 0, 10));
            if ($karbon !== false) {
                $nilaiIso = $karbon->format('Y-m-d');
                $teksTampil = $format === 'pendek'
                    ? $karbon->locale('id')->translatedFormat('j M Y')
                    : $karbon->locale('id')->translatedFormat('l, j M Y');
            }
        } catch (\Throwable) {
            $nilaiIso = '';
            $teksTampil = '';
        }
    }

    $sudutKelas = $rounded === 'xl' ? 'rounded-xl' : 'rounded-lg';
    $kelasBorder = $invalid
        ? 'border-rose-400 ring-2 ring-rose-500/15'
        : 'border-slate-200 hover:border-slate-300';
    $bisaDikosongkan = ! $required;
    $tampilClearAwal = $bisaDikosongkan && $nilaiIso !== '' && ! $disabled;
@endphp

<div data-datepicker-wrapper {{ $attributes->only('class')->merge(['class' => 'relative']) }}>
    <input type="hidden"
        @if ($id) id="{{ $id }}" @endif
        name="{{ $name }}"
        value="{{ $nilaiIso }}"
        data-datepicker
        data-format="{{ $format }}"
        data-placeholder="{{ $placeholder }}"
        @if ($min) data-min="{{ $min }}" @endif
        @if ($max) data-max="{{ $max }}" @endif
        @if ($required) data-required="1" @endif
        @if ($disabled) disabled @endif
        @if ($rangeStart) data-range-start="{{ $rangeStart }}" @endif
        @if ($rangeEnd) data-range-end="{{ $rangeEnd }}" @endif
        @if ($invalid) aria-invalid="true" @endif>

    <button type="button"
        data-datepicker-trigger
        aria-haspopup="dialog"
        aria-expanded="false"
        @if ($disabled) disabled @endif
        @if ($invalid) aria-invalid="true" @endif
        @if ($ariaDescribedby) aria-describedby="{{ $ariaDescribedby }}" @endif
        class="flex w-full items-center justify-between gap-2 {{ $sudutKelas }} border {{ $kelasBorder }} bg-white px-3 py-2.5 text-left text-[13px] transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20 disabled:cursor-not-allowed disabled:opacity-60">
        <span data-datepicker-content class="flex min-w-0 flex-1 items-center gap-2.5 {{ $tampilClearAwal ? 'pr-7' : '' }}">
            <span class="flex size-5 shrink-0 items-center justify-center rounded-md bg-teal-soft/80 text-teal-solid">
                <i data-lucide="calendar-days" class="size-3.5"></i>
            </span>
            <span data-datepicker-display class="truncate tabular-nums {{ $teksTampil !== '' ? 'font-medium text-slate-900' : 'text-slate-500' }}">
                {{ $teksTampil !== '' ? $teksTampil : $placeholder }}
            </span>
        </span>
        <i data-lucide="chevron-down" data-datepicker-chevron class="size-4 shrink-0 text-slate-500 transition-transform duration-150"></i>
    </button>

    @if ($bisaDikosongkan)
        <button type="button"
            data-datepicker-clear
            title="Kosongkan tanggal"
            aria-label="Kosongkan tanggal"
            class="{{ $tampilClearAwal ? 'flex' : 'hidden' }} absolute right-[34px] top-1/2 size-5 -translate-y-1/2 items-center justify-center rounded-md text-slate-500 transition-colors hover:bg-rose-50 hover:text-rose-700 focus-visible:outline-2 focus-visible:outline-teal-600">
            <i data-lucide="x" class="size-3.5"></i>
        </button>
    @endif
</div>
