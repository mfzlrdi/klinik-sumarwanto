@props(['kunci', 'label' => null])

@php
    $judul = $label ?? $kunci;
    $aktif = request('sort') === $kunci;
    $arah = strtolower((string) request('direction', 'asc'));
    $berikut = $aktif && $arah === 'asc' ? 'desc' : 'asc';
    $aria = $aktif ? ($arah === 'asc' ? 'ascending' : 'descending') : 'none';
@endphp

<th scope="col" aria-sort="{{ $aria }}" {{ $attributes->merge(['class' => 'px-5 py-3']) }}>
    <a href="{{ request()->fullUrlWithQuery(['sort' => $kunci, 'direction' => $berikut]) }}"
        title="Urutkan berdasarkan {{ $judul }} ({{ $berikut === 'asc' ? 'menaik' : 'menurun' }})"
        class="group inline-flex items-center gap-1.5 whitespace-nowrap text-[10.5px] font-semibold uppercase tracking-[.06em] transition-colors {{ $aktif ? 'text-teal-700' : 'text-slate-400 hover:text-teal-600' }}">
        <span>{{ $judul }}</span>
        <span class="relative flex size-3.5 shrink-0 items-center justify-center" aria-hidden="true">
            <i data-lucide="{{ $aktif ? ($arah === 'asc' ? 'chevron-up' : 'chevron-down') : 'chevrons-up-down' }}"
                class="size-3.5 transition-transform duration-200 {{ $aktif ? '' : 'opacity-60 group-hover:opacity-100' }}"></i>
        </span>
    </a>
</th>
