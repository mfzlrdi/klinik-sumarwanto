@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
    <x-page-header judul="Pengguna" deskripsi="Kelola akun pengguna dan penetapan peran.">
        <a href="{{ route('pengguna.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-teal-solid px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-all hover:-translate-y-0.5 hover:bg-teal-deep">
            <i data-lucide="plus" class="size-4"></i>Tambah Pengguna
        </a>
    </x-page-header>

    <section data-filter-search-root class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between">
            <form method="GET" action="{{ route('pengguna.index') }}" data-filter-search-form class="w-full sm:max-w-sm">
                <input type="hidden" name="sort" value="{{ request('sort', '') }}">
                <input type="hidden" name="direction" value="{{ request('direction', '') }}">
                <input type="hidden" name="per_page" value="{{ request('per_page', '') }}">

                <x-filter-search
                    id="cari-pengguna"
                    name="cari"
                    :value="$cari"
                    placeholder="Cari nama pengguna, email, atau peran…"
                    aria-label="Cari pengguna" />
            </form>

            @fragment('filter-ringkasan')
                <span data-filter-sync="ringkasan" class="shrink-0 text-[12px] font-medium text-slate-500 tabular-nums">
                    @if ($cari !== '')
                        {{ $daftarPengguna->total() }} hasil dari {{ $totalSemua }} pengguna
                    @else
                        Menampilkan {{ $daftarPengguna->count() }} dari {{ $daftarPengguna->total() }} pengguna
                    @endif
                </span>
            @endfragment
        </div>

        @fragment('filter-hasil')
            <div data-filter-results>
                @if ($daftarPengguna->isEmpty())
                    @if ($cari !== '')
                        <x-search-empty-state
                            entitas="pengguna"
                            :katakunci="$cari"
                            deskripsi="Periksa kembali ejaan nama, alamat email, atau nama peran." />
                    @else
                        <x-empty-state icon="user-cog" title="Belum ada pengguna" description="Tambahkan akun pengguna untuk mulai mengelola sistem." />
                    @endif
                @else
                    <x-mobile-sort :opsi="['dibuat_pada' => 'Terbaru', 'nama_lengkap' => 'Nama', 'alamat_email' => 'Email', 'status_aktif' => 'Status']"
                        default-sort="dibuat_pada" default-direction="desc" />

                    {{-- Kartu ringkas mobile (< md) --}}
                    <div class="divide-y divide-slate-100 md:hidden">
                        @foreach ($daftarPengguna as $item)
                            <article data-mobile-card class="px-4 py-3.5">
                                <div class="flex items-start gap-3">
                                    <x-avatar :akun="$item" ukuran="size-10" teks="text-[11px]" />
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-start justify-between gap-2">
                                            <span data-highlight class="min-w-0 truncate text-[13.5px] font-semibold text-slate-900">{{ $item->nama_lengkap }}</span>
                                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[10.5px] font-semibold {{ $item->status_aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $item->status_aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                        </div>
                                        <span data-highlight class="mt-0.5 block break-all text-[12px] text-slate-500">{{ $item->alamat_email }}</span>
                                        <div class="mt-1.5 flex flex-wrap gap-1">
                                            @foreach ($item->peran as $peran)
                                                <span data-highlight class="rounded-full bg-teal-50 px-2 py-0.5 text-[10.5px] font-semibold text-teal-700">{{ ucfirst($peran->nama_peran) }}</span>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-3 grid auto-cols-fr grid-flow-col gap-2 border-t border-slate-100 pt-3">
                                    <x-aksi-kartu :href="route('pengguna.edit', $item)" ikon="pencil" label="Edit" warna="amber" />
                                    @if ($item->id_pengguna !== auth()->id())
                                        <form method="POST" action="{{ route('pengguna.destroy', $item) }}" data-confirm data-confirm-title="Hapus pengguna" data-confirm-message="Akun {{ $item->nama_lengkap }} akan dihapus." data-confirm-label="Ya, hapus">
                                            @csrf @method('DELETE')
                                            <x-aksi-kartu type="submit" ikon="trash-2" label="Hapus" warna="rose" />
                                        </form>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full min-w-[680px] text-left">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50/60 text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">
                                    <x-sortable-th kunci="nama_lengkap" label="Nama" />
                                    <x-sortable-th kunci="alamat_email" label="Email" />
                                    <th class="px-5 py-3">Peran</th>
                                    <x-sortable-th kunci="status_aktif" label="Status" />
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                @foreach ($daftarPengguna as $item)
                                    <tr class="transition-colors hover:bg-slate-50/60">
                                        <td class="px-5 py-3.5">
                                            <div class="flex items-center gap-3">
                                                <x-avatar :akun="$item" ukuran="size-8" teks="text-[10px]" />
                                                <span data-highlight class="font-semibold text-slate-700">{{ $item->nama_lengkap }}</span>
                                            </div>
                                        </td>
                                        <td class="px-5 py-3.5 text-[12px] text-slate-500" data-highlight>{{ $item->alamat_email }}</td>
                                        <td class="px-5 py-3.5">
                                            <div class="flex flex-wrap gap-1">
                                                @foreach ($item->peran as $peran)
                                                    <span data-highlight class="rounded-full bg-teal-50 px-2 py-0.5 text-[10px] font-semibold text-teal-700">{{ ucfirst($peran->nama_peran) }}</span>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="px-5 py-3.5"><span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $item->status_aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $item->status_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                                        <td class="px-5 py-3.5">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <x-aksi-tombol :href="route('pengguna.edit', $item)" ikon="pencil" warna="amber" judul="Edit" />
                                                @if ($item->id_pengguna !== auth()->id())
                                                    <form method="POST" action="{{ route('pengguna.destroy', $item) }}" data-confirm data-confirm-title="Hapus pengguna" data-confirm-message="Akun {{ $item->nama_lengkap }} akan dihapus." data-confirm-label="Ya, hapus">
                                                        @csrf @method('DELETE')
                                                        <x-aksi-tombol type="submit" ikon="trash-2" warna="rose" judul="Hapus" />
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <x-pagination :paginator="$daftarPengguna" />
                @endif
            </div>
        @endfragment
    </section>
@endsection
