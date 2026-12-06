@props([
    'entitas' => 'data',
    'katakunci' => '',
    'adaFilterLain' => false,
    'deskripsi' => null,
    'resetUrl' => null,
    'icon' => 'search-x',
])

@php
    $kataKunciBersih = trim((string) $katakunci);
    $sedangCari = $kataKunciBersih !== '';
    $deskripsiTampil = $deskripsi ?? ($sedangCari
        ? "Periksa kembali ejaan atau gunakan kata kunci {$entitas} yang berbeda."
        : "Coba ubah atau reset kombinasi filter untuk melihat daftar {$entitas}.");
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    <div class="flex size-12 items-center justify-center rounded-xl border border-slate-200/80 bg-slate-50 text-slate-400">
        <i data-lucide="{{ $icon }}" class="size-5"></i>
    </div>

    <p class="mt-3.5 max-w-md break-words text-[13.5px] font-semibold leading-snug text-slate-800">
        @if ($sedangCari)
            Tidak ditemukan {{ $entitas }} untuk <span class="text-teal-800">“{{ $kataKunciBersih }}”</span>
        @else
            Tidak ada {{ $entitas }} yang sesuai filter aktif.
        @endif
    </p>

    @if ($deskripsiTampil !== '')
        <p class="mt-1.5 max-w-sm text-[12px] leading-5 text-slate-500">
            {{ $deskripsiTampil }}
        </p>
    @endif

    <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
        @if ($sedangCari)
            <button
                type="button"
                data-filter-reset="cari"
                class="inline-flex h-8.5 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 text-[12px] font-medium text-slate-700 shadow-2xs transition hover:border-teal-300 hover:bg-teal-50/40 hover:text-teal-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600"
            >
                <i data-lucide="x" class="size-3.5"></i>
                Reset pencarian
            </button>

            @if ($adaFilterLain && $resetUrl)
                <a
                    href="{{ $resetUrl }}"
                    data-filter-reset="semua"
                    class="inline-flex h-8.5 items-center gap-1.5 rounded-lg border border-transparent px-3 text-[12px] font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
                >
                    <i data-lucide="rotate-ccw" class="size-3.5"></i>
                    Reset semua filter
                </a>
            @endif
        @elseif ($adaFilterLain && $resetUrl)
            <a
                href="{{ $resetUrl }}"
                data-filter-reset="semua"
                class="inline-flex h-8.5 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 text-[12px] font-medium text-slate-700 shadow-2xs transition hover:border-teal-300 hover:bg-teal-50/40 hover:text-teal-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600"
            >
                <i data-lucide="rotate-ccw" class="size-3.5"></i>
                Reset filter
            </a>
        @endif

        @if ($slot->isNotEmpty())
            {{ $slot }}
        @endif
    </div>
</div>
