@php
    $pasien = $pasien ?? null;
    $adalahEdit = $pasien !== null;
    $nilaiNama = (string) old('nama_lengkap', $pasien?->nama_lengkap ?? '');
    $nilaiNik = (string) old('nomor_identitas', $pasien?->nomor_identitas ?? '');
    $nilaiTglLahir = (string) old('tanggal_lahir', $pasien?->tanggal_lahir?->format('Y-m-d') ?? '');
    $nilaiJk = (string) old('jenis_kelamin', $pasien?->jenis_kelamin?->value ?? '');
    $nilaiTelepon = (string) old('nomor_telepon', $pasien?->nomor_telepon ?? '');
    $nilaiEmail = (string) old('alamat_email', $pasien?->alamat_email ?? '');
    $nilaiAlamat = (string) old('alamat', $pasien?->alamat ?? '');
    $nilaiCatatan = (string) old('catatan_administratif', $pasien?->catatan_administratif ?? '');

    $inisialAwal = trim($nilaiNama) !== ''
        ? collect(preg_split('/\s+/', trim($nilaiNama)) ?: [])
            ->filter()
            ->take(2)
            ->map(fn (string $kata): string => mb_strtoupper(mb_substr($kata, 0, 1)))
            ->implode('')
        : 'PS';

    $labelJkAwal = match ($nilaiJk) {
        'laki_laki' => 'Laki-laki',
        'perempuan' => 'Perempuan',
        default => '',
    };

    $usiaAwal = '';
    if ($nilaiTglLahir !== '') {
        try {
            $tgl = \Illuminate\Support\Carbon::parse($nilaiTglLahir);
            if (! $tgl->isFuture()) {
                $usiaAwal = $tgl->age.' tahun';
            }
        } catch (\Throwable) {
            $usiaAwal = '';
        }
    }

    $ringkasanDemografi = collect([$usiaAwal, $labelJkAwal])->filter()->implode(' · ');
    $namaValidAwal = mb_strlen(trim($nilaiNama)) >= 3;
    $nikValidAwal = trim($nilaiNik) === '' || preg_match('/^\d{16}$/', trim($nilaiNik)) === 1;
    $kontakValidAwal = (trim($nilaiTelepon) === '' || preg_match('/^[0-9+\-\s()]{6,30}$/', trim($nilaiTelepon)) === 1)
        && (trim($nilaiEmail) === '' || filter_var(trim($nilaiEmail), FILTER_VALIDATE_EMAIL) !== false);
    $panjangNikAwal = mb_strlen(preg_replace('/\D+/', '', $nilaiNik) ?? '');
@endphp

<form method="POST"
    action="{{ $adalahEdit ? route('pasien.update', $pasien) : route('pasien.store') }}"
    data-form-pasien
    class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
    @csrf
    @if ($adalahEdit)
        @method('PUT')
    @endif

    {{-- KOLOM KIRI: KARTU FORMULIR BIODATA PASIEN (8/12) --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_14px_34px_-28px_rgba(13,92,86,.28)] lg:col-span-8">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/50 px-5 py-3.5 sm:px-7">
            <p class="flex items-center gap-2 text-[12px] font-semibold text-slate-700">
                <span class="flex size-6 items-center justify-center rounded-md bg-teal-soft text-teal-solid">
                    <i data-lucide="user-round" class="size-3.5"></i>
                </span>
                Formulir Biodata Pasien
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
                        <p class="font-semibold">Periksa kembali biodata pasien berikut:</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-4 text-[11.5px] text-rose-700">
                            @foreach ($errors->all() as $pesanError)
                                <li>{{ $pesanError }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <div role="alert" data-pasien-alert class="mb-6 hidden items-start gap-3 rounded-xl border border-rose-200/80 bg-rose-50/80 px-4 py-3 text-[12px] leading-5 text-rose-800">
                <i data-lucide="alert-circle" class="mt-0.5 size-4 shrink-0 text-rose-600"></i>
                <p data-pasien-alert-pesan class="font-medium"></p>
            </div>

            {{-- SECTION 1: IDENTITAS UTAMA --}}
            <section class="pb-6">
                <div class="mb-4 flex items-start gap-3">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-teal-soft text-teal-solid ring-1 ring-inset ring-teal-200/50">
                        <i data-lucide="id-card" class="size-4"></i>
                    </span>
                    <div>
                        <h2 class="text-[13.5px] font-bold tracking-tight text-slate-800">Identitas Utama</h2>
                        <p class="mt-0.5 text-[11.5px] text-slate-500">Data pokok pasien untuk identifikasi rekam medis dan pencarian cepat.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="nama_lengkap" class="block text-[12px] font-semibold text-slate-700">
                                Nama lengkap <span class="text-rose-500">*</span>
                            </label>
                            <span class="text-[10.5px] font-medium text-slate-400">Wajib · Min. 3 karakter</span>
                        </div>
                        <input id="nama_lengkap"
                            name="nama_lengkap"
                            type="text"
                            maxlength="120"
                            value="{{ $nilaiNama }}"
                            required
                            placeholder="Contoh: Budi Santoso"
                            aria-describedby="hint-nama-pasien err-nama-pasien"
                            @if ($errors->has('nama_lengkap')) aria-invalid="true" @endif
                            class="w-full rounded-xl border {{ $errors->has('nama_lengkap') ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3.5 py-2.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        <x-help-text id="hint-nama-pasien" text="Tuliskan nama lengkap sesuai KTP atau kartu identitas pasien." />
                        <p id="err-nama-pasien" data-validasi-pesan="nama_lengkap" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('nama_lengkap')) hidden @endunless">{{ $errors->first('nama_lengkap') }}</p>
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="nomor_identitas" class="block text-[12px] font-semibold text-slate-700">Nomor identitas (NIK)</label>
                            <span data-nik-counter class="text-[10.5px] font-semibold tabular-nums {{ $panjangNikAwal === 16 ? 'text-emerald-600' : 'text-slate-400' }}">
                                {{ $panjangNikAwal > 0 ? $panjangNikAwal.'/16 digit' : 'Opsional · 16 digit angka' }}
                            </span>
                        </div>
                        <input id="nomor_identitas"
                            name="nomor_identitas"
                            type="text"
                            maxlength="40"
                            inputmode="numeric"
                            value="{{ $nilaiNik }}"
                            placeholder="Contoh: 3374011205980004"
                            aria-describedby="hint-nik err-nik"
                            @if ($errors->has('nomor_identitas')) aria-invalid="true" @endif
                            class="w-full rounded-xl border {{ $errors->has('nomor_identitas') ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3.5 py-2.5 font-mono text-[13px] text-slate-700 placeholder:font-sans placeholder:text-slate-400 tabular-nums transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        <x-help-text id="hint-nik" text="Masukkan 16 digit angka NIK tanpa spasi (boleh dikosongkan bila tidak membawa KTP)." />
                        <p id="err-nik" data-validasi-pesan="nomor_identitas" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('nomor_identitas')) hidden @endunless">{{ $errors->first('nomor_identitas') }}</p>
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="tanggal_lahir" class="block text-[12px] font-semibold text-slate-700">Tanggal lahir</label>
                            <span data-usia-badge class="rounded-full bg-teal-soft/80 px-2 py-0.5 text-[10.5px] font-semibold text-teal-800 {{ $usiaAwal === '' ? 'hidden' : '' }}">
                                Usia: {{ $usiaAwal }}
                            </span>
                        </div>
                        <x-date-picker
                            id="tanggal_lahir"
                            name="tanggal_lahir"
                            :value="$nilaiTglLahir"
                            :max="now()->format('Y-m-d')"
                            :required="false"
                            placeholder="Pilih tanggal lahir…"
                            aria-describedby="hint-tgl-lahir err-tgl-lahir"
                            :invalid="$errors->has('tanggal_lahir')"
                            rounded="xl" />
                        <x-help-text id="hint-tgl-lahir" text="Usia pasien akan dihitung otomatis dari tanggal lahir ini." />
                        <p id="err-tgl-lahir" data-validasi-pesan="tanggal_lahir" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('tanggal_lahir')) hidden @endunless">{{ $errors->first('tanggal_lahir') }}</p>
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="jenis_kelamin" class="block text-[12px] font-semibold text-slate-700">Jenis kelamin</label>
                            <span class="text-[10.5px] font-medium text-slate-400">Opsional</span>
                        </div>
                        <select id="jenis_kelamin"
                            name="jenis_kelamin"
                            aria-describedby="hint-jk err-jk"
                            @if ($errors->has('jenis_kelamin')) aria-invalid="true" @endif
                            class="w-full rounded-xl border {{ $errors->has('jenis_kelamin') ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3.5 py-2.5 text-[13px] text-slate-700 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                            <option value="">- Pilih jenis kelamin -</option>
                            <option value="laki_laki" @selected($nilaiJk === 'laki_laki')>Laki-laki</option>
                            <option value="perempuan" @selected($nilaiJk === 'perempuan')>Perempuan</option>
                        </select>
                        <x-help-text id="hint-jk" text="Membantu dokter dan petugas pada kartu pemeriksaan & surat medis." />
                        <p id="err-jk" data-validasi-pesan="jenis_kelamin" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('jenis_kelamin')) hidden @endunless">{{ $errors->first('jenis_kelamin') }}</p>
                    </div>
                </div>
            </section>

            {{-- SECTION 2: KONTAK & ALAMAT --}}
            <section class="py-6">
                <div class="mb-4 flex items-start gap-3">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-inset ring-sky-200/70">
                        <i data-lucide="phone" class="size-4"></i>
                    </span>
                    <div>
                        <h2 class="text-[13.5px] font-bold tracking-tight text-slate-800">Kontak & Alamat</h2>
                        <p class="mt-0.5 text-[11.5px] text-slate-500">Informasi komunikasi aktif dan alamat tempat tinggal pasien.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="nomor_telepon" class="block text-[12px] font-semibold text-slate-700">Nomor telepon</label>
                            <span class="text-[10.5px] font-medium text-slate-400">Opsional · 08xx / +62</span>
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
                                placeholder="Contoh: 081234567890"
                                aria-describedby="hint-telepon-pasien err-telepon-pasien"
                                @if ($errors->has('nomor_telepon')) aria-invalid="true" @endif
                                class="w-full rounded-xl border {{ $errors->has('nomor_telepon') ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white py-2.5 pl-10 pr-3.5 text-[13px] text-slate-700 placeholder:text-slate-400 tabular-nums transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        </div>
                        <x-help-text id="hint-telepon-pasien" text="Nomor telepon/WhatsApp aktif untuk komunikasi klinik (hanya angka, +, -, spasi)." />
                        <p id="err-telepon-pasien" data-validasi-pesan="nomor_telepon" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('nomor_telepon')) hidden @endunless">{{ $errors->first('nomor_telepon') }}</p>
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="alamat_email" class="block text-[12px] font-semibold text-slate-700">Alamat email</label>
                            <span class="text-[10.5px] font-medium text-slate-400">Opsional · Email valid</span>
                        </div>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                                <i data-lucide="mail" class="size-4"></i>
                            </span>
                            <input id="alamat_email"
                                name="alamat_email"
                                type="email"
                                maxlength="190"
                                inputmode="email"
                                value="{{ $nilaiEmail }}"
                                placeholder="Contoh: nama@email.com"
                                aria-describedby="hint-email-pasien err-email-pasien"
                                @if ($errors->has('alamat_email')) aria-invalid="true" @endif
                                class="w-full rounded-xl border {{ $errors->has('alamat_email') ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white py-2.5 pl-10 pr-3.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        </div>
                        <x-help-text id="hint-email-pasien" text="Kosongkan bila pasien tidak memiliki alamat email aktif." />
                        <p id="err-email-pasien" data-validasi-pesan="alamat_email" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('alamat_email')) hidden @endunless">{{ $errors->first('alamat_email') }}</p>
                    </div>

                    <div class="sm:col-span-2">
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="alamat" class="block text-[12px] font-semibold text-slate-700">Alamat</label>
                            <span class="text-[10.5px] font-medium text-slate-400">Opsional · Maks. 255</span>
                        </div>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3.5 top-3 text-slate-400">
                                <i data-lucide="map-pin" class="size-4"></i>
                            </span>
                            <textarea id="alamat"
                                name="alamat"
                                rows="2"
                                maxlength="255"
                                placeholder="Contoh: Jl. Kesehatan No. 10, RT 02/RW 04, Yogyakarta"
                                aria-describedby="hint-alamat-pasien err-alamat-pasien"
                                @if ($errors->has('alamat')) aria-invalid="true" @endif
                                class="w-full rounded-xl border {{ $errors->has('alamat') ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white py-2.5 pl-10 pr-3.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">{{ $nilaiAlamat }}</textarea>
                        </div>
                        <x-help-text id="hint-alamat-pasien" text="Alamat domisili saat ini untuk melengkapi data pendaftaran dan surat medis." />
                        <p id="err-alamat-pasien" data-validasi-pesan="alamat" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('alamat')) hidden @endunless">{{ $errors->first('alamat') }}</p>
                    </div>
                </div>
            </section>

            {{-- SECTION 3: CATATAN TAMBAHAN --}}
            <section class="pt-6">
                <div class="mb-4 flex items-start gap-3">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-200/70">
                        <i data-lucide="sticky-note" class="size-4"></i>
                    </span>
                    <div>
                        <h2 class="text-[13.5px] font-bold tracking-tight text-slate-800">Catatan Tambahan</h2>
                        <p class="mt-0.5 text-[11.5px] text-slate-500">Keterangan non-medis untuk kebutuhan administrasi pendaftaran.</p>
                    </div>
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <label for="catatan_administratif" class="block text-[12px] font-semibold text-slate-700">Catatan administratif</label>
                        <span data-catatan-counter class="text-[10.5px] font-medium text-slate-400 tabular-nums">{{ mb_strlen($nilaiCatatan) }} karakter</span>
                    </div>
                    <textarea id="catatan_administratif"
                        name="catatan_administratif"
                        rows="2"
                        placeholder="Catatan non-medis (mis. nama penanggung jawab / kontak darurat, opsional)"
                        aria-describedby="hint-catatan-admin err-catatan-admin"
                        @if ($errors->has('catatan_administratif')) aria-invalid="true" @endif
                        class="w-full rounded-xl border {{ $errors->has('catatan_administratif') ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3.5 py-2.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">{{ $nilaiCatatan }}</textarea>
                    <x-help-text id="hint-catatan-admin" text="Khusus catatan administrasi (jangan masukkan diagnosa medis di kolom ini)." />
                    <p id="err-catatan-admin" data-validasi-pesan="catatan_administratif" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('catatan_administratif')) hidden @endunless">{{ $errors->first('catatan_administratif') }}</p>
                </div>
            </section>
        </div>

        {{-- ACTION FOOTER BAR --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/60 px-5 py-4 sm:px-7">
            <p class="text-[11.5px] text-slate-500">
                {{ $adalahEdit ? 'Perubahan biodata langsung diperbarui pada seluruh riwayat kunjungan pasien.' : 'Nomor Rekam Medis (RM) akan dibuat otomatis saat data disimpan.' }}
            </p>
            <div class="flex items-center gap-2.5">
                <a href="{{ $adalahEdit ? route('pasien.show', $pasien) : route('pasien.index') }}"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[12.5px] font-semibold text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-teal-solid px-5 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep active:scale-[0.99] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                    <i data-lucide="check" class="size-4"></i>
                    <span>{{ $adalahEdit ? 'Simpan Perubahan' : 'Simpan Pasien' }}</span>
                </button>
            </div>
        </div>
    </div>

    {{-- KOLOM KANAN: PRATINJAU PASIEN, KELENGKAPAN VALIDASI & PANDUAN (4/12) --}}
    <aside class="space-y-4 lg:sticky lg:top-24 lg:col-span-4">
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_14px_34px_-28px_rgba(13,92,86,.28)]">
            <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/60 px-4 py-3">
                <p class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[.12em] text-slate-500">
                    <i data-lucide="eye" class="size-3.5 text-teal-solid"></i>
                    Pratinjau Pasien
                </p>
                <span class="inline-flex items-center rounded-full bg-teal-soft px-2.5 py-0.5 font-mono text-[10.5px] font-semibold text-teal-800 ring-1 ring-inset ring-teal-200/70">
                    {{ $adalahEdit ? $pasien->nomor_rekam_medis : 'RM Otomatis' }}
                </span>
            </div>

            <div class="p-4">
                <div class="flex items-center gap-3">
                    <span data-preview-inisial
                        class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-teal-solid font-heading text-sm font-bold text-white shadow-xs">
                        {{ $inisialAwal }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p data-preview-nama class="truncate text-[15px] font-bold leading-snug text-slate-800">
                            {{ trim($nilaiNama) !== '' ? $nilaiNama : 'Nama Pasien Belum Diisi' }}
                        </p>
                        <p data-preview-demografi class="mt-0.5 truncate text-[12px] text-slate-500">
                            {{ $ringkasanDemografi !== '' ? $ringkasanDemografi : 'Usia & jenis kelamin belum diisi' }}
                        </p>
                    </div>
                </div>

                <div class="mt-4 space-y-2.5 rounded-xl border border-slate-100 bg-slate-50/80 p-3">
                    <div class="flex items-start justify-between gap-3 text-[12px]">
                        <span class="flex items-center gap-1.5 font-medium text-slate-500">
                            <i data-lucide="id-card" class="size-3.5 text-slate-400"></i>
                            NIK
                        </span>
                        <span data-preview-nik class="truncate text-right font-mono font-semibold text-slate-700 tabular-nums">
                            {{ trim($nilaiNik) !== '' ? $nilaiNik : 'Belum diisi' }}
                        </span>
                    </div>
                    <div class="border-t border-slate-200/60"></div>
                    <div class="flex items-start justify-between gap-3 text-[12px]">
                        <span class="flex items-center gap-1.5 font-medium text-slate-500">
                            <i data-lucide="phone" class="size-3.5 text-slate-400"></i>
                            Telepon
                        </span>
                        <span data-preview-telepon class="truncate text-right font-semibold text-slate-700 tabular-nums">
                            {{ trim($nilaiTelepon) !== '' ? $nilaiTelepon : 'Belum diisi' }}
                        </span>
                    </div>
                </div>

                {{-- Checklist Kelengkapan Validasi --}}
                <div class="mt-4 border-t border-slate-100 pt-3.5">
                    <p class="mb-2 flex items-center gap-1.5 text-[10.5px] font-bold uppercase tracking-[.1em] text-slate-400">
                        <i data-lucide="list-checks" class="size-3.5"></i>
                        Kelengkapan Validasi
                    </p>
                    <ul class="space-y-1.5 text-[11.5px]">
                        <li data-cek-item="nama" class="flex items-center gap-2 {{ $namaValidAwal ? 'text-teal-700 font-medium' : 'text-slate-400' }}">
                            <span data-cek-titik class="size-2 shrink-0 rounded-full {{ $namaValidAwal ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                            <span>Nama lengkap telah diisi (min. 3 karakter)</span>
                        </li>
                        <li data-cek-item="nik" class="flex items-center gap-2 {{ $nikValidAwal ? 'text-teal-700 font-medium' : 'text-rose-600 font-medium' }}">
                            <span data-cek-titik class="size-2 shrink-0 rounded-full {{ $nikValidAwal ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                            <span>Format NIK valid (16 digit angka atau kosong)</span>
                        </li>
                        <li data-cek-item="kontak" class="flex items-center gap-2 {{ $kontakValidAwal ? 'text-teal-700 font-medium' : 'text-rose-600 font-medium' }}">
                            <span data-cek-titik class="size-2 shrink-0 rounded-full {{ $kontakValidAwal ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                            <span>Format nomor telepon &amp; email valid (jika diisi)</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- CARD PANDUAN PENGISIAN --}}
        <div class="rounded-2xl border border-teal-100/90 bg-teal-soft/55 p-4">
            <p class="mb-2.5 flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[.1em] text-teal-800">
                <i data-lucide="info" class="size-3.5 text-teal-solid"></i>
                Panduan Pengisian
            </p>
            <ul class="space-y-2 text-[11.5px] leading-5 text-slate-600">
                <li class="flex gap-2">
                    <span class="mt-2 size-1.5 shrink-0 rounded-full bg-teal-600"></span>
                    <span><strong class="font-semibold text-slate-700">NIK 16 digit:</strong> isi angka saja sesuai KTP untuk menghindari duplikasi data pasien saat pendaftaran ulang.</span>
                </li>
                <li class="flex gap-2">
                    <span class="mt-2 size-1.5 shrink-0 rounded-full bg-teal-600"></span>
                    <span><strong class="font-semibold text-slate-700">Kalkulasi usia otomatis:</strong> cukup pilih tanggal lahir, sistem akan menampilkan umur pasien secara otomatis.</span>
                </li>
                <li class="flex gap-2">
                    <span class="mt-2 size-1.5 shrink-0 rounded-full bg-teal-600"></span>
                    <span><strong class="font-semibold text-slate-700">Kontak aktif:</strong> cantumkan nomor telepon yang aktif (format <code class="rounded bg-white/80 px-1 py-0.5 text-[11px] text-teal-800">08xx</code> atau <code class="rounded bg-white/80 px-1 py-0.5 text-[11px] text-teal-800">+62</code>) bila sewaktu-waktu klinik perlu menghubungi pasien.</span>
                </li>
            </ul>
        </div>
    </aside>
</form>

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('[data-form-pasien]');
            if (!form) {
                return;
            }

            const inputNama = form.querySelector('#nama_lengkap');
            const inputNik = form.querySelector('#nomor_identitas');
            const inputTglLahir = form.querySelector('#tanggal_lahir');
            const selectJk = form.querySelector('#jenis_kelamin');
            const inputTelepon = form.querySelector('#nomor_telepon');
            const inputEmail = form.querySelector('#alamat_email');
            const inputCatatan = form.querySelector('#catatan_administratif');

            const nikCounter = form.querySelector('[data-nik-counter]');
            const usiaBadge = form.querySelector('[data-usia-badge]');
            const catatanCounter = form.querySelector('[data-catatan-counter]');
            const previewInisial = form.querySelector('[data-preview-inisial]');
            const previewNama = form.querySelector('[data-preview-nama]');
            const previewDemografi = form.querySelector('[data-preview-demografi]');
            const previewNik = form.querySelector('[data-preview-nik]');
            const previewTelepon = form.querySelector('[data-preview-telepon]');
            const alertBox = form.querySelector('[data-pasien-alert]');
            const alertPesan = form.querySelector('[data-pasien-alert-pesan]');

            const polaNik = /^\d{16}$/;
            const polaTelepon = /^[0-9+\-\s()]{6,30}$/;
            const polaEmail = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

            const aturAlert = (pesan) => {
                if (!alertBox || !alertPesan) {
                    return;
                }
                alertPesan.textContent = pesan || '';
                alertBox.classList.toggle('hidden', !pesan);
                alertBox.classList.toggle('flex', Boolean(pesan));
            };

            const buatInisial = (nama) => {
                const bagian = nama.trim().split(/\s+/).filter(Boolean).slice(0, 2);
                if (!bagian.length) {
                    return 'PS';
                }

                return bagian.map((kata) => kata.charAt(0).toUpperCase()).join('');
            };

            const hitungUsia = (nilaiTanggal) => {
                if (!nilaiTanggal) {
                    return { valid: true, teks: '' };
                }

                const lahir = new Date(`${nilaiTanggal}T00:00:00`);
                if (Number.isNaN(lahir.getTime())) {
                    return { valid: false, teks: '' };
                }

                const hariIni = new Date();
                hariIni.setHours(0, 0, 0, 0);

                if (lahir > hariIni) {
                    return { valid: false, teks: '' };
                }

                let tahun = hariIni.getFullYear() - lahir.getFullYear();
                let bulan = hariIni.getMonth() - lahir.getMonth();
                if (hariIni.getDate() < lahir.getDate()) {
                    bulan -= 1;
                }
                if (bulan < 0) {
                    tahun -= 1;
                    bulan += 12;
                }

                if (tahun <= 0) {
                    return { valid: true, teks: `${Math.max(0, bulan)} bulan` };
                }

                return { valid: true, teks: `${tahun} tahun` };
            };

            const aturCek = (kunci, valid, gagal = false) => {
                const baris = form.querySelector(`[data-cek-item="${kunci}"]`);
                if (!baris) {
                    return;
                }
                const titik = baris.querySelector('[data-cek-titik]');
                if (valid) {
                    baris.className = 'flex items-center gap-2 text-teal-700 font-medium';
                    if (titik) titik.className = 'size-2 shrink-0 rounded-full bg-emerald-500';
                } else if (gagal) {
                    baris.className = 'flex items-center gap-2 text-rose-600 font-medium';
                    if (titik) titik.className = 'size-2 shrink-0 rounded-full bg-rose-500';
                } else {
                    baris.className = 'flex items-center gap-2 text-slate-400';
                    if (titik) titik.className = 'size-2 shrink-0 rounded-full bg-slate-300';
                }
            };

            const aturPesan = (kunci, pesan, inputEl) => {
                const el = form.querySelector(`[data-validasi-pesan="${kunci}"]`);
                if (el) {
                    el.textContent = pesan || '';
                    el.classList.toggle('hidden', !pesan);
                }
                if (inputEl) {
                    inputEl.classList.toggle('border-rose-400', Boolean(pesan));
                    inputEl.classList.toggle('ring-2', Boolean(pesan));
                    inputEl.classList.toggle('ring-rose-500/15', Boolean(pesan));
                    inputEl.classList.toggle('border-slate-200', !pesan);
                    inputEl.setAttribute('aria-invalid', pesan ? 'true' : 'false');
                }
            };

            const validasiNama = (tampilError = false) => {
                const v = inputNama?.value.trim() ?? '';
                let pesan = '';
                if (v === '') {
                    pesan = 'Nama lengkap pasien wajib diisi.';
                } else if (v.length < 3) {
                    pesan = 'Nama lengkap minimal 3 karakter.';
                }
                if (tampilError || pesan === '') {
                    aturPesan('nama_lengkap', pesan, inputNama);
                }

                return pesan === '';
            };

            const validasiNik = (tampilError = false) => {
                const v = inputNik?.value.trim() ?? '';
                let pesan = '';
                if (v !== '' && !polaNik.test(v)) {
                    pesan = 'NIK harus terdiri dari tepat 16 digit angka tanpa spasi atau huruf.';
                }
                if (tampilError || pesan === '') {
                    aturPesan('nomor_identitas', pesan, inputNik);
                }

                return pesan === '';
            };

            const validasiTanggal = (tampilError = false) => {
                const v = inputTglLahir?.value ?? '';
                const info = hitungUsia(v);
                const pesan = v !== '' && !info.valid ? 'Tanggal lahir tidak boleh melebihi hari ini.' : '';
                if (tampilError || pesan === '') {
                    aturPesan('tanggal_lahir', pesan, inputTglLahir);
                }

                return pesan === '';
            };

            const validasiTelepon = (tampilError = false) => {
                const v = inputTelepon?.value.trim() ?? '';
                let pesan = '';
                if (v !== '' && !polaTelepon.test(v)) {
                    pesan = 'Nomor telepon hanya boleh berisi angka, spasi, +, -, atau tanda kurung (min. 6 karakter).';
                }
                if (tampilError || pesan === '') {
                    aturPesan('nomor_telepon', pesan, inputTelepon);
                }

                return pesan === '';
            };

            const validasiEmail = (tampilError = false) => {
                const v = inputEmail?.value.trim() ?? '';
                let pesan = '';
                if (v !== '' && !polaEmail.test(v)) {
                    pesan = 'Masukkan format alamat email yang valid (mis. nama@email.com).';
                }
                if (tampilError || pesan === '') {
                    aturPesan('alamat_email', pesan, inputEmail);
                }

                return pesan === '';
            };

            const segarkanPreview = () => {
                const nama = inputNama?.value.trim() ?? '';
                const nik = inputNik?.value.trim() ?? '';
                const tgl = inputTglLahir?.value ?? '';
                const jk = selectJk?.value ?? '';
                const telepon = inputTelepon?.value.trim() ?? '';
                const email = inputEmail?.value.trim() ?? '';
                const catatan = inputCatatan?.value ?? '';

                const usia = hitungUsia(tgl);
                const labelJk = jk === 'laki_laki' ? 'Laki-laki' : (jk === 'perempuan' ? 'Perempuan' : '');

                if (nikCounter) {
                    if (nik === '') {
                        nikCounter.textContent = 'Opsional · 16 digit angka';
                        nikCounter.className = 'text-[10.5px] font-medium text-slate-400';
                    } else {
                        const digit = nik.replace(/\D+/g, '').length;
                        const cocok = polaNik.test(nik);
                        nikCounter.textContent = `${digit}/16 digit`;
                        nikCounter.className = cocok
                            ? 'text-[10.5px] font-semibold tabular-nums text-emerald-600'
                            : 'text-[10.5px] font-semibold tabular-nums text-rose-600';
                    }
                }

                if (usiaBadge) {
                    if (usia.valid && usia.teks !== '') {
                        usiaBadge.textContent = `Usia: ${usia.teks}`;
                        usiaBadge.classList.remove('hidden');
                    } else {
                        usiaBadge.classList.add('hidden');
                    }
                }

                if (catatanCounter) {
                    catatanCounter.textContent = `${catatan.length} karakter`;
                }

                if (previewInisial) {
                    previewInisial.textContent = buatInisial(nama);
                }
                if (previewNama) {
                    previewNama.textContent = nama || 'Nama Pasien Belum Diisi';
                }
                if (previewDemografi) {
                    const teks = [usia.valid ? usia.teks : '', labelJk].filter(Boolean).join(' · ');
                    previewDemografi.textContent = teks || 'Usia & jenis kelamin belum diisi';
                }
                if (previewNik) {
                    previewNik.textContent = nik || 'Belum diisi';
                }
                if (previewTelepon) {
                    previewTelepon.textContent = telepon || 'Belum diisi';
                }

                const okNama = nama.length >= 3;
                const okNik = nik === '' || polaNik.test(nik);
                const okTelepon = telepon === '' || polaTelepon.test(telepon);
                const okEmail = email === '' || polaEmail.test(email);

                aturCek('nama', okNama, nama !== '' && !okNama);
                aturCek('nik', okNik, nik !== '' && !okNik);
                aturCek('kontak', okTelepon && okEmail, (telepon !== '' && !okTelepon) || (email !== '' && !okEmail));
            };

            inputNama?.addEventListener('blur', () => validasiNama(true));
            inputNama?.addEventListener('input', () => { validasiNama(false); aturAlert(''); segarkanPreview(); });

            inputNik?.addEventListener('blur', () => validasiNik(true));
            inputNik?.addEventListener('input', () => { validasiNik(false); aturAlert(''); segarkanPreview(); });

            inputTglLahir?.addEventListener('change', () => { validasiTanggal(true); aturAlert(''); segarkanPreview(); });
            selectJk?.addEventListener('change', segarkanPreview);

            inputTelepon?.addEventListener('blur', () => validasiTelepon(true));
            inputTelepon?.addEventListener('input', () => { validasiTelepon(false); aturAlert(''); segarkanPreview(); });

            inputEmail?.addEventListener('blur', () => validasiEmail(true));
            inputEmail?.addEventListener('input', () => { validasiEmail(false); aturAlert(''); segarkanPreview(); });

            inputCatatan?.addEventListener('input', segarkanPreview);

            form.addEventListener('submit', (event) => {
                const cekNama = validasiNama(true);
                const cekNik = validasiNik(true);
                const cekTgl = validasiTanggal(true);
                const cekTelp = validasiTelepon(true);
                const cekEmail = validasiEmail(true);

                segarkanPreview();

                if (!cekNama || !cekNik || !cekTgl || !cekTelp || !cekEmail) {
                    event.preventDefault();
                    aturAlert('Periksa kembali kolom yang ditandai merah sebelum menyimpan biodata pasien.');
                    const sasaran = !cekNama
                        ? inputNama
                        : (!cekNik ? inputNik : (!cekTgl ? inputTglLahir : (!cekTelp ? inputTelepon : inputEmail)));
                    sasaran?.focus();
                } else {
                    aturAlert('');
                }
            });

            segarkanPreview();
        })();
    </script>
@endpush
