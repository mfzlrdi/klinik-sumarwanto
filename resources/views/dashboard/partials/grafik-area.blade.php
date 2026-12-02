@php
    $areaTujuh = $grafikArea['tujuh'] ?? [];
    $areaTigaPuluh = $grafikArea['tigaPuluh'] ?? [];

    $naik = (bool) ($areaTujuh['naik'] ?? true);
    $persen = $areaTujuh['persen'] ?? 0;
    $tinggiCanvas = $tinggiCanvas ?? null;
@endphp

<section class="flex {{ $tinggiCanvas ? '' : 'h-[420px]' }} min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 transition-shadow hover:shadow-[0_18px_40px_-28px_rgba(15,23,42,.35)]">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-[13.5px] font-semibold text-slate-800">Kunjungan praktik</h2>
            <p class="mt-0.5 text-[11px] text-slate-400" data-area-deskripsi>Jumlah kunjungan selama 7 hari terakhir.</p>
        </div>
        <div class="inline-flex rounded-lg bg-slate-100 p-1" data-area-periode-group role="group" aria-label="Pilih rentang kunjungan">
            <button type="button" data-area-periode="7" aria-pressed="true"
                class="rounded-md bg-white px-3 py-1 text-[11px] font-semibold text-slate-800 shadow-sm transition-colors">7 hari</button>
            <button type="button" data-area-periode="30" aria-pressed="false"
                class="rounded-md px-3 py-1 text-[11px] font-semibold text-slate-500 transition-colors hover:text-slate-700">30 hari</button>
        </div>
    </div>

    <div class="mt-4 flex flex-wrap items-end gap-x-3 gap-y-1">
        <p class="text-[28px] font-bold leading-none tracking-tight text-slate-800" data-area-total>{{ $areaTujuh['total'] ?? 0 }}</p>
        <p class="flex items-center gap-1 text-[11.5px] font-semibold {{ $naik ? 'text-emerald-600' : 'text-rose-600' }}" data-area-persen>
            <i data-lucide="{{ $naik ? 'trending-up' : 'trending-down' }}" class="size-3.5"></i>
            <span>{{ $naik ? '+' : '' }}{{ $persen }}%</span>
        </p>
        <p class="text-[11px] text-slate-400">dibanding periode sebelumnya</p>
    </div>

    <div class="relative mt-3 {{ $tinggiCanvas ? $tinggiCanvas : 'min-h-0 flex-1' }} w-full">
        <canvas data-grafik-area class="h-full! w-full!"
            data-tujuh="{{ json_encode($areaTujuh) }}"
            data-tiga-puluh="{{ json_encode($areaTigaPuluh) }}"></canvas>
    </div>
</section>
