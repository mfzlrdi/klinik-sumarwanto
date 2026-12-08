@php
    $data = $dataBreadcrumb ?? null;
    $tampil = is_array($data) && ($data['tampil'] ?? false);
    $kembali = $tampil ? ($data['kembali'] ?? null) : null;
    $itemAwal = $tampil ? ($data['item_awal'] ?? null) : null;
    $tersembunyi = $tampil ? ($data['tersembunyi'] ?? []) : [];
    $itemAkhir = $tampil ? ($data['item_akhir'] ?? []) : [];
    $semua = $tampil ? ($data['semua'] ?? []) : [];
    $hanyaSatu = count($semua) === 1;
    $labelTersembunyi = collect($tersembunyi)->pluck('label')->implode(' › ');
@endphp

@if ($tampil && $itemAwal)
    <div class="breadcrumb-masuk no-print mb-4 flex max-w-full items-center gap-2 sm:gap-2.5"
        data-breadcrumb-root
        data-breadcrumb-stack="{{ json_encode($semua, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}">
        @if ($kembali)
            <a href="{{ $kembali['url'] }}"
                data-breadcrumb-kembali
                data-fallback="{{ route('dashboard') }}"
                title="Kembali ke {{ $kembali['label'] }}"
                aria-label="Kembali ke {{ $kembali['label'] }}"
                class="group inline-flex shrink-0 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition-colors duration-200 hover:border-teal-200 hover:bg-teal-50/40 hover:text-[#0f5c52] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                <i data-lucide="arrow-left" class="size-3.5 transition-transform duration-200 group-hover:-translate-x-0.5"></i>
                <span class="hidden sm:inline">Kembali</span>
            </a>
        @endif

        <nav aria-label="Breadcrumb"
            data-breadcrumb-scroll
            class="breadcrumb-scroll min-w-0 max-w-full overflow-x-auto rounded-full border border-slate-200/90 bg-white/90 px-3.5 py-1.5 shadow-sm backdrop-blur">
            <ol class="flex flex-nowrap items-center gap-1.5 whitespace-nowrap text-xs">
                @if ($hanyaSatu)
                    <li class="inline-flex shrink-0 items-center">
                        <span aria-current="page" class="inline-flex items-center gap-1.5 font-semibold text-[#0f5c52]">
                            <i data-lucide="home" class="size-3.5 shrink-0"></i>
                            <span>{{ $itemAwal['label'] }}</span>
                        </span>
                    </li>
                @else
                    <li class="inline-flex shrink-0 items-center">
                        <a href="{{ $itemAwal['url'] }}"
                            title="{{ $itemAwal['label'] }}"
                            class="inline-flex items-center gap-1 rounded-md font-medium text-slate-600 transition-colors duration-150 hover:text-[#0f5c52] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                            <i data-lucide="home" class="size-3.5 shrink-0"></i>
                            <span class="hidden sm:inline">{{ $itemAwal['label'] }}</span>
                        </a>
                    </li>

                    @if (count($tersembunyi) > 0)
                        <li aria-hidden="true" class="inline-flex shrink-0 items-center">
                            <i data-lucide="chevron-right" class="size-3 text-slate-400"></i>
                        </li>
                        <li class="inline-flex shrink-0 items-center">
                            <span data-breadcrumb-ellipsis
                                title="Halaman sebelumnya: {{ $labelTersembunyi }}"
                                aria-label="{{ count($tersembunyi) }} halaman sebelumnya disembunyikan"
                                class="inline-flex select-none items-center rounded px-1 font-medium text-slate-600">…</span>
                        </li>
                    @endif

                    @foreach ($itemAkhir as $item)
                        <li aria-hidden="true" class="inline-flex shrink-0 items-center">
                            <i data-lucide="chevron-right" class="size-3 text-slate-400"></i>
                        </li>
                        <li class="inline-flex shrink-0 items-center">
                            @if ($loop->last)
                                <span aria-current="page"
                                    title="{{ $item['label'] }}"
                                    class="max-w-[180px] truncate font-semibold text-[#0f5c52] sm:max-w-[260px]">
                                    {{ $item['label'] }}
                                </span>
                            @else
                                <a href="{{ $item['url'] }}"
                                    title="{{ $item['label'] }}"
                                    class="max-w-[140px] truncate rounded-md font-medium text-slate-600 transition-colors duration-150 hover:text-[#0f5c52] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 sm:max-w-[200px]">
                                    {{ $item['label'] }}
                                </a>
                            @endif
                        </li>
                    @endforeach
                @endif
            </ol>
        </nav>
    </div>
@endif
