@php
    $dokter = $dokter ?? null;
    $aktif = (bool) old('status_aktif', $dokter?->status_aktif ?? true);
    $terpilihId = old('id_pengguna', $dokter?->id_pengguna);
    $penggunaTerpilih = $daftarPengguna->firstWhere('id_pengguna', (int) $terpilihId);
    $nilaiSip = (string) old('nomor_sip', $dokter?->nomor_sip ?? '');
    $nilaiTelepon = (string) old('nomor_telepon_profesional', $dokter?->nomor_telepon_profesional ?? '');

    $namaAwal = $penggunaTerpilih?->nama_lengkap ?? '';
    $emailAwal = $penggunaTerpilih?->alamat_email ?? '';
    $inisialAwal = $namaAwal !== ''
        ? collect(preg_split('/\s+/', trim(preg_replace('/^dr\.?\s+/i', '', $namaAwal))) ?: [])
            ->filter()
            ->take(2)
            ->map(fn (string $kata): string => mb_strtoupper(mb_substr($kata, 0, 1)))
            ->implode('')
        : 'DR';
@endphp

<form method="POST"
    action="{{ $dokter ? route('dokter.update', $dokter) : route('dokter.store') }}"
    data-form-dokter
    class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
    @csrf
    @if ($dokter)
        @method('PUT')
    @endif

    {{-- KOLOM UTAMA: FORM INPUT (8/12) --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_14px_34px_-28px_rgba(13,92,86,.28)] lg:col-span-8">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/50 px-5 py-3.5 sm:px-7">
            <p class="flex items-center gap-2 text-[12px] font-semibold text-slate-700">
                <span class="flex size-6 items-center justify-center rounded-md bg-teal-soft text-teal-solid">
                    <i data-lucide="stethoscope" class="size-3.5"></i>
                </span>
                Formulir Profil Dokter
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

            {{-- SECTION 1: TAUTAN AKUN PENGGUNA --}}
            <section class="pb-6">
                <div class="mb-4 flex items-start gap-3">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-teal-soft text-teal-solid ring-1 ring-inset ring-teal-200/50">
                        <i data-lucide="user-round" class="size-4"></i>
                    </span>
                    <div>
                        <h2 class="text-[13.5px] font-bold tracking-tight text-slate-800">Tautan Akun Pengguna</h2>
                        <p class="mt-0.5 text-[11.5px] text-slate-500">Hubungkan profil dokter dengan akun login yang memiliki peran dokter.</p>
                    </div>
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <label for="id_pengguna" class="block text-[12px] font-semibold text-slate-700">
                            Pengguna (akun dokter) <span class="text-rose-500">*</span>
                        </label>
                        <span class="text-[10.5px] font-medium text-slate-400">Wajib dipilih</span>
                    </div>

                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                            <i data-lucide="user-cog" class="size-4"></i>
                        </span>
                        <select id="id_pengguna"
                            name="id_pengguna"
                            required
                            aria-describedby="hint-id-pengguna err-id-pengguna"
                            @if ($errors->has('id_pengguna')) aria-invalid="true" @endif
                            class="w-full rounded-xl border {{ $errors->has('id_pengguna') ? 'border-rose-300 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white py-2.5 pl-10 pr-3.5 text-[13px] text-slate-700 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                            @if (! $dokter)
                                <option value="">- Pilih akun dokter -</option>
                            @endif
                            @foreach ($daftarPengguna as $p)
                                <option value="{{ $p->id_pengguna }}"
                                    data-nama="{{ $p->nama_lengkap }}"
                                    data-email="{{ $p->alamat_email }}"
                                    @selected($terpilihId == $p->id_pengguna)>
                                    {{ $p->nama_lengkap }} ({{ $p->alamat_email }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <x-help-text id="hint-id-pengguna" text="Pilih akun pengguna dengan peran dokter yang belum memiliki profil dokter." />
                    <p id="err-id-pengguna" data-validasi-pesan="id_pengguna" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('id_pengguna')) hidden @endunless">{{ $errors->first('id_pengguna') }}</p>

                    @if ($daftarPengguna->isEmpty() && ! $dokter)
                        <div class="mt-3 flex items-start gap-2.5 rounded-xl border border-amber-200/80 bg-amber-50/70 px-3.5 py-2.5 text-[11.5px] leading-5 text-amber-800">
                            <i data-lucide="triangle-alert" class="mt-0.5 size-4 shrink-0 text-amber-600"></i>
                            <p>
                                Belum ada akun dokter yang tersedia untuk dihubungkan. Tambahkan akun berperan dokter terlebih dahulu di menu
                                <a href="{{ route('pengguna.index') }}" class="font-semibold text-teal-800 underline decoration-teal-400 underline-offset-2 hover:text-teal-900">Pengguna</a>.
                            </p>
                        </div>
                    @endif
                </div>
            </section>

            {{-- SECTION 2: INFORMASI PROFESI & KONTAK --}}
            <section class="py-6">
                <div class="mb-4 flex items-start gap-3">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-inset ring-sky-200/70">
                        <i data-lucide="id-card" class="size-4"></i>
                    </span>
                    <div>
                        <h2 class="text-[13.5px] font-bold tracking-tight text-slate-800">Informasi Profesi & Kontak</h2>
                        <p class="mt-0.5 text-[11.5px] text-slate-500">Nomor izin praktik yang tercetak pada dokumen medis dan kontak profesional.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="nomor_sip" class="block text-[12px] font-semibold text-slate-700">Nomor SIP</label>
                            <span class="text-[10.5px] font-medium text-slate-400">Opsional · Maks. 50</span>
                        </div>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                                <i data-lucide="file-text" class="size-4"></i>
                            </span>
                            <input id="nomor_sip"
                                name="nomor_sip"
                                type="text"
                                maxlength="50"
                                value="{{ $nilaiSip }}"
                                placeholder="Contoh: 503/0123/SIP-D/2026"
                                aria-describedby="hint-nomor-sip err-nomor-sip"
                                @if ($errors->has('nomor_sip')) aria-invalid="true" @endif
                                class="w-full rounded-xl border {{ $errors->has('nomor_sip') ? 'border-rose-300 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white py-2.5 pl-10 pr-3.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        </div>
                        <x-help-text id="hint-nomor-sip" text="Nomor Surat Izin Praktik (tampil pada cetak resep & surat sakit)." />
                        <p id="err-nomor-sip" data-validasi-pesan="nomor_sip" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('nomor_sip')) hidden @endunless">{{ $errors->first('nomor_sip') }}</p>
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="nomor_telepon_profesional" class="block text-[12px] font-semibold text-slate-700">Telepon profesional</label>
                            <span class="text-[10.5px] font-medium text-slate-400">Opsional · Maks. 30</span>
                        </div>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                                <i data-lucide="phone" class="size-4"></i>
                            </span>
                            <input id="nomor_telepon_profesional"
                                name="nomor_telepon_profesional"
                                type="tel"
                                maxlength="30"
                                inputmode="tel"
                                value="{{ $nilaiTelepon }}"
                                placeholder="Contoh: 0812-3456-7890"
                                aria-describedby="hint-telepon err-telepon"
                                @if ($errors->has('nomor_telepon_profesional')) aria-invalid="true" @endif
                                class="w-full rounded-xl border {{ $errors->has('nomor_telepon_profesional') ? 'border-rose-300 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white py-2.5 pl-10 pr-3.5 text-[13px] text-slate-700 placeholder:text-slate-400 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                        </div>
                        <x-help-text id="hint-telepon" text="Nomor yang dapat dihubungi untuk keperluan profesi (angka, spasi, +, atau -)." />
                        <p id="err-telepon" data-validasi-pesan="nomor_telepon_profesional" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errors->has('nomor_telepon_profesional')) hidden @endunless">{{ $errors->first('nomor_telepon_profesional') }}</p>
                    </div>
                </div>
            </section>

            {{-- SECTION 3: STATUS LAYANAN --}}
            <section class="pt-6">
                <div class="mb-4 flex items-start gap-3">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200/70">
                        <i data-lucide="shield-check" class="size-4"></i>
                    </span>
                    <div>
                        <h2 class="text-[13.5px] font-bold tracking-tight text-slate-800">Status Layanan</h2>
                        <p class="mt-0.5 text-[11.5px] text-slate-500">Tentukan apakah dokter tampil sebagai dokter aktif pada pendaftaran & antrean.</p>
                    </div>
                </div>

                <input type="hidden" name="status_aktif" value="0">
                <label for="status_aktif"
                    data-status-card
                    class="flex cursor-pointer items-center justify-between gap-4 rounded-2xl border {{ $aktif ? 'border-teal-200/90 bg-teal-soft/45' : 'border-slate-200 bg-slate-50/70' }} p-4 transition-colors hover:border-teal-300">
                    <span class="min-w-0">
                        <span class="flex flex-wrap items-center gap-2">
                            <span class="text-[13px] font-semibold text-slate-800">Tersedia untuk menerima pasien</span>
                            <span data-status-pill
                                class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10.5px] font-semibold ring-1 ring-inset {{ $aktif ? 'bg-emerald-50 text-emerald-700 ring-emerald-200/80' : 'bg-slate-100 text-slate-500 ring-slate-200' }}">
                                {{ $aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </span>
                        <span class="mt-1 block text-[11.5px] leading-4 text-slate-500">Dokter nonaktif tetap tersimpan, tetapi tidak ditampilkan sebagai dokter aktif.</span>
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
                Data profil profesi dapat diperbarui kapan saja oleh administrator.
            </p>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('dokter.index') }}"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[12.5px] font-semibold text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-teal-solid px-5 py-2.5 text-[12.5px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep active:scale-[0.99] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                    <i data-lucide="save" class="size-4"></i>
                    <span>Simpan Dokter</span>
                </button>
            </div>
        </div>
    </div>

    {{-- KOLOM PENDAMPING: LIVE PREVIEW & PANDUAN CEPAT (4/12) --}}
    <aside class="space-y-4 lg:sticky lg:top-24 lg:col-span-4">
        {{-- CARD LIVE PREVIEW DOKTER --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_14px_34px_-28px_rgba(13,92,86,.28)]">
            <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/60 px-4 py-3">
                <p class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[.12em] text-slate-500">
                    <i data-lucide="eye" class="size-3.5 text-teal-solid"></i>
                    Pratinjau Profil
                </p>
                <span data-preview-status-badge
                    class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[10.5px] font-semibold ring-1 ring-inset {{ $aktif ? 'bg-emerald-50 text-emerald-700 ring-emerald-200/80' : 'bg-slate-100 text-slate-500 ring-slate-200' }}">
                    {{ $aktif ? 'Tersedia' : 'Nonaktif' }}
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
                            {{ $namaAwal !== '' ? $namaAwal : 'Akun Dokter Belum Dipilih' }}
                        </p>
                        <p data-preview-email class="mt-0.5 truncate text-[12px] text-slate-500">
                            {{ $emailAwal !== '' ? $emailAwal : 'Pilih akun pada formulir' }}
                        </p>
                    </div>
                </div>

                <div class="mt-4 space-y-2.5 rounded-xl border border-slate-100 bg-slate-50/80 p-3">
                    <div class="flex items-start justify-between gap-3 text-[12px]">
                        <span class="flex items-center gap-1.5 font-medium text-slate-500">
                            <i data-lucide="file-text" class="size-3.5 text-slate-400"></i>
                            Nomor SIP
                        </span>
                        <span data-preview-sip class="truncate text-right font-semibold text-slate-700">
                            {{ $nilaiSip !== '' ? $nilaiSip : 'Belum diisi' }}
                        </span>
                    </div>
                    <div class="border-t border-slate-200/60"></div>
                    <div class="flex items-start justify-between gap-3 text-[12px]">
                        <span class="flex items-center gap-1.5 font-medium text-slate-500">
                            <i data-lucide="phone" class="size-3.5 text-slate-400"></i>
                            Telepon
                        </span>
                        <span data-preview-telepon class="truncate text-right font-semibold text-slate-700 tabular-nums">
                            {{ $nilaiTelepon !== '' ? $nilaiTelepon : 'Belum diisi' }}
                        </span>
                    </div>
                </div>

                {{-- Checklist Kesiapan Validasi --}}
                <div class="mt-4 border-t border-slate-100 pt-3.5">
                    <p class="mb-2 flex items-center gap-1.5 text-[10.5px] font-bold uppercase tracking-[.1em] text-slate-400">
                        <i data-lucide="list-checks" class="size-3.5"></i>
                        Kelengkapan Validasi
                    </p>
                    <ul class="space-y-1.5 text-[11.5px]">
                        <li data-cek-item="akun" class="flex items-center gap-2 {{ $penggunaTerpilih ? 'text-teal-700 font-medium' : 'text-slate-400' }}">
                            <span data-cek-titik class="size-2 shrink-0 rounded-full {{ $penggunaTerpilih ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                            <span>Akun pengguna dokter dipilih</span>
                        </li>
                        <li data-cek-item="profesi" class="flex items-center gap-2 text-teal-700 font-medium">
                            <span data-cek-titik class="size-2 shrink-0 rounded-full bg-emerald-500"></span>
                            <span>Format SIP & telepon valid</span>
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
                    <span><strong class="font-semibold text-slate-700">Filter akun otomatis:</strong> daftar pilihan hanya menampilkan pengguna berperan <em>dokter</em> yang belum terhubung dengan profil dokter lain.</span>
                </li>
                <li class="flex gap-2">
                    <span class="mt-2 size-1.5 shrink-0 rounded-full bg-teal-600"></span>
                    <span><strong class="font-semibold text-slate-700">Nomor SIP pada dokumen:</strong> bila diisi, nomor SIP ikut ditampilkan saat mencetak resep dan surat keterangan sakit.</span>
                </li>
                <li class="flex gap-2">
                    <span class="mt-2 size-1.5 shrink-0 rounded-full bg-teal-600"></span>
                    <span><strong class="font-semibold text-slate-700">Status nonaktif:</strong> aman digunakan saat dokter sedang cuti tanpa menghapus riwayat pemeriksaan sebelumnya.</span>
                </li>
            </ul>
        </div>
    </aside>
</form>

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('[data-form-dokter]');
            if (!form) {
                return;
            }

            const pilihPengguna = form.querySelector('#id_pengguna');
            const inputSip = form.querySelector('#nomor_sip');
            const inputTelepon = form.querySelector('#nomor_telepon_profesional');
            const inputAktif = form.querySelector('#status_aktif');

            const previewInisial = form.querySelector('[data-preview-inisial]');
            const previewNama = form.querySelector('[data-preview-nama]');
            const previewEmail = form.querySelector('[data-preview-email]');
            const previewSip = form.querySelector('[data-preview-sip]');
            const previewTelepon = form.querySelector('[data-preview-telepon]');
            const previewStatusBadge = form.querySelector('[data-preview-status-badge]');
            const statusCard = form.querySelector('[data-status-card]');
            const statusPill = form.querySelector('[data-status-pill]');

            const polaTelepon = /^[0-9+\-\s()]*$/;

            const buatInisial = (nama) => {
                const bersih = nama.replace(/^dr\.?\s+/i, '').trim();
                const bagian = bersih.split(/\s+/).filter(Boolean).slice(0, 2);
                if (!bagian.length) {
                    return 'DR';
                }

                return bagian.map((kata) => kata.charAt(0).toUpperCase()).join('');
            };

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
                    inputEl.classList.toggle('border-rose-300', Boolean(pesan));
                    inputEl.classList.toggle('border-slate-200', !pesan);
                    inputEl.setAttribute('aria-invalid', pesan ? 'true' : 'false');
                }
            };

            const segarkanPreview = () => {
                const opsi = pilihPengguna?.selectedOptions?.[0];
                const idTerpilih = pilihPengguna?.value ?? '';
                const nama = opsi?.dataset.nama ?? '';
                const email = opsi?.dataset.email ?? '';
                const sip = inputSip?.value.trim() ?? '';
                const telepon = inputTelepon?.value.trim() ?? '';
                const aktif = Boolean(inputAktif?.checked);

                if (previewNama) {
                    previewNama.textContent = nama || 'Akun Dokter Belum Dipilih';
                }
                if (previewEmail) {
                    previewEmail.textContent = email || 'Pilih akun pada formulir';
                }
                if (previewInisial) {
                    previewInisial.textContent = buatInisial(nama);
                }
                if (previewSip) {
                    previewSip.textContent = sip || 'Belum diisi';
                }
                if (previewTelepon) {
                    previewTelepon.textContent = telepon || 'Belum diisi';
                }

                const kelasStatus = aktif
                    ? 'bg-emerald-50 text-emerald-700 ring-emerald-200/80'
                    : 'bg-slate-100 text-slate-500 ring-slate-200';

                if (previewStatusBadge) {
                    previewStatusBadge.textContent = aktif ? 'Tersedia' : 'Nonaktif';
                    previewStatusBadge.className = `inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[10.5px] font-semibold ring-1 ring-inset ${kelasStatus}`;
                }
                if (statusPill) {
                    statusPill.textContent = aktif ? 'Aktif' : 'Nonaktif';
                    statusPill.className = `inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10.5px] font-semibold ring-1 ring-inset ${kelasStatus}`;
                }
                if (statusCard) {
                    statusCard.classList.toggle('border-teal-200/90', aktif);
                    statusCard.classList.toggle('bg-teal-soft/45', aktif);
                    statusCard.classList.toggle('border-slate-200', !aktif);
                    statusCard.classList.toggle('bg-slate-50/70', !aktif);
                }

                const teleponValid = telepon.length <= 30 && polaTelepon.test(telepon);
                const sipValid = sip.length <= 50;

                aturCek('akun', idTerpilih !== '');
                aturCek('profesi', sipValid && teleponValid);
            };

            pilihPengguna?.addEventListener('change', () => {
                aturPesan('id_pengguna', pilihPengguna.value === '' ? 'Pilih akun pengguna berperan dokter terlebih dahulu.' : '', pilihPengguna);
                segarkanPreview();
            });
            pilihPengguna?.addEventListener('blur', () => {
                if (pilihPengguna.value === '') {
                    aturPesan('id_pengguna', 'Pilih akun pengguna berperan dokter terlebih dahulu.', pilihPengguna);
                }
            });

            inputSip?.addEventListener('input', () => {
                const v = inputSip.value.trim();
                aturPesan('nomor_sip', v.length > 50 ? 'Nomor SIP maksimal 50 karakter.' : '', inputSip);
                segarkanPreview();
            });

            inputTelepon?.addEventListener('input', () => {
                const v = inputTelepon.value.trim();
                let pesan = '';
                if (v.length > 30) {
                    pesan = 'Telepon profesional maksimal 30 karakter.';
                } else if (!polaTelepon.test(v)) {
                    pesan = 'Gunakan hanya angka, spasi, tanda +, -, atau tanda kurung.';
                }
                aturPesan('nomor_telepon_profesional', pesan, inputTelepon);
                segarkanPreview();
            });

            inputAktif?.addEventListener('change', segarkanPreview);

            segarkanPreview();
        })();
    </script>
@endpush
