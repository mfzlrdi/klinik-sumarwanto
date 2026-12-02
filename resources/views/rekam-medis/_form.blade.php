@php
    $kunjunganAktif = $kunjungan ?? null;
    $rekamMedisAktif = $rekamMedis ?? null;
    $idKunjunganDraft = $kunjunganAktif?->id_kunjungan ?? $rekamMedisAktif?->id_kunjungan ?? 'umum';
    $kunciDraftRme = 'klinik_draft_rme_'.$idKunjunganDraft;

    $diagnosaLama = old('diagnosa');
    if (is_array($diagnosaLama) && count($diagnosaLama) > 0) {
        $diagnosaDaftar = collect($diagnosaLama)->map(fn (array $item): object => (object) [
            'nama_diagnosa' => $item['nama_diagnosa'] ?? '',
            'jenis_diagnosa' => (object) ['value' => $item['jenis_diagnosa'] ?? 'utama'],
            'kode_diagnosa' => $item['kode_diagnosa'] ?? '',
            'catatan_diagnosa' => $item['catatan_diagnosa'] ?? '',
        ]);
    } else {
        $diagnosaDaftar = ($rekamMedis?->diagnosa && $rekamMedis->diagnosa->isNotEmpty())
            ? $rekamMedis->diagnosa
            : [null];
    }

    $tindakanLama = old('tindakan');
    if (is_array($tindakanLama) && count($tindakanLama) > 0) {
        $tindakanDaftar = collect($tindakanLama)->map(fn (array $item): object => (object) [
            'nama_tindakan' => $item['nama_tindakan'] ?? '',
            'catatan_tindakan' => $item['catatan_tindakan'] ?? '',
        ]);
    } else {
        $tindakanDaftar = ($rekamMedis?->tindakanMedis && $rekamMedis->tindakanMedis->isNotEmpty())
            ? $rekamMedis->tindakanMedis
            : [null];
    }

    $nilaiHasil = (string) old('hasil_pemeriksaan', $rekamMedis?->hasil_pemeriksaan ?? '');
    $nilaiTerapi = (string) old('rencana_terapi', $rekamMedis?->rencana_terapi ?? '');
    $nilaiCatatanKlinis = (string) old('catatan_klinis', $rekamMedis?->catatan_klinis ?? '');

    $diagnosaKoleksi = collect($diagnosaDaftar)->filter();
    $adaDiagnosaError = $diagnosaKoleksi->contains(fn ($d): bool => (trim((string) ($d->kode_diagnosa ?? '')) !== '' || trim((string) ($d->catatan_diagnosa ?? '')) !== '')
        && trim((string) ($d->nama_diagnosa ?? '')) === '');
    $adaDiagnosaTerisi = $diagnosaKoleksi->contains(fn ($d): bool => trim((string) ($d->nama_diagnosa ?? '')) !== '');
    $statusDiagnosaAwal = $adaDiagnosaError ? 'error' : ($adaDiagnosaTerisi ? 'valid' : 'netral');

    $errorRme = collect($errors->getMessages())
        ->filter(fn (array $pesan, string $kunci): bool => in_array($kunci, ['hasil_pemeriksaan', 'rencana_terapi', 'catatan_klinis', 'tanda_vital', 'diagnosa', 'tindakan'], true)
            || str_starts_with($kunci, 'tanda_vital.')
            || str_starts_with($kunci, 'diagnosa.')
            || str_starts_with($kunci, 'tindakan.'))
        ->flatten()
        ->unique()
        ->values();

    $daftarVital = [
        'tekanan_darah' => [
            'label' => 'Tekanan darah',
            'satuan' => 'mmHg',
            'placeholder' => '120/80',
            'tipe' => 'text',
            'inputmode' => 'text',
            'atribut' => 'maxlength="20"',
            'bantuan' => 'Format sistolik/diastolik, misal 120/80.',
            'ikon' => 'activity',
        ],
        'suhu' => [
            'label' => 'Suhu tubuh',
            'satuan' => '°C',
            'placeholder' => '36.5',
            'tipe' => 'number',
            'inputmode' => 'decimal',
            'atribut' => 'step="0.1" min="30" max="45"',
            'bantuan' => 'Rentang wajar 34.0–42.0 °C (valid: 30–45).',
            'ikon' => 'thermometer',
        ],
        'berat_badan' => [
            'label' => 'Berat badan',
            'satuan' => 'kg',
            'placeholder' => '60',
            'tipe' => 'number',
            'inputmode' => 'decimal',
            'atribut' => 'step="0.1" min="1" max="300"',
            'bantuan' => 'Angka/desimal, rentang 1–300 kg.',
            'ikon' => 'scale',
        ],
        'tinggi_badan' => [
            'label' => 'Tinggi badan',
            'satuan' => 'cm',
            'placeholder' => '165',
            'tipe' => 'number',
            'inputmode' => 'decimal',
            'atribut' => 'step="0.1" min="30" max="250"',
            'bantuan' => 'Angka/desimal, rentang 30–250 cm.',
            'ikon' => 'ruler',
        ],
    ];
@endphp

<div data-form-rme data-draft-key="{{ $kunciDraftRme }}" class="space-y-5">
    {{-- Banner Pemulihan Draf Lokal (muncul otomatis jika ada draf di localStorage) --}}
    <div data-rme-draft-banner role="status" class="hidden flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200/90 bg-amber-50/80 px-4 py-3 text-[12px] text-amber-900">
        <div class="flex items-start gap-2.5">
            <i data-lucide="history" class="mt-0.5 size-4 shrink-0 text-amber-600"></i>
            <p>
                <span class="font-semibold">Ditemukan draf pemeriksaan yang belum disimpan</span>
                <span data-rme-draft-waktu class="text-amber-700"></span>.
                Pulihkan agar catatan tidak perlu diketik ulang.
            </p>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <button type="button" data-rme-draft-pulihkan class="inline-flex items-center gap-1.5 rounded-lg bg-teal-solid px-3 py-1.5 text-[11.5px] font-semibold text-white transition-colors hover:bg-teal-deep">
                <i data-lucide="refresh-cw" class="size-3.5"></i>Pulihkan Draf
            </button>
            <button type="button" data-rme-draft-hapus class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300/80 bg-white px-3 py-1.5 text-[11.5px] font-semibold text-amber-800 transition-colors hover:bg-amber-100/60">
                Hapus Draf
            </button>
        </div>
    </div>

    {{-- Panduan Pengisian Ringkas --}}
    <div class="flex items-start gap-2.5 rounded-xl border border-teal-100/90 bg-teal-soft/55 px-4 py-3 text-[11.5px] leading-5 text-slate-600">
        <i data-lucide="info" class="mt-0.5 size-4 shrink-0 text-teal-solid"></i>
        <p>
            <span class="font-semibold text-teal-800">Panduan pengisian:</span>
            Isi tanda vital cukup dengan angka sesuai format tanpa mengetik satuan (mis. <code class="rounded bg-white/80 px-1 py-0.5 text-[11px] font-semibold text-teal-800">120/80</code> untuk tekanan darah dan <code class="rounded bg-white/80 px-1 py-0.5 text-[11px] font-semibold text-teal-800">36.5</code> untuk suhu). Perubahan tersimpan otomatis sebagai draf lokal di browser agar catatan aman saat berpindah tab.
        </p>
    </div>

    {{-- Bar Status Kelengkapan RME (4 Poin Inti) + Kontrol Simpan Draf --}}
    @php
        $kelasDiagnosaAwal = match ($statusDiagnosaAwal) {
            'valid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80',
            'error' => 'bg-rose-50 text-rose-700 ring-rose-200/80',
            default => 'bg-white text-slate-500 ring-slate-200',
        };
        $titikDiagnosaAwal = match ($statusDiagnosaAwal) {
            'valid' => 'bg-emerald-500',
            'error' => 'bg-rose-500',
            default => 'bg-slate-300',
        };
    @endphp
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200/80 bg-slate-50/70 px-4 py-2.5">
        <div class="flex flex-wrap items-center gap-2 text-[11px]">
            <span class="font-bold uppercase tracking-[.08em] text-slate-400">Kelengkapan:</span>
            <span data-rme-cek="vital" class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200/80">
                <span data-rme-cek-titik class="size-1.5 rounded-full bg-emerald-500"></span>
                Format tanda vital valid
            </span>
            <span data-rme-cek="hasil" class="inline-flex items-center gap-1.5 rounded-full {{ trim($nilaiHasil) !== '' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200/80' : 'bg-white text-slate-500 ring-slate-200' }} px-2.5 py-0.5 font-semibold ring-1 ring-inset">
                <span data-rme-cek-titik class="size-1.5 rounded-full {{ trim($nilaiHasil) !== '' ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                Hasil pemeriksaan
            </span>
            <span data-rme-cek="diagnosa" class="inline-flex items-center gap-1.5 rounded-full {{ $kelasDiagnosaAwal }} px-2.5 py-0.5 font-semibold ring-1 ring-inset">
                <span data-rme-cek-titik class="size-1.5 rounded-full {{ $titikDiagnosaAwal }}"></span>
                Diagnosa
            </span>
            <span data-rme-cek="terapi" class="inline-flex items-center gap-1.5 rounded-full {{ trim($nilaiTerapi) !== '' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200/80' : 'bg-white text-slate-500 ring-slate-200' }} px-2.5 py-0.5 font-semibold ring-1 ring-inset">
                <span data-rme-cek-titik class="size-1.5 rounded-full {{ trim($nilaiTerapi) !== '' ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                Rencana terapi
            </span>
        </div>

        <div class="flex items-center gap-2">
            <span data-rme-draft-status class="inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-1 text-[11px] font-medium text-slate-500 ring-1 ring-inset ring-slate-200">
                <span data-rme-draft-titik class="size-1.5 rounded-full bg-slate-300"></span>
                <span data-rme-draft-label>Draf otomatis aktif</span>
            </span>
            <button type="button" data-rme-draft-simpan class="inline-flex items-center gap-1.5 rounded-lg border border-teal-200 bg-white px-3 py-1.5 text-[11.5px] font-semibold text-teal-700 shadow-2xs transition-colors hover:bg-teal-50">
                <i data-lucide="save" class="size-3.5"></i>Simpan Draf
            </button>
        </div>
    </div>

    {{-- Error Summary Banner (Server-Side khusus error RME) --}}
    @if ($errorRme->isNotEmpty())
        <div role="alert" data-rme-error-summary class="flex items-start gap-3 rounded-xl border border-rose-200/90 bg-rose-50/80 px-4 py-3.5 text-rose-800">
            <i data-lucide="alert-circle" class="mt-0.5 size-4 shrink-0 text-rose-600"></i>
            <div class="min-w-0 text-[12px] leading-5">
                <p class="font-semibold">Terdapat isian rekam medis yang perlu diperbaiki:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-4 text-[11.5px] text-rose-700">
                    @foreach ($errorRme as $pesanError)
                        <li>{{ $pesanError }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- Error Summary Banner (Client-Side saat submit gagal validasi) --}}
    <div role="alert" data-rme-client-alert class="hidden items-start gap-3 rounded-xl border border-rose-200/90 bg-rose-50/80 px-4 py-3.5 text-rose-800">
        <i data-lucide="alert-circle" class="mt-0.5 size-4 shrink-0 text-rose-600"></i>
        <div class="min-w-0 text-[12px] leading-5">
            <p class="font-semibold">Perbaiki isian rekam medis berikut sebelum menyimpan:</p>
            <ul data-rme-client-alert-list class="mt-1 list-disc space-y-0.5 pl-4 text-[11.5px] text-rose-700"></ul>
        </div>
    </div>

    {{-- SECTION: TANDA VITAL (4 KOLOM SIMETRIS) --}}
    <div>
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-[12px] font-bold uppercase tracking-[.08em] text-slate-500">Tanda Vital</h3>
            <span class="text-[11px] text-slate-400">4 indikator utama · satuan terisi otomatis</span>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($daftarVital as $kunci => $cfg)
                @php
                    $kunciError = 'tanda_vital.'.$kunci;
                    $adaError = $errors->has($kunciError);
                @endphp
                <div>
                    <label for="tv_{{ $kunci }}" class="mb-1.5 flex items-center gap-1.5 text-[12px] font-semibold text-slate-700">
                        <i data-lucide="{{ $cfg['ikon'] }}" class="size-3.5 text-teal-600"></i>
                        <span>{{ $cfg['label'] }}</span>
                    </label>
                    <div data-vital-wrap="{{ $kunci }}"
                        class="flex overflow-hidden rounded-xl border {{ $adaError ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white transition-colors focus-within:border-teal-500 focus-within:ring-2 focus-within:ring-teal-500/20">
                        <input id="tv_{{ $kunci }}"
                            name="tanda_vital[{{ $kunci }}]"
                            type="{{ $cfg['tipe'] }}"
                            inputmode="{{ $cfg['inputmode'] }}"
                            {!! $cfg['atribut'] !!}
                            data-vital-input="{{ $kunci }}"
                            value="{{ old($kunciError, $rekamMedis?->tanda_vital[$kunci] ?? '') }}"
                            placeholder="{{ $cfg['placeholder'] }}"
                            aria-describedby="hint-tv-{{ $kunci }} err-tv-{{ $kunci }}"
                            @if ($adaError) aria-invalid="true" @endif
                            class="min-w-0 flex-1 bg-transparent px-3 py-2.5 text-[13px] font-medium text-slate-700 placeholder:text-slate-400 tabular-nums focus:outline-none">
                        <span class="inline-flex shrink-0 items-center border-l border-slate-200/80 bg-slate-50 px-2.5 text-[11px] font-semibold text-slate-500">
                            {{ $cfg['satuan'] }}
                        </span>
                    </div>
                    <p id="hint-tv-{{ $kunci }}" class="mt-1.5 text-[10.5px] leading-4 text-slate-400">{{ $cfg['bantuan'] }}</p>
                    <p id="err-tv-{{ $kunci }}"
                        data-vital-pesan="{{ $kunci }}"
                        role="alert"
                        class="mt-1 flex items-start gap-1 text-[11px] font-medium text-rose-600 @unless ($adaError) hidden @endunless">
                        @if ($adaError)
                            <span>{{ $errors->first($kunciError) }}</span>
                        @endif
                    </p>
                </div>
            @endforeach
        </div>
    </div>

    {{-- SECTION: HASIL PEMERIKSAAN --}}
    <div>
        <div class="mb-1.5 flex items-center justify-between gap-2">
            <label for="hasil_pemeriksaan" class="block text-[12px] font-semibold text-slate-700">Hasil pemeriksaan</label>
            <span data-hitung-karakter="hasil_pemeriksaan" class="text-[10.5px] font-medium text-slate-400 tabular-nums">{{ number_format(mb_strlen($nilaiHasil), 0, ',', '.') }} / 5.000</span>
        </div>
        <textarea id="hasil_pemeriksaan"
            name="hasil_pemeriksaan"
            rows="4"
            maxlength="5000"
            data-rme-teks="hasil_pemeriksaan"
            placeholder="Uraian hasil pemeriksaan fisik, keluhan subjektif, dan temuan objektif…"
            aria-describedby="hint-hasil-pemeriksaan err-hasil-pemeriksaan"
            @if ($errors->has('hasil_pemeriksaan')) aria-invalid="true" @endif
            class="w-full rounded-xl border {{ $errors->has('hasil_pemeriksaan') ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3.5 py-2.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">{{ $nilaiHasil }}</textarea>
        <x-help-text id="hint-hasil-pemeriksaan" text="Disarankan diisi sebelum finalisasi: catat keluhan utama, temuan fisik, dan kondisi umum pasien." />
        <p data-rme-teks-error="hasil_pemeriksaan" role="alert" class="mt-1 hidden text-[11px] font-medium text-rose-600"></p>
        @error('hasil_pemeriksaan')<p id="err-hasil-pemeriksaan" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600">{{ $message }}</p>@enderror
    </div>

    {{-- SECTION: RENCANA TERAPI --}}
    <div>
        <div class="mb-1.5 flex items-center justify-between gap-2">
            <label for="rencana_terapi" class="block text-[12px] font-semibold text-slate-700">Rencana terapi</label>
            <span data-hitung-karakter="rencana_terapi" class="text-[10.5px] font-medium text-slate-400 tabular-nums">{{ number_format(mb_strlen($nilaiTerapi), 0, ',', '.') }} / 5.000</span>
        </div>
        <textarea id="rencana_terapi"
            name="rencana_terapi"
            rows="3"
            maxlength="5000"
            data-rme-teks="rencana_terapi"
            placeholder="Rencana terapi, edukasi, pantangan, dan anjuran kontrol untuk pasien…"
            aria-describedby="hint-rencana-terapi err-rencana-terapi"
            @if ($errors->has('rencana_terapi')) aria-invalid="true" @endif
            class="w-full rounded-xl border {{ $errors->has('rencana_terapi') ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3.5 py-2.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">{{ $nilaiTerapi }}</textarea>
        <x-help-text id="hint-rencana-terapi" text="Catat edukasi kesehatan, terapi non-obat, atau jadwal kontrol ulang pasien." />
        <p data-rme-teks-error="rencana_terapi" role="alert" class="mt-1 hidden text-[11px] font-medium text-rose-600"></p>
        @error('rencana_terapi')<p id="err-rencana-terapi" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600">{{ $message }}</p>@enderror
    </div>

    {{-- SECTION: DIAGNOSA --}}
    <div>
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-[12px] font-bold uppercase tracking-[.08em] text-slate-500">Diagnosa</h3>
            <span class="text-[11px] text-slate-400">Nama diagnosa wajib diisi bila mengisi kode/catatan pada baris diagnosa</span>
        </div>
        <div data-repeater data-repeater-prefix="diagnosa">
            <div data-repeater-daftar class="space-y-3">
                @foreach ($diagnosaDaftar as $diagnosa)
                    <div data-repeater-row class="grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-slate-50/50 p-4 sm:grid-cols-[1fr_140px_120px] sm:items-start">
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-500">Nama diagnosa</label>
                            <input type="text" data-repeater-field="nama_diagnosa" value="{{ $diagnosa?->nama_diagnosa }}" placeholder="Contoh: Hipertensi" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12.5px] text-slate-700 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                            <p data-diagnosa-error role="alert" class="mt-1 hidden text-[11px] font-medium text-rose-600"></p>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-500">Jenis</label>
                            <select data-repeater-field="jenis_diagnosa" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12.5px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                                <option value="utama" @selected($diagnosa?->jenis_diagnosa?->value === 'utama')>Utama</option>
                                <option value="tambahan" @selected($diagnosa?->jenis_diagnosa?->value === 'tambahan')>Tambahan</option>
                            </select>
                        </div>
                        <div class="flex items-end gap-2">
                            <div class="flex-1">
                                <label class="mb-1 block text-[11px] font-semibold text-slate-500">Kode (ICD)</label>
                                <input type="text" data-repeater-field="kode_diagnosa" value="{{ $diagnosa?->kode_diagnosa }}" placeholder="I10" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12.5px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                            </div>
                            <button type="button" data-repeater-hapus class="flex size-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-500" title="Hapus diagnosa"><i data-lucide="trash-2" class="size-4"></i></button>
                        </div>
                        <div class="sm:col-span-3">
                            <label class="mb-1 block text-[11px] font-semibold text-slate-500">Catatan</label>
                            <input type="text" data-repeater-field="catatan_diagnosa" value="{{ $diagnosa?->catatan_diagnosa }}" placeholder="Catatan tambahan (opsional)" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12.5px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        </div>
                    </div>
                @endforeach
            </div>

            <template>
                <div data-repeater-row class="grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-slate-50/50 p-4 sm:grid-cols-[1fr_140px_120px] sm:items-start">
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500">Nama diagnosa</label>
                        <input type="text" data-repeater-field="nama_diagnosa" placeholder="Contoh: Hipertensi" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12.5px] text-slate-700 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        <p data-diagnosa-error role="alert" class="mt-1 hidden text-[11px] font-medium text-rose-600"></p>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500">Jenis</label>
                        <select data-repeater-field="jenis_diagnosa" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12.5px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                            <option value="utama">Utama</option>
                            <option value="tambahan">Tambahan</option>
                        </select>
                    </div>
                    <div class="flex items-end gap-2">
                        <div class="flex-1">
                            <label class="mb-1 block text-[11px] font-semibold text-slate-500">Kode (ICD)</label>
                            <input type="text" data-repeater-field="kode_diagnosa" placeholder="I10" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12.5px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        </div>
                        <button type="button" data-repeater-hapus class="flex size-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-500" title="Hapus diagnosa"><i data-lucide="trash-2" class="size-4"></i></button>
                    </div>
                    <div class="sm:col-span-3">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500">Catatan</label>
                        <input type="text" data-repeater-field="catatan_diagnosa" placeholder="Catatan tambahan (opsional)" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12.5px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                    </div>
                </div>
            </template>

            <button type="button" data-repeater-tambah class="mt-3 inline-flex items-center gap-1.5 rounded-lg border border-dashed border-slate-300 px-3.5 py-2 text-[11.5px] font-semibold text-slate-500 transition-colors hover:border-teal-400 hover:text-teal-700">
                <i data-lucide="plus" class="size-3.5"></i>Tambah diagnosa
            </button>
        </div>
        @error('diagnosa')<p role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600">{{ $message }}</p>@enderror
        @error('diagnosa.*.nama_diagnosa')<p role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600">{{ $message }}</p>@enderror
    </div>

    {{-- SECTION: TINDAKAN MEDIS --}}
    <div>
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-[12px] font-bold uppercase tracking-[.08em] text-slate-500">Tindakan Medis</h3>
            <span class="text-[11px] text-slate-400">Opsional · catat prosedur medis yang dilakukan</span>
        </div>
        <div data-repeater data-repeater-prefix="tindakan">
            <div data-repeater-daftar class="space-y-3">
                @foreach ($tindakanDaftar as $tindakan)
                    <div data-repeater-row class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50/50 p-4 sm:flex-row sm:items-start">
                        <div class="flex-1">
                            <label class="mb-1 block text-[11px] font-semibold text-slate-500">Nama tindakan</label>
                            <input type="text" data-repeater-field="nama_tindakan" value="{{ $tindakan?->nama_tindakan }}" placeholder="Contoh: Pemberian obat injeksi" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12.5px] text-slate-700 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                            <p data-tindakan-error role="alert" class="mt-1 hidden text-[11px] font-medium text-rose-600"></p>
                        </div>
                        <div class="flex-1">
                            <label class="mb-1 block text-[11px] font-semibold text-slate-500">Catatan</label>
                            <input type="text" data-repeater-field="catatan_tindakan" value="{{ $tindakan?->catatan_tindakan }}" placeholder="Catatan tindakan (opsional)" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12.5px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        </div>
                        <button type="button" data-repeater-hapus class="flex size-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-500 sm:mt-[21px]" title="Hapus tindakan"><i data-lucide="trash-2" class="size-4"></i></button>
                    </div>
                @endforeach
            </div>

            <template>
                <div data-repeater-row class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50/50 p-4 sm:flex-row sm:items-start">
                    <div class="flex-1">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500">Nama tindakan</label>
                        <input type="text" data-repeater-field="nama_tindakan" placeholder="Contoh: Pemberian obat injeksi" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12.5px] text-slate-700 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        <p data-tindakan-error role="alert" class="mt-1 hidden text-[11px] font-medium text-rose-600"></p>
                    </div>
                    <div class="flex-1">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500">Catatan</label>
                        <input type="text" data-repeater-field="catatan_tindakan" placeholder="Catatan tindakan (opsional)" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12.5px] text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                    </div>
                    <button type="button" data-repeater-hapus class="flex size-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-500 sm:mt-[21px]" title="Hapus tindakan"><i data-lucide="trash-2" class="size-4"></i></button>
                </div>
            </template>

            <button type="button" data-repeater-tambah class="mt-3 inline-flex items-center gap-1.5 rounded-lg border border-dashed border-slate-300 px-3.5 py-2 text-[11.5px] font-semibold text-slate-500 transition-colors hover:border-teal-400 hover:text-teal-700">
                <i data-lucide="plus" class="size-3.5"></i>Tambah tindakan
            </button>
        </div>
        @error('tindakan.*.nama_tindakan')<p role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600">{{ $message }}</p>@enderror
    </div>

    {{-- SECTION: CATATAN KLINIS --}}
    <div>
        <div class="mb-1.5 flex items-center justify-between gap-2">
            <label for="catatan_klinis" class="block text-[12px] font-semibold text-slate-700">Catatan klinis</label>
            <span data-hitung-karakter="catatan_klinis" class="text-[10.5px] font-medium text-slate-400 tabular-nums">{{ number_format(mb_strlen($nilaiCatatanKlinis), 0, ',', '.') }} / 5.000</span>
        </div>
        <textarea id="catatan_klinis"
            name="catatan_klinis"
            rows="3"
            maxlength="5000"
            data-rme-teks="catatan_klinis"
            placeholder="Catatan klinis tambahan, riwayat alergi obat, atau perhatian khusus…"
            aria-describedby="hint-catatan-klinis err-catatan-klinis"
            @if ($errors->has('catatan_klinis')) aria-invalid="true" @endif
            class="w-full rounded-xl border {{ $errors->has('catatan_klinis') ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3.5 py-2.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">{{ $nilaiCatatanKlinis }}</textarea>
        <x-help-text id="hint-catatan-klinis" text="Opsional · catatan internal dokter untuk referensi kunjungan berikutnya (maksimal 5.000 karakter)." />
        <p data-rme-teks-error="catatan_klinis" role="alert" class="mt-1 hidden text-[11px] font-medium text-rose-600"></p>
        @error('catatan_klinis')<p id="err-catatan-klinis" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600">{{ $message }}</p>@enderror
    </div>
</div>

@push('scripts')
    <script>
        (() => {
            const kontainer = document.querySelector('[data-form-rme]');
            if (!kontainer) {
                return;
            }

            const kunciDraft = kontainer.dataset.draftKey || 'klinik_draft_rme_umum';
            const formInduk = kontainer.closest('form');
            const polaTekanan = /^(\d{2,3})\s*\/\s*(\d{2,3})$/;

            const bannerDraft = kontainer.querySelector('[data-rme-draft-banner]');
            const waktuDraft = kontainer.querySelector('[data-rme-draft-waktu]');
            const tombolPulihkan = kontainer.querySelector('[data-rme-draft-pulihkan]');
            const tombolHapusDraft = kontainer.querySelector('[data-rme-draft-hapus]');
            const tombolSimpanDraft = kontainer.querySelector('[data-rme-draft-simpan]');
            const statusDraftBox = kontainer.querySelector('[data-rme-draft-status]');
            const statusDraftTitik = kontainer.querySelector('[data-rme-draft-titik]');
            const statusDraftLabel = kontainer.querySelector('[data-rme-draft-label]');
            const clientAlert = kontainer.querySelector('[data-rme-client-alert]');
            const clientAlertList = kontainer.querySelector('[data-rme-client-alert-list]');

            let timerAutoSave = null;

            const jamSekarang = () => new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false }).replace('.', ':');

            const formatRibuan = (n) => Number(n).toLocaleString('id-ID');

            const aturStatusPill = (kunci, mode) => {
                const pill = kontainer.querySelector(`[data-rme-cek="${kunci}"]`);
                if (!pill) {
                    return;
                }
                const titik = pill.querySelector('[data-rme-cek-titik]');
                pill.classList.remove('bg-emerald-50', 'text-emerald-700', 'ring-emerald-200/80', 'bg-rose-50', 'text-rose-700', 'ring-rose-200/80', 'bg-white', 'text-slate-500', 'ring-slate-200');
                titik?.classList.remove('bg-emerald-500', 'bg-rose-500', 'bg-slate-300');

                if (mode === 'valid') {
                    pill.classList.add('bg-emerald-50', 'text-emerald-700', 'ring-emerald-200/80');
                    titik?.classList.add('bg-emerald-500');
                } else if (mode === 'error') {
                    pill.classList.add('bg-rose-50', 'text-rose-700', 'ring-rose-200/80');
                    titik?.classList.add('bg-rose-500');
                } else {
                    pill.classList.add('bg-white', 'text-slate-500', 'ring-slate-200');
                    titik?.classList.add('bg-slate-300');
                }
            };

            const aturStatusDraft = (teks, tersimpan = false) => {
                if (!statusDraftBox || !statusDraftLabel) {
                    return;
                }
                statusDraftLabel.textContent = teks;
                statusDraftBox.classList.toggle('bg-emerald-50', tersimpan);
                statusDraftBox.classList.toggle('text-emerald-700', tersimpan);
                statusDraftBox.classList.toggle('ring-emerald-200/80', tersimpan);
                statusDraftBox.classList.toggle('bg-white', !tersimpan);
                statusDraftBox.classList.toggle('text-slate-500', !tersimpan);
                statusDraftBox.classList.toggle('ring-slate-200', !tersimpan);
                if (statusDraftTitik) {
                    statusDraftTitik.className = tersimpan
                        ? 'size-1.5 rounded-full bg-emerald-500'
                        : 'size-1.5 rounded-full bg-slate-300';
                }
            };

            const aturClientAlert = (daftarPesan) => {
                if (!clientAlert || !clientAlertList) {
                    return;
                }
                if (!daftarPesan.length) {
                    clientAlertList.innerHTML = '';
                    clientAlert.classList.add('hidden');
                    clientAlert.classList.remove('flex');
                    return;
                }
                clientAlertList.innerHTML = daftarPesan.map((p) => `<li>${p}</li>`).join('');
                clientAlert.classList.remove('hidden');
                clientAlert.classList.add('flex');
            };

            const aturStatusVital = (kunci, status, pesan = '') => {
                const wrap = kontainer.querySelector(`[data-vital-wrap="${kunci}"]`);
                const input = kontainer.querySelector(`[data-vital-input="${kunci}"]`);
                const elPesan = kontainer.querySelector(`[data-vital-pesan="${kunci}"]`);

                if (wrap) {
                    wrap.classList.remove('border-slate-200', 'border-rose-400', 'border-amber-400', 'border-emerald-400', 'ring-2', 'ring-rose-500/15');
                    if (status === 'error') {
                        wrap.classList.add('border-rose-400', 'ring-2', 'ring-rose-500/15');
                    } else if (status === 'peringatan') {
                        wrap.classList.add('border-amber-400');
                    } else if (status === 'valid') {
                        wrap.classList.add('border-emerald-400');
                    } else {
                        wrap.classList.add('border-slate-200');
                    }
                }

                if (input) {
                    input.setAttribute('aria-invalid', status === 'error' ? 'true' : 'false');
                }

                if (elPesan) {
                    elPesan.textContent = pesan;
                    elPesan.classList.toggle('hidden', !pesan);
                    elPesan.classList.toggle('text-rose-600', status === 'error');
                    elPesan.classList.toggle('text-amber-700', status === 'peringatan');
                }
            };

            const validasiVital = (kunci, nilaiMentah) => {
                const nilai = nilaiMentah.trim();
                if (nilai === '') {
                    aturStatusVital(kunci, 'netral', '');
                    return { valid: true, pesan: '' };
                }

                if (kunci === 'tekanan_darah') {
                    const cocok = polaTekanan.exec(nilai);
                    if (!cocok) {
                        const pesan = 'Format tekanan darah harus sistolik/diastolik, contoh: 120/80.';
                        aturStatusVital(kunci, 'error', pesan);
                        return { valid: false, pesan };
                    }
                    const sistolik = Number.parseInt(cocok[1], 10);
                    const diastolik = Number.parseInt(cocok[2], 10);
                    if (sistolik <= diastolik) {
                        aturStatusVital(kunci, 'peringatan', 'Nilai sistolik umumnya lebih tinggi daripada diastolik.');
                        return { valid: true, pesan: '' };
                    }
                    aturStatusVital(kunci, 'valid', '');
                    return { valid: true, pesan: '' };
                }

                const angka = Number(nilai);
                if (Number.isNaN(angka)) {
                    const pesan = 'Masukkan nilai berupa angka yang valid.';
                    aturStatusVital(kunci, 'error', pesan);
                    return { valid: false, pesan };
                }

                if (kunci === 'suhu') {
                    if (angka < 30 || angka > 45) {
                        const pesan = 'Suhu tubuh harus antara 30 hingga 45 °C.';
                        aturStatusVital(kunci, 'error', pesan);
                        return { valid: false, pesan };
                    }
                    if (angka < 35 || angka > 38) {
                        aturStatusVital(kunci, 'peringatan', 'Suhu di luar rentang normal (35.0–38.0 °C). Pastikan angka sudah tepat.');
                        return { valid: true, pesan: '' };
                    }
                    aturStatusVital(kunci, 'valid', '');
                    return { valid: true, pesan: '' };
                }

                if (kunci === 'berat_badan') {
                    if (angka < 1 || angka > 300) {
                        const pesan = 'Berat badan harus antara 1 hingga 300 kg.';
                        aturStatusVital(kunci, 'error', pesan);
                        return { valid: false, pesan };
                    }
                    aturStatusVital(kunci, 'valid', '');
                    return { valid: true, pesan: '' };
                }

                if (kunci === 'tinggi_badan') {
                    if (angka < 30 || angka > 250) {
                        const pesan = 'Tinggi badan harus antara 30 hingga 250 cm.';
                        aturStatusVital(kunci, 'error', pesan);
                        return { valid: false, pesan };
                    }
                    aturStatusVital(kunci, 'valid', '');
                    return { valid: true, pesan: '' };
                }

                return { valid: true, pesan: '' };
            };

            const BATAS_KARAKTER = 5000;
            const LABEL_TEKS = {
                hasil_pemeriksaan: 'Hasil pemeriksaan',
                rencana_terapi: 'Rencana terapi',
                catatan_klinis: 'Catatan klinis',
            };

            const aturErrorInputBaris = (input, elPesan, pesan) => {
                if (!input) {
                    return;
                }
                const adaError = pesan !== '';
                input.classList.toggle('border-rose-400', adaError);
                input.classList.toggle('ring-2', adaError);
                input.classList.toggle('ring-rose-500/15', adaError);
                input.classList.toggle('border-slate-200', !adaError);
                input.setAttribute('aria-invalid', adaError ? 'true' : 'false');

                if (elPesan) {
                    elPesan.textContent = pesan;
                    elPesan.classList.toggle('hidden', !adaError);
                }
            };

            const validasiTeks = (textarea) => {
                if (!textarea) {
                    return { valid: true, terisi: false, pesan: '' };
                }
                const kunci = textarea.dataset.rmeTeks;
                const panjang = textarea.value.length;
                const melebihi = panjang > BATAS_KARAKTER;
                const mendekati = !melebihi && panjang >= 4500;
                const counter = kontainer.querySelector(`[data-hitung-karakter="${kunci}"]`);
                const elPesan = kontainer.querySelector(`[data-rme-teks-error="${kunci}"]`);
                const label = LABEL_TEKS[kunci] || 'Isian';
                const pesan = melebihi ? `${label} tidak boleh melebihi 5.000 karakter (saat ini ${formatRibuan(panjang)} karakter).` : '';

                if (counter) {
                    counter.textContent = `${formatRibuan(panjang)} / 5.000`;
                    counter.classList.toggle('text-rose-600', melebihi);
                    counter.classList.toggle('font-semibold', melebihi || mendekati);
                    counter.classList.toggle('text-amber-600', mendekati);
                    counter.classList.toggle('text-slate-400', !melebihi && !mendekati);
                }

                aturErrorInputBaris(textarea, elPesan, pesan);

                return {
                    valid: !melebihi,
                    terisi: textarea.value.trim() !== '',
                    pesan,
                };
            };

            const validasiDiagnosa = () => {
                const barisDaftar = kontainer.querySelectorAll('[data-repeater-prefix="diagnosa"] [data-repeater-row]');
                let adaError = false;
                let adaNamaTerisi = false;
                let pertamaGagal = null;
                const pesanError = 'Nama diagnosa wajib diisi bila kode ICD atau catatan diisi.';

                barisDaftar.forEach((baris) => {
                    const inputNama = baris.querySelector('[data-repeater-field="nama_diagnosa"]');
                    const elPesan = baris.querySelector('[data-diagnosa-error]');
                    const nama = inputNama?.value.trim() ?? '';
                    const kode = baris.querySelector('[data-repeater-field="kode_diagnosa"]')?.value.trim() ?? '';
                    const catatan = baris.querySelector('[data-repeater-field="catatan_diagnosa"]')?.value.trim() ?? '';
                    const tidakLengkap = (kode !== '' || catatan !== '') && nama === '';

                    aturErrorInputBaris(inputNama, elPesan, tidakLengkap ? pesanError : '');

                    if (tidakLengkap) {
                        adaError = true;
                        if (!pertamaGagal) {
                            pertamaGagal = inputNama;
                        }
                    } else if (nama !== '') {
                        adaNamaTerisi = true;
                    }
                });

                const status = adaError ? 'error' : (adaNamaTerisi ? 'valid' : 'netral');

                return {
                    status,
                    valid: !adaError,
                    pertamaGagal,
                    pesan: adaError ? pesanError : '',
                };
            };

            const validasiTindakan = () => {
                const barisDaftar = kontainer.querySelectorAll('[data-repeater-prefix="tindakan"] [data-repeater-row]');
                let adaError = false;
                let pertamaGagal = null;
                const pesanError = 'Nama tindakan wajib diisi bila catatan tindakan diisi.';

                barisDaftar.forEach((baris) => {
                    const inputNama = baris.querySelector('[data-repeater-field="nama_tindakan"]');
                    const elPesan = baris.querySelector('[data-tindakan-error]');
                    const nama = inputNama?.value.trim() ?? '';
                    const catatan = baris.querySelector('[data-repeater-field="catatan_tindakan"]')?.value.trim() ?? '';
                    const tidakLengkap = catatan !== '' && nama === '';

                    aturErrorInputBaris(inputNama, elPesan, tidakLengkap ? pesanError : '');

                    if (tidakLengkap) {
                        adaError = true;
                        if (!pertamaGagal) {
                            pertamaGagal = inputNama;
                        }
                    }
                });

                return {
                    valid: !adaError,
                    pertamaGagal,
                    pesan: adaError ? pesanError : '',
                };
            };

            const segarkanChecklist = () => {
                let semuaVitalValid = true;
                kontainer.querySelectorAll('[data-vital-input]').forEach((input) => {
                    const res = validasiVital(input.dataset.vitalInput, input.value);
                    if (!res.valid) {
                        semuaVitalValid = false;
                    }
                });
                aturStatusPill('vital', semuaVitalValid ? 'valid' : 'error');

                const resHasil = validasiTeks(kontainer.querySelector('#hasil_pemeriksaan'));
                const resTerapi = validasiTeks(kontainer.querySelector('#rencana_terapi'));
                validasiTeks(kontainer.querySelector('#catatan_klinis'));

                aturStatusPill('hasil', !resHasil.valid ? 'error' : (resHasil.terisi ? 'valid' : 'netral'));
                aturStatusPill('terapi', !resTerapi.valid ? 'error' : (resTerapi.terisi ? 'valid' : 'netral'));

                const resDiagnosa = validasiDiagnosa();
                aturStatusPill('diagnosa', resDiagnosa.status);

                validasiTindakan();
            };

            /* ===================== Sistem Draf localStorage (RME) ===================== */
            const bacaRepeater = (prefix) => {
                const blok = kontainer.querySelector(`[data-repeater-prefix="${prefix}"]`);
                if (!blok) {
                    return [];
                }
                return Array.from(blok.querySelectorAll('[data-repeater-daftar] [data-repeater-row]')).map((baris) => {
                    const obj = {};
                    baris.querySelectorAll('[data-repeater-field]').forEach((el) => {
                        obj[el.dataset.repeaterField] = el.value ?? '';
                    });
                    return obj;
                });
            };

            const tulisRepeater = (prefix, daftar) => {
                const blok = kontainer.querySelector(`[data-repeater-prefix="${prefix}"]`);
                const wadah = blok?.querySelector('[data-repeater-daftar]');
                const templat = blok?.querySelector('template');
                if (!blok || !wadah || !templat || !Array.isArray(daftar)) {
                    return;
                }

                wadah.innerHTML = '';
                daftar.forEach((item, indeks) => {
                    const klon = templat.content.cloneNode(true);
                    const baris = klon.querySelector('[data-repeater-row]');
                    baris?.querySelectorAll('[data-repeater-field]').forEach((el) => {
                        const nama = el.dataset.repeaterField;
                        el.setAttribute('name', `${prefix}[${indeks}][${nama}]`);
                        if (item && Object.prototype.hasOwnProperty.call(item, nama)) {
                            el.value = item[nama] ?? '';
                        }
                    });
                    wadah.appendChild(klon);
                });
                window.renderLucide?.(wadah);
                window.sinkronCombobox?.(wadah);
            };

            const kumpulkanDataDraft = () => {
                const vital = {};
                kontainer.querySelectorAll('[data-vital-input]').forEach((el) => {
                    vital[el.dataset.vitalInput] = el.value ?? '';
                });

                return {
                    savedAt: jamSekarang(),
                    tanda_vital: vital,
                    hasil_pemeriksaan: kontainer.querySelector('#hasil_pemeriksaan')?.value ?? '',
                    rencana_terapi: kontainer.querySelector('#rencana_terapi')?.value ?? '',
                    catatan_klinis: kontainer.querySelector('#catatan_klinis')?.value ?? '',
                    diagnosa: bacaRepeater('diagnosa'),
                    tindakan: bacaRepeater('tindakan'),
                };
            };

            const adaIsiDraft = (data) => {
                if (!data) {
                    return false;
                }
                const vitalTerisi = Object.values(data.tanda_vital ?? {}).some((v) => String(v ?? '').trim() !== '');
                const teksTerisi = [data.hasil_pemeriksaan, data.rencana_terapi, data.catatan_klinis].some((v) => String(v ?? '').trim() !== '');
                const daftarDiag = Array.isArray(data.diagnosa) ? data.diagnosa : [];
                const diagTerisi = daftarDiag.length > 1 || daftarDiag.some((d) =>
                    String(d?.nama_diagnosa ?? '').trim() !== ''
                    || String(d?.kode_diagnosa ?? '').trim() !== ''
                    || String(d?.catatan_diagnosa ?? '').trim() !== ''
                    || (d?.jenis_diagnosa && d.jenis_diagnosa !== 'utama')
                );
                const daftarTind = Array.isArray(data.tindakan) ? data.tindakan : [];
                const tindTerisi = daftarTind.length > 1 || daftarTind.some((t) =>
                    String(t?.nama_tindakan ?? '').trim() !== ''
                    || String(t?.catatan_tindakan ?? '').trim() !== ''
                );

                return vitalTerisi || teksTerisi || diagTerisi || tindTerisi;
            };

            const simpanDraftSekarang = (manual = false) => {
                const payload = kumpulkanDataDraft();
                if (!adaIsiDraft(payload)) {
                    try {
                        window.localStorage.removeItem(kunciDraft);
                    } catch {
                        /* mode privat */
                    }
                    aturStatusDraft(manual ? 'Belum ada isian untuk disimpan' : 'Draf otomatis aktif', false);
                    return;
                }
                try {
                    window.localStorage.setItem(kunciDraft, JSON.stringify(payload));
                    aturStatusDraft(`Draf tersimpan · ${payload.savedAt}`, true);
                    bannerDraft?.classList.add('hidden');
                    bannerDraft?.classList.remove('flex');
                } catch {
                    /* kuota / mode privat */
                }
            };

            const jadwalkanAutoSave = () => {
                window.clearTimeout(timerAutoSave);
                timerAutoSave = window.setTimeout(() => simpanDraftSekarang(false), 1000);
            };

            const hapusDraft = () => {
                try {
                    window.localStorage.removeItem(kunciDraft);
                } catch {
                    /* mode privat */
                }
                bannerDraft?.classList.add('hidden');
                bannerDraft?.classList.remove('flex');
                aturStatusDraft('Draf otomatis aktif', false);
            };

            const cekDraftTersimpan = () => {
                try {
                    const mentah = window.localStorage.getItem(kunciDraft);
                    if (!mentah) {
                        return;
                    }
                    const data = JSON.parse(mentah);
                    if (!adaIsiDraft(data)) {
                        return;
                    }
                    if (waktuDraft) {
                        waktuDraft.textContent = data.savedAt ? ` (tersimpan pukul ${data.savedAt})` : '';
                    }
                    bannerDraft?.classList.remove('hidden');
                    bannerDraft?.classList.add('flex');
                } catch {
                    /* draf rusak */
                }
            };

            tombolPulihkan?.addEventListener('click', () => {
                try {
                    const mentah = window.localStorage.getItem(kunciDraft);
                    if (!mentah) {
                        return;
                    }
                    const data = JSON.parse(mentah);

                    Object.entries(data.tanda_vital ?? {}).forEach(([kunci, nilai]) => {
                        const input = kontainer.querySelector(`[data-vital-input="${kunci}"]`);
                        if (input) input.value = nilai ?? '';
                    });

                    const elHasil = kontainer.querySelector('#hasil_pemeriksaan');
                    const elTerapi = kontainer.querySelector('#rencana_terapi');
                    const elCatatan = kontainer.querySelector('#catatan_klinis');
                    if (elHasil) elHasil.value = data.hasil_pemeriksaan ?? '';
                    if (elTerapi) elTerapi.value = data.rencana_terapi ?? '';
                    if (elCatatan) elCatatan.value = data.catatan_klinis ?? '';

                    if (Array.isArray(data.diagnosa)) {
                        tulisRepeater('diagnosa', data.diagnosa);
                    }
                    if (Array.isArray(data.tindakan)) {
                        tulisRepeater('tindakan', data.tindakan);
                    }

                    bannerDraft?.classList.add('hidden');
                    bannerDraft?.classList.remove('flex');
                    aturStatusDraft(`Draf dipulihkan · ${data.savedAt || jamSekarang()}`, true);
                    segarkanChecklist();
                } catch {
                    /* abaikan */
                }
            });

            tombolHapusDraft?.addEventListener('click', hapusDraft);
            tombolSimpanDraft?.addEventListener('click', () => {
                window.clearTimeout(timerAutoSave);
                simpanDraftSekarang(true);
            });

            kontainer.addEventListener('input', (event) => {
                const target = event.target;
                if (target instanceof HTMLElement && (target.matches('[data-vital-input]') || target.matches('[data-rme-teks]') || target.matches('[data-repeater-field]'))) {
                    aturClientAlert([]);
                    segarkanChecklist();
                    jadwalkanAutoSave();
                }
            });

            kontainer.addEventListener('change', (event) => {
                const target = event.target;
                if (target instanceof HTMLElement && target.matches('[data-repeater-field]')) {
                    aturClientAlert([]);
                    segarkanChecklist();
                    jadwalkanAutoSave();
                }
            });

            kontainer.addEventListener('click', (event) => {
                if (event.target instanceof Element && event.target.closest('[data-repeater-tambah], [data-repeater-hapus]')) {
                    window.setTimeout(() => {
                        aturClientAlert([]);
                        segarkanChecklist();
                        jadwalkanAutoSave();
                    }, 0);
                }
            });

            formInduk?.addEventListener('submit', (event) => {
                const daftarError = [];
                let pertamaGagal = null;

                kontainer.querySelectorAll('[data-vital-input]').forEach((input) => {
                    const res = validasiVital(input.dataset.vitalInput, input.value);
                    if (!res.valid) {
                        daftarError.push(res.pesan);
                        if (!pertamaGagal) pertamaGagal = input;
                    }
                });

                kontainer.querySelectorAll('[data-rme-teks]').forEach((textarea) => {
                    const res = validasiTeks(textarea);
                    if (!res.valid) {
                        daftarError.push(res.pesan);
                        if (!pertamaGagal) pertamaGagal = textarea;
                    }
                });

                const resDiagnosa = validasiDiagnosa();
                aturStatusPill('diagnosa', resDiagnosa.status);
                if (!resDiagnosa.valid) {
                    daftarError.push(resDiagnosa.pesan);
                    if (!pertamaGagal) pertamaGagal = resDiagnosa.pertamaGagal;
                }

                const resTindakan = validasiTindakan();
                if (!resTindakan.valid) {
                    daftarError.push(resTindakan.pesan);
                    if (!pertamaGagal) pertamaGagal = resTindakan.pertamaGagal;
                }

                segarkanChecklist();

                if (daftarError.length > 0) {
                    event.preventDefault();
                    aturClientAlert(Array.from(new Set(daftarError)));
                    pertamaGagal?.focus();
                    return;
                }

                aturClientAlert([]);
                window.clearTimeout(timerAutoSave);
                try {
                    window.localStorage.removeItem(kunciDraft);
                } catch {
                    /* abaikan */
                }
            });

            segarkanChecklist();
            cekDraftTersimpan();
        })();
    </script>
@endpush
