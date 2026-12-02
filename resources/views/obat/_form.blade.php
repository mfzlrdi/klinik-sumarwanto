@php
    $obat = $obat ?? null;
    $aktif = (bool) old('status_aktif', $obat?->status_aktif ?? true);
    $nilaiNama = (string) old('nama_obat', $obat?->nama_obat ?? '');
    $nilaiKekuatan = (string) old('kekuatan_obat', $obat?->kekuatan_obat ?? '');
    $nilaiBentuk = (string) old('bentuk_sediaan', $obat?->bentuk_sediaan ?? '');
    $nilaiSatuan = (string) old('satuan_obat', $obat?->satuan_obat ?? 'tablet');
    $nilaiStok = (int) old('stok', $obat?->stok ?? 0);
    $nilaiStokMin = (int) old('stok_minimum', $obat?->stok_minimum ?? 10);
    $satuanTampil = trim($nilaiSatuan) !== '' ? trim($nilaiSatuan) : 'satuan';
    $detailAwal = collect([$nilaiKekuatan, $nilaiBentuk])->map(fn ($v) => trim((string) $v))->filter()->implode(' · ');

    $batasMenipisAwal = intdiv((max(0, $nilaiStokMin) * 6) + 4, 5);

    if ($nilaiStok <= 0) {
        $labelStokAwal = 'Stok Habis';
        $kelasStokAwal = 'bg-rose-50 text-rose-700 ring-rose-200/80';
    } elseif ($nilaiStok <= $batasMenipisAwal) {
        $labelStokAwal = 'Stok Menipis';
        $kelasStokAwal = 'bg-amber-50 text-amber-800 ring-amber-200/80';
    } else {
        $labelStokAwal = 'Stok Aman';
        $kelasStokAwal = 'bg-emerald-50 text-emerald-700 ring-emerald-200/80';
    }
@endphp

<form method="POST"
    action="{{ $obat ? route('obat.update', $obat) : route('obat.store') }}"
    data-form-obat
    class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
    @csrf
    @if ($obat)
        @method('PUT')
    @endif

    {{-- KOLOM UTAMA: FORM INPUT (8/12) --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_14px_34px_-28px_rgba(13,92,86,.28)] lg:col-span-8">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/50 px-5 py-3.5 sm:px-7">
            <p class="flex items-center gap-2 text-[12px] font-semibold text-slate-700">
                <span class="flex size-6 items-center justify-center rounded-md bg-teal-soft text-teal-solid">
                    <i data-lucide="pill" class="size-3.5"></i>
                </span>
                Formulir Data Obat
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
                        <p class="font-semibold">Periksa kembali isian formulir berikut:</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-4 text-[11.5px] text-rose-700">
                            @foreach ($errors->all() as $pesanError)
                                <li>{{ $pesanError }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            {{-- SECTION 1: INFORMASI DASAR OBAT --}}
            <section class="pb-6">
                <div class="mb-4 flex items-start gap-3">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-teal-soft text-teal-solid ring-1 ring-inset ring-teal-200/50">
                        <i data-lucide="pill-bottle" class="size-4"></i>
                    </span>
                    <div>
                        <h2 class="text-[13.5px] font-bold tracking-tight text-slate-800">Informasi Dasar Obat</h2>
                        <p class="mt-0.5 text-[11.5px] text-slate-500">Identitas obat yang tampil pada katalog dan pencarian resep dokter.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="nama_obat" class="block text-[12px] font-semibold text-slate-700">
                                Nama obat (generik/dagang) <span class="text-rose-500">*</span>
                            </label>
                            <span class="text-[10.5px] font-medium text-slate-400">Wajib · Maks. 190</span>
                        </div>
                        <input id="nama_obat"
                            name="nama_obat"
                            type="text"
                            maxlength="190"
                            value="{{ $nilaiNama }}"
                            required
                            placeholder="Contoh: Paracetamol"
                            aria-describedby="hint-nama-obat err-nama-obat"
                            @if ($errors->has('nama_obat')) aria-invalid="true" @endif
                            class="w-full rounded-xl border {{ $errors->has('nama_obat') ? 'border-rose-300 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3.5 py-2.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        <x-help-text id="hint-nama-obat" text="Kombinasi nama, kekuatan, dan bentuk sediaan harus unik di katalog." />
                        <p id="err-nama-obat" data-validasi-pesan="nama_obat" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('nama_obat')) hidden @endunless">{{ $errors->first('nama_obat') }}</p>
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="kekuatan_obat" class="block text-[12px] font-semibold text-slate-700">Kekuatan</label>
                            <span class="text-[10.5px] font-medium text-slate-400">Opsional · Maks. 60</span>
                        </div>
                        <input id="kekuatan_obat"
                            name="kekuatan_obat"
                            type="text"
                            maxlength="60"
                            value="{{ $nilaiKekuatan }}"
                            placeholder="Contoh: 500 mg atau 15 mg/5 ml"
                            aria-describedby="hint-kekuatan-obat err-kekuatan-obat"
                            @if ($errors->has('kekuatan_obat')) aria-invalid="true" @endif
                            class="w-full rounded-xl border {{ $errors->has('kekuatan_obat') ? 'border-rose-300 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3.5 py-2.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        <x-help-text id="hint-kekuatan-obat" text="Cantumkan dosis & satuan takar (mis. 500 mg, 100 mg/5 ml)." />
                        <p id="err-kekuatan-obat" data-validasi-pesan="kekuatan_obat" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('kekuatan_obat')) hidden @endunless">{{ $errors->first('kekuatan_obat') }}</p>
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="bentuk_sediaan" class="block text-[12px] font-semibold text-slate-700">Bentuk sediaan</label>
                            <span class="text-[10.5px] font-medium text-slate-400">Opsional · Maks. 60</span>
                        </div>
                        <input id="bentuk_sediaan"
                            name="bentuk_sediaan"
                            type="text"
                            maxlength="60"
                            value="{{ $nilaiBentuk }}"
                            placeholder="Contoh: Tablet, Kapsul, Sirup"
                            aria-describedby="hint-bentuk-sediaan err-bentuk-sediaan"
                            @if ($errors->has('bentuk_sediaan')) aria-invalid="true" @endif
                            class="w-full rounded-xl border {{ $errors->has('bentuk_sediaan') ? 'border-rose-300 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3.5 py-2.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        <x-help-text id="hint-bentuk-sediaan" text="Bentuk fisik obat (Tablet, Kaplet, Sirup, Salep, Serbuk)." />
                        <p id="err-bentuk-sediaan" data-validasi-pesan="bentuk_sediaan" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('bentuk_sediaan')) hidden @endunless">{{ $errors->first('bentuk_sediaan') }}</p>
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="satuan_obat" class="block text-[12px] font-semibold text-slate-700">
                                Satuan jumlah <span class="text-rose-500">*</span>
                            </label>
                            <span class="text-[10.5px] font-medium text-slate-400">Wajib · Maks. 30</span>
                        </div>
                        <input id="satuan_obat"
                            name="satuan_obat"
                            type="text"
                            list="daftar-satuan-obat"
                            maxlength="30"
                            value="{{ $nilaiSatuan }}"
                            required
                            placeholder="tablet / kapsul / botol / tube / sachet"
                            aria-describedby="hint-satuan-obat err-satuan-obat"
                            @if ($errors->has('satuan_obat')) aria-invalid="true" @endif
                            class="w-full rounded-xl border {{ $errors->has('satuan_obat') ? 'border-rose-300 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3.5 py-2.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        <datalist id="daftar-satuan-obat">
                            <option value="tablet"></option>
                            <option value="kapsul"></option>
                            <option value="kaplet"></option>
                            <option value="botol"></option>
                            <option value="tube"></option>
                            <option value="sachet"></option>
                            <option value="strip"></option>
                            <option value="inhaler"></option>
                            <option value="ampul"></option>
                        </datalist>
                        <x-help-text id="hint-satuan-obat" text="Unit serah pada stok & resep. Gunakan botol untuk sediaan sirup/suspensi." />
                        <p id="err-satuan-obat" data-validasi-pesan="satuan_obat" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('satuan_obat')) hidden @endunless">{{ $errors->first('satuan_obat') }}</p>
                    </div>
                </div>
            </section>

            {{-- SECTION 2: MANAJEMEN STOK --}}
            <section class="py-6">
                <div class="mb-4 flex items-start gap-3">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-200/70">
                        <i data-lucide="package" class="size-4"></i>
                    </span>
                    <div>
                        <h2 class="text-[13.5px] font-bold tracking-tight text-slate-800">Manajemen Stok</h2>
                        <p class="mt-0.5 text-[11.5px] text-slate-500">Atur jumlah persediaan awal dan ambang batas peringatan stok menipis.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="stok" class="block text-[12px] font-semibold text-slate-700">Stok tersedia</label>
                            <span class="text-[10.5px] font-medium text-slate-400">Angka bulat ≥ 0</span>
                        </div>
                        <div class="flex overflow-hidden rounded-xl border {{ $errors->has('stok') ? 'border-rose-300 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white transition-colors focus-within:border-teal-500 focus-within:ring-2 focus-within:ring-teal-500/20">
                            <input id="stok"
                                name="stok"
                                type="number"
                                min="0"
                                max="1000000"
                                step="1"
                                inputmode="numeric"
                                value="{{ old('stok', $obat?->stok ?? 0) }}"
                                aria-describedby="hint-stok err-stok"
                                @if ($errors->has('stok')) aria-invalid="true" @endif
                                class="min-w-0 flex-1 bg-transparent px-3.5 py-2.5 text-[13px] font-medium text-slate-700 tabular-nums focus:outline-none">
                            <span data-satuan-suffix
                                class="inline-flex shrink-0 items-center border-l border-slate-200/80 bg-slate-50 px-3 text-[11.5px] font-semibold text-slate-500">
                                {{ $satuanTampil }}
                            </span>
                        </div>
                        <x-help-text id="hint-stok" text="Kosongkan untuk nilai bawaan 0 (rentang valid: 0 – 1.000.000)." />
                        <p id="err-stok" data-validasi-pesan="stok" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('stok')) hidden @endunless">{{ $errors->first('stok') }}</p>
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="stok_minimum" class="block text-[12px] font-semibold text-slate-700">Stok minimum</label>
                            <span class="text-[10.5px] font-medium text-slate-400">Angka bulat ≥ 0</span>
                        </div>
                        <div class="flex overflow-hidden rounded-xl border {{ $errors->has('stok_minimum') ? 'border-rose-300 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white transition-colors focus-within:border-teal-500 focus-within:ring-2 focus-within:ring-teal-500/20">
                            <input id="stok_minimum"
                                name="stok_minimum"
                                type="number"
                                min="0"
                                max="1000000"
                                step="1"
                                inputmode="numeric"
                                value="{{ old('stok_minimum', $obat?->stok_minimum ?? 10) }}"
                                aria-describedby="hint-stok-minimum err-stok-minimum"
                                @if ($errors->has('stok_minimum')) aria-invalid="true" @endif
                                class="min-w-0 flex-1 bg-transparent px-3.5 py-2.5 text-[13px] font-medium text-slate-700 tabular-nums focus:outline-none">
                            <span data-satuan-suffix
                                class="inline-flex shrink-0 items-center border-l border-slate-200/80 bg-slate-50 px-3 text-[11.5px] font-semibold text-slate-500">
                                {{ $satuanTampil }}
                            </span>
                        </div>
                        <x-help-text id="hint-stok-minimum" text="Batas peringatan stok menipis di dashboard (nilai bawaan: 10)." />
                        <p id="err-stok-minimum" data-validasi-pesan="stok_minimum" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('stok_minimum')) hidden @endunless">{{ $errors->first('stok_minimum') }}</p>
                    </div>
                </div>
            </section>

            {{-- SECTION 3: STATUS KETERSEDIAAN --}}
            <section class="pt-6">
                <div class="mb-4 flex items-start gap-3">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200/70">
                        <i data-lucide="shield-check" class="size-4"></i>
                    </span>
                    <div>
                        <h2 class="text-[13.5px] font-bold tracking-tight text-slate-800">Status Ketersediaan</h2>
                        <p class="mt-0.5 text-[11.5px] text-slate-500">Kendalikan apakah obat dapat dipilih dokter saat menulis resep.</p>
                    </div>
                </div>

                <input type="hidden" name="status_aktif" value="0">
                <label for="status_aktif"
                    data-status-card
                    class="flex cursor-pointer items-center justify-between gap-4 rounded-2xl border {{ $aktif ? 'border-teal-200/90 bg-teal-soft/45' : 'border-slate-200 bg-slate-50/70' }} p-4 transition-colors hover:border-teal-300">
                    <span class="min-w-0">
                        <span class="flex flex-wrap items-center gap-2">
                            <span class="text-[13px] font-semibold text-slate-800">Tersedia untuk diresepkan</span>
                            <span data-status-pill
                                class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10.5px] font-semibold ring-1 ring-inset {{ $aktif ? 'bg-emerald-50 text-emerald-700 ring-emerald-200/80' : 'bg-slate-100 text-slate-500 ring-slate-200' }}">
                                {{ $aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </span>
                        <span class="mt-1 block text-[11.5px] leading-4 text-slate-500">Obat nonaktif tidak tampil di katalog resep dokter.</span>
                    </span>
                    <span class="relative inline-flex shrink-0">
                        <input id="status_aktif" name="status_aktif" type="checkbox" value="1" @checked($aktif) class="peer sr-only">
                        <span class="relative block h-6 w-11 rounded-full bg-slate-200 transition-colors after:absolute after:left-0.5 after:top-0.5 after:size-5 after:rounded-full after:bg-white after:shadow-sm after:transition-transform peer-checked:bg-teal-solid peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-teal-500/30"></span>
                    </span>
                </label>
            </section>
        </div>

        {{-- ACTION FOOTER BAR --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/60 px-5 py-4 sm:px-7">
            <p class="text-[11.5px] text-slate-500">
                Pastikan nama, satuan, dan stok sudah sesuai sebelum menyimpan.
            </p>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('obat.index') }}"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[12.5px] font-semibold text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-teal-solid px-5 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep active:scale-[0.99] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                    <i data-lucide="save" class="size-4"></i>
                    <span>Simpan Obat</span>
                </button>
            </div>
        </div>
    </div>

    {{-- KOLOM PENDAMPING: LIVE PREVIEW & PANDUAN CEPAT (4/12) --}}
    <aside class="space-y-4 lg:sticky lg:top-24 lg:col-span-4">
        {{-- CARD LIVE PREVIEW OBAT --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_14px_34px_-28px_rgba(13,92,86,.28)]">
            <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/60 px-4 py-3">
                <p class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[.12em] text-slate-500">
                    <i data-lucide="eye" class="size-3.5 text-teal-solid"></i>
                    Pratinjau Katalog
                </p>
                <span data-preview-status-badge
                    class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[10.5px] font-semibold ring-1 ring-inset {{ $aktif ? 'bg-emerald-50 text-emerald-700 ring-emerald-200/80' : 'bg-slate-100 text-slate-500 ring-slate-200' }}">
                    {{ $aktif ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>

            <div class="p-4">
                <div class="flex items-start gap-3">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-teal-solid text-white shadow-xs">
                        <i data-lucide="pill" class="size-5"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p data-preview-nama
                            class="truncate text-[15px] font-bold leading-snug text-slate-800">
                            {{ $nilaiNama !== '' ? $nilaiNama : 'Nama Obat Belum Diisi' }}
                        </p>
                        <p data-preview-detail class="mt-0.5 truncate text-[12px] font-medium text-slate-500">
                            {{ $detailAwal !== '' ? $detailAwal : 'Kekuatan & bentuk sediaan' }}
                        </p>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-2.5">
                    <div class="rounded-xl border border-slate-100 bg-slate-50/80 px-3 py-2.5">
                        <p class="text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">Stok Tersedia</p>
                        <p class="mt-1 flex items-baseline gap-1">
                            <span data-preview-stok class="text-[17px] font-bold text-slate-800 tabular-nums">{{ $nilaiStok }}</span>
                            <span data-preview-satuan class="truncate text-[11px] font-medium text-slate-500">{{ $satuanTampil }}</span>
                        </p>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50/80 px-3 py-2.5">
                        <p class="text-[10.5px] font-semibold uppercase tracking-[.06em] text-slate-400">Stok Minimum</p>
                        <p class="mt-1 flex items-baseline gap-1">
                            <span data-preview-stok-min class="text-[17px] font-bold text-slate-800 tabular-nums">{{ $nilaiStokMin }}</span>
                            <span data-preview-satuan class="truncate text-[11px] font-medium text-slate-500">{{ $satuanTampil }}</span>
                        </p>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2">
                    <span class="text-[11.5px] font-medium text-slate-500">Indikator stok</span>
                    <span data-preview-stok-badge
                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $kelasStokAwal }}">
                        {{ $labelStokAwal }}
                    </span>
                </div>

                {{-- Checklist Kesiapan Validasi --}}
                <div class="mt-4 border-t border-slate-100 pt-3.5">
                    <p class="mb-2 flex items-center gap-1.5 text-[10.5px] font-bold uppercase tracking-[.1em] text-slate-400">
                        <i data-lucide="list-checks" class="size-3.5"></i>
                        Kelengkapan Validasi
                    </p>
                    <ul class="space-y-1.5 text-[11.5px]">
                        <li data-cek-item="nama" class="flex items-center gap-2 {{ $nilaiNama !== '' ? 'text-teal-700 font-medium' : 'text-slate-400' }}">
                            <span data-cek-titik class="size-2 shrink-0 rounded-full {{ $nilaiNama !== '' ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                            <span>Nama obat telah diisi</span>
                        </li>
                        <li data-cek-item="satuan" class="flex items-center gap-2 {{ trim($nilaiSatuan) !== '' ? 'text-teal-700 font-medium' : 'text-slate-400' }}">
                            <span data-cek-titik class="size-2 shrink-0 rounded-full {{ trim($nilaiSatuan) !== '' ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                            <span>Satuan jumlah telah diisi</span>
                        </li>
                        <li data-cek-item="stok" class="flex items-center gap-2 text-teal-700 font-medium">
                            <span data-cek-titik class="size-2 shrink-0 rounded-full bg-emerald-500"></span>
                            <span>Nilai stok & minimum valid (≥ 0)</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- CARD PANDUAN SINGKAT --}}
        <div class="rounded-2xl border border-teal-100/90 bg-teal-soft/55 p-4">
            <p class="mb-2.5 flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[.1em] text-teal-800">
                <i data-lucide="info" class="size-3.5 text-teal-solid"></i>
                Panduan Pengisian
            </p>
            <ul class="space-y-2 text-[11.5px] leading-5 text-slate-600">
                <li class="flex gap-2">
                    <span class="mt-2 size-1.5 shrink-0 rounded-full bg-teal-600"></span>
                    <span><strong class="font-semibold text-slate-700">Format kekuatan:</strong> pisahkan angka dan satuan agar mudah dibaca dokter, mis. <code class="rounded bg-white/80 px-1 py-0.5 text-[11px] text-teal-800">500 mg</code> atau <code class="rounded bg-white/80 px-1 py-0.5 text-[11px] text-teal-800">15 mg/5 ml</code>.</span>
                </li>
                <li class="flex gap-2">
                    <span class="mt-2 size-1.5 shrink-0 rounded-full bg-teal-600"></span>
                    <span><strong class="font-semibold text-slate-700">Peringatan stok minimum:</strong> saat stok tersedia mendekati (≤ 120% dari stok minimum) atau di bawah stok minimum, obat otomatis ditandai menipis.</span>
                </li>
                <li class="flex gap-2">
                    <span class="mt-2 size-1.5 shrink-0 rounded-full bg-teal-600"></span>
                    <span><strong class="font-semibold text-slate-700">Anti-duplikasi:</strong> kombinasi <em>nama + kekuatan + bentuk sediaan</em> tidak boleh sama dengan obat yang sudah ada.</span>
                </li>
            </ul>
        </div>
    </aside>
</form>

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('[data-form-obat]');
            if (!form) {
                return;
            }

            const inputNama = form.querySelector('#nama_obat');
            const inputKekuatan = form.querySelector('#kekuatan_obat');
            const inputBentuk = form.querySelector('#bentuk_sediaan');
            const inputSatuan = form.querySelector('#satuan_obat');
            const inputStok = form.querySelector('#stok');
            const inputStokMin = form.querySelector('#stok_minimum');
            const inputAktif = form.querySelector('#status_aktif');

            const previewNama = form.querySelector('[data-preview-nama]');
            const previewDetail = form.querySelector('[data-preview-detail]');
            const previewStok = form.querySelector('[data-preview-stok]');
            const previewStokMin = form.querySelector('[data-preview-stok-min]');
            const previewStokBadge = form.querySelector('[data-preview-stok-badge]');
            const previewStatusBadge = form.querySelector('[data-preview-status-badge]');
            const statusCard = form.querySelector('[data-status-card]');
            const statusPill = form.querySelector('[data-status-pill]');
            const semuaSatuan = form.querySelectorAll('[data-satuan-suffix], [data-preview-satuan]');

            const aturCek = (kunci, valid) => {
                const baris = form.querySelector(`[data-cek-item="${kunci}"]`);
                if (!baris) {
                    return;
                }
                const titik = baris.querySelector('[data-cek-titik]');
                baris.className = valid
                    ? 'flex items-center gap-2 text-teal-700 font-medium'
                    : 'flex items-center gap-2 text-slate-400';
                if (titik) {
                    titik.className = valid
                        ? 'size-2 shrink-0 rounded-full bg-emerald-500'
                        : 'size-2 shrink-0 rounded-full bg-slate-300';
                }
            };

            const aturPesan = (kunci, pesan, inputEl) => {
                const el = form.querySelector(`[data-validasi-pesan="${kunci}"]`);
                if (el) {
                    el.textContent = pesan || '';
                    el.classList.toggle('hidden', !pesan);
                }
                if (inputEl) {
                    const wadah = inputEl.closest('.flex.overflow-hidden') ?? inputEl;
                    wadah.classList.toggle('border-rose-300', Boolean(pesan));
                    wadah.classList.toggle('border-slate-200', !pesan);
                    inputEl.setAttribute('aria-invalid', pesan ? 'true' : 'false');
                }
            };

            const angkaValid = (nilai) => {
                if (nilai === '') {
                    return true;
                }
                const n = Number(nilai);

                return Number.isInteger(n) && n >= 0 && n <= 1000000;
            };

            const segarkanPreview = () => {
                const nama = inputNama?.value.trim() ?? '';
                const kekuatan = inputKekuatan?.value.trim() ?? '';
                const bentuk = inputBentuk?.value.trim() ?? '';
                const satuan = inputSatuan?.value.trim() || 'satuan';
                const stokMentah = inputStok?.value.trim() ?? '';
                const stokMinMentah = inputStokMin?.value.trim() ?? '';
                const stok = stokMentah === '' ? 0 : Math.max(0, Number.parseInt(stokMentah, 10) || 0);
                const stokMin = stokMinMentah === '' ? 10 : Math.max(0, Number.parseInt(stokMinMentah, 10) || 0);
                const aktif = Boolean(inputAktif?.checked);

                if (previewNama) {
                    previewNama.textContent = nama || 'Nama Obat Belum Diisi';
                }

                if (previewDetail) {
                    const detail = [kekuatan, bentuk].filter(Boolean).join(' · ');
                    previewDetail.textContent = detail || 'Kekuatan & bentuk sediaan';
                }

                semuaSatuan.forEach((el) => {
                    el.textContent = satuan;
                });

                if (previewStok) {
                    previewStok.textContent = String(stok);
                }
                if (previewStokMin) {
                    previewStokMin.textContent = String(stokMin);
                }

                if (previewStokBadge) {
                    const batasMenipis = Math.floor(((stokMin * 6) + 4) / 5);
                    if (stok <= 0) {
                        previewStokBadge.textContent = 'Stok Habis';
                        previewStokBadge.className = 'inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset bg-rose-50 text-rose-700 ring-rose-200/80';
                    } else if (stok <= batasMenipis) {
                        previewStokBadge.textContent = 'Stok Menipis';
                        previewStokBadge.className = 'inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset bg-amber-50 text-amber-800 ring-amber-200/80';
                    } else {
                        previewStokBadge.textContent = 'Stok Aman';
                        previewStokBadge.className = 'inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset bg-emerald-50 text-emerald-700 ring-emerald-200/80';
                    }
                }

                const kelasStatus = aktif
                    ? 'bg-emerald-50 text-emerald-700 ring-emerald-200/80'
                    : 'bg-slate-100 text-slate-500 ring-slate-200';
                const labelStatus = aktif ? 'Aktif' : 'Nonaktif';

                if (previewStatusBadge) {
                    previewStatusBadge.textContent = labelStatus;
                    previewStatusBadge.className = `inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[10.5px] font-semibold ring-1 ring-inset ${kelasStatus}`;
                }
                if (statusPill) {
                    statusPill.textContent = labelStatus;
                    statusPill.className = `inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10.5px] font-semibold ring-1 ring-inset ${kelasStatus}`;
                }
                if (statusCard) {
                    statusCard.classList.toggle('border-teal-200/90', aktif);
                    statusCard.classList.toggle('bg-teal-soft/45', aktif);
                    statusCard.classList.toggle('border-slate-200', !aktif);
                    statusCard.classList.toggle('bg-slate-50/70', !aktif);
                }

                aturCek('nama', nama.length > 0 && nama.length <= 190);
                aturCek('satuan', (inputSatuan?.value.trim() ?? '').length > 0);
                aturCek('stok', angkaValid(stokMentah) && angkaValid(stokMinMentah));
            };

            inputNama?.addEventListener('blur', () => {
                const v = inputNama.value.trim();
                aturPesan('nama_obat', v === '' ? 'Nama obat wajib diisi.' : '', inputNama);
            });
            inputNama?.addEventListener('input', () => {
                if (inputNama.value.trim() !== '') {
                    aturPesan('nama_obat', '', inputNama);
                }
                segarkanPreview();
            });

            inputSatuan?.addEventListener('blur', () => {
                const v = inputSatuan.value.trim();
                aturPesan('satuan_obat', v === '' ? 'Satuan jumlah wajib diisi.' : '', inputSatuan);
            });
            inputSatuan?.addEventListener('input', () => {
                inputSatuan.dataset.diubahManual = '1';
                if (inputSatuan.value.trim() !== '') {
                    aturPesan('satuan_obat', '', inputSatuan);
                }
                segarkanPreview();
            });

            const validasiStok = (inputEl, kunci, label) => {
                const v = inputEl.value.trim();
                if (!angkaValid(v)) {
                    aturPesan(kunci, `${label} harus berupa bilangan bulat antara 0 hingga 1.000.000.`, inputEl);
                } else {
                    aturPesan(kunci, '', inputEl);
                }
                segarkanPreview();
            };

            inputStok?.addEventListener('input', () => validasiStok(inputStok, 'stok', 'Stok tersedia'));
            inputStokMin?.addEventListener('input', () => validasiStok(inputStokMin, 'stok_minimum', 'Stok minimum'));
            inputKekuatan?.addEventListener('input', segarkanPreview);
            inputBentuk?.addEventListener('input', () => {
                const bentuk = inputBentuk.value.trim().toLowerCase();
                const satuanSaatIni = (inputSatuan?.value ?? '').trim().toLowerCase();
                if (
                    inputSatuan
                    && inputSatuan.dataset.diubahManual !== '1'
                    && (bentuk.includes('sirup') || bentuk.includes('suspensi'))
                    && (satuanSaatIni === '' || satuanSaatIni === 'tablet' || satuanSaatIni === 'ml')
                ) {
                    inputSatuan.value = 'botol';
                }
                segarkanPreview();
            });
            inputAktif?.addEventListener('change', segarkanPreview);

            segarkanPreview();
        })();
    </script>
@endpush
