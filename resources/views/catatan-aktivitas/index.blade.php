@extends('layouts.app')

@section('title', 'Catatan Aktivitas')

@section('content')
    @php
        $adaFilterAktif = collect($filter)->filter(fn ($v) => $v !== '')->isNotEmpty();
        $jumlahFilterAktif = collect($filter)->filter(fn ($v) => $v !== '')->count();
    @endphp

    <div data-audit-root class="space-y-5">
        <x-page-header
            judul="Catatan Aktivitas"
            deskripsi="Jejak audit transparan atas aktivitas petugas, rincian perubahan data, dan peristiwa otomatis sistem." />

        {{-- Mini KPI Strip --}}
        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
            <div class="flex items-center gap-3.5 rounded-2xl border border-slate-200 bg-white px-4 py-3.5 shadow-[0_1px_2px_rgba(15,40,35,.03)]">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-100">
                    <i data-lucide="scroll-text" class="size-5"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-medium text-slate-500">Total Aktivitas Tercatat</p>
                    <p class="mt-0.5 text-[20px] font-bold leading-tight text-slate-800 tabular-nums">{{ number_format($statistik['total'], 0, ',', '.') }}</p>
                </div>
            </div>

            <div class="flex items-center gap-3.5 rounded-2xl border border-slate-200 bg-white px-4 py-3.5 shadow-[0_1px_2px_rgba(15,40,35,.03)]">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-100">
                    <i data-lucide="activity" class="size-5"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-medium text-slate-500">Aktivitas Hari Ini</p>
                    <p class="mt-0.5 text-[20px] font-bold leading-tight text-slate-800 tabular-nums">{{ number_format($statistik['hari_ini'], 0, ',', '.') }}</p>
                </div>
            </div>

            <div class="flex items-center gap-3.5 rounded-2xl border border-slate-200 bg-white px-4 py-3.5 shadow-[0_1px_2px_rgba(15,40,35,.03)]">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-100">
                    <i data-lucide="users" class="size-5"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-medium text-slate-500">Petugas Aktif Hari Ini</p>
                    <p class="mt-0.5 text-[20px] font-bold leading-tight text-slate-800 tabular-nums">{{ number_format($statistik['petugas_aktif'], 0, ',', '.') }}</p>
                </div>
            </div>

            <div class="flex items-center gap-3.5 rounded-2xl border border-slate-200 bg-white px-4 py-3.5 shadow-[0_1px_2px_rgba(15,40,35,.03)]">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 ring-1 ring-inset ring-rose-100">
                    <i data-lucide="shield-x" class="size-5"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-medium text-slate-500">Aksi Kritis (Hapus & Batal)</p>
                    <p class="mt-0.5 text-[20px] font-bold leading-tight text-slate-800 tabular-nums">{{ number_format($statistik['aksi_kritis'], 0, ',', '.') }}</p>
                </div>
            </div>
        </div>

        {{-- Filter & Tabel Catatan Aktivitas --}}
        <section data-filter-search-root class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_1px_3px_rgba(15,40,35,.03)]">
            <form method="GET" action="{{ route('catatan-aktivitas.index') }}" data-filter-search-form class="border-b border-slate-100 bg-slate-50/50 p-4 sm:px-5">
                <input type="hidden" name="sort" value="{{ request('sort', '') }}">
                <input type="hidden" name="direction" value="{{ request('direction', '') }}">
                <input type="hidden" name="per_page" value="{{ request('per_page', '') }}">

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-12">
                    {{-- Pencarian bebas --}}
                    <div class="md:col-span-2 xl:col-span-4">
                        <label for="filter-q" class="mb-1 block text-[11px] font-semibold text-slate-600">Cari aktivitas</label>
                        <x-filter-search
                            id="filter-q"
                            name="q"
                            :value="$filter['q']"
                            surface="white"
                            placeholder="Cari pengguna, obat, pasien, IP, atau #ID…"
                            aria-label="Cari aktivitas" />
                    </div>

                    {{-- Filter Pengguna --}}
                    <div class="xl:col-span-3">
                        <label for="filter-pengguna" class="mb-1 block text-[11px] font-semibold text-slate-600">Pelaku / Pengguna</label>
                        <select
                            id="filter-pengguna"
                            name="pengguna_id"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-[13px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                            <option value="">Semua pelaku</option>
                            <option value="sistem" @selected($filter['pengguna_id'] === 'sistem')>Sistem Otomatis</option>
                            @foreach ($daftarPengguna as $akun)
                                <option value="{{ $akun->id_pengguna }}" @selected($filter['pengguna_id'] === (string) $akun->id_pengguna)>
                                    {{ $akun->nama_lengkap }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Jenis Aksi --}}
                    <div class="xl:col-span-2">
                        <label for="filter-jenis" class="mb-1 block text-[11px] font-semibold text-slate-600">Jenis Aksi</label>
                        <select
                            id="filter-jenis"
                            name="jenis"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-[13px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                            <option value="">Semua aksi</option>
                            <option value="autentikasi" @selected($filter['jenis'] === 'autentikasi')>Login & Logout</option>
                            @foreach ($daftarJenis as $itemJenis)
                                <option value="{{ $itemJenis->value }}" @selected($filter['jenis'] === $itemJenis->value)>
                                    {{ $itemJenis->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Modul / Entitas --}}
                    <div class="xl:col-span-3">
                        <label for="filter-entitas" class="mb-1 block text-[11px] font-semibold text-slate-600">Modul / Entitas</label>
                        <select
                            id="filter-entitas"
                            name="entitas"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-[13px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                            <option value="">Semua modul</option>
                            @foreach ($daftarEntitas as $kodeEntitas => $labelEntitas)
                                <option value="{{ $kodeEntitas }}" @selected($filter['entitas'] === $kodeEntitas)>
                                    {{ $labelEntitas }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Baris kedua: Rentang Tanggal & Tombol Aksi --}}
                <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div class="grid flex-1 grid-cols-1 gap-3 sm:max-w-[520px] sm:grid-cols-2">
                        <div>
                            <label for="tanggal_mulai" class="mb-1 block text-[11px] font-semibold text-slate-600">Dari tanggal</label>
                            <x-date-picker
                                id="tanggal_mulai"
                                name="tanggal_mulai"
                                :value="$filter['tanggal_mulai']"
                                :required="false"
                                range-end="#tanggal_selesai"
                                format="pendek"
                                placeholder="Tanggal mulai…" />
                        </div>
                        <div>
                            <label for="tanggal_selesai" class="mb-1 block text-[11px] font-semibold text-slate-600">Sampai tanggal</label>
                            <x-date-picker
                                id="tanggal_selesai"
                                name="tanggal_selesai"
                                :value="$filter['tanggal_selesai']"
                                :required="false"
                                range-start="#tanggal_mulai"
                                format="pendek"
                                placeholder="Tanggal akhir…" />
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @fragment('filter-ringkasan')
                            <span data-filter-sync="ringkasan" class="text-[11.5px] font-medium text-slate-500 tabular-nums sm:mr-1">
                                @if ($filter['q'] !== '')
                                    {{ $aktivitas->total() }} hasil untuk &ldquo;{{ $filter['q'] }}&rdquo;
                                @else
                                    Menampilkan {{ $aktivitas->count() }} dari {{ $aktivitas->total() }} log
                                @endif
                            </span>
                        @endfragment

                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-teal-solid px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-colors hover:bg-[#0a4a45] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                            <i data-lucide="list-filter" class="size-4"></i>
                            <span>Terapkan Filter</span>
                        </button>

                        @fragment('filter-reset-aksi')
                            <span data-filter-sync="reset-aksi">
                                @if ($adaFilterAktif)
                                    <a
                                        href="{{ route('catatan-aktivitas.index', array_filter(['per_page' => request('per_page')])) }}"
                                        data-filter-reset="semua"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-[12.5px] font-semibold text-slate-600 transition-colors hover:border-rose-200 hover:bg-rose-50/60 hover:text-rose-600">
                                        <i data-lucide="x" class="size-4"></i>
                                        <span>Reset ({{ $jumlahFilterAktif }})</span>
                                    </a>
                                @endif
                            </span>
                        @endfragment
                    </div>
                </div>
            </form>

            @fragment('filter-hasil')
                <div data-filter-results>
                    @if ($aktivitas->isEmpty())
                        @if ($filter['q'] !== '')
                            <x-empty-state icon="search-x" title="Tidak ditemukan data untuk &ldquo;{{ $filter['q'] }}&rdquo;"
                                description="Tidak ditemukan catatan aktivitas untuk kata kunci pencarian tersebut.">
                                <button type="button" data-filter-reset="cari" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-600 transition-colors hover:border-teal-300 hover:text-teal-700">
                                    <i data-lucide="x" class="size-3.5"></i>Reset pencarian
                                </button>
                            </x-empty-state>
                        @elseif ($adaFilterAktif)
                            <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                                <span class="flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <i data-lucide="search-x" class="size-6"></i>
                                </span>
                                <h3 class="mt-3 text-[14px] font-semibold text-slate-700">Tidak ada aktivitas yang cocok</h3>
                                <p class="mt-1 max-w-md text-[12px] leading-relaxed text-slate-500">
                                    Tidak ditemukan catatan aktivitas untuk kombinasi pencarian dan filter yang dipilih.
                                </p>
                                <a
                                    href="{{ route('catatan-aktivitas.index') }}"
                                    data-filter-reset="semua"
                                    class="mt-4 inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-teal-700 transition-colors hover:border-teal-300 hover:bg-teal-50/50">
                                    <i data-lucide="refresh-cw" class="size-3.5"></i>
                                    <span>Tampilkan semua aktivitas</span>
                                </a>
                            </div>
                        @else
                            <x-empty-state icon="scroll-text" title="Belum ada aktivitas" description="Aktivitas penting pengguna dan sistem akan tercatat secara otomatis di sini." />
                        @endif
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[880px] text-left">
                                <thead>
                                    <tr class="border-b border-slate-100 bg-slate-50/70 text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">
                                        <x-sortable-th kunci="dibuat_pada" label="Waktu" class="w-[185px]" />
                                        <th scope="col" class="w-[220px] px-5 py-3">Pengguna</th>
                                        <x-sortable-th kunci="jenis_aktivitas" label="Jenis" class="w-[155px]" />
                                        <x-sortable-th kunci="nama_entitas" label="Aktivitas & Data Terkait" />
                                        <th scope="col" class="w-[105px] px-5 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100/80">
                                    @foreach ($aktivitas as $item)
                                        @php
                                            $info = $terurai[$item->id_log_aktivitas] ?? null;
                                        @endphp
                                        @if ($info)
                                            <tr
                                                data-audit-row
                                                class="group cursor-pointer transition-colors hover:bg-teal-50/30">
                                                {{-- Waktu --}}
                                                <td class="px-5 py-3.5 align-top">
                                                    <span class="block text-[12.5px] font-semibold text-slate-700">{{ $info['waktu_relatif'] }}</span>
                                                    <span class="mt-0.5 block text-[11px] text-slate-400 tabular-nums">{{ $info['waktu_lengkap'] }}</span>
                                                </td>

                                                {{-- Pengguna --}}
                                                <td class="px-5 py-3.5 align-top">
                                                    @if ($info['aktor_sistem'])
                                                        <div class="flex items-center gap-2.5">
                                                            <span class="flex size-9 aspect-square shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 ring-1 ring-inset ring-slate-200">
                                                                <i data-lucide="settings" class="size-4" aria-hidden="true"></i>
                                                            </span>
                                                            <div class="min-w-0">
                                                                <span data-highlight class="block truncate text-[12.5px] font-semibold text-slate-700">{{ $info['aktor_nama'] }}</span>
                                                                <span class="mt-0.5 inline-flex items-center rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">Sistem</span>
                                                            </div>
                                                        </div>
                                                    @else
                                                        <div class="flex items-center gap-2.5">
                                                            <x-avatar
                                                                :nama="$info['aktor_nama']"
                                                                :foto="$info['aktor_foto']"
                                                                :inisial="$info['aktor_inisial']"
                                                                ukuran="size-9"
                                                                teks="text-[11px]"
                                                                warna="bg-teal-50 text-teal-700"
                                                                class="{{ $info['aktor_foto'] ? 'ring-1 ring-slate-200/80' : 'ring-1 ring-teal-200/80' }}" />
                                                            <div class="min-w-0">
                                                                <span data-highlight class="block truncate text-[12.5px] font-semibold text-slate-700">{{ $info['aktor_nama'] }}</span>
                                                                <span class="mt-0.5 inline-flex items-center rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-600">{{ $info['aktor_peran'] }}</span>
                                                            </div>
                                                        </div>
                                                    @endif
                                                </td>

                                                {{-- Jenis Aksi --}}
                                                <td class="px-5 py-3.5 align-top">
                                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset {{ $info['jenis_kelas'] }}">
                                                        <span class="size-1.5 shrink-0 rounded-full {{ $info['jenis_titik'] }}"></span>
                                                        <span>{{ $info['jenis_label'] }}</span>
                                                    </span>
                                                </td>

                                                {{-- Aktivitas & Data Terkait --}}
                                                <td class="px-5 py-3.5 align-top">
                                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold text-slate-500">
                                                        <i data-lucide="{{ $info['entitas_ikon'] }}" class="size-3.5 text-teal-600"></i>
                                                        <span data-highlight>{{ $info['entitas_label'] }}</span>
                                                        @if ($info['id_data'] > 0)
                                                            <span class="text-slate-300">·</span>
                                                            <span data-highlight class="font-mono text-[10.5px] text-slate-400">#{{ $info['id_data'] }}</span>
                                                        @endif
                                                    </div>

                                                    <p data-highlight class="mt-1 text-[12.5px] font-medium leading-snug text-slate-700">
                                                        {{ $info['kalimat'] }}
                                                    </p>

                                                    @if ($info['alasan'])
                                                        <p data-highlight class="mt-1 text-[11px] leading-relaxed text-slate-500">
                                                            <span class="font-semibold text-slate-600">Alasan:</span> {{ $info['alasan'] }}
                                                        </p>
                                                    @endif

                                                    <div class="mt-2 flex flex-wrap items-center gap-2">
                                                        @if ($info['tautan'])
                                                            <a
                                                                href="{{ $info['tautan'] }}"
                                                                data-stop-drawer
                                                                data-highlight
                                                                class="inline-flex max-w-full items-center gap-1.5 rounded-lg border border-teal-200/80 bg-teal-50/60 px-2.5 py-1 text-[11.5px] font-semibold text-teal-800 transition-colors hover:border-teal-300 hover:bg-teal-100/70">
                                                                <span class="truncate">{{ $info['judul_data'] }}</span>
                                                                <i data-lucide="arrow-up-right" class="size-3.5 shrink-0 text-teal-600"></i>
                                                            </a>
                                                        @elseif ($info['terhapus'])
                                                            <span class="inline-flex max-w-full items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11.5px] font-medium text-slate-500">
                                                                <i data-lucide="trash-2" class="size-3 shrink-0 text-slate-400"></i>
                                                                <span data-highlight class="truncate">{{ $info['judul_data'] }}</span>
                                                            </span>
                                                        @elseif ($info['entitas_kode'] !== 'autentikasi')
                                                            <span class="inline-flex max-w-full items-center gap-1.5 rounded-lg border border-slate-200/80 bg-slate-50/70 px-2.5 py-1 text-[11.5px] font-medium text-slate-600">
                                                                <span data-highlight class="truncate">{{ $info['judul_data'] }}</span>
                                                            </span>
                                                        @endif

                                                        @if (count($info['diff']) > 0)
                                                            <span class="inline-flex items-center gap-1 rounded-md bg-sky-50 px-2 py-0.5 text-[10.5px] font-semibold text-sky-700 ring-1 ring-inset ring-sky-200/70">
                                                                {{ count($info['diff']) }} perubahan atribut
                                                            </span>
                                                        @endif
                                                    </div>
                                                </td>

                                                {{-- Tombol Detail --}}
                                                <td class="px-5 py-3.5 text-right align-top">
                                                    <button
                                                        type="button"
                                                        data-audit-detail="{{ json_encode($info, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) }}"
                                                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11.5px] font-semibold text-slate-600 shadow-[0_1px_2px_rgba(15,40,35,.03)] transition-colors hover:border-teal-300 hover:bg-teal-50/60 hover:text-teal-700 focus-visible:outline-2 focus-visible:outline-teal-600"
                                                        aria-label="Lihat rincian aktivitas #{{ $info['id_log'] }}">
                                                        <i data-lucide="eye" class="size-3.5"></i>
                                                        <span>Detail</span>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <x-pagination :paginator="$aktivitas" />
                    @endif
                </div>
            @endfragment
        </section>

        {{-- Slide-Over Detail Drawer (dipindahkan ke body oleh JS agar bebas dari stacking context halaman) --}}
        <div
            data-audit-drawer
            class="audit-drawer fixed inset-0 z-[70] hidden"
            role="dialog"
            aria-modal="true"
            aria-hidden="true"
            aria-labelledby="judul-drawer-audit">
            <div data-audit-backdrop class="audit-drawer-backdrop absolute inset-0 bg-slate-900/45 backdrop-blur-[2px]"></div>

            <div class="pointer-events-none fixed inset-y-0 right-0 flex max-w-full pl-10">
                <div class="audit-drawer-panel pointer-events-auto flex h-full w-screen max-w-[520px] flex-col border-l border-slate-200 bg-white shadow-[-20px_0_50px_rgba(15,40,35,.22)]">
                    {{-- Header Drawer --}}
                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4 sm:px-6">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span data-drawer-jenis class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset"></span>
                                <span data-drawer-modul class="inline-flex items-center gap-1 text-[11.5px] font-semibold text-slate-500"></span>
                                <span data-drawer-id class="font-mono text-[11px] text-slate-400"></span>
                            </div>
                            <h2 id="judul-drawer-audit" class="mt-1.5 text-[15px] font-bold text-slate-800">Rincian Catatan Aktivitas</h2>
                        </div>

                        <button
                            type="button"
                            data-audit-tutup
                            class="flex size-8 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition-colors hover:border-slate-300 hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-teal-600"
                            aria-label="Tutup panel rincian">
                            <i data-lucide="x" class="size-4"></i>
                        </button>
                    </div>

                    {{-- Isi Drawer --}}
                    <div class="flex-1 space-y-5 overflow-y-auto overscroll-contain px-5 py-5 sm:px-6">
                        {{-- Ringkasan & Pelaku --}}
                        <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-4">
                            <p data-drawer-kalimat class="text-[13.5px] font-semibold leading-relaxed text-slate-800"></p>

                            <div data-drawer-alasan-wrap class="mt-2.5 hidden rounded-lg border border-amber-200/80 bg-amber-50/70 px-3 py-2 text-[12px] text-amber-900">
                                <span class="font-semibold">Alasan:</span>
                                <span data-drawer-alasan></span>
                            </div>

                            <div class="mt-3.5 flex items-center justify-between gap-3 border-t border-slate-200/70 pt-3.5">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span data-drawer-avatar class="relative inline-grid size-10 aspect-square shrink-0 place-items-center overflow-hidden rounded-full bg-teal-50 font-display text-[12px] font-bold text-teal-700 ring-1 ring-teal-200/80"></span>
                                    <div class="min-w-0">
                                        <p data-drawer-aktor class="truncate text-[12.5px] font-semibold text-slate-800"></p>
                                        <p data-drawer-peran class="text-[11px] font-medium text-slate-500"></p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p data-drawer-relatif class="text-[11.5px] font-semibold text-teal-700"></p>
                                    <p data-drawer-waktu class="mt-0.5 text-[11px] text-slate-500 tabular-nums"></p>
                                </div>
                            </div>
                        </div>

                        {{-- Data Terkait --}}
                        <div>
                            <h3 class="text-[11px] font-bold uppercase tracking-[.06em] text-slate-400">Data Terkait</h3>
                            <div data-drawer-target class="mt-2 rounded-xl border border-slate-200 bg-white p-3.5"></div>
                        </div>

                        {{-- Rincian Perubahan (Sebelum -> Sesudah) --}}
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-[11px] font-bold uppercase tracking-[.06em] text-slate-400">Perbandingan Perubahan Data</h3>
                                <span data-drawer-diff-count class="rounded-md bg-slate-100 px-2 py-0.5 text-[10.5px] font-semibold text-slate-600"></span>
                            </div>
                            <div data-drawer-diff class="mt-2"></div>
                        </div>

                        {{-- Informasi Kontekstual Tambahan --}}
                        <div data-drawer-meta-wrap class="hidden">
                            <h3 class="text-[11px] font-bold uppercase tracking-[.06em] text-slate-400">Keterangan Tambahan</h3>
                            <dl data-drawer-meta class="mt-2 divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white px-4 py-1"></dl>
                        </div>

                        {{-- Metadata Teknis --}}
                        <div>
                            <h3 class="text-[11px] font-bold uppercase tracking-[.06em] text-slate-400">Metadata Teknis & Keamanan</h3>
                            <dl class="mt-2 divide-y divide-slate-100 rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-1 text-[12px]">
                                <div class="flex items-center justify-between gap-4 py-2.5">
                                    <dt class="text-slate-500">ID Log Audit</dt>
                                    <dd data-drawer-meta-id class="font-mono font-semibold text-slate-700"></dd>
                                </div>
                                <div class="flex items-center justify-between gap-4 py-2.5">
                                    <dt class="text-slate-500">Alamat IP</dt>
                                    <dd data-drawer-ip class="font-mono font-medium text-slate-700"></dd>
                                </div>
                                <div class="flex items-start justify-between gap-4 py-2.5">
                                    <dt class="shrink-0 text-slate-500">Perangkat / Peramban</dt>
                                    <dd class="min-w-0 text-right">
                                        <span data-drawer-perangkat class="block font-medium text-slate-700"></span>
                                        <span data-drawer-ua class="mt-0.5 block break-all text-[10.5px] leading-snug text-slate-400"></span>
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    {{-- Footer Drawer --}}
                    <div class="flex items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/70 px-5 py-3.5 sm:px-6">
                        <span class="text-[11px] text-slate-400">Tekan <kbd class="rounded border border-slate-200 bg-white px-1.5 py-0.5 font-mono text-[10px] text-slate-600">Esc</kbd> untuk menutup</span>
                        <button
                            type="button"
                            data-audit-tutup
                            class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-[12px] font-semibold text-slate-700 transition-colors hover:bg-slate-100">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
