@props([
    'id' => null,
    'name' => 'cari',
    'value' => '',
    'placeholder' => 'Cari data…',
    'ariaLabel' => null,
    'shortcut' => '/',
    'primary' => true,
    'global' => false,
    'size' => 'md',
    'surface' => 'slate',
    'rounded' => 'lg',
])

@php
    $nilai = (string) ($value ?? '');
    $adaNilai = trim($nilai) !== '';
    $adalahGlobal = (bool) $global;
    $adalahUtama = (bool) $primary && ! $adalahGlobal;
    $labelA11y = (string) ($ariaLabel ?? $attributes->get('aria-label') ?? $placeholder);

    $sudutKelas = $rounded === 'xl' ? 'rounded-xl' : 'rounded-lg';
    $latarKelas = $surface === 'white'
        ? 'bg-white'
        : 'bg-slate-50/80 focus-within:bg-white';
    $inputUkuranKelas = $size === 'sm'
        ? 'h-9 text-[12.5px]'
        : 'py-2.5 text-[12.5px] sm:text-[13px]';
@endphp

<div data-filter-search-box
    @if ($adalahUtama) data-filter-search-primary @endif
    @if ($adalahGlobal) data-filter-search-global @endif
    data-filter-shortcut="{{ $shortcut }}"
    {{ $attributes->except(['aria-label', 'id', 'name', 'value', 'placeholder'])->merge([
        'class' => "flex w-full items-center border border-slate-200 {$sudutKelas} {$latarKelas} transition-colors hover:border-slate-300 focus-within:border-teal-600 focus-within:bg-white focus-within:ring-2 focus-within:ring-teal-600/15",
    ]) }}>
    <span class="pointer-events-none flex shrink-0 items-center pl-3 text-slate-400" aria-hidden="true">
        <span data-filter-search-icon class="flex items-center">
            <i data-lucide="search" class="size-4"></i>
        </span>
        <span data-filter-search-spinner class="hidden items-center text-teal-600">
            <i data-lucide="refresh-cw" class="size-4 animate-spin"></i>
        </span>
    </span>

    <input
        @if ($id) id="{{ $id }}" @endif
        type="text"
        name="{{ $name }}"
        value="{{ $nilai }}"
        autocomplete="off"
        spellcheck="false"
        placeholder="{{ $placeholder }}"
        aria-label="{{ $labelA11y }}"
        data-filter-search-input
        @if ($adalahUtama) data-filter-search-primary-input @endif
        @if ($adalahGlobal) data-filter-search-global-input @endif
        class="min-w-0 flex-1 bg-transparent px-2.5 {{ $inputUkuranKelas }} text-slate-800 placeholder:text-slate-400 focus:outline-none">

    <span class="flex shrink-0 items-center pr-2.5">
        <kbd data-filter-search-kbd
            data-shortcut-kind="{{ $shortcut }}"
            aria-hidden="true"
            class="{{ $adaNilai ? 'hidden' : 'inline-flex' }} items-center gap-0.5 rounded-md border border-slate-200/90 bg-slate-100/90 px-1.5 py-0.5 font-sans text-[10.5px] font-medium leading-none text-slate-500 shadow-[0_1px_0_rgba(15,23,42,0.06)]">
            @if ($shortcut === 'mod+k')
                <span data-mod-key>Ctrl</span>
                <span>K</span>
            @else
                /
            @endif
        </kbd>

        <button type="button"
            data-filter-search-clear
            aria-label="Hapus pencarian"
            title="Hapus pencarian (Esc)"
            class="{{ $adaNilai ? 'flex' : 'hidden' }} size-6 items-center justify-center rounded-md text-slate-400 transition-colors hover:bg-slate-200/70 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-teal-600">
            <i data-lucide="x" class="size-3.5"></i>
        </button>
    </span>
</div>
