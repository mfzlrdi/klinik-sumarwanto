@props(['paginator'])

@if ($paginator->total() > 0)
    <div class="flex flex-col gap-3 border-t border-slate-100 px-4 py-3.5 sm:px-5 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
            <p class="text-xs text-slate-600 tabular-nums">
                Menampilkan <span class="font-semibold text-slate-900">{{ $paginator->firstItem() ?? 0 }}-{{ $paginator->lastItem() ?? 0 }}</span>
                dari <span class="font-semibold text-slate-900">{{ $paginator->total() }}</span> data
            </p>

            <form method="GET" action="{{ request()->url() }}" class="flex items-center gap-1.5">
                @foreach (request()->except(['page', 'per_page']) as $kunci => $nilai)
                    @if (is_array($nilai))
                        @foreach ($nilai as $sub)
                            <input type="hidden" name="{{ $kunci }}[]" value="{{ $sub }}">
                        @endforeach
                    @else
                        <input type="hidden" name="{{ $kunci }}" value="{{ $nilai }}">
                    @endif
                @endforeach

                <label for="per-page-{{ $paginator->getPageName() }}" class="text-slate-500" aria-label="Jumlah entri per halaman">
                    <i data-lucide="table-2" class="size-3.5"></i>
                </label>
                <select id="per-page-{{ $paginator->getPageName() }}" name="per_page" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()" class="min-h-8 rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs md:min-h-0 text-slate-700 tabular-nums focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                    @foreach ([10, 25, 50, 100] as $pilihan)
                        <option value="{{ $pilihan }}" @selected($paginator->perPage() === $pilihan)>{{ $pilihan }}</option>
                    @endforeach
                </select>
                <span class="text-xs text-slate-600">entri per halaman</span>
            </form>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 lg:justify-end">
            <nav class="flex min-w-0 flex-wrap items-center gap-1" aria-label="Navigasi halaman">
                @if ($paginator->onFirstPage())
                    <span class="flex size-8 md:size-7 items-center justify-center rounded-md text-slate-400" aria-disabled="true"><i data-lucide="chevron-left" class="size-3.5"></i></span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="flex size-8 md:size-7 items-center justify-center rounded-md text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900" aria-label="Halaman sebelumnya"><i data-lucide="chevron-left" class="size-3.5"></i></a>
                @endif

                @php
                    $halamanIni = $paginator->currentPage();
                    $totalHalaman = $paginator->lastPage();
                    $rentang = $totalHalaman <= 7
                        ? range(1, $totalHalaman)
                        : collect(range(1, $totalHalaman))
                            ->filter(fn ($i) => $i === 1 || $i === $totalHalaman || abs($i - $halamanIni) <= 2)
                            ->values()
                            ->all();
                    $sebelumnya = 0;
                @endphp

                @foreach ($rentang as $i)
                    @if ($sebelumnya > 0 && $i - $sebelumnya > 1)
                        <span class="px-1 text-xs text-slate-500">…</span>
                    @endif

                    @if ($i === $halamanIni)
                        <span aria-current="page" class="flex size-8 md:size-7 items-center justify-center rounded-md bg-teal-solid text-xs font-semibold text-white tabular-nums">{{ $i }}</span>
                    @else
                        <a href="{{ $paginator->url($i) }}" class="flex size-8 md:size-7 items-center justify-center rounded-md text-xs font-medium text-slate-700 tabular-nums transition-colors hover:bg-slate-100 hover:text-slate-900">{{ $i }}</a>
                    @endif

                    @php $sebelumnya = $i; @endphp
                @endforeach

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="flex size-8 md:size-7 items-center justify-center rounded-md text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900" aria-label="Halaman berikutnya"><i data-lucide="chevron-right" class="size-3.5"></i></a>
                @else
                    <span class="flex size-8 md:size-7 items-center justify-center rounded-md text-slate-400" aria-disabled="true"><i data-lucide="chevron-right" class="size-3.5"></i></span>
                @endif
            </nav>

            <form method="GET" action="{{ request()->url() }}" data-pagination-jump class="flex items-center gap-1.5">
                @foreach (request()->except(['page']) as $kunci => $nilai)
                    @if (is_array($nilai))
                        @foreach ($nilai as $sub)
                            <input type="hidden" name="{{ $kunci }}[]" value="{{ $sub }}">
                        @endforeach
                    @else
                        <input type="hidden" name="{{ $kunci }}" value="{{ $nilai }}">
                    @endif
                @endforeach

                <label for="jump-{{ $paginator->getPageName() }}" class="text-xs text-slate-600">Ke halaman</label>
                <input id="jump-{{ $paginator->getPageName() }}" type="number" name="page" min="1" max="{{ $paginator->lastPage() }}" value="{{ $paginator->currentPage() }}" class="min-h-8 w-14 rounded-lg md:min-h-0 border border-slate-200 bg-white px-2 py-1 text-center text-xs text-slate-700 tabular-nums focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                <button type="submit" class="flex size-8 md:size-7 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 transition-colors hover:border-teal-300 hover:text-[#0f5c52]" aria-label="Pergi ke halaman"><i data-lucide="arrow-right" class="size-3.5"></i></button>
            </form>
        </div>
    </div>
@endif
