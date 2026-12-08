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
                        <x-search-empty-state
                            entitas="pasien"
                            :katakunci="$cari"
                            deskripsi="Periksa kembali ejaan nama, nomor rekam medis, NIK, atau telepon pasien." />
                    @else
                        <x-empty-state icon="users" title="Tidak ada data pasien" description="Mulai tambahkan pasien pertama Anda." />
                    @endif
                @else
                    <x-mobile-sort :opsi="[
                        'diperbarui_pada' => 'Terbaru Diperbarui',
                        'nomor_rekam_medis' => 'No. RM',
                        'nama_lengkap' => 'Nama Lengkap',
                        'jenis_kelamin' => 'Jenis Kelamin',
                        'tanggal_lahir' => 'Usia',
                        'kunjungan_count' => 'Jumlah Kunjungan',
                    ]" default-sort="diperbarui_pada" default-direction="desc" />

                    {{-- Kartu pasien + expand detail (< md) --}}
                    <div class="divide-y divide-slate-100 md:hidden">
                        @foreach ($pasien as $item)
                            @php
                                $idDetail = 'detail-pasien-'.$item->id_pasien;
                                $ringkasan = collect([
                                    $item->jenis_kelamin?->label(),
                                    $item->usia() !== null ? $item->usia().' tahun' : null,
                                ])->filter()->implode(' · ');
                            @endphp
                            <article data-mobile-card class="px-4 py-3.5">
                                <div class="flex items-start justify-between gap-2.5">
                                    <div class="flex min-w-0 items-center gap-2.5">
                                        <x-avatar :nama="$item->nama_lengkap" ukuran="size-10" teks="text-[12px]" warna="bg-teal-50 text-teal-700" class="ring-1 ring-teal-200/80" />
                                        <div class="min-w-0">
                                            <a href="{{ route('pasien.show', $item) }}" data-highlight
                                                class="block truncate text-[13.5px] font-semibold text-slate-900 hover:text-teal-700 hover:underline">{{ $item->nama_lengkap }}</a>
                                            <div class="mt-1" data-highlight><x-kode-rekam-medis :nomor="$item->nomor_rekam_medis" /></div>
                                        </div>
                                    </div>
                                    <button type="button" data-expand-trigger aria-expanded="false" aria-controls="{{ $idDetail }}"
                                        class="inline-flex min-h-10 shrink-0 items-center gap-1 whitespace-nowrap rounded-lg border border-slate-200 bg-white px-2.5 text-[11.5px] font-semibold text-slate-600 transition-colors hover:border-teal-300 hover:text-teal-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-500">
                                        <span data-expand-label>Lihat detail</span>
                                        <i data-lucide="chevron-down" data-expand-chevron class="size-3.5 shrink-0"></i>
                                    </button>
                                </div>
                                <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11.5px] text-slate-500">
                                    <span>{{ $ringkasan !== '' ? $ringkasan : '-' }}</span>
                                    <span class="text-slate-300">·</span>
                                    <span class="tabular-nums">{{ $item->kunjungan_count }} kunjungan</span>
                                    @if ($item->nomor_telepon)
                                        <span class="text-slate-300">·</span>
                                        <span data-highlight class="inline-flex items-center gap-1 font-medium text-slate-600 tabular-nums">
                                            <i data-lucide="phone" class="size-3 text-slate-400"></i>{{ $item->nomor_telepon }}
                                        </span>
                                    @endif
                                </div>

                                <div id="{{ $idDetail }}" class="mobile-card-accordion" data-open="false" aria-hidden="true">
                                    <div class="mobile-card-accordion-inner">
                                        <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2.5 rounded-xl bg-slate-50/80 p-3">
                                            <div class="col-span-2 min-w-0">
                                                <dt class="text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">NIK</dt>
                                                <dd data-highlight class="mt-0.5 break-all text-[12.5px] font-medium text-slate-700 tabular-nums">{{ $item->nomor_identitas ?: '-' }}</dd>
                                            </div>
                                            <div class="min-w-0">
                                                <dt class="text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">Tanggal lahir</dt>
                                                <dd class="mt-0.5 text-[12.5px] text-slate-700 tabular-nums">{{ $item->tanggal_lahir?->translatedFormat('j M Y') ?? '-' }}</dd>
                                            </div>
                                            <div class="min-w-0">
                                                <dt class="text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">Telepon</dt>
                                                <dd class="mt-0.5 text-[12.5px] text-slate-700 tabular-nums">{{ $item->nomor_telepon ?: '-' }}</dd>
                                            </div>
                                            <div class="col-span-2 min-w-0">
                                                <dt class="text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">Email</dt>
                                                <dd class="mt-0.5 break-all text-[12.5px] text-slate-700">{{ $item->alamat_email ?: '-' }}</dd>
                                            </div>
                                            <div class="col-span-2 min-w-0">
                                                <dt class="text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">Alamat</dt>
                                                <dd class="mt-0.5 text-[12.5px] leading-5 text-slate-700">{{ $item->alamat ?: '-' }}</dd>
                                            </div>
                                            <div class="col-span-2 min-w-0">
                                                <dt class="text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">Catatan administratif</dt>
                                                <dd class="mt-0.5 text-[12.5px] leading-5 text-slate-700">{{ $item->catatan_administratif ?: '-' }}</dd>
                                            </div>
                                        </dl>
                                    </div>
                                </div>

                                <div class="mt-3 grid auto-cols-fr grid-flow-col gap-2 border-t border-slate-100 pt-3">
                                    <x-aksi-kartu :href="route('pasien.show', $item)" ikon="eye" label="Detail" warna="sky" />
                                    @can('update', $item)
                                        <x-aksi-kartu :href="route('pasien.edit', $item)" ikon="pencil" label="Edit" warna="amber" />
                                    @endcan
                                    @can('delete', $item)
                                        <form method="POST" action="{{ route('pasien.destroy', $item) }}"
                                            data-confirm
                                            data-confirm-title="Hapus pasien"
                                            data-confirm-message="Data pasien {{ $item->nama_lengkap }} ({{ $item->nomor_rekam_medis }}) akan dihapus dari sistem."
                                            data-confirm-label="Ya, hapus">
                                            @csrf
                                            @method('DELETE')
                                            <x-aksi-kartu type="submit" ikon="trash-2" label="Hapus" warna="rose" />
                                        </form>
                                    @endcan
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div class="hidden overflow-x-auto md:block">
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
