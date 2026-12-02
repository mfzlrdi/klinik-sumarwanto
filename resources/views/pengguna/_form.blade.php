@php
    $akun = $akun ?? null;
    $adalahEdit = $akun !== null;
    $aktif = (bool) old('status_aktif', $akun?->status_aktif ?? true);
    $nilaiNama = (string) old('nama_lengkap', $akun?->nama_lengkap ?? '');
    $nilaiEmail = (string) old('alamat_email', $akun?->alamat_email ?? '');
    $peranTerpilih = collect(old('peran', $akun ? $akun->peran->pluck('id_peran')->all() : []))
        ->map(fn (mixed $id): int => (int) $id)
        ->all();

    $inisialAwal = trim($nilaiNama) !== ''
        ? collect(preg_split('/\s+/', trim(preg_replace('/^dr\.?\s+/i', '', $nilaiNama))) ?: [])
            ->filter()
            ->take(2)
            ->map(fn (string $kata): string => mb_strtoupper(mb_substr($kata, 0, 1)))
            ->implode('')
        : 'AP';

    $peranDipilihObjek = $peran->filter(fn ($p): bool => in_array((int) $p->id_peran, $peranTerpilih, true));
    $namaValidAwal = mb_strlen(trim($nilaiNama)) >= 3;
    $emailValidAwal = filter_var(trim($nilaiEmail), FILTER_VALIDATE_EMAIL) !== false;
    $peranValidAwal = count($peranTerpilih) > 0;
@endphp

<form method="POST"
    action="{{ $adalahEdit ? route('pengguna.update', $akun) : route('pengguna.store') }}"
    data-form-pengguna
    data-mode="{{ $adalahEdit ? 'edit' : 'create' }}"
    class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
    @csrf
    @if ($adalahEdit)
        @method('PUT')
    @endif

    {{-- KOLOM KIRI: KARTU FORMULIR UTAMA (8/12) --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_14px_34px_-28px_rgba(13,92,86,.28)] lg:col-span-8">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/50 px-5 py-3.5 sm:px-7">
            <p class="flex items-center gap-2 text-[12px] font-semibold text-slate-700">
                <span class="flex size-6 items-center justify-center rounded-md bg-teal-soft text-teal-solid">
                    <i data-lucide="user-plus" class="size-3.5"></i>
                </span>
                Formulir Akun Petugas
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
                        <p class="font-semibold">Periksa kembali isian akun petugas berikut:</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-4 text-[11.5px] text-rose-700">
                            @foreach ($errors->all() as $pesanError)
                                <li>{{ $pesanError }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            {{-- Alert validasi client-side saat submit belum lengkap --}}
            <div role="alert" data-pengguna-alert class="mb-6 hidden items-start gap-3 rounded-xl border border-rose-200/80 bg-rose-50/80 px-4 py-3 text-[12px] leading-5 text-rose-800">
                <i data-lucide="alert-circle" class="mt-0.5 size-4 shrink-0 text-rose-600"></i>
                <p data-pengguna-alert-pesan class="font-medium"></p>
            </div>

            {{-- SECTION 1: IDENTITAS AKUN --}}
            <section class="pb-6">
                <div class="mb-4 flex items-start gap-3">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-teal-soft text-teal-solid ring-1 ring-inset ring-teal-200/50">
                        <i data-lucide="id-card" class="size-4"></i>
                    </span>
                    <div>
                        <h2 class="text-[13.5px] font-bold tracking-tight text-slate-800">Identitas Akun</h2>
                        <p class="mt-0.5 text-[11.5px] text-slate-500">Nama tampilan petugas di aplikasi dan alamat email untuk masuk ke sistem.</p>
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
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                                <i data-lucide="user-round" class="size-4"></i>
                            </span>
                            <input id="nama_lengkap"
                                name="nama_lengkap"
                                type="text"
                                maxlength="120"
                                value="{{ $nilaiNama }}"
                                required
                                autocomplete="name"
                                placeholder="Contoh: Siti Aminah"
                                aria-describedby="hint-nama-lengkap err-nama-lengkap"
                                @if ($errors->has('nama_lengkap')) aria-invalid="true" @endif
                                class="w-full rounded-xl border {{ $errors->has('nama_lengkap') ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white py-2.5 pl-10 pr-3.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        </div>
                        <x-help-text id="hint-nama-lengkap" text="Gunakan nama lengkap petugas beserta gelar bila diperlukan (maks. 120 karakter)." />
                        <p id="err-nama-lengkap" data-validasi-pesan="nama_lengkap" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('nama_lengkap')) hidden @endunless">{{ $errors->first('nama_lengkap') }}</p>
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="alamat_email" class="block text-[12px] font-semibold text-slate-700">
                                Alamat email (untuk masuk) <span class="text-rose-500">*</span>
                            </label>
                            <span class="text-[10.5px] font-medium text-slate-400">Wajib · Email valid</span>
                        </div>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                                <i data-lucide="mail" class="size-4"></i>
                            </span>
                            <input id="alamat_email"
                                name="alamat_email"
                                type="email"
                                maxlength="190"
                                value="{{ $nilaiEmail }}"
                                required
                                autocomplete="email"
                                inputmode="email"
                                placeholder="contoh@klinik.id"
                                aria-describedby="hint-alamat-email err-alamat-email"
                                @if ($errors->has('alamat_email')) aria-invalid="true" @endif
                                class="w-full rounded-xl border {{ $errors->has('alamat_email') ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white py-2.5 pl-10 pr-3.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        </div>
                        <x-help-text id="hint-alamat-email" text="Digunakan sebagai kredensial login dan harus unik (belum terdaftar)." />
                        <p id="err-alamat-email" data-validasi-pesan="alamat_email" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('alamat_email')) hidden @endunless">{{ $errors->first('alamat_email') }}</p>
                    </div>
                </div>
            </section>

            {{-- SECTION 2: KEAMANAN & KATA SANDI --}}
            <section class="py-6" data-sandi-form>
                <div class="mb-4 flex items-start gap-3">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-inset ring-amber-200/70">
                        <i data-lucide="shield-check" class="size-4"></i>
                    </span>
                    <div>
                        <h2 class="text-[13.5px] font-bold tracking-tight text-slate-800">Keamanan & Kata Sandi</h2>
                        <p class="mt-0.5 text-[11.5px] text-slate-500">
                            @if ($adalahEdit)
                                Kosongkan jika tidak ingin mengubah kata sandi. Bila diisi, minimal 8 karakter dengan kombinasi huruf dan angka.
                            @else
                                Minimal 8 karakter serta wajib mengandung kombinasi huruf dan angka.
                            @endif
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="kata_sandi" class="block text-[12px] font-semibold text-slate-700">
                                Kata sandi baru @unless ($adalahEdit)<span class="text-rose-500">*</span>@endunless
                            </label>
                            <span class="text-[10.5px] font-medium text-slate-400">{{ $adalahEdit ? 'Opsional · Min. 8' : 'Wajib · Min. 8' }}</span>
                        </div>
                        <div class="relative">
                            <input id="kata_sandi"
                                name="kata_sandi"
                                type="password"
                                @unless ($adalahEdit) required @endunless
                                autocomplete="new-password"
                                data-sandi-input
                                placeholder="Minimal 8 karakter (huruf & angka)"
                                aria-describedby="hint-kata-sandi err-kata-sandi"
                                @if ($errors->has('kata_sandi')) aria-invalid="true" @endif
                                class="w-full rounded-xl border {{ $errors->has('kata_sandi') ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3.5 py-2.5 pr-11 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                            <button type="button"
                                data-sandi-toggle="kata_sandi"
                                aria-label="Tampilkan kata sandi"
                                class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-xl text-slate-400 transition-colors hover:text-teal-700 focus-visible:outline-2 focus-visible:outline-teal-600">
                                <i data-lucide="eye" class="size-4"></i>
                            </button>
                        </div>
                        <x-help-text id="hint-kata-sandi" text="Gabungkan huruf dan angka (mis. Klinik2026) agar sulit ditebak." />
                        <p id="err-kata-sandi" data-validasi-pesan="kata_sandi" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('kata_sandi')) hidden @endunless">{{ $errors->first('kata_sandi') }}</p>
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="kata_sandi_confirmation" class="block text-[12px] font-semibold text-slate-700">
                                {{ $adalahEdit ? 'Ulangi kata sandi baru' : 'Ulangi kata sandi' }} @unless ($adalahEdit)<span class="text-rose-500">*</span>@endunless
                            </label>
                            <span class="text-[10.5px] font-medium text-slate-400">Harus cocok</span>
                        </div>
                        <div class="relative">
                            <input id="kata_sandi_confirmation"
                                name="kata_sandi_confirmation"
                                type="password"
                                @unless ($adalahEdit) required @endunless
                                autocomplete="new-password"
                                placeholder="Ketik ulang kata sandi"
                                aria-describedby="hint-konfirmasi err-konfirmasi"
                                @if ($errors->has('kata_sandi_confirmation')) aria-invalid="true" @endif
                                class="w-full rounded-xl border {{ $errors->has('kata_sandi_confirmation') ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3.5 py-2.5 pr-11 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                            <button type="button"
                                data-sandi-toggle="kata_sandi_confirmation"
                                aria-label="Tampilkan kata sandi"
                                class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-xl text-slate-400 transition-colors hover:text-teal-700 focus-visible:outline-2 focus-visible:outline-teal-600">
                                <i data-lucide="eye" class="size-4"></i>
                            </button>
                        </div>
                        <p id="hint-konfirmasi" data-sandi-cocok-info class="mt-1.5 flex items-start gap-1 text-[10.5px] leading-4 text-slate-400">
                            <i data-lucide="info" class="mt-0.5 size-3 shrink-0" aria-hidden="true"></i>
                            <span>Masukkan ulang kata sandi persis seperti kolom di sebelah kiri.</span>
                        </p>
                        <p id="err-konfirmasi" data-validasi-pesan="kata_sandi_confirmation" role="alert" class="mt-1 text-[11px] font-medium text-rose-600 @unless ($errors->has('kata_sandi_confirmation')) hidden @endunless">{{ $errors->first('kata_sandi_confirmation') }}</p>
                    </div>
                </div>

                {{-- Password Strength Meter (4 bar) --}}
                <div class="mt-4 rounded-xl border border-slate-100 bg-slate-50/70 px-3.5 py-2.5">
                    <div class="flex items-center justify-between gap-2 text-[11px]">
                        <span class="font-semibold text-slate-500">Kekuatan kata sandi</span>
                        <span data-sandi-info class="min-w-[74px] text-right font-semibold text-slate-400">Belum diisi</span>
                    </div>
                    <div class="mt-2 flex gap-1.5" aria-hidden="true">
                        @for ($i = 0; $i < 4; $i++)
                            <span data-sandi-bar class="h-1.5 flex-1 rounded-full bg-slate-200 transition-colors duration-300"></span>
                        @endfor
                    </div>
                </div>
            </section>

            {{-- SECTION 3: HAK AKSES & PERAN --}}
            <section class="py-6">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-2">
                    <div class="flex items-start gap-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-inset ring-sky-200/70">
                            <i data-lucide="user-cog" class="size-4"></i>
                        </span>
                        <div>
                            <h2 class="text-[13.5px] font-bold tracking-tight text-slate-800">
                                Hak Akses & Peran <span class="text-rose-500">*</span>
                            </h2>
                            <p class="mt-0.5 text-[11.5px] text-slate-500">Tentukan menu dan kewenangan yang dapat diakses petugas ini.</p>
                        </div>
                    </div>
                    <span class="text-[10.5px] font-medium text-slate-400">Wajib · Pilih minimal 1</span>
                </div>

                <div class="space-y-2.5" data-peran-grup>
                    @foreach ($peran as $p)
                        @php
                            $dicentang = in_array((int) $p->id_peran, $peranTerpilih, true);
                            $ikonPeran = $p->nama_peran === 'dokter'
                                ? 'stethoscope'
                                : ($p->nama_peran === 'resepsionis' ? 'user-round' : 'settings');
                        @endphp
                        <label data-peran-card
                            class="flex cursor-pointer items-start gap-3 rounded-xl border {{ $dicentang ? 'border-teal-300 bg-teal-soft/45 ring-1 ring-teal-200/70' : 'border-slate-200 bg-white' }} p-3.5 transition-colors hover:border-teal-300 hover:bg-teal-50/40">
                            <input type="checkbox"
                                name="peran[]"
                                value="{{ $p->id_peran }}"
                                data-peran-checkbox
                                data-peran-label="{{ ucfirst($p->nama_peran) }}"
                                data-peran-nama="{{ $p->nama_peran }}"
                                @checked($dicentang)
                                class="mt-0.5 size-4 shrink-0 rounded border-slate-300 accent-teal-600">
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center gap-2 text-[13px] font-semibold text-slate-800">
                                    <span class="flex size-6 shrink-0 items-center justify-center rounded-lg bg-teal-50 text-teal-700">
                                        <i data-lucide="{{ $ikonPeran }}" class="size-3.5"></i>
                                    </span>
                                    <span>{{ ucfirst($p->nama_peran) }}</span>
                                </span>
                                <span class="mt-1 block text-[11.5px] leading-5 text-slate-500">{{ $p->keterangan_peran }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <p data-validasi-pesan="peran" role="alert" class="mt-2 text-[11px] font-medium text-rose-600 @unless ($errors->has('peran')) hidden @endunless">{{ $errors->first('peran') }}</p>
            </section>

            {{-- SECTION 4: STATUS AKUN --}}
            <section class="pt-6">
                <div class="mb-4 flex items-start gap-3">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200/70">
                        <i data-lucide="shield-check" class="size-4"></i>
                    </span>
                    <div>
                        <h2 class="text-[13.5px] font-bold tracking-tight text-slate-800">Status Akun</h2>
                        <p class="mt-0.5 text-[11.5px] text-slate-500">Kendalikan apakah akun petugas ini dapat digunakan untuk masuk aplikasi.</p>
                    </div>
                </div>

                <input type="hidden" name="status_aktif" value="0">
                <label for="status_aktif"
                    data-status-card
                    class="flex cursor-pointer items-center justify-between gap-4 rounded-2xl border {{ $aktif ? 'border-teal-200/90 bg-teal-soft/45' : 'border-slate-200 bg-slate-50/70' }} p-4 transition-colors hover:border-teal-300">
                    <span class="min-w-0">
                        <span class="flex flex-wrap items-center gap-2">
                            <span class="text-[13px] font-semibold text-slate-800">Akun aktif</span>
                            <span data-status-pill
                                class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10.5px] font-semibold ring-1 ring-inset {{ $aktif ? 'bg-emerald-50 text-emerald-700 ring-emerald-200/80' : 'bg-slate-100 text-slate-500 ring-slate-200' }}">
                                {{ $aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </span>
                        <span class="mt-1 block text-[11.5px] leading-4 text-slate-500">Matikan untuk mencabut akses masuk.</span>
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
                {{ $adalahEdit ? 'Pastikan data identitas dan peran petugas sudah sesuai sebelum menyimpan.' : 'Pastikan email, kata sandi, dan peran petugas sudah sesuai sebelum membuat akun.' }}
            </p>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('pengguna.index') }}"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[12.5px] font-semibold text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-teal-solid px-5 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep active:scale-[0.99] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                    <i data-lucide="check" class="size-4"></i>
                    <span>{{ $adalahEdit ? 'Simpan Perubahan' : 'Buat Akun' }}</span>
                </button>
            </div>
        </div>
    </div>

    {{-- KOLOM KANAN: PRATINJAU AKUN, KELENGKAPAN VALIDASI & PANDUAN (4/12) --}}
    <aside class="space-y-4 lg:sticky lg:top-24 lg:col-span-4">
        {{-- CARD PRATINJAU AKUN --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_14px_34px_-28px_rgba(13,92,86,.28)]">
            <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/60 px-4 py-3">
                <p class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[.12em] text-slate-500">
                    <i data-lucide="eye" class="size-3.5 text-teal-solid"></i>
                    Pratinjau Akun
                </p>
                <span data-preview-status-badge
                    class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[10.5px] font-semibold ring-1 ring-inset {{ $aktif ? 'bg-emerald-50 text-emerald-700 ring-emerald-200/80' : 'bg-slate-100 text-slate-500 ring-slate-200' }}">
                    {{ $aktif ? 'Aktif' : 'Nonaktif' }}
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
                            {{ trim($nilaiNama) !== '' ? $nilaiNama : 'Nama Petugas Belum Diisi' }}
                        </p>
                        <p data-preview-email class="mt-0.5 truncate text-[12px] text-slate-500">
                            {{ trim($nilaiEmail) !== '' ? $nilaiEmail : 'Email belum diisi' }}
                        </p>
                    </div>
                </div>

                {{-- Peran Terpilih --}}
                <div class="mt-4 rounded-xl border border-slate-100 bg-slate-50/80 p-3">
                    <p class="text-[10.5px] font-bold uppercase tracking-[.08em] text-slate-400">Peran Terpilih</p>
                    <div data-preview-peran class="mt-2 flex flex-wrap gap-1.5">
                        @forelse ($peranDipilihObjek as $p)
                            <span class="inline-flex items-center rounded-full bg-teal-soft px-2.5 py-0.5 text-[11px] font-semibold text-teal-800 ring-1 ring-inset ring-teal-200/80">
                                {{ ucfirst($p->nama_peran) }}
                            </span>
                        @empty
                            <span class="text-[11.5px] text-slate-400">Belum ada peran dipilih</span>
                        @endforelse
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
                        <li data-cek-item="email" class="flex items-center gap-2 {{ $emailValidAwal ? 'text-teal-700 font-medium' : 'text-slate-400' }}">
                            <span data-cek-titik class="size-2 shrink-0 rounded-full {{ $emailValidAwal ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                            <span>Format alamat email valid</span>
                        </li>
                        <li data-cek-item="sandi" class="flex items-center gap-2 {{ $adalahEdit ? 'text-teal-700 font-medium' : 'text-slate-400' }}">
                            <span data-cek-titik class="size-2 shrink-0 rounded-full {{ $adalahEdit ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                            <span>{{ $adalahEdit ? 'Kata sandi valid (kosongkan jika tetap)' : 'Kata sandi minimal 8 karakter (huruf & angka)' }}</span>
                        </li>
                        <li data-cek-item="konfirmasi" class="flex items-center gap-2 {{ $adalahEdit ? 'text-teal-700 font-medium' : 'text-slate-400' }}">
                            <span data-cek-titik class="size-2 shrink-0 rounded-full {{ $adalahEdit ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                            <span>Konfirmasi kata sandi cocok</span>
                        </li>
                        <li data-cek-item="peran" class="flex items-center gap-2 {{ $peranValidAwal ? 'text-teal-700 font-medium' : 'text-slate-400' }}">
                            <span data-cek-titik class="size-2 shrink-0 rounded-full {{ $peranValidAwal ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                            <span>Minimal satu peran telah dipilih</span>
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
                    <span><strong class="font-semibold text-slate-700">Multi-peran:</strong> satu akun dapat memiliki lebih dari satu peran sesuai kebutuhan operasional klinik.</span>
                </li>
                <li class="flex gap-2">
                    <span class="mt-2 size-1.5 shrink-0 rounded-full bg-teal-600"></span>
                    <span><strong class="font-semibold text-slate-700">Keamanan kata sandi:</strong> gunakan kombinasi huruf dan angka minimal 8 karakter agar akun tetap aman.</span>
                </li>
                <li class="flex gap-2">
                    <span class="mt-2 size-1.5 shrink-0 rounded-full bg-teal-600"></span>
                    <span><strong class="font-semibold text-slate-700">Status nonaktif:</strong> aman digunakan untuk mencabut akses login sementara tanpa menghapus riwayat aktivitas petugas.</span>
                </li>
            </ul>
        </div>
    </aside>
</form>

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('[data-form-pengguna]');
            if (!form) {
                return;
            }

            const adalahEdit = form.dataset.mode === 'edit';
            const inputNama = form.querySelector('#nama_lengkap');
            const inputEmail = form.querySelector('#alamat_email');
            const inputSandi = form.querySelector('#kata_sandi');
            const inputKonfirmasi = form.querySelector('#kata_sandi_confirmation');
            const inputAktif = form.querySelector('#status_aktif');
            const checkboxesPeran = Array.from(form.querySelectorAll('[data-peran-checkbox]'));

            const previewInisial = form.querySelector('[data-preview-inisial]');
            const previewNama = form.querySelector('[data-preview-nama]');
            const previewEmail = form.querySelector('[data-preview-email]');
            const previewPeran = form.querySelector('[data-preview-peran]');
            const previewStatusBadge = form.querySelector('[data-preview-status-badge]');
            const statusCard = form.querySelector('[data-status-card]');
            const statusPill = form.querySelector('[data-status-pill]');
            const infoCocok = form.querySelector('[data-sandi-cocok-info]');
            const infoSandi = form.querySelector('[data-sandi-info]');
            const alertBox = form.querySelector('[data-pengguna-alert]');
            const alertPesan = form.querySelector('[data-pengguna-alert-pesan]');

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
                const bersih = nama.replace(/^dr\.?\s+/i, '').trim();
                const bagian = bersih.split(/\s+/).filter(Boolean).slice(0, 2);
                if (!bagian.length) {
                    return 'AP';
                }

                return bagian.map((kata) => kata.charAt(0).toUpperCase()).join('');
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

            const sandiMemenuhi = (nilai) => nilai.length >= 8 && /[A-Za-z]/.test(nilai) && /\d/.test(nilai);

            const validasiNama = (tampilError = false) => {
                const nilai = inputNama?.value.trim() ?? '';
                let pesan = '';
                if (nilai === '') {
                    pesan = 'Nama lengkap wajib diisi.';
                } else if (nilai.length < 3) {
                    pesan = 'Nama lengkap minimal 3 karakter.';
                }
                if (tampilError || pesan === '') {
                    aturPesan('nama_lengkap', pesan, inputNama);
                }

                return pesan === '';
            };

            const validasiEmail = (tampilError = false) => {
                const nilai = inputEmail?.value.trim() ?? '';
                let pesan = '';
                if (nilai === '') {
                    pesan = 'Alamat email wajib diisi.';
                } else if (!polaEmail.test(nilai)) {
                    pesan = 'Masukkan format alamat email yang valid (mis. nama@klinik.id).';
                }
                if (tampilError || pesan === '') {
                    aturPesan('alamat_email', pesan, inputEmail);
                }

                return pesan === '';
            };

            const validasiSandi = (tampilError = false) => {
                const nilai = inputSandi?.value ?? '';
                let pesan = '';

                if (nilai === '') {
                    if (!adalahEdit) {
                        pesan = 'Kata sandi wajib diisi.';
                    }
                } else if (nilai.length < 8) {
                    pesan = 'Kata sandi minimal 8 karakter.';
                } else if (!/[A-Za-z]/.test(nilai)) {
                    pesan = 'Kata sandi harus mengandung huruf.';
                } else if (!/\d/.test(nilai)) {
                    pesan = 'Kata sandi harus mengandung angka.';
                }

                if (tampilError || pesan === '') {
                    aturPesan('kata_sandi', pesan, inputSandi);
                }

                return pesan === '';
            };

            const validasiKonfirmasi = (tampilError = false) => {
                const sandi = inputSandi?.value ?? '';
                const konfirmasi = inputKonfirmasi?.value ?? '';
                let pesan = '';

                if (adalahEdit && sandi === '' && konfirmasi === '') {
                    aturPesan('kata_sandi_confirmation', '', inputKonfirmasi);
                    if (infoCocok) {
                        infoCocok.className = 'mt-1.5 flex items-start gap-1 text-[10.5px] leading-4 text-slate-400';
                        infoCocok.innerHTML = '<span>Kosongkan bila tidak mengganti kata sandi.</span>';
                    }

                    return true;
                }

                if (konfirmasi === '') {
                    if (!adalahEdit || sandi !== '') {
                        pesan = 'Konfirmasi kata sandi wajib diisi.';
                    }
                } else if (sandi !== konfirmasi) {
                    pesan = 'Konfirmasi kata sandi tidak cocok.';
                }

                if (tampilError || pesan === '') {
                    aturPesan('kata_sandi_confirmation', pesan, inputKonfirmasi);
                }

                if (infoCocok) {
                    if (konfirmasi !== '' && sandi === konfirmasi && sandiMemenuhi(sandi)) {
                        infoCocok.className = 'mt-1.5 flex items-center gap-1 text-[11px] font-semibold text-emerald-700';
                        infoCocok.innerHTML = '<span>Kata sandi cocok.</span>';
                    } else if (konfirmasi !== '' && sandi !== konfirmasi) {
                        infoCocok.className = 'mt-1.5 flex items-center gap-1 text-[11px] font-medium text-rose-600';
                        infoCocok.innerHTML = '<span>Kata sandi belum cocok.</span>';
                    } else {
                        infoCocok.className = 'mt-1.5 flex items-start gap-1 text-[10.5px] leading-4 text-slate-400';
                        infoCocok.innerHTML = '<span>Masukkan ulang kata sandi persis seperti kolom di sebelah kiri.</span>';
                    }
                }

                return pesan === '';
            };

            const validasiPeran = (tampilError = false) => {
                const terpilih = checkboxesPeran.filter((cb) => cb.checked);
                const pesan = terpilih.length === 0 ? 'Pilih minimal satu peran untuk akun petugas.' : '';
                if (tampilError || pesan === '') {
                    aturPesan('peran', pesan, null);
                }

                return terpilih.length > 0;
            };

            const segarkanSemua = () => {
                const nama = inputNama?.value.trim() ?? '';
                const email = inputEmail?.value.trim() ?? '';
                const sandi = inputSandi?.value ?? '';
                const konfirmasi = inputKonfirmasi?.value ?? '';
                const aktif = Boolean(inputAktif?.checked);

                if (previewNama) {
                    previewNama.textContent = nama || 'Nama Petugas Belum Diisi';
                }
                if (previewEmail) {
                    previewEmail.textContent = email || 'Email belum diisi';
                }
                if (previewInisial) {
                    previewInisial.textContent = buatInisial(nama);
                }

                // Sorotan kartu peran terpilih & pill di pratinjau.
                const peranTerpilih = [];
                checkboxesPeran.forEach((cb) => {
                    const card = cb.closest('[data-peran-card]');
                    if (card) {
                        card.classList.toggle('border-teal-300', cb.checked);
                        card.classList.toggle('bg-teal-soft/45', cb.checked);
                        card.classList.toggle('ring-1', cb.checked);
                        card.classList.toggle('ring-teal-200/70', cb.checked);
                        card.classList.toggle('border-slate-200', !cb.checked);
                        card.classList.toggle('bg-white', !cb.checked);
                    }
                    if (cb.checked) {
                        peranTerpilih.push(cb.dataset.peranLabel || cb.value);
                    }
                });

                if (previewPeran) {
                    if (peranTerpilih.length === 0) {
                        previewPeran.innerHTML = '<span class="text-[11.5px] text-slate-400">Belum ada peran dipilih</span>';
                    } else {
                        previewPeran.innerHTML = peranTerpilih
                            .map((label) => `<span class="inline-flex items-center rounded-full bg-teal-soft px-2.5 py-0.5 text-[11px] font-semibold text-teal-800 ring-1 ring-inset ring-teal-200/80">${label}</span>`)
                            .join('');
                    }
                }

                // Badge & kartu status aktif/nonaktif.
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

                if (infoSandi && sandi === '') {
                    infoSandi.textContent = 'Belum diisi';
                }

                const okNama = nama.length >= 3;
                const okEmail = polaEmail.test(email);
                const okSandi = adalahEdit ? (sandi === '' || sandiMemenuhi(sandi)) : sandiMemenuhi(sandi);
                const okKonfirmasi = adalahEdit
                    ? (sandi === '' && konfirmasi === '') || (sandiMemenuhi(sandi) && sandi === konfirmasi)
                    : (konfirmasi !== '' && sandi === konfirmasi);
                const okPeran = peranTerpilih.length > 0;

                aturCek('nama', okNama, nama !== '' && !okNama);
                aturCek('email', okEmail, email !== '' && !okEmail);
                aturCek('sandi', okSandi, sandi !== '' && !okSandi);
                aturCek('konfirmasi', okKonfirmasi, konfirmasi !== '' && !okKonfirmasi);
                aturCek('peran', okPeran, false);
            };

            // Toggle show/hide password (andal pada muat penuh maupun navigasi PJAX).
            form.querySelectorAll('[data-sandi-toggle]').forEach((tombol) => {
                tombol.addEventListener('click', () => {
                    const target = form.querySelector(`#${tombol.dataset.sandiToggle}`);
                    if (!target) {
                        return;
                    }
                    const tampil = target.type === 'password';
                    target.type = tampil ? 'text' : 'password';
                    tombol.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                    tombol.innerHTML = tampil ? '<i data-lucide="eye-off" class="size-4"></i>' : '<i data-lucide="eye" class="size-4"></i>';
                    window.renderLucide?.(tombol);
                });
            });

            inputNama?.addEventListener('blur', () => validasiNama(true));
            inputNama?.addEventListener('input', () => {
                validasiNama(false);
                aturAlert('');
                segarkanSemua();
            });

            inputEmail?.addEventListener('blur', () => validasiEmail(true));
            inputEmail?.addEventListener('input', () => {
                validasiEmail(false);
                aturAlert('');
                segarkanSemua();
            });

            inputSandi?.addEventListener('blur', () => validasiSandi(true));
            inputSandi?.addEventListener('input', () => {
                validasiSandi(false);
                validasiKonfirmasi(false);
                aturAlert('');
                segarkanSemua();
            });

            inputKonfirmasi?.addEventListener('blur', () => validasiKonfirmasi(true));
            inputKonfirmasi?.addEventListener('input', () => {
                validasiKonfirmasi(false);
                aturAlert('');
                segarkanSemua();
            });

            checkboxesPeran.forEach((cb) => {
                cb.addEventListener('change', () => {
                    validasiPeran(true);
                    aturAlert('');
                    segarkanSemua();
                });
            });

            inputAktif?.addEventListener('change', segarkanSemua);

            form.addEventListener('submit', (event) => {
                const cekNama = validasiNama(true);
                const cekEmail = validasiEmail(true);
                const cekSandi = validasiSandi(true);
                const cekKonfirmasi = validasiKonfirmasi(true);
                const cekPeran = validasiPeran(true);

                segarkanSemua();

                if (!cekNama || !cekEmail || !cekSandi || !cekKonfirmasi || !cekPeran) {
                    event.preventDefault();
                    aturAlert('Lengkapi seluruh kolom wajib dan perbaiki isian yang ditandai merah sebelum menyimpan.');
                    const sasaran = !cekNama
                        ? inputNama
                        : (!cekEmail ? inputEmail : (!cekSandi ? inputSandi : (!cekKonfirmasi ? inputKonfirmasi : checkboxesPeran[0])));
                    sasaran?.focus();
                } else {
                    aturAlert('');
                }
            });

            segarkanSemua();
        })();
    </script>
@endpush
