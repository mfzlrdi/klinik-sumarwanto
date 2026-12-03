@extends('layouts.app')

@section('title', 'Katalog Obat')

@section('content')
    <x-page-header judul="Katalog Obat" deskripsi="Daftar obat yang tersedia untuk digunakan dalam resep.">
        @can('create', \App\Models\Obat::class)
            <a href="{{ route('obat.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-teal-solid px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-all hover:-translate-y-0.5 hover:bg-teal-deep">
                <i data-lucide="plus" class="size-4"></i>Tambah Obat
            </a>
        @endcan
    </x-page-header>

    @php
        $adaFilterAktif = $cari !== '' || $filterStok !== '' || $statusAktif !== '' || $urut !== 'nama_asc';
        $daftarTabStok = [
            ['nilai' => '', 'label' => 'Semua', 'jumlah' => $ringkasanStok['semua'], 'aktif' => 'bg-teal-solid text-white ring-teal-solid', 'pasif' => 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50', 'badgeAktif' => 'bg-white/20 text-white', 'badgePasif' => 'bg-slate-100 text-slate-600'],
            ['nilai' => 'perlu_restock', 'label' => 'Perlu Restock', 'jumlah' => $ringkasanStok['perlu_restock'], 'aktif' => 'bg-rose-600 text-white ring-rose-600', 'pasif' => 'bg-rose-50/70 text-rose-700 ring-rose-200/80 hover:bg-rose-50', 'badgeAktif' => 'bg-white/20 text-white', 'badgePasif' => 'bg-rose-100 text-rose-700'],
            ['nilai' => 'habis', 'label' => 'Habis', 'jumlah' => $ringkasanStok['habis'], 'aktif' => 'bg-rose-600 text-white ring-rose-600', 'pasif' => 'bg-white text-rose-700 ring-rose-200/80 hover:bg-rose-50/60', 'badgeAktif' => 'bg-white/20 text-white', 'badgePasif' => 'bg-rose-50 text-rose-700'],
            ['nilai' => 'menipis', 'label' => 'Stok Menipis', 'jumlah' => $ringkasanStok['menipis'], 'aktif' => 'bg-amber-600 text-white ring-amber-600', 'pasif' => 'bg-white text-amber-800 ring-amber-200/80 hover:bg-amber-50/60', 'badgeAktif' => 'bg-white/20 text-white', 'badgePasif' => 'bg-amber-50 text-amber-800'],
            ['nilai' => 'tersedia', 'label' => 'Tersedia', 'jumlah' => $ringkasanStok['tersedia'], 'aktif' => 'bg-emerald-600 text-white ring-emerald-600', 'pasif' => 'bg-white text-emerald-700 ring-emerald-200/80 hover:bg-emerald-50/60', 'badgeAktif' => 'bg-white/20 text-white', 'badgePasif' => 'bg-emerald-50 text-emerald-700'],
        ];
    @endphp

    <section data-filter-search-root class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        {{-- Baris 1: Quick Filter Pills Status Stok --}}
        @fragment('filter-tabs')
            <div data-filter-sync="tabs" class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/50 px-4 py-3">
                <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Filter status stok obat">
                    @foreach ($daftarTabStok as $tab)
                        @php
                            $sedangAktif = $filterStok === $tab['nilai'];
                            $queryTab = array_filter([
                                'cari' => $cari !== '' ? $cari : null,
                                'stok' => $tab['nilai'] !== '' ? $tab['nilai'] : null,
                                'status' => $statusAktif !== '' ? $statusAktif : null,
                                'urut' => $urut !== 'nama_asc' ? $urut : null,
                            ], fn ($v) => $v !== null);
                        @endphp
                        <a href="{{ route('obat.index', $queryTab) }}"
                            role="tab"
                            data-filter-tab="{{ $tab['nilai'] }}"
                            aria-selected="{{ $sedangAktif ? 'true' : 'false' }}"
                            class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[11.5px] font-semibold ring-1 ring-inset transition-colors {{ $sedangAktif ? $tab['aktif'] : $tab['pasif'] }}">
                            <span>{{ $tab['label'] }}</span>
                            <span class="rounded-full px-1.5 py-0.2 text-[10px] font-bold tabular-nums {{ $sedangAktif ? $tab['badgeAktif'] : $tab['badgePasif'] }}">{{ $tab['jumlah'] }}</span>
                        </a>
                    @endforeach
                </div>
                <span class="text-[11.5px] font-medium text-slate-500 tabular-nums">
                    @if ($cari !== '')
                        {{ $obat->total() }} hasil untuk &ldquo;{{ $cari }}&rdquo;
                    @else
                        Menampilkan {{ $obat->total() }} obat
                    @endif
                </span>
            </div>
        @endfragment

        {{-- Baris 2: Pencarian, Filter Status Katalog & Pengurutan --}}
        <form method="GET" action="{{ route('obat.index') }}" data-filter-search-form class="flex flex-col gap-3 border-b border-slate-100 p-4 lg:flex-row lg:items-end lg:justify-between">
            <input type="hidden" name="stok" value="{{ $filterStok }}" data-filter-stok-hidden>
            <input type="hidden" name="per_page" value="{{ request('per_page', '') }}">

            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end">
                <div class="w-full sm:max-w-xs sm:flex-1">
                    <label for="cari" class="mb-1 block text-[11px] font-semibold text-slate-500">Cari obat</label>
                    <x-filter-search
                        id="cari"
                        name="cari"
                        :value="$cari"
                        placeholder="Cari nama, dosis, atau sediaan…"
                        aria-label="Cari obat" />
                </div>

                <div class="w-full sm:w-44">
                    <label for="status" class="mb-1 block text-[11px] font-semibold text-slate-500">Status katalog</label>
                    <select id="status" name="status" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-[12.5px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        <option value="" @selected($statusAktif === '')>Semua status</option>
                        <option value="aktif" @selected($statusAktif === 'aktif')>Aktif</option>
                        <option value="nonaktif" @selected($statusAktif === 'nonaktif')>Nonaktif</option>
                    </select>
                </div>

                <div class="w-full sm:w-64">
                    <label for="urut" class="mb-1 block text-[11px] font-semibold text-slate-500">Urutkan</label>
                    <select id="urut" name="urut" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-[12.5px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        <option value="nama_asc" @selected($urut === 'nama_asc')>Nama obat (A–Z)</option>
                        <option value="nama_desc" @selected($urut === 'nama_desc')>Nama obat (Z–A)</option>
                        <option value="prioritas_restock" @selected($urut === 'prioritas_restock')>Prioritas restock (Habis &amp; Menipis)</option>
                        <option value="stok_asc" @selected($urut === 'stok_asc')>Stok tersedikit</option>
                        <option value="stok_desc" @selected($urut === 'stok_desc')>Stok terbanyak</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-teal-solid px-3.5 py-2.5 text-[12px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep">
                        <i data-lucide="filter" class="size-3.5"></i>Terapkan
                    </button>
                    @fragment('filter-reset-aksi')
                        <span data-filter-sync="reset-aksi">
                            @if ($adaFilterAktif)
                                <a href="{{ route('obat.index') }}" data-filter-reset="semua" class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-[12px] font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                                    <i data-lucide="x" class="size-3.5"></i>Reset
                                </a>
                            @endif
                        </span>
                    @endfragment
                </div>
            </div>
        </form>

        @fragment('filter-hasil')
            <div data-filter-results>
                @if ($obat->isEmpty())
                    @if ($cari !== '')
                        <x-empty-state icon="search-x" title="Tidak ditemukan data untuk &ldquo;{{ $cari }}&rdquo;" description="Coba ubah filter stok, status, atau kata kunci pencarian.">
                            <button type="button" data-filter-reset="cari" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-600 transition-colors hover:border-teal-300 hover:text-teal-700">
                                <i data-lucide="x" class="size-3.5"></i>Reset pencarian
                            </button>
                        </x-empty-state>
                    @elseif ($adaFilterAktif)
                        <x-empty-state icon="search-x" title="Tidak ada obat yang cocok" description="Coba ubah filter stok atau status katalog.">
                            <button type="button" data-filter-reset="semua" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-600 transition-colors hover:border-teal-300 hover:text-teal-700">
                                <i data-lucide="x" class="size-3.5"></i>Reset pencarian
                            </button>
                        </x-empty-state>
                    @else
                        <x-empty-state icon="pill-bottle" title="Belum ada obat" description="Tambahkan obat ke katalog untuk digunakan dalam resep." />
                    @endif
                @else
                    <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($obat as $item)
                            @php
                                $statusStok = $item->statusStok();
                                $warnaAngkaStok = match ($statusStok) {
                                    'habis' => 'text-rose-600',
                                    'menipis' => 'text-amber-700',
                                    default => 'text-slate-800',
                                };
                            @endphp
                            <article class="rounded-xl border border-slate-200 p-4 transition-all hover:-translate-y-0.5 hover:border-teal-200 hover:shadow-[0_10px_24px_rgba(15,40,35,.08)]">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-teal-50 text-teal-600"><i data-lucide="pill-bottle" class="size-4"></i></span>
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ring-inset {{ $item->kelasBadgeStok() }}">{{ $item->labelStatusStok() }}</span>
                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $item->status_aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $item->status_aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                    </div>
                                </div>
                                <h3 data-highlight class="mt-3 text-[13px] font-semibold text-slate-800">{{ $item->nama_obat }}</h3>
                                <p data-highlight class="mt-0.5 text-[11.5px] text-slate-400">{{ collect([$item->kekuatan_obat, $item->bentuk_sediaan])->filter()->implode(' · ') ?: '-' }}</p>
                                <div class="mt-3 flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2">
                                    <span class="text-[11px] font-medium text-slate-500">Stok tersedia</span>
                                    <span class="text-[12.5px] font-bold tabular-nums {{ $warnaAngkaStok }}">{{ $item->stok }} {{ $item->satuan_obat }}</span>
                                </div>
                                <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3">
                                    <span class="text-[11px] text-slate-400 tabular-nums">Satuan: {{ $item->satuan_obat }} · Min. {{ $item->stok_minimum }}</span>
                                    @can('update', $item)
                                        <div class="flex items-center gap-1">
                                            <x-aksi-tombol :href="route('obat.edit', $item)" ikon="pencil" warna="amber" judul="Edit" />
                                            <form method="POST" action="{{ route('obat.destroy', $item) }}" data-confirm data-confirm-title="Hapus obat" data-confirm-message="Obat {{ $item->nama_obat }} akan dihapus dari katalog." data-confirm-label="Ya, hapus">
                                                @csrf @method('DELETE')
                                                <x-aksi-tombol type="submit" ikon="trash-2" warna="rose" judul="Hapus" />
                                            </form>
                                        </div>
                                    @endcan
                                </div>
                            </article>
                        @endforeach
                    </div>
                    <x-pagination :paginator="$obat" />
                @endif
            </div>
        @endfragment
    </section>
@endsection
