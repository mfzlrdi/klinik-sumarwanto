@php
    $kunjunganAktif = $kunjungan ?? null;
    $resepAktif = $resep ?? null;
    $idKunjunganDraft = $kunjunganAktif?->id_kunjungan ?? $resepAktif?->id_kunjungan ?? 'umum';
    $kunciDraftResep = 'klinik_draft_resep_'.$idKunjunganDraft;

    $rincianLama = old('rincian');
    if (is_array($rincianLama) && count($rincianLama) > 0) {
        $rincianDaftar = collect($rincianLama)->map(fn (array $item): object => (object) [
            'id_obat' => $item['id_obat'] ?? null,
            'dosis' => $item['dosis'] ?? '',
            'frekuensi_pemberian' => $item['frekuensi_pemberian'] ?? '',
            'cara_pemberian' => $item['cara_pemberian'] ?? '',
            'lama_penggunaan_hari' => $item['lama_penggunaan_hari'] ?? '',
            'jumlah_diresepkan' => $item['jumlah_diresepkan'] ?? 1,
            'satuan_jumlah' => $item['satuan_jumlah'] ?? '',
            'petunjuk_penggunaan' => $item['petunjuk_penggunaan'] ?? '',
        ]);
    } else {
        $rincianDaftar = $resep?->rincianResep ?? collect();
    }

    $adaRincian = $rincianDaftar->isNotEmpty();

    $errorResep = collect($errors->getMessages())
        ->filter(fn (array $pesan, string $kunci): bool => in_array($kunci, ['rincian', 'catatan_resep'], true)
            || str_starts_with($kunci, 'rincian.'))
        ->flatten()
        ->unique()
        ->values();
@endphp

<div class="space-y-4" data-resep-validasi-root data-draft-key="{{ $kunciDraftResep }}">
    {{-- Banner Pemulihan Draf Lokal Resep --}}
    <div data-resep-draft-banner role="status" class="hidden flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200/90 bg-amber-50/80 px-4 py-3 text-[12px] text-amber-900">
        <div class="flex items-start gap-2.5">
            <i data-lucide="history" class="mt-0.5 size-4 shrink-0 text-amber-600"></i>
            <p>
                <span class="font-semibold">Ditemukan draf resep yang belum disimpan</span>
                <span data-resep-draft-waktu class="text-amber-700"></span>.
                Pulihkan agar daftar obat tidak perlu diisi ulang.
            </p>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <button type="button" data-resep-draft-pulihkan class="inline-flex items-center gap-1.5 rounded-lg bg-violet-600 px-3 py-1.5 text-[11.5px] font-semibold text-white transition-colors hover:bg-violet-700">
                <i data-lucide="refresh-cw" class="size-3.5"></i>Pulihkan Draf
            </button>
            <button type="button" data-resep-draft-hapus class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300/80 bg-white px-3 py-1.5 text-[11.5px] font-semibold text-amber-800 transition-colors hover:bg-amber-100/60">
                Hapus Draf
            </button>
        </div>
    </div>

    {{-- Panduan & Aturan Validasi Pengisian Resep --}}
    <div class="flex items-start gap-2.5 rounded-xl border border-violet-100/90 bg-violet-50/55 px-4 py-3 text-[11.5px] leading-5 text-slate-600">
        <i data-lucide="info" class="mt-0.5 size-4 shrink-0 text-violet-600"></i>
        <p>
            <span class="font-semibold text-violet-900">Panduan pengisian resep:</span>
            Tambahkan minimal <span class="font-semibold text-slate-700">1 obat</span> dari katalog di kanan atau tombol <span class="font-semibold text-slate-700">Tambah baris obat</span>. Kolom bertanda <span class="font-semibold text-rose-500">*</span> (<em>Obat</em> &amp; <em>Jumlah</em> minimal 1) wajib diisi. Daftar obat otomatis tersimpan sementara sebagai draf lokal di browser.
        </p>
    </div>

    {{-- Bar Checklist Status Validasi Resep + Kontrol Simpan Draf --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200/80 bg-slate-50/70 px-4 py-2.5">
        <div class="flex flex-wrap items-center gap-2 text-[11px]">
            <span class="font-bold uppercase tracking-[.08em] text-slate-600">Status Resep:</span>
            <span data-resep-cek="minimal" class="inline-flex items-center gap-1.5 rounded-full {{ $adaRincian ? 'bg-emerald-50 text-emerald-800 ring-emerald-200/80' : 'bg-white text-slate-500 ring-slate-200' }} px-2.5 py-0.5 font-semibold ring-1 ring-inset">
                <span data-resep-cek-titik class="size-1.5 rounded-full {{ $adaRincian ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                Minimal 1 obat
            </span>
            <span data-resep-cek="baris" class="inline-flex items-center gap-1.5 rounded-full {{ $adaRincian ? 'bg-emerald-50 text-emerald-800 ring-emerald-200/80' : 'bg-white text-slate-500 ring-slate-200' }} px-2.5 py-0.5 font-semibold ring-1 ring-inset">
                <span data-resep-cek-titik class="size-1.5 rounded-full {{ $adaRincian ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                Obat &amp; jumlah valid (≥ 1)
            </span>
            <span data-resep-cek="aturan" class="inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-0.5 font-semibold text-slate-500 ring-1 ring-inset ring-slate-200">
                <span data-resep-cek-titik class="size-1.5 rounded-full bg-slate-300"></span>
                Aturan pakai / dosis
            </span>
        </div>

        <div class="flex items-center gap-2">
            <span data-resep-draft-status class="inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-1 text-[11px] font-medium text-slate-500 ring-1 ring-inset ring-slate-200">
                <span data-resep-draft-titik class="size-1.5 rounded-full bg-slate-300"></span>
                <span data-resep-draft-label>Draf otomatis aktif</span>
            </span>
            <button type="button" data-resep-draft-simpan class="inline-flex items-center gap-1.5 rounded-lg border border-violet-200 bg-white px-3 py-1.5 text-[11.5px] font-semibold text-violet-700 shadow-2xs transition-colors hover:bg-violet-50">
                <i data-lucide="save" class="size-3.5"></i>Simpan Draf
            </button>
        </div>
    </div>

    {{-- Error Summary Banner (Server-Side) --}}
    @if ($errorResep->isNotEmpty())
        <div role="alert" data-resep-error-summary class="flex items-start gap-3 rounded-xl border border-rose-200/90 bg-rose-50/80 px-4 py-3.5 text-rose-800">
            <i data-lucide="alert-circle" class="mt-0.5 size-4 shrink-0 text-rose-600"></i>
            <div class="min-w-0 text-[12px] leading-5">
                <p class="font-semibold">Periksa kembali isian resep obat berikut:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-4 text-[11.5px] text-rose-700">
                    @foreach ($errorResep as $pesanError)
                        <li>{{ $pesanError }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- Error Summary Banner (Client-Side Real-Time) --}}
    <div role="alert" data-resep-client-alert class="hidden items-start gap-2.5 rounded-xl border border-rose-200/90 bg-rose-50/80 px-4 py-3 text-[12px] leading-5 text-rose-800">
        <i data-lucide="alert-circle" class="mt-0.5 size-4 shrink-0 text-rose-600"></i>
        <p data-resep-client-alert-pesan class="font-medium"></p>
    </div>

    {{-- Peringatan Stok Obat (Server Flash + Client-Side Real-Time) --}}
    @if (session('peringatan_stok_resep'))
        <div role="status" class="flex items-start gap-2.5 rounded-xl border border-amber-200/90 bg-amber-50/80 px-4 py-3 text-[12px] leading-5 text-amber-900">
            <i data-lucide="triangle-alert" class="mt-0.5 size-4 shrink-0 text-amber-600"></i>
            <p class="font-medium">{{ session('peringatan_stok_resep') }}</p>
        </div>
    @endif

    <div role="status" data-resep-stok-alert class="hidden items-start gap-2.5 rounded-xl border border-amber-200/90 bg-amber-50/80 px-4 py-3 text-[12px] leading-5 text-amber-900">
        <i data-lucide="triangle-alert" class="mt-0.5 size-4 shrink-0 text-amber-600"></i>
        <p data-resep-stok-alert-pesan class="font-medium"></p>
    </div>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_300px]" data-repeater data-repeater-prefix="rincian" data-resep-form>
        <div class="min-w-0">
            <div data-repeater-kosong class="{{ $adaRincian ? 'hidden' : '' }} rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/40 px-5 py-10 text-center">
                <span class="mx-auto flex size-10 items-center justify-center rounded-full bg-white text-slate-500 ring-1 ring-slate-200">
                    <i data-lucide="pill" class="size-5"></i>
                </span>
                <p class="mt-3 text-[12.5px] font-medium text-slate-600">Pilih obat dari katalog di samping untuk menambahkan ke resep.</p>
                <p class="mt-1 text-[11.5px] text-slate-600">Atau klik tombol <span class="font-semibold text-slate-600">Tambah baris obat</span> di bawah untuk memilih manual.</p>
            </div>

            <div data-repeater-daftar class="space-y-3 {{ $adaRincian ? '' : 'hidden' }}">
                @foreach ($rincianDaftar as $indeks => $rincian)
                    @include('resep._baris', ['rincian' => $rincian, 'obat' => $obat, 'indeks' => $indeks])
                @endforeach
            </div>

            <template>
                @include('resep._baris', ['rincian' => null, 'obat' => $obat, 'indeks' => null])
            </template>

            <div class="mt-3 flex flex-wrap items-center gap-2.5">
                <button type="button" data-repeater-tambah class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[11.5px] font-semibold text-slate-600 transition-colors hover:border-violet-300 hover:text-violet-700">
                    <i data-lucide="plus" class="size-3.5"></i>Tambah baris obat
                </button>
                <span class="text-[11px] text-slate-600">Minimal 1 obat wajib ditambahkan.</span>
            </div>

            <div class="mt-5">
                <div class="mb-1.5 flex items-center justify-between gap-2">
                    <label for="catatan_resep" class="block text-[12px] font-semibold text-slate-700">Catatan resep</label>
                    <span class="text-[10.5px] font-medium text-slate-600">Opsional · Maks. 2.000</span>
                </div>
                <textarea id="catatan_resep"
                    name="catatan_resep"
                    rows="3"
                    maxlength="2000"
                    placeholder="Catatan tambahan untuk petugas farmasi/resepsionis (opsional)"
                    aria-describedby="hint-catatan-resep err-catatan-resep"
                    @if ($errors->has('catatan_resep')) aria-invalid="true" @endif
                    class="w-full rounded-xl border {{ $errors->has('catatan_resep') ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3.5 py-2.5 text-[13px] text-slate-700 placeholder:text-slate-500 transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">{{ old('catatan_resep', $resep?->catatan_resep) }}</textarea>
                <x-help-text id="hint-catatan-resep" text="Instruksi khusus penyiapan obat, alergi pasien, atau catatan penyerahan." />
                @error('catatan_resep')<p id="err-catatan-resep" role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <aside class="h-fit lg:sticky lg:top-24">
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div class="border-b border-slate-100 px-4 py-3">
                    <p class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[.08em] text-slate-500"><i data-lucide="flask-conical" class="size-3.5"></i>Katalog obat</p>
                    <div class="relative mt-2.5">
                        <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 size-3.5 -translate-y-1/2 text-slate-500"></i>
                        <input type="search" data-katalog-cari placeholder="Cari obat…" class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-8 pr-3 text-[12px] text-slate-700 placeholder:text-slate-500 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                    </div>
                </div>

                <div data-katalog-daftar class="dashboard-scrollbar max-h-[420px] overflow-y-auto">
                    @forelse ($obat as $o)
                        <div data-katalog-item data-cari="{{ Str::lower($o->namaLengkap()) }}" class="flex items-start justify-between gap-2 border-b border-slate-50 px-4 py-2.5 last:border-0">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="truncate text-[12px] font-semibold text-slate-700">{{ $o->nama_obat }}</p>
                                    <span class="inline-flex shrink-0 items-center rounded-full px-2 py-0.5 text-[10px] font-semibold tabular-nums ring-1 ring-inset {{ $o->kelasBadgeStok() }}">
                                        {{ $o->stok <= 0 ? 'Habis (0)' : $o->stok.' '.$o->satuan_obat }}
                                    </span>
                                </div>
                                <p class="mt-0.5 truncate text-[10.5px] text-slate-600">{{ collect([$o->kekuatan_obat, $o->bentuk_sediaan])->filter()->implode(' · ') ?: '-' }}@if ($o->satuan_obat) · per {{ $o->satuan_obat }}@endif</p>
                            </div>
                            <button type="button" data-tambah-obat="{{ $o->id_obat }}" data-satuan="{{ $o->satuan_obat }}" class="flex size-7 shrink-0 items-center justify-center rounded-lg text-teal-600 transition-colors hover:bg-teal-50" title="Tambahkan {{ $o->nama_obat }}"><i data-lucide="plus" class="size-4"></i></button>
                        </div>
                    @empty
                        <p class="px-4 py-6 text-center text-[11px] text-slate-600">Belum ada obat aktif di katalog.</p>
                    @endforelse
                </div>

                <p data-katalog-kosong class="hidden px-4 py-6 text-center text-[11px] text-slate-600">Obat tidak ditemukan.</p>
            </div>
        </aside>
    </div>
</div>

@push('scripts')
    <script>
        (() => {
            const root = document.querySelector('[data-resep-validasi-root]');
            if (!root) {
                return;
            }

            const kunciDraft = root.dataset.draftKey || 'klinik_draft_resep_umum';
            const form = root.closest('form');
            const alertBox = root.querySelector('[data-resep-client-alert]');
            const alertPesan = root.querySelector('[data-resep-client-alert-pesan]');
            const alertStokBox = root.querySelector('[data-resep-stok-alert]');
            const alertStokPesan = root.querySelector('[data-resep-stok-alert-pesan]');
            const bannerDraft = root.querySelector('[data-resep-draft-banner]');
            const waktuDraft = root.querySelector('[data-resep-draft-waktu]');
            const tombolPulihkan = root.querySelector('[data-resep-draft-pulihkan]');
            const tombolHapusDraft = root.querySelector('[data-resep-draft-hapus]');
            const tombolSimpanDraft = root.querySelector('[data-resep-draft-simpan]');
            const statusDraftBox = root.querySelector('[data-resep-draft-status]');
            const statusDraftTitik = root.querySelector('[data-resep-draft-titik]');
            const statusDraftLabel = root.querySelector('[data-resep-draft-label]');
            const wadahDaftar = root.querySelector('[data-repeater-daftar]');
            const wadahKosong = root.querySelector('[data-repeater-kosong]');
            const templatBaris = root.querySelector('[data-resep-form] template');
            const inputCatatan = root.querySelector('#catatan_resep');

            let timerAutoSave = null;

            const jamSekarang = () => new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false }).replace('.', ':');

            const aturStatusPill = (kunci, mode) => {
                const pill = root.querySelector(`[data-resep-cek="${kunci}"]`);
                if (!pill) {
                    return;
                }
                const titik = pill.querySelector('[data-resep-cek-titik]');
                pill.classList.remove('bg-emerald-50', 'text-emerald-800', 'ring-emerald-200/80', 'bg-rose-50', 'text-rose-800', 'ring-rose-200/80', 'bg-amber-50', 'text-amber-900', 'ring-amber-200/80', 'bg-white', 'text-slate-500', 'ring-slate-200');
                titik?.classList.remove('bg-emerald-500', 'bg-rose-500', 'bg-amber-400', 'bg-slate-300');

                if (mode === 'valid') {
                    pill.classList.add('bg-emerald-50', 'text-emerald-800', 'ring-emerald-200/80');
                    titik?.classList.add('bg-emerald-500');
                } else if (mode === 'error') {
                    pill.classList.add('bg-rose-50', 'text-rose-800', 'ring-rose-200/80');
                    titik?.classList.add('bg-rose-500');
                } else if (mode === 'peringatan') {
                    pill.classList.add('bg-amber-50', 'text-amber-900', 'ring-amber-200/80');
                    titik?.classList.add('bg-amber-400');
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
                statusDraftBox.classList.toggle('text-emerald-800', tersimpan);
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

            const aturAlert = (pesan) => {
                if (!alertBox || !alertPesan) {
                    return;
                }
                alertPesan.textContent = pesan || '';
                alertBox.classList.toggle('hidden', !pesan);
                alertBox.classList.toggle('flex', Boolean(pesan));
            };

            const aturFieldError = (baris, kunci, pesan, inputEl) => {
                const el = baris.querySelector(`[data-resep-error="${kunci}"]`);
                if (el) {
                    el.textContent = pesan || '';
                    el.classList.toggle('hidden', !pesan);
                }
                const targetVisual = kunci === 'id_obat'
                    ? (baris.querySelector('[data-obat-trigger]') ?? inputEl)
                    : inputEl;
                if (targetVisual) {
                    targetVisual.classList.toggle('border-rose-400', Boolean(pesan));
                    targetVisual.classList.toggle('ring-2', Boolean(pesan));
                    targetVisual.classList.toggle('ring-rose-500/15', Boolean(pesan));
                    targetVisual.classList.toggle('border-slate-200', !pesan);
                    targetVisual.setAttribute('aria-invalid', pesan ? 'true' : 'false');
                }
            };

            /* ===================== Searchable Dropdown Pilih Obat ===================== */
            let comboboxAktif = null;
            let indeksAktif = 0;

            const escapeHtml = (teks) => String(teks ?? '')
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#39;');

            const sinkronLabelCombobox = (box) => {
                const selectEl = box?.querySelector('[data-repeater-field="id_obat"]');
                const labelEl = box?.querySelector('[data-obat-label]');
                if (!selectEl || !labelEl) {
                    return;
                }
                const opsiTerpilih = selectEl.selectedOptions?.[0];
                const terisi = (selectEl.value ?? '').trim() !== '' && opsiTerpilih;
                labelEl.textContent = terisi ? opsiTerpilih.textContent.trim() : '- Pilih obat -';
                labelEl.classList.toggle('font-medium', Boolean(terisi));
                labelEl.classList.toggle('text-slate-700', Boolean(terisi));
                labelEl.classList.toggle('text-slate-600', !terisi);
            };

            const sinkronSemuaCombobox = () => {
                root.querySelectorAll('[data-obat-combobox]').forEach((box) => sinkronLabelCombobox(box));
            };

            const ambilDaftarOpsi = (selectEl) => {
                if (!selectEl) {
                    return [];
                }
                return Array.from(selectEl.options)
                    .filter((opt) => opt.value !== '')
                    .map((opt) => {
                        const label = opt.textContent.trim();
                        const nama = opt.dataset.nama || label;
                        const meta = opt.dataset.meta || '';
                        const satuan = opt.dataset.satuan || '';
                        const stok = Number.parseInt(opt.dataset.stok ?? '0', 10) || 0;
                        const stokMin = Number.parseInt(opt.dataset.stokMin ?? '0', 10) || 0;
                        const statusStok = opt.dataset.statusStok || 'tersedia';
                        const labelStok = opt.dataset.labelStok || 'Tersedia';
                        return {
                            value: opt.value,
                            label,
                            nama,
                            meta,
                            satuan,
                            stok,
                            stokMin,
                            statusStok,
                            labelStok,
                            cari: `${label} ${nama} ${meta}`.toLowerCase(),
                        };
                    });
            };

            const perbaruiSorotanOpsi = (box) => {
                const tombolOpsi = Array.from(box.querySelectorAll('[data-obat-opsi] [data-obat-nilai]'));
                if (tombolOpsi.length === 0) {
                    indeksAktif = -1;
                    return;
                }
                if (indeksAktif < 0) indeksAktif = tombolOpsi.length - 1;
                if (indeksAktif >= tombolOpsi.length) indeksAktif = 0;

                tombolOpsi.forEach((btn, idx) => {
                    const aktif = idx === indeksAktif;
                    btn.classList.toggle('bg-teal-50/90', aktif);
                    btn.setAttribute('aria-selected', aktif ? 'true' : 'false');
                    if (aktif) {
                        btn.scrollIntoView({ block: 'nearest' });
                    }
                });
            };

            const renderOpsiCombobox = (box, kueriMentah = '') => {
                const selectEl = box.querySelector('[data-repeater-field="id_obat"]');
                const wadahOpsi = box.querySelector('[data-obat-opsi]');
                const pesanKosong = box.querySelector('[data-obat-kosong]');
                const tombolBersih = box.querySelector('[data-obat-cari-bersih]');
                if (!selectEl || !wadahOpsi) {
                    return;
                }

                const kueri = kueriMentah.trim().toLowerCase();
                const kata = kueri === '' ? [] : kueri.split(/\s+/).filter(Boolean);
                const nilaiSaatIni = selectEl.value ?? '';

                tombolBersih?.classList.toggle('hidden', kueri === '');

                const cocok = ambilDaftarOpsi(selectEl).filter((item) => kata.every((k) => item.cari.includes(k)));

                if (cocok.length === 0) {
                    wadahOpsi.innerHTML = '';
                    pesanKosong?.classList.remove('hidden');
                    indeksAktif = -1;
                    return;
                }

                pesanKosong?.classList.add('hidden');
                wadahOpsi.innerHTML = cocok.map((item) => {
                    const terpilih = item.value === nilaiSaatIni;
                    const kelasBadge = item.statusStok === 'habis'
                        ? 'bg-rose-50 text-rose-800 ring-rose-200/80'
                        : (item.statusStok === 'menipis' ? 'bg-amber-50 text-amber-800 ring-amber-200/80' : 'bg-emerald-50 text-emerald-800 ring-emerald-200/80');
                    const teksStok = item.stok <= 0 ? 'Habis' : `${item.stok} ${item.satuan}`.trim();
                    return `<button type="button" role="option" data-obat-nilai="${escapeHtml(item.value)}" data-obat-satuan="${escapeHtml(item.satuan)}" aria-selected="${terpilih ? 'true' : 'false'}" class="flex w-full items-center justify-between gap-2 px-3 py-2 text-left transition-colors hover:bg-teal-50/80 ${terpilih ? 'bg-teal-50/60' : ''}">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[12px] font-semibold ${terpilih ? 'text-teal-800' : 'text-slate-700'}">${escapeHtml(item.nama)}</span>
                            ${item.meta ? `<span class="mt-0.5 block truncate text-[10.5px] text-slate-600">${escapeHtml(item.meta)}</span>` : ''}
                        </span>
                        <span class="inline-flex shrink-0 items-center rounded-full px-2 py-0.5 text-[10px] font-semibold tabular-nums ring-1 ring-inset ${kelasBadge}">${escapeHtml(teksStok)}</span>
                        ${terpilih ? '<i data-lucide="check" class="size-3.5 shrink-0 text-teal-600"></i>' : ''}
                    </button>`;
                }).join('');

                window.renderLucide?.(wadahOpsi);

                const idxTerpilih = cocok.findIndex((item) => item.value === nilaiSaatIni);
                indeksAktif = kueri !== '' ? 0 : (idxTerpilih >= 0 ? idxTerpilih : 0);
                perbaruiSorotanOpsi(box);
            };

            const tutupDropdown = (box, kembalikanFokus = false) => {
                if (!box) {
                    return;
                }
                const panel = box.querySelector('[data-obat-panel]');
                const trigger = box.querySelector('[data-obat-trigger]');
                const ikon = box.querySelector('[data-obat-ikon]');
                panel?.classList.add('hidden');
                trigger?.setAttribute('aria-expanded', 'false');
                ikon?.classList.remove('rotate-180');
                if (comboboxAktif === box) {
                    comboboxAktif = null;
                }
                if (kembalikanFokus) {
                    trigger?.focus();
                }
            };

            const bukaDropdown = (box) => {
                if (!box) {
                    return;
                }
                if (comboboxAktif && comboboxAktif !== box) {
                    tutupDropdown(comboboxAktif, false);
                }
                const panel = box.querySelector('[data-obat-panel]');
                const trigger = box.querySelector('[data-obat-trigger]');
                const ikon = box.querySelector('[data-obat-ikon]');
                const inputCari = box.querySelector('[data-obat-cari]');

                panel?.classList.remove('hidden');
                trigger?.setAttribute('aria-expanded', 'true');
                ikon?.classList.add('rotate-180');
                comboboxAktif = box;

                if (inputCari) {
                    inputCari.value = '';
                }
                renderOpsiCombobox(box, '');
                window.requestAnimationFrame(() => inputCari?.focus());
            };

            const pilihOpsiCombobox = (box, nilai, satuan) => {
                const selectEl = box.querySelector('[data-repeater-field="id_obat"]');
                const baris = box.closest('[data-repeater-row]');
                if (!selectEl) {
                    return;
                }
                selectEl.value = nilai;
                sinkronLabelCombobox(box);

                const satuanEl = baris?.querySelector('[data-repeater-field="satuan_jumlah"]');
                if (satuanEl && satuan && (satuanEl.value.trim() === '' || satuanEl.dataset.satuanOtomatis === '1')) {
                    satuanEl.value = satuan;
                    satuanEl.dataset.satuanOtomatis = '1';
                }

                selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                tutupDropdown(box, true);
            };

            const tutupSaatKlikLuar = (event) => {
                if (!root.isConnected) {
                    document.removeEventListener('click', tutupSaatKlikLuar);
                    return;
                }
                if (comboboxAktif && event.target instanceof Node && !comboboxAktif.contains(event.target)) {
                    tutupDropdown(comboboxAktif, false);
                }
            };
            document.addEventListener('click', tutupSaatKlikLuar);

            const validasiField = (inputEl, tampilError = true) => {
                const baris = inputEl.closest('[data-repeater-row]');
                if (!baris) {
                    return true;
                }

                const jenis = inputEl.dataset.repeaterField;
                const nilai = (inputEl.value ?? '').trim();

                if (jenis === 'id_obat') {
                    const valid = nilai !== '';
                    if (tampilError || valid) {
                        aturFieldError(baris, 'id_obat', valid ? '' : 'Pilih obat dari daftar.', inputEl);
                    }
                    return valid;
                }

                if (jenis === 'jumlah_diresepkan') {
                    const angka = Number(nilai);
                    const valid = nilai !== '' && Number.isInteger(angka) && angka >= 1;
                    if (tampilError || valid) {
                        aturFieldError(baris, 'jumlah_diresepkan', valid ? '' : 'Jumlah minimal 1 (angka bulat).', inputEl);
                    }
                    return valid;
                }

                if (jenis === 'lama_penggunaan_hari') {
                    if (nilai === '') {
                        aturFieldError(baris, 'lama_penggunaan_hari', '', inputEl);
                        return true;
                    }
                    const angka = Number(nilai);
                    const valid = Number.isInteger(angka) && angka >= 1;
                    if (tampilError || valid) {
                        aturFieldError(baris, 'lama_penggunaan_hari', valid ? '' : 'Minimal 1 hari (angka bulat).', inputEl);
                    }
                    return valid;
                }

                return true;
            };

            const evaluasiStokSemuaBaris = () => {
                const daftarBaris = Array.from(root.querySelectorAll('[data-repeater-daftar] [data-repeater-row]'));
                const totalPerObat = new Map();

                daftarBaris.forEach((baris) => {
                    const selectEl = baris.querySelector('[data-repeater-field="id_obat"]');
                    const jumlahEl = baris.querySelector('[data-repeater-field="jumlah_diresepkan"]');
                    const idObat = (selectEl?.value ?? '').trim();
                    const jml = Number.parseInt((jumlahEl?.value ?? '0').trim(), 10);
                    if (idObat && Number.isInteger(jml) && jml > 0) {
                        totalPerObat.set(idObat, (totalPerObat.get(idObat) || 0) + jml);
                    }
                });

                const peringatanRingkas = [];

                daftarBaris.forEach((baris) => {
                    const selectEl = baris.querySelector('[data-repeater-field="id_obat"]');
                    const jumlahEl = baris.querySelector('[data-repeater-field="jumlah_diresepkan"]');
                    const pillEl = baris.querySelector('[data-resep-stok-pill]');
                    const warnEl = baris.querySelector('[data-resep-stok-warning]');
                    const opsi = selectEl?.selectedOptions?.[0];
                    const idObat = (selectEl?.value ?? '').trim();

                    if (!idObat || !opsi) {
                        pillEl?.classList.add('hidden');
                        pillEl?.classList.remove('inline-flex');
                        warnEl?.classList.add('hidden');
                        if (warnEl) {
                            warnEl.textContent = '';
                        }
                        return;
                    }

                    const namaObat = opsi.textContent.trim();
                    const satuan = opsi.dataset.satuan || 'unit';
                    const stok = Number.parseInt(opsi.dataset.stok ?? '0', 10) || 0;
                    const statusStok = opsi.dataset.statusStok || 'tersedia';
                    const jmlBaris = Number.parseInt((jumlahEl?.value ?? '0').trim(), 10) || 0;
                    const totalDiminta = totalPerObat.get(idObat) || 0;

                    if (pillEl) {
                        const kelasPill = statusStok === 'habis'
                            ? 'bg-rose-50 text-rose-800 ring-rose-200/80'
                            : (statusStok === 'menipis' ? 'bg-amber-50 text-amber-800 ring-amber-200/80' : 'bg-emerald-50 text-emerald-800 ring-emerald-200/80');
                        pillEl.textContent = stok <= 0 ? 'Stok habis (0)' : `Stok: ${stok} ${satuan}`;
                        pillEl.className = `inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold tabular-nums ring-1 ring-inset ${kelasPill}`;
                    }

                    if (warnEl) {
                        if (stok <= 0) {
                            warnEl.textContent = `Stok klinik habis (0 ${satuan}). Pertimbangkan rujuk apotek luar.`;
                            warnEl.className = 'mt-0.5 text-[10.5px] font-medium leading-4 text-rose-600';
                            const catatan = `${namaObat} (habis: 0 ${satuan})`;
                            if (!peringatanRingkas.includes(catatan)) {
                                peringatanRingkas.push(catatan);
                            }
                        } else if (totalDiminta > stok) {
                            warnEl.textContent = jmlBaris <= stok
                                ? `Total ${totalDiminta} ${satuan} lintas baris melebihi stok (${stok} ${satuan}).`
                                : `Melebihi stok tersedia (${stok} ${satuan}).`;
                            warnEl.className = 'mt-0.5 text-[10.5px] font-medium leading-4 text-amber-900';
                            const catatan = `${namaObat} (diminta: ${totalDiminta} ${satuan}, tersedia: ${stok} ${satuan})`;
                            if (!peringatanRingkas.includes(catatan)) {
                                peringatanRingkas.push(catatan);
                            }
                        } else {
                            warnEl.textContent = '';
                            warnEl.classList.add('hidden');
                        }
                    }
                });

                if (alertStokBox && alertStokPesan) {
                    if (peringatanRingkas.length > 0) {
                        alertStokPesan.textContent = `Peringatan stok: ${peringatanRingkas.join('; ')}. Resep tetap dapat disimpan bila pasien akan dirujuk ke apotek luar.`;
                        alertStokBox.classList.remove('hidden');
                        alertStokBox.classList.add('flex');
                    } else {
                        alertStokPesan.textContent = '';
                        alertStokBox.classList.add('hidden');
                        alertStokBox.classList.remove('flex');
                    }
                }
            };

            const segarkanChecklist = () => {
                const daftarBaris = Array.from(root.querySelectorAll('[data-repeater-daftar] [data-repeater-row]'));
                const adaObat = daftarBaris.length > 0;
                aturStatusPill('minimal', adaObat ? 'valid' : 'netral');

                if (!adaObat) {
                    aturStatusPill('baris', 'netral');
                    aturStatusPill('aturan', 'netral');
                    evaluasiStokSemuaBaris();
                    return;
                }

                let semuaBarisValid = true;
                let semuaAturanTerisi = true;

                daftarBaris.forEach((baris) => {
                    const obatEl = baris.querySelector('[data-repeater-field="id_obat"]');
                    const jumlahEl = baris.querySelector('[data-repeater-field="jumlah_diresepkan"]');
                    const lamaEl = baris.querySelector('[data-repeater-field="lama_penggunaan_hari"]');

                    const okObat = (obatEl?.value ?? '').trim() !== '';
                    const jml = Number((jumlahEl?.value ?? '').trim());
                    const okJumlah = (jumlahEl?.value ?? '').trim() !== '' && Number.isInteger(jml) && jml >= 1;
                    const lamaTeks = (lamaEl?.value ?? '').trim();
                    const lamaAngka = Number(lamaTeks);
                    const okLama = lamaTeks === '' || (Number.isInteger(lamaAngka) && lamaAngka >= 1);

                    if (!okObat || !okJumlah || !okLama) {
                        semuaBarisValid = false;
                    }

                    const dosis = (baris.querySelector('[data-repeater-field="dosis"]')?.value ?? '').trim();
                    const frek = (baris.querySelector('[data-repeater-field="frekuensi_pemberian"]')?.value ?? '').trim();
                    const petunjuk = (baris.querySelector('[data-repeater-field="petunjuk_penggunaan"]')?.value ?? '').trim();
                    if (dosis === '' && frek === '' && petunjuk === '') {
                        semuaAturanTerisi = false;
                    }
                });

                aturStatusPill('baris', semuaBarisValid ? 'valid' : 'error');
                aturStatusPill('aturan', semuaAturanTerisi ? 'valid' : 'peringatan');
                evaluasiStokSemuaBaris();
            };

            /* ===================== Sistem Draf localStorage (Resep) ===================== */
            const kumpulkanDataDraft = () => {
                const rincian = Array.from(root.querySelectorAll('[data-repeater-daftar] [data-repeater-row]')).map((baris) => {
                    const obj = {};
                    baris.querySelectorAll('[data-repeater-field]').forEach((el) => {
                        obj[el.dataset.repeaterField] = el.value ?? '';
                    });
                    return obj;
                });

                return {
                    savedAt: jamSekarang(),
                    catatan_resep: inputCatatan?.value ?? '',
                    rincian,
                };
            };

            const simpanDraftSekarang = () => {
                const payload = kumpulkanDataDraft();
                if (payload.rincian.length === 0 && payload.catatan_resep.trim() === '') {
                    return;
                }
                try {
                    window.localStorage.setItem(kunciDraft, JSON.stringify(payload));
                    aturStatusDraft(`Draf tersimpan · ${payload.savedAt}`, true);
                    bannerDraft?.classList.add('hidden');
                    bannerDraft?.classList.remove('flex');
                } catch {
                    /* mode privat */
                }
            };

            const jadwalkanAutoSave = () => {
                window.clearTimeout(timerAutoSave);
                timerAutoSave = window.setTimeout(simpanDraftSekarang, 1000);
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
                    const ada = (Array.isArray(data.rincian) && data.rincian.length > 0) || (data.catatan_resep ?? '').trim() !== '';
                    if (!ada) {
                        return;
                    }
                    if (waktuDraft) {
                        waktuDraft.textContent = data.savedAt ? ` (tersimpan pukul ${data.savedAt})` : '';
                    }
                    bannerDraft?.classList.remove('hidden');
                    bannerDraft?.classList.add('flex');
                } catch {
                    /* abaikan */
                }
            };

            tombolPulihkan?.addEventListener('click', () => {
                try {
                    const mentah = window.localStorage.getItem(kunciDraft);
                    if (!mentah) {
                        return;
                    }
                    const data = JSON.parse(mentah);

                    if (inputCatatan) {
                        inputCatatan.value = data.catatan_resep ?? '';
                    }

                    if (wadahDaftar && templatBaris && Array.isArray(data.rincian) && data.rincian.length > 0) {
                        wadahDaftar.innerHTML = '';
                        data.rincian.forEach((item, indeks) => {
                            const klon = templatBaris.content.cloneNode(true);
                            const baris = klon.querySelector('[data-repeater-row]');
                            baris?.querySelectorAll('[data-repeater-field]').forEach((el) => {
                                const nama = el.dataset.repeaterField;
                                el.setAttribute('name', `rincian[${indeks}][${nama}]`);
                                if (Object.prototype.hasOwnProperty.call(item, nama)) {
                                    el.value = item[nama] ?? '';
                                }
                            });
                            wadahDaftar.appendChild(klon);
                        });
                        wadahDaftar.classList.remove('hidden');
                        wadahKosong?.classList.add('hidden');
                        window.renderLucide?.(wadahDaftar);
                    }

                    bannerDraft?.classList.add('hidden');
                    bannerDraft?.classList.remove('flex');
                    aturStatusDraft(`Draf dipulihkan · ${data.savedAt || jamSekarang()}`, true);
                    sinkronSemuaCombobox();
                    segarkanChecklist();
                } catch {
                    /* abaikan */
                }
            });

            tombolHapusDraft?.addEventListener('click', hapusDraft);
            tombolSimpanDraft?.addEventListener('click', () => {
                window.clearTimeout(timerAutoSave);
                simpanDraftSekarang();
            });

            root.addEventListener('change', (event) => {
                const target = event.target;
                if (target instanceof HTMLElement && target.matches('[data-repeater-field]')) {
                    if (target.matches('[data-repeater-field="id_obat"]')) {
                        sinkronLabelCombobox(target.closest('[data-obat-combobox]'));
                    }
                    validasiField(target, true);
                    aturAlert('');
                    segarkanChecklist();
                    jadwalkanAutoSave();
                }
            });

            root.addEventListener('input', (event) => {
                const target = event.target;
                if (target instanceof HTMLInputElement && target.matches('[data-obat-cari]')) {
                    const box = target.closest('[data-obat-combobox]');
                    if (box) {
                        renderOpsiCombobox(box, target.value);
                    }
                    return;
                }
                if (target instanceof HTMLElement && (target.matches('[data-repeater-field]') || target === inputCatatan)) {
                    if (target.matches('[data-repeater-field="satuan_jumlah"]')) {
                        delete target.dataset.satuanOtomatis;
                    }
                    if (target.matches('[data-repeater-field]')) {
                        validasiField(target, true);
                    }
                    aturAlert('');
                    segarkanChecklist();
                    jadwalkanAutoSave();
                }
            });

            root.addEventListener('keydown', (event) => {
                const target = event.target;
                if (!(target instanceof HTMLElement)) {
                    return;
                }

                if (target.matches('[data-obat-trigger]')) {
                    const box = target.closest('[data-obat-combobox]');
                    if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        bukaDropdown(box);
                    }
                    return;
                }

                if (target.matches('[data-obat-cari]')) {
                    const box = target.closest('[data-obat-combobox]');
                    if (!box) {
                        return;
                    }
                    if (event.key === 'ArrowDown') {
                        event.preventDefault();
                        indeksAktif += 1;
                        perbaruiSorotanOpsi(box);
                    } else if (event.key === 'ArrowUp') {
                        event.preventDefault();
                        indeksAktif -= 1;
                        perbaruiSorotanOpsi(box);
                    } else if (event.key === 'Enter') {
                        event.preventDefault();
                        const tombolOpsi = Array.from(box.querySelectorAll('[data-obat-opsi] [data-obat-nilai]'));
                        const dipilih = tombolOpsi[indeksAktif] ?? tombolOpsi[0];
                        if (dipilih) {
                            pilihOpsiCombobox(box, dipilih.dataset.obatNilai ?? '', dipilih.dataset.obatSatuan ?? '');
                        }
                    } else if (event.key === 'Escape') {
                        event.preventDefault();
                        tutupDropdown(box, true);
                    }
                }
            });

            root.addEventListener('click', (event) => {
                if (!(event.target instanceof Element)) {
                    return;
                }

                const tombolTrigger = event.target.closest('[data-obat-trigger]');
                if (tombolTrigger) {
                    const box = tombolTrigger.closest('[data-obat-combobox]');
                    if (comboboxAktif === box) {
                        tutupDropdown(box, false);
                    } else {
                        bukaDropdown(box);
                    }
                    return;
                }

                const tombolBersihCari = event.target.closest('[data-obat-cari-bersih]');
                if (tombolBersihCari) {
                    const box = tombolBersihCari.closest('[data-obat-combobox]');
                    const inputCari = box?.querySelector('[data-obat-cari]');
                    if (box && inputCari) {
                        inputCari.value = '';
                        renderOpsiCombobox(box, '');
                        inputCari.focus();
                    }
                    return;
                }

                const tombolOpsi = event.target.closest('[data-obat-opsi] [data-obat-nilai]');
                if (tombolOpsi) {
                    const box = tombolOpsi.closest('[data-obat-combobox]');
                    if (box) {
                        pilihOpsiCombobox(box, tombolOpsi.dataset.obatNilai ?? '', tombolOpsi.dataset.obatSatuan ?? '');
                    }
                    return;
                }

                if (event.target.closest('[data-repeater-tambah], [data-tambah-obat], [data-repeater-hapus]')) {
                    const tambahManual = Boolean(event.target.closest('[data-repeater-tambah]'));
                    if (comboboxAktif) {
                        tutupDropdown(comboboxAktif, false);
                    }
                    aturAlert('');
                    window.requestAnimationFrame(() => {
                        sinkronSemuaCombobox();
                        segarkanChecklist();
                        jadwalkanAutoSave();
                        if (tambahManual && wadahDaftar) {
                            const barisBaru = wadahDaftar.lastElementChild;
                            const boxBaru = barisBaru?.querySelector('[data-obat-combobox]');
                            if (boxBaru) {
                                bukaDropdown(boxBaru);
                            }
                        }
                    });
                }
            });

            form?.addEventListener('submit', (event) => {
                const daftarBaris = root.querySelectorAll('[data-repeater-daftar] [data-repeater-row]');

                if (daftarBaris.length === 0) {
                    event.preventDefault();
                    aturAlert('Tambahkan minimal 1 obat dari katalog atau klik "Tambah baris obat" sebelum menyimpan resep.');
                    segarkanChecklist();
                    root.querySelector('[data-repeater-tambah]')?.focus();
                    return;
                }

                let pertamaGagal = null;
                daftarBaris.forEach((baris) => {
                    baris.querySelectorAll('[data-repeater-field="id_obat"], [data-repeater-field="jumlah_diresepkan"], [data-repeater-field="lama_penggunaan_hari"]').forEach((field) => {
                        if (!validasiField(field, true) && !pertamaGagal) {
                            pertamaGagal = field.matches('[data-repeater-field="id_obat"]')
                                ? (baris.querySelector('[data-obat-trigger]') ?? field)
                                : field;
                        }
                    });
                });

                segarkanChecklist();

                if (pertamaGagal) {
                    event.preventDefault();
                    aturAlert('Lengkapi obat dan jumlah (minimal 1) yang ditandai merah pada baris resep.');
                    pertamaGagal.focus();
                    return;
                }

                aturAlert('');
                window.clearTimeout(timerAutoSave);
                try {
                    window.localStorage.removeItem(kunciDraft);
                } catch {
                    /* abaikan */
                }
            });

            sinkronSemuaCombobox();
            segarkanChecklist();
            cekDraftTersimpan();
        })();
    </script>
@endpush
