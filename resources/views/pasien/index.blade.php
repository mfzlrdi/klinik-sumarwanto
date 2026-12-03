@extends('layouts.app')

@section('title', 'Data Pasien')

@section('content')
    <x-page-header judul="Data Pasien" deskripsi="Kelola data pasien dan cari berdasarkan nama, nomor rekam medis, atau identitas.">
        @can('create', \App\Models\Pasien::class)
            <a href="{{ route('pasien.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-teal-solid px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-all hover:-translate-y-0.5 hover:bg-teal-deep">
                <i data-lucide="plus" class="size-4"></i>Pasien Baru
            </a>
        @endcan
    </x-page-header>

    <section data-filter-search-root class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between">
            <form method="GET" action="{{ route('pasien.index') }}" data-filter-search-form class="w-full sm:max-w-sm">
                <input type="hidden" name="sort" value="{{ request('sort', '') }}">
                <input type="hidden" name="direction" value="{{ request('direction', '') }}">
                <input type="hidden" name="per_page" value="{{ request('per_page', '') }}">

                <x-filter-search
                    id="cari-pasien"
                    name="cari"
                    :value="$cari"
                    placeholder="Cari nama, no. RM, NIK, atau telepon…"
                    aria-label="Cari pasien" />
            </form>

            @fragment('filter-ringkasan')
                <span data-filter-sync="ringkasan" class="shrink-0 text-[12px] font-medium text-slate-500 tabular-nums">
                    @if ($cari !== '')
                        {{ $pasien->total() }} hasil dari {{ $totalSemua }} pasien
                    @else
                        Menampilkan {{ $pasien->count() }} dari {{ $pasien->total() }} pasien
                    @endif
                </span>
            @endfragment
        </div>

        @fragment('filter-hasil')
            <div data-filter-results>
                @if ($pasien->isEmpty())
                    @if ($cari !== '')
                        <x-empty-state icon="search-x" title="Tidak ditemukan data untuk &ldquo;{{ $cari }}&rdquo;" description="Periksa kembali ejaan nama, nomor rekam medis, NIK, atau telepon pasien.">
                            <button type="button" data-filter-reset="cari" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-600 transition-colors hover:border-teal-300 hover:text-teal-700">
                                <i data-lucide="x" class="size-3.5"></i>Reset pencarian
                            </button>
                        </x-empty-state>
                    @else
                        <x-empty-state icon="users" title="Tidak ada data pasien" description="Mulai tambahkan pasien pertama Anda." />
                    @endif
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[680px] text-left">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50/60 text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">
                                    <x-sortable-th kunci="nomor_rekam_medis" label="No. RM" />
                                    <x-sortable-th kunci="nama_lengkap" label="Nama Lengkap" />
                                    <x-sortable-th kunci="jenis_kelamin" label="Jenis Kelamin" />
                                    <x-sortable-th kunci="tanggal_lahir" label="Usia" />
                                    <x-sortable-th kunci="kunjungan_count" label="Kunjungan" />
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                @foreach ($pasien as $item)
                                    <tr class="transition-colors hover:bg-slate-50/60">
                                        <td class="px-5 py-3.5" data-highlight><x-kode-rekam-medis :nomor="$item->nomor_rekam_medis" /></td>
                                        <td class="px-5 py-3.5">
                                            <a href="{{ route('pasien.show', $item) }}" data-highlight class="font-semibold text-slate-700 hover:text-teal-700 text-[13px] hover:underline">{{ $item->nama_lengkap }}</a>
                                        </td>
                                        <td class="px-5 py-3.5 text-[12px] text-slate-500">{{ $item->jenis_kelamin?->label() ?? '-' }}</td>
                                        <td class="px-5 py-3.5 text-[12px] text-slate-500 tabular-nums">{{ $item->usia() !== null ? $item->usia().' thn' : '-' }}</td>
                                        <td class="px-5 py-3.5"><span class="text-[12px] font-medium text-slate-600 tabular-nums">{{ $item->kunjungan_count }}</span></td>
                                        <td class="px-5 py-3.5">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <x-aksi-tombol :href="route('pasien.show', $item)" ikon="eye" warna="sky" judul="Lihat detail" />
                                                @can('update', $item)
                                                    <x-aksi-tombol :href="route('pasien.edit', $item)" ikon="pencil" warna="amber" judul="Edit" />
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <x-pagination :paginator="$pasien" />
                @endif
            </div>
        @endfragment
    </section>
@endsection
