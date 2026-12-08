@extends('layouts.app')

@section('title', 'Tindak Lanjut Obat')

@section('content')
    <x-page-header judul="Tindak Lanjut Obat" deskripsi="Kelola penyerahan obat untuk resep yang telah difinalisasi." />

    <section data-filter-search-root class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('pemenuhan.index') }}" data-filter-search-form
            class="flex flex-col gap-3 border-b border-slate-100 p-4 lg:flex-row lg:items-end lg:justify-between">
            <input type="hidden" name="sort" value="{{ request('sort', '') }}">
            <input type="hidden" name="direction" value="{{ request('direction', '') }}">
            <input type="hidden" name="per_page" value="{{ request('per_page', '') }}">

            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end">
                <div class="w-full sm:max-w-xs sm:flex-1">
                    <label for="cari-pemenuhan" class="mb-1.5 block text-[11px] font-semibold text-slate-500">Cari tindak lanjut</label>
                    <x-filter-search
                        id="cari-pemenuhan"
                        name="cari"
                        :value="$cari"
                        surface="white"
                        placeholder="Cari nomor resep, nama pasien, atau no. RM…"
                        aria-label="Cari tindak lanjut obat" />
                </div>
                <div class="w-full sm:w-52">
                    <label for="status" class="mb-1.5 block text-[11px] font-semibold text-slate-500">Status</label>
                    <select id="status" name="status"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-[13px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        <option value="">Semua status</option>
                        @foreach ($statusPemenuhan as $s)
                            <option value="{{ $s->value }}" @selected($status === $s->value)>{{ $s->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit"
                    class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg bg-teal-solid px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep sm:min-h-0 sm:w-auto">
                    <i data-lucide="filter" class="size-4"></i>Terapkan
                </button>
            </div>

            @fragment('filter-ringkasan')
                <span data-filter-sync="ringkasan" class="shrink-0 text-[12px] font-medium text-slate-500 tabular-nums">
                    @if ($cari !== '')
                        {{ $pemenuhan->total() }} hasil dari {{ $totalSemua }} tugas
                    @else
                        Menampilkan {{ $pemenuhan->count() }} dari {{ $pemenuhan->total() }} tugas
                    @endif
                </span>
            @endfragment
        </form>

        @fragment('filter-hasil')
            <div data-filter-results>
                @if ($pemenuhan->isEmpty())
                    @if ($cari !== '' || $status !== '')
                        <x-search-empty-state
                            entitas="tugas tindak lanjut"
                            :katakunci="$cari"
                            :ada-filter-lain="$status !== ''"
                            :reset-url="route('pemenuhan.index')"
                            deskripsi="Periksa kembali nomor resep, nama pasien, atau nomor rekam medis." />
                    @else
                        <x-empty-state icon="package-check" title="Tidak ada tugas"
                            description="Tugas tindak lanjut obat akan muncul di sini." />
                    @endif
                @else
                    <x-mobile-sort :opsi="['diperbarui_pada' => 'Terakhir Diperbarui', 'status_pemenuhan' => 'Status']"
                        default-sort="diperbarui_pada" default-direction="desc" />

                    {{-- Kartu operasional mobile (< md) --}}
                    <div class="divide-y divide-slate-100 md:hidden">
                        @foreach ($pemenuhan as $item)
                            <article data-mobile-card class="space-y-3 px-4 py-3.5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <span data-highlight class="block"><x-nomor-resep :nomor="$item->resep->nomor_resep" /></span>
                                        <a href="{{ route('pasien.show', $item->resep->kunjungan->pasien) }}" data-highlight
                                            class="mt-1.5 block truncate text-[13.5px] font-semibold text-slate-900 hover:text-teal-700 hover:underline">{{ $item->resep->kunjungan->pasien->nama_lengkap }}</a>
                                        <span data-highlight class="mt-0.5 block whitespace-nowrap text-[11px] text-slate-500 tabular-nums">{{ $item->resep->kunjungan->pasien->nomor_rekam_medis }}</span>
                                    </div>
                                    <div class="shrink-0">
                                        <x-status-pemenuhan :status="$item->status_pemenuhan" />
                                    </div>
                                </div>

                                <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-3">
                                    <p class="text-[12px] text-slate-500">
                                        <span class="text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">Item</span>
                                        <span class="ml-1 font-semibold text-slate-700 tabular-nums">{{ $item->resep->rincianResep->count() }} obat</span>
                                    </p>
                                    <div class="w-32 shrink-0">
                                        <x-aksi-kartu :href="route('pemenuhan.show', $item)" ikon="arrow-right" label="Proses" warna="primary" />
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full min-w-[760px] text-left">
                            <thead>
                                <tr
                                    class="border-b border-slate-100 bg-slate-50/60 text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">
                                    <th class="px-5 py-3">Resep</th>
                                    <th class="px-5 py-3">Pasien</th>
                                    <th class="px-5 py-3">Item</th>
                                    <x-sortable-th kunci="status_pemenuhan" label="Status" />
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                @foreach ($pemenuhan as $item)
                                    <tr class="transition-colors hover:bg-slate-50/60">
                                        <td class="px-5 py-3.5" data-highlight><x-nomor-resep :nomor="$item->resep->nomor_resep" /></td>
                                        <td class="px-5 py-3.5"><a
                                                href="{{ route('pasien.show', $item->resep->kunjungan->pasien) }}"
                                                data-highlight
                                                class="font-semibold text-slate-700 hover:text-teal-700 hover:underline">{{ $item->resep->kunjungan->pasien->nama_lengkap }}</a>
                                        </td>
                                        <td class="px-5 py-3.5 text-[12px] text-slate-500 tabular-nums">{{ $item->resep->rincianResep->count() }}
                                            obat</td>
                                        <td class="px-5 py-3.5"><x-status-pemenuhan :status="$item->status_pemenuhan" /></td>
                                        <td class="px-5 py-3.5">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <a href="{{ route('pemenuhan.show', $item) }}"
                                                    class="inline-flex items-center gap-1.5 rounded-lg bg-teal-solid px-3 py-2 text-[11.5px] font-semibold text-white shadow-sm hover:bg-teal-deep"><i
                                                        data-lucide="arrow-right" class="size-3.5"></i>Proses</a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <x-pagination :paginator="$pemenuhan" />
                @endif
            </div>
        @endfragment
    </section>
@endsection
