@extends('layouts.app')

@section('title', 'Pendaftaran Kunjungan')

@section('content')
    <x-page-header judul="Pendaftaran Kunjungan" deskripsi="Daftarkan pasien dan buat nomor antrean baru." />

    <form method="POST" action="{{ route('kunjungan.store') }}" class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
        @csrf

        <div data-pasien-pilih>
            <label class="mb-1.5 block text-[12px] font-semibold text-slate-700">Pilih pasien <span class="text-rose-500">*</span></label>
            <div data-pasien-cari data-cari-url="{{ route('pasien.cari') }}" data-tambah-url="{{ route('pasien.create') }}" class="relative">
                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="search" autocomplete="off" placeholder="Ketik nama, no. rekam medis, atau no. telepon…" value="{{ $pasien?->nama_lengkap }}" class="w-full rounded-lg border border-slate-200 bg-white py-2.5 pl-9 pr-3 text-[13px] text-slate-700 placeholder:text-slate-400 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                    <input type="hidden" name="id_pasien" value="{{ $pasien?->id_pasien }}">
                </div>
                <div data-pasien-hasil class="absolute left-0 right-0 top-[calc(100%+6px)] z-20 hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_14px_40px_rgba(15,40,35,.16)]"></div>
            </div>

            <div data-pasien-terpilih class="mt-2 {{ $pasien ? '' : 'hidden' }}">
                <div class="rounded-xl border border-teal-200 bg-teal-50/40 p-3.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span data-inisial class="flex size-9 shrink-0 items-center justify-center rounded-full bg-teal-solid text-[11px] font-bold text-white">{{ $pasien ? collect(explode(' ', $pasien->nama_lengkap))->take(2)->map(fn ($b) => mb_strtoupper(mb_substr($b, 0, 1)))->implode('') : '' }}</span>
                            <div class="min-w-0">
                                <p data-nama class="truncate text-[12.5px] font-semibold text-slate-800">{{ $pasien?->nama_lengkap ?? '-' }}</p>
                                <p class="mt-0.5 text-[10.5px] text-teal-700"><span data-rm class="font-mono">{{ $pasien?->nomor_rekam_medis ?? '-' }}</span> · <span data-jk>{{ $pasien?->jenis_kelamin?->label() ?? '-' }}</span></p>
                            </div>
                        </div>
                        <button type="button" data-pasien-batal class="shrink-0 rounded-md p-1 text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-500" aria-label="Ganti pasien"><i data-lucide="x" class="size-4"></i></button>
                    </div>
                    <dl class="mt-3 grid grid-cols-1 gap-x-4 gap-y-2 border-t border-teal-100 pt-3 text-[11px] sm:grid-cols-2">
                        <div class="flex items-center justify-between gap-2"><dt class="text-slate-400">Usia</dt><dd data-usia class="text-right font-semibold text-slate-700">{{ $pasien?->usia() !== null ? $pasien->usia().' tahun' : '-' }}</dd></div>
                        <div class="flex items-center justify-between gap-2"><dt class="text-slate-400">Tanggal lahir</dt><dd data-lahir class="text-right font-semibold text-slate-700">{{ $pasien?->tanggal_lahir?->translatedFormat('j F Y') ?? '-' }}</dd></div>
                        <div class="flex items-center justify-between gap-2"><dt class="text-slate-400">Telepon</dt><dd data-telepon class="text-right font-semibold text-slate-700">{{ $pasien?->nomor_telepon ?? '-' }}</dd></div>
                        <div class="flex items-center justify-between gap-2"><dt class="text-slate-400">No. identitas</dt><dd data-nik class="text-right font-semibold text-slate-700">{{ $pasien?->nomor_identitas ?? '-' }}</dd></div>
                        <div class="flex items-start justify-between gap-2 sm:col-span-2"><dt class="shrink-0 text-slate-400">Alamat</dt><dd data-alamat class="text-right font-semibold text-slate-700">{{ $pasien?->alamat ?? '-' }}</dd></div>
                    </dl>
                    <p class="mt-2 text-[10px] leading-4 text-slate-400">Data hanya untuk dilihat. Perubahan data pasien dilakukan oleh petugas administrasi.</p>
                </div>
            </div>

            @error('id_pasien')<p class="mt-1.5 text-[11px] text-rose-600">{{ $message }}</p>@enderror
            <p class="mt-1.5 text-[11px] text-slate-400">Belum terdaftar? <a href="{{ route('pasien.create') }}" class="font-semibold text-teal-700 hover:underline">Daftarkan pasien baru</a>.</p>
        </div>

        @php
            $hariIniIso = today()->format('Y-m-d');
            $besokIso = today()->addDay()->format('Y-m-d');
            $nilaiTanggalKunjungan = old('tanggal_kunjungan', $tanggal);
        @endphp

        <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 sm:items-start">
            <div>
                <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                    <label for="tanggal_kunjungan" class="block text-[12px] font-semibold text-slate-700">Tanggal kunjungan <span class="text-rose-500">*</span></label>
                    <div class="flex items-center gap-1.5" role="group" aria-label="Pilihan cepat tanggal kunjungan">
                        <button type="button"
                            data-dp-quick="#tanggal_kunjungan"
                            data-dp-offset="0"
                            aria-pressed="{{ $nilaiTanggalKunjungan === $hariIniIso ? 'true' : 'false' }}"
                            class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset transition-colors active:scale-95 {{ $nilaiTanggalKunjungan === $hariIniIso ? 'bg-teal-solid text-white shadow-xs ring-teal-solid' : 'bg-white text-slate-600 ring-slate-200 hover:bg-teal-50 hover:text-teal-700' }}">
                            Hari ini
                        </button>
                        <button type="button"
                            data-dp-quick="#tanggal_kunjungan"
                            data-dp-offset="1"
                            aria-pressed="{{ $nilaiTanggalKunjungan === $besokIso ? 'true' : 'false' }}"
                            class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset transition-colors active:scale-95 {{ $nilaiTanggalKunjungan === $besokIso ? 'bg-teal-solid text-white shadow-xs ring-teal-solid' : 'bg-white text-slate-600 ring-slate-200 hover:bg-teal-50 hover:text-teal-700' }}">
                            Besok
                        </button>
                    </div>
                </div>
                <x-date-picker
                    id="tanggal_kunjungan"
                    name="tanggal_kunjungan"
                    :value="$nilaiTanggalKunjungan"
                    :min="$hariIniIso"
                    :invalid="$errors->has('tanggal_kunjungan')" />
                @error('tanggal_kunjungan')<p class="mt-1.5 text-[11px] text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3 sm:mt-6">
                <p class="flex items-center gap-2 text-[11.5px] font-semibold text-slate-700">
                    <i data-lucide="calendar-days" class="size-3.5 text-teal-solid"></i>
                    Penjadwalan antrean otomatis
                </p>
                <p class="mt-1 text-[11px] leading-4 text-slate-500">Nomor urut antrean (A-001, dst.) dihitung otomatis sesuai tanggal kunjungan yang dipilih.</p>
            </div>
        </div>

        <div class="mt-5">
            <label for="keluhan_awal" class="mb-1.5 block text-[12px] font-semibold text-slate-700">Keluhan awal</label>
            <textarea id="keluhan_awal" name="keluhan_awal" rows="3" placeholder="Catat keluhan awal pasien (administratif)…" class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-[13px] text-slate-700 placeholder:text-slate-400 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">{{ old('keluhan_awal') }}</textarea>
            @error('keluhan_awal')<p class="mt-1.5 text-[11px] text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-100 pt-5">
            <a href="{{ route('kunjungan.index') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-[12.5px] font-semibold text-slate-600 transition-colors hover:bg-slate-50">Batal</a>
            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-teal-solid px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep">
                <i data-lucide="check" class="size-4"></i>Daftarkan & Cetak Antrean
            </button>
        </div>
    </form>
@endsection
