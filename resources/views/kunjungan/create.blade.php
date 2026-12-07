@extends('layouts.app')

@section('title', 'Pendaftaran Kunjungan')

@pushOnce('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" data-kunjungan-font-inter
        href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400..800&display=swap">
@endPushOnce

@section('content')
    @php
        $hariIniIso = today()->format('Y-m-d');
        $besokIso = today()->addDay()->format('Y-m-d');
        $nilaiTanggalKunjungan = (string) old('tanggal_kunjungan', $tanggal);
        $nilaiKeluhanAwal = (string) old('keluhan_awal', '');
        $panjangKeluhanAwal = mb_strlen($nilaiKeluhanAwal);
        $labelBadgeAktif = $nilaiTanggalKunjungan === $hariIniIso ? 'Sudah terdaftar hari ini' : 'Sudah terdaftar';
        $duplikatAwal = $pasienTerpilih['antrean_aktif'] ?? null;

        $bootstrapPayload = [
            'pasienAwal' => $daftarPasien,
            'pasienTerpilih' => $pasienTerpilih,
            'totalSemua' => $totalPasien,
            'semuaTermuat' => $semuaTermuat,
            'ringkasanTanggal' => $ringkasanTanggal,
            'urlCari' => route('kunjungan.pendaftaran.pasien'),
            'urlRingkasan' => route('kunjungan.pendaftaran.ringkasan-tanggal'),
            'urlTambahPasien' => route('pasien.create'),
        ];
    @endphp

    <div class="pendaftaran-inter" data-pendaftaran-workspace data-pasien-pilih>
        <x-page-header judul="Pendaftaran Kunjungan" deskripsi="Pilih pasien terdaftar untuk melihat detail sebelum pendaftaran.">
            <div class="inline-flex items-center gap-2 rounded-xl border border-slate-200/90 bg-white px-3.5 py-2 text-[12.5px] font-medium text-slate-600 shadow-2xs">
                <i data-lucide="users" class="size-4 text-teal-solid"></i>
                <strong data-total-pasien class="font-semibold text-slate-900 tabular-nums">{{ $totalPasien }}</strong>
                <span>pasien</span>
            </div>
        </x-page-header>

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            {{-- Panel Kiri: Daftar & Pencarian Live Semua Pasien --}}
            <section class="flex flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white lg:col-span-7"
                aria-labelledby="judul-daftar-pasien">
                <div class="border-b border-slate-100 px-5 pt-5 pb-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-[10.5px] font-semibold uppercase tracking-[.1em] text-teal-700">Daftar Pasien</p>
                            <h2 id="judul-daftar-pasien" class="mt-0.5 text-[16px] font-semibold tracking-tight text-slate-900">Semua pasien</h2>
                        </div>
                        <span data-pasien-counter class="mt-1 inline-flex shrink-0 items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[11.5px] font-medium text-slate-600 tabular-nums">
                            {{ count($daftarPasien) }} dari {{ $totalPasien }}
                        </span>
                    </div>

                    <div data-pasien-cari
                        data-cari-url="{{ route('kunjungan.pendaftaran.pasien') }}"
                        data-ringkasan-url="{{ route('kunjungan.pendaftaran.ringkasan-tanggal') }}"
                        data-tambah-url="{{ route('pasien.create') }}"
                        class="relative mt-4">
                        <span data-search-ikon aria-hidden="true" class="pointer-events-none absolute left-3.5 top-1/2 flex -translate-y-1/2 items-center text-slate-400">
                            <i data-lucide="search" class="size-4"></i>
                        </span>
                        <span data-search-loading aria-hidden="true" class="pointer-events-none absolute left-3.5 top-1/2 hidden -translate-y-1/2 items-center text-teal-600">
                            <i data-lucide="refresh-cw" class="size-4 animate-spin"></i>
                        </span>

                        <input type="text"
                            data-pasien-search
                            data-filter-search-primary-input
                            autocomplete="off"
                            spellcheck="false"
                            placeholder="Nama, no. rekam medis, telepon, atau NIK…"
                            aria-label="Cari pasien terdaftar"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pl-10 pr-12 text-[13px] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-teal-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-600/15">

                        <kbd data-search-kbd
                            aria-hidden="true"
                            class="pointer-events-none absolute right-3 top-1/2 inline-flex -translate-y-1/2 items-center rounded-md border border-slate-200/90 bg-slate-100/90 px-1.5 py-0.5 font-sans text-[10.5px] font-medium leading-none text-slate-500 shadow-[0_1px_0_rgba(15,23,42,0.06)]">/</kbd>

                        <button type="button"
                            data-pasien-search-clear
                            aria-label="Hapus pencarian"
                            class="hidden absolute right-2.5 top-1/2 size-6 -translate-y-1/2 items-center justify-center rounded-md text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-teal-600">
                            <i data-lucide="x" class="size-3.5"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/80 px-5 py-2.5 text-[10.5px] font-semibold uppercase tracking-[.08em] text-slate-500">
                    <span>Nama Pasien</span>
                    <span>Kontak</span>
                </div>

                <div data-pasien-daftar
                    role="listbox"
                    aria-label="Daftar pasien terdaftar"
                    class="dashboard-scrollbar max-h-[480px] overflow-y-auto divide-y divide-slate-100">
                    @forelse ($daftarPasien as $item)
                        @php
                            $sedangDipilih = ($pasienTerpilih['id'] ?? null) === $item['id'];
                            $antreanPasien = $item['antrean_aktif'] ?? null;
                        @endphp
                        <button type="button"
                            role="option"
                            data-pilih-pasien="{{ $item['id'] }}"
                            aria-selected="{{ $sedangDipilih ? 'true' : 'false' }}"
                            class="group flex w-full items-center justify-between gap-3 border-l-[3px] px-5 py-3.5 text-left transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-teal-500 {{ $sedangDipilih ? 'border-l-teal-solid bg-teal-50/70' : 'border-l-transparent hover:bg-slate-50/80' }}">
                            <span class="flex min-w-0 items-center gap-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full text-[11.5px] font-bold tracking-tight tabular-nums {{ $sedangDipilih ? 'bg-teal-solid text-white' : 'bg-teal-soft text-teal-800' }}">
                                    {{ $item['inisial'] }}
                                </span>
                                <span class="min-w-0">
                                    <span class="flex flex-wrap items-center gap-1.5">
                                        <span class="truncate text-[13.5px] font-semibold text-slate-900">{{ $item['nama'] }}</span>
                                        @if ($antreanPasien)
                                            <span class="inline-flex shrink-0 items-center rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800 ring-1 ring-inset ring-amber-200/80">
                                                {{ $labelBadgeAktif }} · {{ $antreanPasien['kode_antrean'] }}
                                            </span>
                                        @endif
                                    </span>
                                    <span class="mt-0.5 block text-[11.5px] font-medium text-slate-500 tabular-nums">
                                        {{ $item['nomor_rekam_medis'] }}
                                    </span>
                                </span>
                            </span>
                            <span class="flex shrink-0 items-center gap-2.5">
                                <span class="text-[12.5px] font-medium text-slate-600 tabular-nums">
                                    {{ $item['nomor_telepon'] ?: '—' }}
                                </span>
                                @if ($sedangDipilih)
                                    <span class="flex size-5 items-center justify-center rounded-full bg-teal-solid text-white">
                                        <i data-lucide="check" class="size-3"></i>
                                    </span>
                                @else
                                    <i data-lucide="chevron-right" class="size-4 text-slate-400 transition-transform group-hover:translate-x-0.5 group-hover:text-teal-700"></i>
                                @endif
                            </span>
                        </button>
                    @empty
                        <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                            <span class="flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                <i data-lucide="users" class="size-6"></i>
                            </span>
                            <p class="mt-3.5 text-[13.5px] font-semibold text-slate-700">Belum ada pasien terdaftar</p>
                            <p class="mt-1 max-w-[32ch] text-[12px] leading-5 text-slate-500">Tambahkan data pasien baru terlebih dahulu sebelum mendaftarkan kunjungan.</p>
                            <a href="{{ route('pasien.create') }}"
                                class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-teal-solid px-3.5 py-2 text-[12px] font-semibold text-white transition-colors hover:bg-teal-deep">
                                <i data-lucide="user-plus" class="size-3.5"></i>Daftarkan pasien baru
                            </a>
                        </div>
                    @endforelse
                </div>

                <div class="border-t border-slate-100 bg-slate-50/50 px-5 py-3.5 text-[12px] text-slate-500">
                    Belum terdaftar?
                    <a href="{{ route('pasien.create') }}" class="font-semibold text-teal-700 hover:underline">Daftarkan pasien baru.</a>
                </div>
            </section>

            {{-- Panel Kanan (Sticky): Preview Detail Pasien + Form Jadwal Kunjungan --}}
            <form method="POST"
                action="{{ route('kunjungan.store') }}"
                data-form-pendaftaran
                data-ajax-submit="true"
                class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white lg:col-span-5 lg:sticky lg:top-[88px]">
                @csrf
                <input type="hidden" name="id_pasien" value="{{ $pasienTerpilih['id'] ?? '' }}" data-input-pasien-id>

                {{-- Bagian A: Ringkasan Detail Pasien --}}
                <div class="p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-[10.5px] font-semibold uppercase tracking-[.1em] text-teal-700">Ringkasan</p>
                            <h2 class="mt-0.5 text-[16px] font-semibold tracking-tight text-slate-900">Detail pasien</h2>
                        </div>
                        <button type="button"
                            data-pasien-batal
                            class="{{ $pasienTerpilih ? 'inline-flex' : 'hidden' }} items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-[11.5px] font-semibold text-slate-600 transition-colors hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600">
                            <i data-lucide="x" class="size-3.5"></i>Ganti
                        </button>
                    </div>

                    {{-- Empty State: Belum Ada Pasien Dipilih --}}
                    <div data-pasien-kosong
                        class="{{ $pasienTerpilih ? 'hidden' : 'flex' }} mt-4 flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50/50 px-5 py-9 text-center">
                        <span class="flex size-11 items-center justify-center rounded-full bg-teal-soft text-teal-solid">
                            <i data-lucide="user-round" class="size-5"></i>
                        </span>
                        <p class="mt-3 text-[13px] font-semibold text-slate-800">Belum ada pasien dipilih</p>
                        <p class="mt-1 max-w-[30ch] text-[11.5px] leading-4.5 text-slate-500">
                            Pilih pasien dari daftar di samping untuk melihat detail dan mendaftarkan kunjungan.
                        </p>
                    </div>

                    {{-- Preview Pasien Terpilih --}}
                    <div data-pasien-terpilih class="{{ $pasienTerpilih ? '' : 'hidden' }} mt-4">
                        <div class="rounded-xl border border-teal-200/80 bg-teal-50/45 p-3.5">
                            <div class="flex items-center gap-3">
                                <span data-inisial class="flex size-10 shrink-0 items-center justify-center rounded-full bg-teal-solid text-[12px] font-bold text-white tabular-nums">
                                    {{ $pasienTerpilih['inisial'] ?? '' }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p data-nama class="truncate text-[14px] font-semibold text-slate-900">
                                        {{ $pasienTerpilih['nama'] ?? '—' }}
                                    </p>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-[11.5px] text-teal-800">
                                        <span data-rm class="font-mono font-semibold tabular-nums">{{ $pasienTerpilih['nomor_rekam_medis'] ?? '—' }}</span>
                                        <span aria-hidden="true">·</span>
                                        <span data-jk>{{ $pasienTerpilih['jenis_kelamin'] ?? '—' }}</span>
                                        <span aria-hidden="true">·</span>
                                        <span data-usia class="tabular-nums">{{ ($pasienTerpilih['usia'] ?? null) !== null ? $pasienTerpilih['usia'].' th' : 'Usia —' }}</span>
                                    </div>
                                </div>
                            </div>

                            <div data-pasien-duplikat
                                class="{{ $duplikatAwal ? 'flex' : 'hidden' }} mt-3 items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[11.5px] leading-4.5 text-amber-900">
                                <i data-lucide="triangle-alert" class="mt-0.5 size-3.5 shrink-0 text-amber-600"></i>
                                <span data-duplikat-teks>
                                    @if ($duplikatAwal)
                                        Pasien ini sudah memiliki antrean aktif <strong class="font-semibold tabular-nums">{{ $duplikatAwal['kode_antrean'] }}</strong> ({{ $duplikatAwal['status_label'] }}) pada {{ $ringkasanTanggal['tanggal_pendek'] }}.
                                    @endif
                                </span>
                            </div>

                            <dl class="mt-3.5 grid grid-cols-1 gap-x-4 gap-y-2.5 border-t border-teal-100/90 pt-3 text-[11.5px] sm:grid-cols-2">
                                <div>
                                    <dt class="text-[10.5px] font-medium text-slate-500">Tanggal lahir</dt>
                                    <dd data-lahir class="mt-0.5 font-semibold text-slate-800 tabular-nums">{{ $pasienTerpilih['tanggal_lahir'] ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[10.5px] font-medium text-slate-500">No. telepon</dt>
                                    <dd data-telepon class="mt-0.5 font-semibold text-slate-800 tabular-nums">{{ $pasienTerpilih['nomor_telepon'] ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[10.5px] font-medium text-slate-500">NIK / Identitas</dt>
                                    <dd data-nik class="mt-0.5 truncate font-semibold text-slate-800 tabular-nums">{{ $pasienTerpilih['nomor_identitas'] ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[10.5px] font-medium text-slate-500">Riwayat kunjungan</dt>
                                    <dd data-kunjungan-terakhir class="mt-0.5 font-semibold text-slate-800 tabular-nums">
                                        {{ ($pasienTerpilih['kunjungan_terakhir'] ?? null) ? $pasienTerpilih['kunjungan_terakhir'] : 'Kunjungan pertama' }}
                                    </dd>
                                </div>
                                <div class="sm:col-span-2">
                                    <dt class="text-[10.5px] font-medium text-slate-500">Alamat</dt>
                                    <dd data-alamat class="mt-0.5 line-clamp-2 font-medium leading-4.5 text-slate-700">{{ $pasienTerpilih['alamat'] ?? '—' }}</dd>
                                </div>
                            </dl>

                            <p class="mt-2.5 border-t border-teal-100/70 pt-2 text-[10.5px] leading-4 text-slate-500">
                                Data hanya untuk dilihat. Perubahan data pasien dilakukan oleh petugas administrasi.
                            </p>
                        </div>
                    </div>

                    <p data-validasi-pesan="id_pasien" role="alert" class="mt-2 text-[11.5px] font-medium text-rose-600 @unless ($errors->has('id_pasien')) hidden @endunless">{{ $errors->first('id_pasien') }}</p>
                </div>

                {{-- Bagian B: Jadwal Kunjungan --}}
                <div class="border-t border-slate-100 p-5">
                    <div class="flex items-center gap-2.5">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-teal-soft text-teal-solid">
                            <i data-lucide="calendar-days" class="size-4"></i>
                        </span>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-[.1em] text-teal-700">Kunjungan Baru</p>
                            <h2 class="text-[15px] font-semibold tracking-tight text-slate-900">Jadwal kunjungan</h2>
                        </div>
                    </div>

                    <div class="mt-4">
                        <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                            <label for="tanggal_kunjungan" class="block text-[12px] font-semibold text-slate-700">
                                Tanggal kunjungan <span class="text-rose-500">*</span>
                            </label>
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

                        <p data-validasi-pesan="tanggal_kunjungan" role="alert" class="mt-1.5 text-[11.5px] font-medium text-rose-600 @unless ($errors->has('tanggal_kunjungan')) hidden @endunless">{{ $errors->first('tanggal_kunjungan') }}</p>
                    </div>

                    <div class="mt-3.5 rounded-xl border border-amber-200/75 bg-amber-50/65 px-3.5 py-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="flex items-center gap-1.5 text-[11.5px] font-semibold text-amber-950">
                                <i data-lucide="clock" class="size-3.5 shrink-0 text-amber-700"></i>
                                Penjadwalan antrean otomatis
                            </p>
                            <span data-estimasi-kode class="inline-flex items-center rounded-md bg-white px-2 py-0.5 font-mono text-[11px] font-bold text-amber-900 ring-1 ring-inset ring-amber-200/90 tabular-nums">
                                {{ $ringkasanTanggal['estimasi_kode'] }}
                            </span>
                        </div>
                        <p data-estimasi-teks class="mt-1 text-[11px] leading-4 text-amber-900/85">
                            Estimasi nomor berikutnya untuk <strong class="font-semibold text-amber-950">{{ $ringkasanTanggal['tanggal_pendek'] }}</strong>:
                            <strong class="font-semibold text-amber-950 tabular-nums">{{ $ringkasanTanggal['estimasi_kode'] }}</strong>.
                            Nomor final dikunci otomatis saat pendaftaran disimpan.
                        </p>
                    </div>

                    <div class="mt-4">
                        <label for="keluhan_awal" class="mb-1.5 block text-[12px] font-semibold text-slate-700">Keluhan awal</label>
                        <textarea id="keluhan_awal"
                            name="keluhan_awal"
                            rows="3"
                            maxlength="1000"
                            data-keluhan-input
                            placeholder="Catat keluhan awal pasien (administratif)…"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">{{ $nilaiKeluhanAwal }}</textarea>
                        <div class="mt-1 flex items-center justify-between gap-2">
                            <span data-validasi-pesan="keluhan_awal" role="alert" class="text-[11px] text-rose-600 @unless ($errors->has('keluhan_awal')) hidden @endunless">{{ $errors->first('keluhan_awal') }}</span>
                            <span data-keluhan-counter class="text-[11px] font-medium text-slate-400 tabular-nums">{{ number_format($panjangKeluhanAwal, 0, ',', '.') }} / 1.000</span>
                        </div>
                    </div>

                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <p data-submit-hint class="{{ $pasienTerpilih ? 'hidden' : 'block' }} mb-2.5 text-right text-[11px] font-medium text-slate-500">
                            Pilih pasien terlebih dahulu untuk mendaftarkan kunjungan.
                        </p>
                        <div class="flex items-center justify-end gap-2">
                            <a href="{{ route('kunjungan.index') }}"
                                class="rounded-xl border border-slate-200 px-4 py-2.5 text-[12.5px] font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                                Batal
                            </a>
                            <x-tombol-simpan
                                data-submit-pendaftaran
                                :disabled="! $pasienTerpilih"
                                :title="$pasienTerpilih ? '' : 'Pilih pasien terlebih dahulu'"
                                label="Daftarkan & Cetak Antrean"
                                loading-text="Menyimpan..."
                                success-text="Data Tersimpan"
                                toast-judul="Pendaftaran berhasil"
                                class="px-4"
                            />
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <script type="application/json" data-pendaftaran-data>@json($bootstrapPayload)</script>
    </div>
@endsection
