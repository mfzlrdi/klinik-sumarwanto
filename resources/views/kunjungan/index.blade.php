@extends('layouts.app')

@section('title', 'Antrean & Kunjungan')

@section('content')
    <x-page-header judul="Antrean & Kunjungan" deskripsi="Pantau daftar antrean pasien berdasarkan tanggal dan status.">
        @can('create', \App\Models\Kunjungan::class)
            <a href="{{ route('kunjungan.create') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-teal-solid px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-all hover:-translate-y-0.5 hover:bg-teal-deep">
                <i data-lucide="user-plus" class="size-4"></i>Daftarkan Kunjungan
            </a>
        @endcan
    </x-page-header>

    <section data-filter-search-root class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('kunjungan.index') }}" data-filter-search-form
            class="flex flex-col gap-3 border-b border-slate-100 p-4 xl:flex-row xl:items-end xl:justify-between">
            <input type="hidden" name="sort" value="{{ request('sort', '') }}">
            <input type="hidden" name="direction" value="{{ request('direction', '') }}">
            <input type="hidden" name="per_page" value="{{ request('per_page', '') }}">

            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end">
                <div class="w-full sm:max-w-xs sm:flex-1">
                    <label for="cari-kunjungan" class="mb-1.5 block text-[11px] font-semibold text-slate-500">Cari kunjungan</label>
                    <x-filter-search
                        id="cari-kunjungan"
                        name="cari"
                        :value="$cari"
                        surface="white"
                        placeholder="Cari pasien, no. RM, antrean, atau keluhan…"
                        aria-label="Cari kunjungan" />
                </div>
                <div class="w-full sm:w-[190px]">
                    <label for="tanggal" class="mb-1.5 block text-[11px] font-semibold text-slate-500">Tanggal</label>
                    <x-date-picker id="tanggal" name="tanggal" :value="$tanggal" format="pendek" class="w-full" />
                </div>
                <div class="w-full sm:w-[180px]">
                    <label for="status" class="mb-1.5 block text-[11px] font-semibold text-slate-500">Status</label>
                    <select id="status" name="status"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-[13px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        <option value="">Semua status</option>
                        @foreach ($statusKunjungan as $s)
                            <option value="{{ $s->value }}" @selected($status === $s->value)>{{ $s->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-teal-solid px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep">
                    <i data-lucide="filter" class="size-4"></i>Terapkan
                </button>
            </div>

            <div class="flex items-center justify-between gap-3 xl:justify-end">
                @fragment('filter-ringkasan')
                    <span data-filter-sync="ringkasan" class="text-[11.5px] font-medium text-slate-500 tabular-nums">
                        @if ($cari !== '')
                            {{ $kunjungan->total() }} hasil dari {{ $totalSemua }} kunjungan
                        @else
                            {{ $kunjungan->total() }} kunjungan
                        @endif
                    </span>
                @endfragment
                <span class="text-[11px] text-slate-400">Diperbarui {{ now()->format('H:i') }} WIB</span>
                <a href="{{ request()->fullUrl() }}" data-refresh
                    class="flex size-8 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-teal-50 hover:text-teal-700"
                    title="Muat ulang data" aria-label="Muat ulang data">
                    <i data-lucide="refresh-cw" class="size-4"></i>
                </a>
            </div>
        </form>

        @fragment('filter-hasil')
            <div data-filter-results>
                @if ($kunjungan->isEmpty())
                    @if ($cari !== '')
                        <x-empty-state icon="search-x" title="Tidak ditemukan kunjungan untuk &ldquo;{{ $cari }}&rdquo;"
                            description="Coba kata kunci nama pasien, nomor rekam medis, atau nomor antrean yang lain.">
                            <button type="button" data-filter-reset="cari" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-600 transition-colors hover:border-teal-300 hover:text-teal-700">
                                <i data-lucide="x" class="size-3.5"></i>Reset pencarian
                            </button>
                        </x-empty-state>
                    @else
                        <x-empty-state icon="clipboard-list" title="Tidak ada kunjungan"
                            description="Belum ada kunjungan pada tanggal yang dipilih." />
                    @endif
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[880px] text-left">
                            <thead>
                                <tr
                                    class="border-b border-slate-100 bg-slate-50/60 text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">
                                    <x-sortable-th kunci="nomor_antrean" label="Antrean" />
                                    <th class="px-5 py-3">Pasien</th>
                                    <th class="px-5 py-3">Keluhan</th>
                                    <x-sortable-th kunci="status_kunjungan" label="Status" />
                                    <x-sortable-th kunci="dibuat_pada" label="Waktu" />
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                @foreach ($kunjungan as $item)
                                    <tr class="transition-colors hover:bg-slate-50/60">
                                        <td class="px-5 py-3.5" data-highlight><x-nomor-antrean :nomor="$item->kodeAntrean()" /></td>
                                        <td class="px-5 py-3.5">
                                            <a href="{{ route('pasien.show', $item->pasien) }}"
                                                data-highlight
                                                class="font-semibold text-slate-700 hover:text-teal-700 hover:underline">{{ $item->pasien->nama_lengkap }}</a>
                                            <span
                                                data-highlight
                                                class="mt-0.5 block text-[10.5px] text-slate-400 tabular-nums">{{ $item->pasien->nomor_rekam_medis }}</span>
                                        </td>
                                        <td class="max-w-[220px] px-5 py-3.5 text-[12px] text-slate-500" data-highlight>
                                            {{ $item->keluhan_awal ? Str::limit($item->keluhan_awal, 50) : '-' }}</td>
                                        <td class="px-5 py-3.5">
                                            <div class="flex flex-col items-start gap-1">
                                                <x-status-kunjungan :status="$item->status_kunjungan" />
                                                @if ($item->lewatHariBelumSelesai())
                                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">
                                                        <i data-lucide="triangle-alert" class="size-3 shrink-0" aria-hidden="true"></i>
                                                        Lewat Hari · Perlu Diselesaikan
                                                    </span>
                                                @elseif ($item->status_kunjungan === \App\Enums\StatusKunjungan::Dibatalkan && $item->catatan_administratif)
                                                    <span class="max-w-[220px] truncate text-[10.5px] leading-4 text-rose-600/90" title="{{ $item->catatan_administratif }}">
                                                        {{ $item->dibatalkanOtomatis() ? 'Otomatis · melewati tanggal kunjungan' : Str::limit($item->catatan_administratif, 48) }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-[12px] text-slate-500 tabular-nums">Daftar {{ $item->dibuat_pada?->format('H:i') ?? '-' }}</td>
                                        <td class="px-5 py-3.5">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <x-aksi-tombol :href="route('kunjungan.show', $item)" ikon="eye" warna="sky" judul="Detail" />
                                                <x-aksi-tombol :href="route('kunjungan.cetak', $item)" ikon="printer" warna="violet"
                                                    judul="Cetak antrean" />
                                                @can('batalkan', $item)
                                                    @if (in_array($item->status_kunjungan?->value, ['menunggu', 'dipanggil'], true))
                                                        <form method="POST" action="{{ route('kunjungan.batalkan', $item) }}"
                                                            data-confirm
                                                            data-confirm-title="Batalkan antrean {{ $item->kodeAntrean() }}"
                                                            data-confirm-message="Antrean atas nama {{ $item->pasien->nama_lengkap }} akan dibatalkan. Tindakan ini tidak dapat dikembalikan."
                                                            data-confirm-label="Ya, batalkan">
                                                            @csrf
                                                            <input type="hidden" name="alasan_pembatalan" value="Dibatalkan oleh petugas.">
                                                            <x-aksi-tombol type="submit" ikon="x-circle" warna="rose" judul="Batalkan antrean" />
                                                        </form>
                                                    @endif
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <x-pagination :paginator="$kunjungan" />
                @endif
            </div>
        @endfragment
    </section>
@endsection
