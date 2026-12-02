@php
    $daftar = $tindakLanjutResep['daftar'] ?? collect();
    $jumlah = $tindakLanjutResep['jumlah'] ?? 0;
@endphp

<section class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white transition-shadow hover:shadow-[0_18px_40px_-28px_rgba(15,23,42,.35)]">
    <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
        <div>
            <h2 class="text-[13.5px] font-semibold text-slate-800">Tindak lanjut resep</h2>
            <p class="mt-0.5 text-[11px] text-slate-400">{{ $jumlah }} resep menunggu ditindaklanjuti.</p>
        </div>
        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-teal-50 text-teal-600">
            <i data-lucide="clipboard-list" class="size-5"></i>
        </span>
    </div>

    @if ($daftar->isEmpty())
        <x-empty-state icon="clipboard-list" title="Tidak ada tindak lanjut"
            description="Semua resep sudah ditindaklanjuti." />
    @else
        <ul class="divide-y divide-slate-50">
            @foreach ($daftar as $item)
                <li>
                    <a href="{{ route('pemenuhan.show', $item) }}"
                        class="group flex items-center gap-3 px-5 py-3 transition-colors hover:bg-teal-50/40">
                        <x-nomor-resep :nomor="$item->resep->nomor_resep" :salin="false" />
                        <span class="min-w-0 flex-1">
                            <span
                                class="block truncate text-[12.5px] font-semibold text-slate-700">{{ $item->resep->kunjungan->pasien->nama_lengkap }}</span>
                            <span
                                class="mt-0.5 block truncate text-[11px] text-slate-400">{{ $item->status_pemenuhan?->label() }}</span>
                        </span>
                        <i data-lucide="chevron-right"
                            class="size-4 shrink-0 text-slate-300 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-teal-600"></i>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="border-t border-slate-100 px-5 py-3">
            <a href="{{ route('pemenuhan.index') }}"
                class="inline-flex items-center gap-1.5 text-[11.5px] font-semibold text-teal-700 hover:underline">
                Lihat semua <i data-lucide="arrow-right" class="size-3.5"></i>
            </a>
        </div>
    @endif
</section>
