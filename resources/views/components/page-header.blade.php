@props(['judul', 'deskripsi' => null, 'ikon' => null])

<div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
    <div>
        <h1 class="text-[26px] font-semibold tracking-[-.03em] text-slate-800 sm:text-[28px]">{{ $judul }}</h1>
        @if ($deskripsi)
            <p class="mt-1 max-w-3xl text-[14px] leading-6 text-slate-500">{{ $deskripsi }}</p>
        @endif
    </div>
    @if (isset($slot) && trim($slot->toHtml()) !== '')
        <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
