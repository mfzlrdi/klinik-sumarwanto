@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    @php
        $nilaiNamaPraktik = (string) old('nama_praktik', $pengaturan['nama_praktik']);
        $nilaiAlamat = (string) old('alamat_praktik', $pengaturan['alamat_praktik']);
        $nilaiTelepon = (string) old('nomor_telepon', $pengaturan['nomor_telepon']);
        $nilaiJam = (string) old('jam_operasional', $pengaturan['jam_operasional']);
        $nilaiLogoIkon = (string) old('logo_ikon', $pengaturan['logo_ikon']);
        $nilaiLogoNama = (string) old('logo_nama', $pengaturan['logo_nama']);
        $nilaiLogoSubjudul = (string) old('logo_subjudul', $pengaturan['logo_subjudul']);

        $alamatDanTelepon = collect([$nilaiAlamat, $nilaiTelepon])
            ->map(fn (string $v): string => trim($v))
            ->filter()
            ->implode(' · ');

        $formatJamValid = trim($nilaiJam) === ''
            || preg_match('/\d{1,2}[.:]\d{2}\s*[-\x{2013}]\s*\d{1,2}[.:]\d{2}/u', $nilaiJam) === 1;

        $daftarIkon = [
            'activity' => 'Aktivitas (garis denyut)',
            'stethoscope' => 'Stetoskop',
            'heart-pulse' => 'Detak jantung',
            'hospital' => 'Rumah sakit',
            'microscope' => 'Mikroskop',
            'shield-plus' => 'Perisai kesehatan',
        ];
    @endphp

    <x-page-header judul="Pengaturan" deskripsi="Konfigurasi identitas praktik, kop dokumen cetak, serta tampilan merek pada sidebar, halaman masuk, dan monitor antrean." />

    <div class="mb-5 flex items-start gap-2.5 rounded-xl border border-teal-100 bg-teal-50/60 px-4 py-3">
        <i data-lucide="info" class="mt-0.5 size-4 shrink-0 text-teal-600"></i>
        <div>
            <p class="text-[12px] font-semibold text-teal-800">Pengaturan ini langsung memengaruhi tampilan aplikasi.</p>
            <p class="mt-0.5 text-[11.5px] leading-5 text-teal-700/80">Gunakan panel <span class="font-semibold">Live Preview</span> di sisi kanan untuk memeriksa hasil sebelum menekan <span class="font-semibold">Simpan Pengaturan</span>.</p>
        </div>
    </div>

    <form method="POST"
        action="{{ route('pengaturan.update') }}"
        data-form-pengaturan
        class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        @csrf
        @method('PUT')

        {{-- KOLOM KIRI: FORM PENGATURAN (7/12) --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_14px_34px_-28px_rgba(13,92,86,.28)] lg:col-span-7">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/50 px-5 py-3.5 sm:px-7">
                <p class="flex items-center gap-2 text-[12px] font-semibold text-slate-700">
                    <span class="flex size-6 items-center justify-center rounded-md bg-teal-soft text-teal-solid">
                        <i data-lucide="settings" class="size-3.5"></i>
                    </span>
                    Konfigurasi Aplikasi
                </p>
                <p class="text-[11px] text-slate-500">
                    Kolom bertanda <span class="font-semibold text-rose-500">*</span> wajib diisi.
                </p>
            </div>

            <div class="divide-y divide-slate-100 p-5 sm:p-7">
                @if ($errors->any())
                    <div role="alert" class="mb-6 flex items-start gap-3 rounded-xl border border-rose-200/80 bg-rose-50/70 px-4 py-3.5 text-rose-800">
                        <i data-lucide="alert-circle" class="mt-0.5 size-4 shrink-0 text-rose-600"></i>
                        <div class="min-w-0 text-[12px] leading-5">
                            <p class="font-semibold">Periksa kembali isian pengaturan berikut:</p>
                            <ul class="mt-1 list-disc space-y-0.5 pl-4 text-[11.5px] text-rose-700">
                                @foreach ($errors->all() as $pesanError)
                                    <li>{{ $pesanError }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                {{-- SECTION 1: IDENTITAS & KOP DOKUMEN --}}
                <section class="pb-6">
                    <div class="mb-4 flex items-start gap-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-teal-soft text-teal-solid ring-1 ring-inset ring-teal-200/50">
                            <i data-lucide="building-2" class="size-4"></i>
                        </span>
                        <div>
                            <h2 class="text-[13.5px] font-bold tracking-tight text-slate-800">Identitas & Kop Dokumen</h2>
                            <p class="mt-0.5 text-[11.5px] text-slate-500">Nama, alamat, telepon, dan jam operasional yang tampil di tiket antrean, dashboard, dan kop dokumen cetak.</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-2">
                                <label for="nama_praktik" class="block text-[12px] font-semibold text-slate-700">
                                    Nama praktik <span class="text-rose-500">*</span>
                                </label>
                                <span class="text-[10.5px] font-medium text-slate-400">Wajib · Maks. 120</span>
                            </div>
                            <input id="nama_praktik"
                                name="nama_praktik"
                                type="text"
                                maxlength="120"
                                value="{{ $nilaiNamaPraktik }}"
                                required
                                placeholder="Contoh: Praktik Dokter Umum dr. Sumarwanto"
                                aria-describedby="hint-nama-praktik err-nama-praktik"
                                @if ($errors->has('nama_praktik')) aria-invalid="true" @endif
                                class="w-full rounded-xl border {{ $errors->has('nama_praktik') ? 'border-rose-300 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3.5 py-2.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                            <x-help-text id="hint-nama-praktik" text="Tampil pada tiket antrean serta kop cetak resep, surat sakit, dan laporan." />
                            <p id="err-nama-praktik" data-validasi-pesan="nama_praktik" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('nama_praktik')) hidden @endunless">{{ $errors->first('nama_praktik') }}</p>
                        </div>

                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-2">
                                <label for="alamat_praktik" class="block text-[12px] font-semibold text-slate-700">Alamat praktik</label>
                                <span class="text-[10.5px] font-medium text-slate-400">Opsional · Maks. 255</span>
                            </div>
                            <div class="relative">
                                <span class="pointer-events-none absolute left-3.5 top-3 text-slate-400">
                                    <i data-lucide="map-pin" class="size-4"></i>
                                </span>
                                <textarea id="alamat_praktik"
                                    name="alamat_praktik"
                                    rows="2"
                                    maxlength="255"
                                    placeholder="Contoh: Jl. Kesehatan No. 10, Yogyakarta"
                                    aria-describedby="hint-alamat-praktik err-alamat-praktik"
                                    @if ($errors->has('alamat_praktik')) aria-invalid="true" @endif
                                    class="w-full rounded-xl border {{ $errors->has('alamat_praktik') ? 'border-rose-300 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white py-2.5 pl-10 pr-3.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">{{ $nilaiAlamat }}</textarea>
                            </div>
                            <x-help-text id="hint-alamat-praktik" text="Tampil pada kop dokumen cetak resep, surat keterangan sakit, dan laporan." />
                            <p id="err-alamat-praktik" data-validasi-pesan="alamat_praktik" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('alamat_praktik')) hidden @endunless">{{ $errors->first('alamat_praktik') }}</p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <div class="mb-1.5 flex items-center justify-between gap-2">
                                    <label for="nomor_telepon" class="block text-[12px] font-semibold text-slate-700">Nomor telepon</label>
                                    <span class="text-[10.5px] font-medium text-slate-400">Opsional · Maks. 30</span>
                                </div>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                                        <i data-lucide="phone" class="size-4"></i>
                                    </span>
                                    <input id="nomor_telepon"
                                        name="nomor_telepon"
                                        type="tel"
                                        maxlength="30"
                                        inputmode="tel"
                                        value="{{ $nilaiTelepon }}"
                                        placeholder="Contoh: (0274) 123456"
                                        aria-describedby="hint-telepon err-telepon"
                                        @if ($errors->has('nomor_telepon')) aria-invalid="true" @endif
                                        class="w-full rounded-xl border {{ $errors->has('nomor_telepon') ? 'border-rose-300 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white py-2.5 pl-10 pr-3.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                                </div>
                                <x-help-text id="hint-telepon" text="Tampil di kop cetak laporan (gunakan angka, spasi, +, -, atau tanda kurung)." />
                                <p id="err-telepon" data-validasi-pesan="nomor_telepon" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('nomor_telepon')) hidden @endunless">{{ $errors->first('nomor_telepon') }}</p>
                            </div>

                            <div>
                                <div class="mb-1.5 flex items-center justify-between gap-2">
                                    <label for="jam_operasional" class="block text-[12px] font-semibold text-slate-700">Jam operasional</label>
                                    <span class="text-[10.5px] font-medium text-slate-400">Opsional · Maks. 120</span>
                                </div>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                                        <i data-lucide="clock" class="size-4"></i>
                                    </span>
                                    <input id="jam_operasional"
                                        name="jam_operasional"
                                        type="text"
                                        maxlength="120"
                                        value="{{ $nilaiJam }}"
                                        placeholder="Senin-Sabtu, 08.00-20.00 WIB"
                                        aria-describedby="hint-jam err-jam"
                                        @if ($errors->has('jam_operasional')) aria-invalid="true" @endif
                                        class="w-full rounded-xl border {{ $errors->has('jam_operasional') ? 'border-rose-300 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white py-2.5 pl-10 pr-3.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                                </div>
                                <x-help-text id="hint-jam" text="Dipakai di indikator jadwal dashboard & kop dokumen cetak. Sertakan rentang jam (mis. 08.00-20.00)." />
                                <p id="err-jam" data-validasi-pesan="jam_operasional" role="alert" class="mt-1.5 text-[11px] font-medium text-amber-700 @unless ($errors->has('jam_operasional')) hidden @endunless">{{ $errors->first('jam_operasional') }}</p>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- SECTION 2: TAMPILAN & LOGO APLIKASI --}}
                <section class="pt-6">
                    <div class="mb-4 flex items-start gap-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-200/70">
                            <i data-lucide="shapes" class="size-4"></i>
                        </span>
                        <div>
                            <h2 class="text-[13.5px] font-bold tracking-tight text-slate-800">Tampilan & Logo Aplikasi</h2>
                            <p class="mt-0.5 text-[11.5px] text-slate-500">Ikon dan nama merek yang tampil di sidebar, halaman masuk, monitor antrean, dan kop dokumen.</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-2">
                                <label for="logo_ikon" class="block text-[12px] font-semibold text-slate-700">
                                    Ikon logo <span class="text-rose-500">*</span>
                                </label>
                                <span class="text-[10.5px] font-medium text-slate-400">Wajib dipilih</span>
                            </div>
                            <select id="logo_ikon"
                                name="logo_ikon"
                                required
                                aria-describedby="hint-logo-ikon err-logo-ikon"
                                @if ($errors->has('logo_ikon')) aria-invalid="true" @endif
                                class="w-full rounded-xl border {{ $errors->has('logo_ikon') ? 'border-rose-300 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3.5 py-2.5 text-[13px] text-slate-700 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                                @foreach ($daftarIkon as $nilai => $label)
                                    <option value="{{ $nilai }}" @selected($nilaiLogoIkon === $nilai)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-help-text id="hint-logo-ikon" text="Ikon merek yang tampil di sidebar, halaman masuk, monitor antrean, dan kop cetak." />
                            <p id="err-logo-ikon" data-validasi-pesan="logo_ikon" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('logo_ikon')) hidden @endunless">{{ $errors->first('logo_ikon') }}</p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <div class="mb-1.5 flex items-center justify-between gap-2">
                                    <label for="logo_nama" class="block text-[12px] font-semibold text-slate-700">
                                        Nama logo <span class="text-rose-500">*</span>
                                    </label>
                                    <span class="text-[10.5px] font-medium text-slate-400">Wajib · Maks. 60</span>
                                </div>
                                <input id="logo_nama"
                                    name="logo_nama"
                                    type="text"
                                    maxlength="60"
                                    value="{{ $nilaiLogoNama }}"
                                    required
                                    placeholder="Contoh: Praktik Dokter"
                                    aria-describedby="hint-logo-nama err-logo-nama"
                                    @if ($errors->has('logo_nama')) aria-invalid="true" @endif
                                    class="w-full rounded-xl border {{ $errors->has('logo_nama') ? 'border-rose-300 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3.5 py-2.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                                <x-help-text id="hint-logo-nama" text="Judul utama merek di sidebar, halaman masuk, dan header monitor antrean." />
                                <p id="err-logo-nama" data-validasi-pesan="logo_nama" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('logo_nama')) hidden @endunless">{{ $errors->first('logo_nama') }}</p>
                            </div>

                            <div>
                                <div class="mb-1.5 flex items-center justify-between gap-2">
                                    <label for="logo_subjudul" class="block text-[12px] font-semibold text-slate-700">Subjudul logo</label>
                                    <span class="text-[10.5px] font-medium text-slate-400">Opsional · Maks. 60</span>
                                </div>
                                <input id="logo_subjudul"
                                    name="logo_subjudul"
                                    type="text"
                                    maxlength="60"
                                    value="{{ $nilaiLogoSubjudul }}"
                                    placeholder="Contoh: dr. Sumarwanto"
                                    aria-describedby="hint-logo-subjudul err-logo-subjudul"
                                    @if ($errors->has('logo_subjudul')) aria-invalid="true" @endif
                                    class="w-full rounded-xl border {{ $errors->has('logo_subjudul') ? 'border-rose-300 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3.5 py-2.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                                <x-help-text id="hint-logo-subjudul" text="Keterangan singkat pendamping nama logo, misalnya nama dokter." />
                                <p id="err-logo-subjudul" data-validasi-pesan="logo_subjudul" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('logo_subjudul')) hidden @endunless">{{ $errors->first('logo_subjudul') }}</p>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            {{-- ACTION FOOTER BAR --}}
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/60 px-5 py-4 sm:px-7">
                <a href="{{ route('antrean.monitor') }}"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-teal-700 transition-colors hover:text-teal-800">
                    <i data-lucide="monitor" class="size-4"></i>
                    <span>Buka Monitor Antrean</span>
                </a>
                <div class="flex items-center gap-2.5">
                    <button type="reset"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[12.5px] font-semibold text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                        <i data-lucide="refresh-cw" class="size-3.5"></i>
                        <span>Reset</span>
                    </button>
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-teal-solid px-5 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep active:scale-[0.99] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                        <i data-lucide="save" class="size-4"></i>
                        <span>Simpan Pengaturan</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: PANEL LIVE PREVIEW TERPADU & PANDUAN (5/12) --}}
        <aside class="space-y-4 lg:sticky lg:top-24 lg:col-span-5">
            {{-- MULTI-PREVIEW CARD --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_14px_34px_-28px_rgba(13,92,86,.28)]">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/70 px-4 py-3">
                    <p class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[.12em] text-slate-500">
                        <i data-lucide="eye" class="size-3.5 text-teal-solid"></i>
                        Pratinjau Tampilan
                    </p>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10.5px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200/80">
                        <span class="size-1.5 rounded-full bg-emerald-500"></span>
                        Live Preview
                    </span>
                </div>

                {{-- TAB SWITCHER --}}
                <div class="border-b border-slate-100 bg-white px-4 py-2.5">
                    <div class="grid grid-cols-4 gap-1 rounded-xl bg-slate-100/80 p-1 text-[11px] font-semibold" role="tablist" aria-label="Pilih pratinjau">
                        <button type="button" role="tab" aria-selected="true" data-preview-tab="semua"
                            class="rounded-lg bg-white px-2 py-1.5 text-teal-700 shadow-xs transition-colors">Semua</button>
                        <button type="button" role="tab" aria-selected="false" data-preview-tab="sidebar"
                            class="rounded-lg px-2 py-1.5 text-slate-500 transition-colors hover:text-slate-700">Sidebar</button>
                        <button type="button" role="tab" aria-selected="false" data-preview-tab="kop"
                            class="rounded-lg px-2 py-1.5 text-slate-500 transition-colors hover:text-slate-700">Kop Cetak</button>
                        <button type="button" role="tab" aria-selected="false" data-preview-tab="monitor"
                            class="rounded-lg px-2 py-1.5 text-slate-500 transition-colors hover:text-slate-700">Monitor</button>
                    </div>
                </div>

                <div class="space-y-4 p-4">
                    {{-- PREVIEW 1: SIDEBAR & HALAMAN MASUK --}}
                    <div data-preview-panel="sidebar">
                        <p class="mb-2 text-[10.5px] font-bold uppercase tracking-[.1em] text-slate-400">Sidebar & Halaman Masuk</p>
                        <div class="overflow-hidden rounded-xl bg-teal-solid p-3.5 text-white shadow-xs">
                            <div class="flex items-center gap-3">
                                <span data-preview-ikon
                                    class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white text-teal-700 shadow-sm">
                                    <x-logo-ikon :ikon="$nilaiLogoIkon" kelas="size-[21px]" />
                                </span>
                                <span class="min-w-0 leading-tight">
                                    <span data-preview-nama class="block truncate text-[13.5px] font-bold text-white">{{ $nilaiLogoNama }}</span>
                                    <span data-preview-subjudul class="mt-0.5 block truncate text-[10.5px] font-medium text-teal-200/85">{{ $nilaiLogoSubjudul }}</span>
                                </span>
                            </div>
                            <div class="mt-3 flex items-center gap-2 border-t border-white/10 pt-2.5 text-[10.5px] text-teal-100/75">
                                <span class="h-1.5 w-14 rounded-full bg-white/25"></span>
                                <span class="h-1.5 w-10 rounded-full bg-white/15"></span>
                                <span class="ml-auto rounded-md bg-white/15 px-2 py-0.5 text-[9.5px] font-semibold text-teal-50">Portal Klinik</span>
                            </div>
                        </div>
                    </div>

                    {{-- PREVIEW 2: KOP DOKUMEN CETAK --}}
                    <div data-preview-panel="kop">
                        <p class="mb-2 text-[10.5px] font-bold uppercase tracking-[.1em] text-slate-400">Kop Dokumen Cetak</p>
                        <div class="rounded-xl border border-slate-200/90 bg-slate-50/40 p-3.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex min-w-0 items-start gap-2.5">
                                    <span data-preview-ikon-statis
                                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-teal-solid text-white">
                                        <x-logo-ikon-cetak :ikon="$nilaiLogoIkon" kelas="size-4.5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p data-preview-praktik class="truncate text-[13px] font-bold leading-snug text-slate-800">{{ $nilaiNamaPraktik }}</p>
                                        <p data-preview-alamat-telp class="mt-0.5 text-[10.5px] leading-4 text-slate-500">
                                            {{ $alamatDanTelepon !== '' ? $alamatDanTelepon : 'Alamat & nomor telepon belum diisi' }}
                                        </p>
                                        <p data-preview-jam class="text-[10.5px] leading-4 text-slate-500">
                                            {{ $nilaiJam !== '' ? $nilaiJam : 'Jam operasional belum diisi' }}
                                        </p>
                                    </div>
                                </div>
                                <span class="shrink-0 rounded-md bg-teal-soft px-2 py-0.5 text-[9.5px] font-bold uppercase tracking-[.08em] text-teal-800">
                                    Resep / Surat
                                </span>
                            </div>
                            <div class="mt-3 h-[2px] rounded-full bg-teal-solid"></div>
                            <div class="mt-2.5 flex items-center justify-between text-[10px] text-slate-400">
                                <span>No. Dokumen: R-2026-0001</span>
                                <span>Pratinjau Kop Cetak</span>
                            </div>
                        </div>
                    </div>

                    {{-- PREVIEW 3: HEADER MONITOR ANTREAN --}}
                    <div data-preview-panel="monitor">
                        <p class="mb-2 text-[10.5px] font-bold uppercase tracking-[.1em] text-slate-400">Header Monitor Antrean</p>
                        <div class="rounded-xl border border-slate-200/90 bg-[#eef4f3] p-2.5">
                            <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200/80 bg-white px-3 py-2">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span data-preview-ikon
                                        class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-teal-solid text-white">
                                        <x-logo-ikon :ikon="$nilaiLogoIkon" kelas="size-4" />
                                    </span>
                                    <div class="min-w-0 leading-tight">
                                        <p data-preview-subjudul-upper class="truncate text-[9px] font-bold uppercase tracking-[.16em] text-teal-700">{{ $nilaiLogoSubjudul }}</p>
                                        <p data-preview-nama class="truncate text-[12px] font-bold text-slate-900">{{ $nilaiLogoNama }}</p>
                                    </div>
                                </div>
                                <div class="shrink-0 text-right leading-none">
                                    <p class="font-mono text-[12px] font-bold text-slate-800 tabular-nums">09:30:00</p>
                                    <p class="mt-0.5 text-[8.5px] font-medium text-slate-400">Monitor TV</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- CHECKLIST KELENGKAPAN VALIDASI --}}
                    <div class="border-t border-slate-100 pt-3.5">
                        <p class="mb-2 flex items-center gap-1.5 text-[10.5px] font-bold uppercase tracking-[.1em] text-slate-400">
                            <i data-lucide="list-checks" class="size-3.5"></i>
                            Kelengkapan Validasi
                        </p>
                        <ul class="space-y-1.5 text-[11.5px]">
                            <li data-cek-item="nama_praktik" class="flex items-center gap-2 {{ trim($nilaiNamaPraktik) !== '' ? 'text-teal-700 font-medium' : 'text-slate-400' }}">
                                <span data-cek-titik class="size-2 shrink-0 rounded-full {{ trim($nilaiNamaPraktik) !== '' ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                                <span>Nama praktik terisi (wajib)</span>
                            </li>
                            <li data-cek-item="logo_nama" class="flex items-center gap-2 {{ trim($nilaiLogoNama) !== '' ? 'text-teal-700 font-medium' : 'text-slate-400' }}">
                                <span data-cek-titik class="size-2 shrink-0 rounded-full {{ trim($nilaiLogoNama) !== '' ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                                <span>Nama logo terisi (wajib)</span>
                            </li>
                            <li data-cek-item="jam_operasional" class="flex items-center gap-2 {{ $formatJamValid ? 'text-teal-700 font-medium' : 'text-amber-700 font-medium' }}">
                                <span data-cek-titik class="size-2 shrink-0 rounded-full {{ $formatJamValid ? 'bg-emerald-500' : 'bg-amber-400' }}"></span>
                                <span>Format rentang jam operasional dikenali dashboard</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- PANDUAN PENGATURAN --}}
            <div class="rounded-2xl border border-teal-100/90 bg-teal-soft/55 p-4">
                <p class="mb-2.5 flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[.1em] text-teal-800">
                    <i data-lucide="info" class="size-3.5 text-teal-solid"></i>
                    Panduan pengaturan
                </p>
                <ul class="space-y-2 text-[11.5px] leading-5 text-slate-600">
                    <li class="flex gap-2">
                        <span class="mt-2 size-1.5 shrink-0 rounded-full bg-teal-600"></span>
                        <span><strong class="font-semibold text-slate-700">Identitas & kop dokumen:</strong> tampil pada tiket antrean, resep cetak, surat keterangan sakit, dan laporan kunjungan.</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="mt-2 size-1.5 shrink-0 rounded-full bg-teal-600"></span>
                        <span><strong class="font-semibold text-slate-700">Logo aplikasi:</strong> tampil konsisten di sidebar, halaman masuk, monitor antrean, dan kop dokumen cetak.</span>
                    </li>
                    <li class="flex gap-2">
                        <span class="mt-2 size-1.5 shrink-0 rounded-full bg-teal-600"></span>
                        <span><strong class="font-semibold text-slate-700">Jam operasional:</strong> rentang waktu seperti <code class="rounded bg-white/80 px-1 py-0.5 text-[11px] text-teal-800">08.00-20.00</code> dibaca otomatis untuk status buka/tutup di dashboard.</span>
                    </li>
                </ul>
            </div>
        </aside>
    </form>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('[data-form-pengaturan]');
            if (!form) {
                return;
            }

            const inputPraktik = form.querySelector('#nama_praktik');
            const inputAlamat = form.querySelector('#alamat_praktik');
            const inputTelepon = form.querySelector('#nomor_telepon');
            const inputJam = form.querySelector('#jam_operasional');
            const pilihIkon = form.querySelector('#logo_ikon');
            const inputLogoNama = form.querySelector('#logo_nama');
            const inputLogoSubjudul = form.querySelector('#logo_subjudul');

            const semuaIkonAnimasi = form.querySelectorAll('[data-preview-ikon]');
            const semuaIkonStatis = form.querySelectorAll('[data-preview-ikon-statis]');
            const semuaNamaLogo = form.querySelectorAll('[data-preview-nama]');
            const previewSubjudul = form.querySelector('[data-preview-subjudul]');
            const previewSubjudulUpper = form.querySelector('[data-preview-subjudul-upper]');
            const previewPraktik = form.querySelector('[data-preview-praktik]');
            const previewAlamatTelp = form.querySelector('[data-preview-alamat-telp]');
            const previewJam = form.querySelector('[data-preview-jam]');

            const tombolTab = form.querySelectorAll('[data-preview-tab]');
            const panelPreview = form.querySelectorAll('[data-preview-panel]');

            const animasiLogo = {
                activity: 'logo-anim-ecg',
                stethoscope: 'logo-anim-swing',
                'heart-pulse': 'logo-anim-beat',
                hospital: 'logo-anim-breathe',
                microscope: 'logo-anim-wiggle',
                'shield-plus': 'logo-anim-shield',
            };

            const polaTelepon = /^[0-9+\-\s()]*$/;
            const polaRentangJam = /\d{1,2}[.:]\d{2}\s*[-\u2013]\s*\d{1,2}[.:]\d{2}/;

            const aturCek = (kunci, status) => {
                const baris = form.querySelector(`[data-cek-item="${kunci}"]`);
                if (!baris) {
                    return;
                }
                const titik = baris.querySelector('[data-cek-titik]');
                if (status === 'valid') {
                    baris.className = 'flex items-center gap-2 text-teal-700 font-medium';
                    if (titik) titik.className = 'size-2 shrink-0 rounded-full bg-emerald-500';
                } else if (status === 'peringatan') {
                    baris.className = 'flex items-center gap-2 text-amber-700 font-medium';
                    if (titik) titik.className = 'size-2 shrink-0 rounded-full bg-amber-400';
                } else {
                    baris.className = 'flex items-center gap-2 text-slate-400';
                    if (titik) titik.className = 'size-2 shrink-0 rounded-full bg-slate-300';
                }
            };

            const aturPesan = (kunci, pesan, inputEl, peringatan = false) => {
                const el = form.querySelector(`[data-validasi-pesan="${kunci}"]`);
                if (el) {
                    el.textContent = pesan || '';
                    el.classList.toggle('hidden', !pesan);
                    el.classList.toggle('text-rose-600', !peringatan);
                    el.classList.toggle('text-amber-700', peringatan);
                }
                if (inputEl && !peringatan) {
                    inputEl.classList.toggle('border-rose-300', Boolean(pesan));
                    inputEl.classList.toggle('border-slate-200', !pesan);
                    inputEl.setAttribute('aria-invalid', pesan ? 'true' : 'false');
                }
            };

            const segarkanIkon = () => {
                const nilai = pilihIkon?.value || 'activity';
                const animasi = animasiLogo[nilai] ?? 'logo-anim-beat';

                semuaIkonAnimasi.forEach((wadah) => {
                    const ukuran = wadah.classList.contains('size-8') ? 'size-4' : 'size-[21px]';
                    wadah.innerHTML = `<i data-lucide="${nilai}" class="${ukuran} ${animasi}"></i>`;
                    window.renderLucide?.(wadah);
                });

                semuaIkonStatis.forEach((wadah) => {
                    wadah.innerHTML = `<i data-lucide="${nilai}" class="size-4.5"></i>`;
                    window.renderLucide?.(wadah);
                });
            };

            const segarkanSemua = () => {
                const praktik = inputPraktik?.value.trim() ?? '';
                const alamat = inputAlamat?.value.trim() ?? '';
                const telepon = inputTelepon?.value.trim() ?? '';
                const jam = inputJam?.value.trim() ?? '';
                const logoNama = inputLogoNama?.value.trim() ?? '';
                const logoSubjudul = inputLogoSubjudul?.value.trim() ?? '';

                semuaNamaLogo.forEach((el) => {
                    el.textContent = logoNama || 'Praktik Dokter';
                });
                if (previewSubjudul) {
                    previewSubjudul.textContent = logoSubjudul;
                }
                if (previewSubjudulUpper) {
                    previewSubjudulUpper.textContent = logoSubjudul;
                }
                if (previewPraktik) {
                    previewPraktik.textContent = praktik || 'Nama Praktik Belum Diisi';
                }
                if (previewAlamatTelp) {
                    const gabungan = [alamat, telepon].filter(Boolean).join(' · ');
                    previewAlamatTelp.textContent = gabungan || 'Alamat & nomor telepon belum diisi';
                }
                if (previewJam) {
                    previewJam.textContent = jam || 'Jam operasional belum diisi';
                }

                aturCek('nama_praktik', praktik !== '' ? 'valid' : 'kosong');
                aturCek('logo_nama', logoNama !== '' ? 'valid' : 'kosong');
                aturCek('jam_operasional', jam === '' || polaRentangJam.test(jam) ? 'valid' : 'peringatan');
            };

            tombolTab.forEach((tombol) => {
                tombol.addEventListener('click', () => {
                    const target = tombol.dataset.previewTab;

                    tombolTab.forEach((item) => {
                        const aktif = item === tombol;
                        item.setAttribute('aria-selected', aktif ? 'true' : 'false');
                        item.className = aktif
                            ? 'rounded-lg bg-white px-2 py-1.5 text-teal-700 shadow-xs transition-colors'
                            : 'rounded-lg px-2 py-1.5 text-slate-500 transition-colors hover:text-slate-700';
                    });

                    panelPreview.forEach((panel) => {
                        const tampil = target === 'semua' || panel.dataset.previewPanel === target;
                        panel.classList.toggle('hidden', !tampil);
                    });
                });
            });

            inputPraktik?.addEventListener('blur', () => {
                aturPesan('nama_praktik', inputPraktik.value.trim() === '' ? 'Nama praktik wajib diisi.' : '', inputPraktik);
            });
            inputPraktik?.addEventListener('input', () => {
                if (inputPraktik.value.trim() !== '') {
                    aturPesan('nama_praktik', '', inputPraktik);
                }
                segarkanSemua();
            });

            inputLogoNama?.addEventListener('blur', () => {
                aturPesan('logo_nama', inputLogoNama.value.trim() === '' ? 'Nama logo wajib diisi.' : '', inputLogoNama);
            });
            inputLogoNama?.addEventListener('input', () => {
                if (inputLogoNama.value.trim() !== '') {
                    aturPesan('logo_nama', '', inputLogoNama);
                }
                segarkanSemua();
            });

            inputTelepon?.addEventListener('input', () => {
                const v = inputTelepon.value.trim();
                const pesan = v !== '' && !polaTelepon.test(v)
                    ? 'Gunakan hanya angka, spasi, tanda +, -, atau tanda kurung.'
                    : '';
                aturPesan('nomor_telepon', pesan, inputTelepon);
                segarkanSemua();
            });

            inputJam?.addEventListener('input', () => {
                const v = inputJam.value.trim();
                const pesan = v !== '' && !polaRentangJam.test(v)
                    ? 'Sertakan rentang waktu seperti 08.00-20.00 agar dashboard otomatis membaca jam praktik.'
                    : '';
                aturPesan('jam_operasional', pesan, inputJam, true);
                segarkanSemua();
            });

            inputAlamat?.addEventListener('input', segarkanSemua);
            inputLogoSubjudul?.addEventListener('input', segarkanSemua);
            pilihIkon?.addEventListener('change', segarkanIkon);

            form.addEventListener('reset', () => {
                window.requestAnimationFrame(() => {
                    form.querySelectorAll('[data-validasi-pesan]').forEach((el) => {
                        el.textContent = '';
                        el.classList.add('hidden');
                    });
                    segarkanIkon();
                    segarkanSemua();
                });
            });

            segarkanSemua();
        })();
    </script>
@endpush
