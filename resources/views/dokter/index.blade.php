@extends('layouts.app')

@section('title', 'Data Dokter')

@section('content')
    <x-page-header judul="Data Dokter" deskripsi="Kelola profil dokter yang terhubung dengan akun pengguna.">
        <a href="{{ route('dokter.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-teal-solid px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-all hover:-translate-y-0.5 hover:bg-teal-deep">
            <i data-lucide="plus" class="size-4"></i>Tambah Dokter
        </a>
    </x-page-header>

    <section data-filter-search-root class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between">
            <form method="GET" action="{{ route('dokter.index') }}" data-filter-search-form class="w-full sm:max-w-sm">
                <input type="hidden" name="sort" value="{{ request('sort', '') }}">
                <input type="hidden" name="direction" value="{{ request('direction', '') }}">
                <input type="hidden" name="per_page" value="{{ request('per_page', '') }}">

                <x-filter-search
                    id="cari-dokter"
                    name="cari"
                    :value="$cari"
                    placeholder="Cari nama dokter, no. SIP, atau telepon…"
                    aria-label="Cari dokter" />
            </form>

            @fragment('filter-ringkasan')
                <span data-filter-sync="ringkasan" class="shrink-0 text-[12px] font-medium text-slate-500 tabular-nums">
                    @if ($cari !== '')
                        {{ $dokter->total() }} hasil dari {{ $totalSemua }} dokter
                    @else
                        Menampilkan {{ $dokter->count() }} dari {{ $dokter->total() }} dokter
                    @endif
                </span>
            @endfragment
        </div>

        @fragment('filter-hasil')
            <div data-filter-results>
                @if ($dokter->isEmpty())
                    @if ($cari !== '')
                        <x-search-empty-state
                            entitas="dokter"
                            :katakunci="$cari"
                            deskripsi="Periksa kembali ejaan nama dokter, nomor SIP, atau telepon." />
                    @else
                        <x-empty-state icon="stethoscope" title="Belum ada dokter" description="Tambahkan profil dokter untuk mulai melayani pasien." />
                    @endif
                @else
                    <x-mobile-sort :opsi="['dibuat_pada' => 'Terbaru', 'nomor_sip' => 'No. SIP', 'nomor_telepon_profesional' => 'Telepon', 'status_aktif' => 'Status']"
                        default-sort="dibuat_pada" default-direction="desc" />

                    {{-- Kartu ringkas mobile (< md) --}}
                    <div class="divide-y divide-slate-100 md:hidden">
                        @foreach ($dokter as $item)
                            <article data-mobile-card class="px-4 py-3.5">
                                <div class="flex items-center gap-3">
                                    <x-avatar :akun="$item->pengguna" ukuran="size-10" teks="text-[11px]" />
                                    <div class="flex min-w-0 flex-1 items-start justify-between gap-2">
                                        <span data-highlight class="min-w-0 truncate text-[13.5px] font-semibold text-slate-900">{{ $item->pengguna?->nama_lengkap ?? '-' }}</span>
                                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[10.5px] font-semibold {{ $item->status_aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $item->status_aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                    </div>
                                </div>
                                <dl class="mt-3 grid grid-cols-2 gap-x-3 rounded-xl bg-slate-50/80 p-3">
                                    <div class="min-w-0">
                                        <dt class="text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">No. SIP</dt>
                                        <dd data-highlight class="mt-0.5 break-all text-[12.5px] font-medium text-slate-700 tabular-nums">{{ $item->nomor_sip ?? '-' }}</dd>
                                    </div>
                                    <div class="min-w-0">
                                        <dt class="text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">Telepon</dt>
                                        <dd data-highlight class="mt-0.5 text-[12.5px] font-medium text-slate-700 tabular-nums">{{ $item->nomor_telepon_profesional ?? '-' }}</dd>
                                    </div>
                                </dl>
                                <div class="mt-3 grid grid-cols-2 gap-2 border-t border-slate-100 pt-3">
                                    <x-aksi-kartu :href="route('dokter.edit', $item)" ikon="pencil" label="Edit" warna="amber" />
                                    <form method="POST" action="{{ route('dokter.destroy', $item) }}" data-confirm data-confirm-title="Hapus dokter" data-confirm-message="Profil dokter ini akan dihapus." data-confirm-label="Ya, hapus">
                                        @csrf @method('DELETE')
                                        <x-aksi-kartu type="submit" ikon="trash-2" label="Hapus" warna="rose" />
                                    </form>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full min-w-[640px] text-left">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50/60 text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">
                                    <th class="px-5 py-3">Nama</th>
                                    <x-sortable-th kunci="nomor_sip" label="No. SIP" />
                                    <x-sortable-th kunci="nomor_telepon_profesional" label="Telepon" />
                                    <x-sortable-th kunci="status_aktif" label="Status" />
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                @foreach ($dokter as $item)
                                    <tr class="transition-colors hover:bg-slate-50/60">
                                        <td class="px-5 py-3.5">
                                            <div class="flex items-center gap-3">
                                                <x-avatar :akun="$item->pengguna" ukuran="size-8" teks="text-[10px]" />
                                                <span data-highlight class="font-semibold text-slate-700">{{ $item->pengguna?->nama_lengkap ?? '-' }}</span>
                                            </div>
                                        </td>
                                        <td class="px-5 py-3.5 text-[12px] text-slate-500 tabular-nums" data-highlight>{{ $item->nomor_sip ?? '-' }}</td>
                                        <td class="px-5 py-3.5 text-[12px] text-slate-500 tabular-nums" data-highlight>{{ $item->nomor_telepon_profesional ?? '-' }}</td>
                                        <td class="px-5 py-3.5"><span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $item->status_aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $item->status_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                                        <td class="px-5 py-3.5">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <x-aksi-tombol :href="route('dokter.edit', $item)" ikon="pencil" warna="amber" judul="Edit" />
                                                <form method="POST" action="{{ route('dokter.destroy', $item) }}" data-confirm data-confirm-title="Hapus dokter" data-confirm-message="Profil dokter ini akan dihapus." data-confirm-label="Ya, hapus">
                                                    @csrf @method('DELETE')
                                                    <x-aksi-tombol type="submit" ikon="trash-2" warna="rose" judul="Hapus" />
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <x-pagination :paginator="$dokter" />
                @endif
            </div>
        @endfragment
    </section>
@endsection
