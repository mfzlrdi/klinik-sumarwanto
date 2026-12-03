@extends('layouts.app')

@section('title', 'Daftar Resep')

@section('content')
    <x-page-header judul="Resep" deskripsi="Kelola resep yang dibuat oleh dokter." />

    <section data-filter-search-root class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('resep.index') }}" data-filter-search-form
            class="flex flex-col gap-3 border-b border-slate-100 p-4 lg:flex-row lg:items-end lg:justify-between">
            <input type="hidden" name="sort" value="{{ request('sort', '') }}">
            <input type="hidden" name="direction" value="{{ request('direction', '') }}">
            <input type="hidden" name="per_page" value="{{ request('per_page', '') }}">

            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end">
                <div class="w-full sm:max-w-xs sm:flex-1">
                    <label for="cari-resep" class="mb-1.5 block text-[11px] font-semibold text-slate-500">Cari resep</label>
                    <x-filter-search
                        id="cari-resep"
                        name="cari"
                        :value="$cari"
                        surface="white"
                        placeholder="Cari nomor resep, pasien, no. RM, atau dokter…"
                        aria-label="Cari resep" />
                </div>
                <div class="w-full sm:w-48">
                    <label for="status" class="mb-1.5 block text-[11px] font-semibold text-slate-500">Status</label>
                    <select id="status" name="status"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-[13px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        <option value="">Semua status</option>
                        <option value="draf" @selected($status === 'draf')>Draf</option>
                        <option value="difinalisasi" @selected($status === 'difinalisasi')>Difinalisasi</option>
                        <option value="dibatalkan" @selected($status === 'dibatalkan')>Dibatalkan</option>
                    </select>
                </div>
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-teal-solid px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep">
                    <i data-lucide="filter" class="size-4"></i>Terapkan
                </button>
            </div>

            @fragment('filter-ringkasan')
                <span data-filter-sync="ringkasan" class="shrink-0 text-[12px] font-medium text-slate-500 tabular-nums">
                    @if ($cari !== '')
                        {{ $resep->total() }} hasil dari {{ $totalSemua }} resep
                    @else
                        Menampilkan {{ $resep->count() }} dari {{ $resep->total() }} resep
                    @endif
                </span>
            @endfragment
        </form>

        @fragment('filter-hasil')
            <div data-filter-results>
                @if ($resep->isEmpty())
                    @if ($cari !== '')
                        <x-empty-state icon="search-x" title="Tidak ditemukan resep untuk &ldquo;{{ $cari }}&rdquo;"
                            description="Periksa kembali nomor resep, nama pasien, atau nama dokter.">
                            <button type="button" data-filter-reset="cari" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-600 transition-colors hover:border-teal-300 hover:text-teal-700">
                                <i data-lucide="x" class="size-3.5"></i>Reset pencarian
                            </button>
                        </x-empty-state>
                    @else
                        <x-empty-state icon="pill" title="Belum ada resep"
                            description="Resep yang dibuat dokter akan muncul di sini." />
                    @endif
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[760px] text-left">
                            <thead>
                                <tr
                                    class="border-b border-slate-100 bg-slate-50/60 text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">
                                    <x-sortable-th kunci="nomor_resep" label="Nomor Resep" />
                                    <th class="px-5 py-3">Pasien</th>
                                    <th class="px-5 py-3">Dokter</th>
                                    <th class="px-5 py-3">Item</th>
                                    <x-sortable-th kunci="status_resep" label="Status" />
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                @foreach ($resep as $item)
                                    <tr class="transition-colors hover:bg-slate-50/60">
                                        <td class="px-5 py-3.5" data-highlight><x-nomor-resep :nomor="$item->nomor_resep" /></td>
                                        <td class="px-5 py-3.5"><a href="{{ route('pasien.show', $item->kunjungan->pasien) }}"
                                                data-highlight
                                                class="font-semibold text-slate-700 hover:text-teal-700 hover:underline">{{ $item->kunjungan->pasien->nama_lengkap }}</a>
                                        </td>
                                        <td class="px-5 py-3.5 text-[12px] text-slate-500" data-highlight>
                                            {{ $item->dokter?->pengguna?->nama_lengkap ?? '-' }}</td>
                                        <td class="px-5 py-3.5 text-[12px] text-slate-500 tabular-nums">{{ $item->rincianResep->count() }} obat
                                        </td>
                                        <td class="px-5 py-3.5"><x-status-resep :status="$item->status_resep" /></td>
                                        <td class="px-5 py-3.5">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <x-aksi-tombol :href="route('resep.show', $item)" ikon="eye" warna="sky" judul="Detail" />
                                                <x-aksi-tombol :href="route('resep.cetak', [
                                                    'resep' => $item,
                                                    'kembali' => request()->getRequestUri(),
                                                ])" ikon="printer" warna="violet" judul="Cetak" />
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <x-pagination :paginator="$resep" />
                @endif
            </div>
        @endfragment
    </section>
@endsection
