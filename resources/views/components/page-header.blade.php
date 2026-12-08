@props(['judul', 'deskripsi' => null, 'ikon' => null])

<div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
    <div>
        <h1 class="text-2xl font-bold leading-tight tracking-[-0.02em] text-slate-900 sm:text-[1.625rem]">{{ $judul }}</h1>
        @if ($deskripsi)
            <p class="mt-1 max-w-3xl text-sm leading-6 text-slate-600">{{ $deskripsi }}</p>
        @endif
    </div>
    @if (isset($slot) && trim($slot->toHtml()) !== '')
        <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
