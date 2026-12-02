@php
    $indeks = $indeks ?? null;
    $errObat = $indeks !== null ? $errors->first("rincian.{$indeks}.id_obat") : null;
    $errLama = $indeks !== null ? $errors->first("rincian.{$indeks}.lama_penggunaan_hari") : null;
    $errJumlah = $indeks !== null ? $errors->first("rincian.{$indeks}.jumlah_diresepkan") : null;
    $obatTerpilihObj = $rincian?->id_obat ? $obat->firstWhere('id_obat', $rincian->id_obat) : null;
    $labelObatTerpilih = $obatTerpilihObj?->namaLengkap() ?? '';
@endphp

<div data-repeater-row class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm">
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0 flex-1">
            <div class="mb-1 flex items-center justify-between gap-2">
                <label class="block text-[11px] font-semibold text-slate-600">Obat <span class="text-rose-500">*</span></label>
                <div class="flex items-center gap-1.5">
                    <span data-resep-stok-pill class="hidden items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ring-inset"></span>
                    <span class="text-[10px] font-medium text-slate-400">Wajib dipilih</span>
                </div>
            </div>

            <div data-obat-combobox class="relative">
                <select data-repeater-field="id_obat"
                    hidden
                    tabindex="-1"
                    aria-hidden="true"
                    class="hidden">
                    <x-pilihan-obat :obat="$obat" :terpilih="$rincian?->id_obat" />
                </select>

                <button type="button"
                    data-obat-trigger
                    aria-haspopup="listbox"
                    aria-expanded="false"
                    @if ($errObat) aria-invalid="true" @endif
                    class="flex w-full items-center justify-between gap-2 rounded-lg border {{ $errObat ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3 py-2 text-left text-[12px] transition-colors hover:border-slate-300 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                    <span data-obat-label class="truncate {{ $labelObatTerpilih !== '' ? 'font-medium text-slate-700' : 'text-slate-400' }}">
                        {{ $labelObatTerpilih !== '' ? $labelObatTerpilih : '- Pilih obat -' }}
                    </span>
                    <i data-lucide="chevron-down" data-obat-ikon class="size-4 shrink-0 text-slate-400 transition-transform duration-150"></i>
                </button>

                <div data-obat-panel
                    class="absolute left-0 right-0 top-[calc(100%+6px)] z-30 hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_14px_36px_rgba(15,40,35,.15)]">
                    <div class="border-b border-slate-100 bg-slate-50/70 p-2">
                        <div class="relative">
                            <i data-lucide="search" class="pointer-events-none absolute left-2.5 top-1/2 size-3.5 -translate-y-1/2 text-slate-400"></i>
                            <input type="search"
                                data-obat-cari
                                autocomplete="off"
                                placeholder="Cari nama, dosis, atau sediaan obat…"
                                class="w-full rounded-lg border border-slate-200 bg-white py-1.5 pl-8 pr-7 text-[12px] text-slate-700 placeholder:text-slate-400 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                            <button type="button"
                                data-obat-cari-bersih
                                class="hidden absolute right-2 top-1/2 -translate-y-1/2 rounded p-0.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600"
                                title="Bersihkan pencarian"
                                aria-label="Bersihkan pencarian">
                                <i data-lucide="x" class="size-3"></i>
                            </button>
                        </div>
                    </div>
                    <div data-obat-opsi role="listbox" class="dashboard-scrollbar max-h-[240px] overflow-y-auto py-1"></div>
                    <p data-obat-kosong class="hidden px-3 py-5 text-center text-[11.5px] text-slate-400">Obat tidak ditemukan.</p>
                </div>
            </div>

            <p data-resep-error="id_obat" role="alert" class="mt-1 text-[10.5px] font-medium text-rose-600 @unless ($errObat) hidden @endunless">{{ $errObat }}</p>
        </div>
        <button type="button" data-repeater-hapus class="mt-6 flex size-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-500" title="Hapus obat"><i data-lucide="trash-2" class="size-4"></i></button>
    </div>

    <div class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-3">
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Dosis</label>
            <input type="text" maxlength="80" data-repeater-field="dosis" value="{{ $rincian?->dosis }}" placeholder="1 x 500 mg" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[12px] text-slate-700 placeholder:text-slate-400 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
            <p class="mt-1 text-[10px] text-slate-400">Mis. 1 tablet / 5 ml</p>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Frekuensi</label>
            <input type="text" maxlength="120" data-repeater-field="frekuensi_pemberian" value="{{ $rincian?->frekuensi_pemberian }}" placeholder="3x sehari" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[12px] text-slate-700 placeholder:text-slate-400 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
            <p class="mt-1 text-[10px] text-slate-400">Mis. 3x sehari</p>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Cara</label>
            <input type="text" maxlength="120" data-repeater-field="cara_pemberian" value="{{ $rincian?->cara_pemberian }}" placeholder="diminum" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[12px] text-slate-700 placeholder:text-slate-400 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
            <p class="mt-1 text-[10px] text-slate-400">Mis. oral / oles</p>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Lama (hari)</label>
            <input type="number" min="1" step="1" inputmode="numeric" data-repeater-field="lama_penggunaan_hari" value="{{ $rincian?->lama_penggunaan_hari }}" placeholder="5"
                @if ($errLama) aria-invalid="true" @endif
                class="w-full rounded-lg border {{ $errLama ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-2.5 py-1.5 text-[12px] text-slate-700 placeholder:text-slate-400 tabular-nums transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
            <p class="mt-1 text-[10px] text-slate-400">Opsional · min. 1 hari</p>
            <p data-resep-error="lama_penggunaan_hari" role="alert" class="mt-0.5 text-[10.5px] font-medium text-rose-600 @unless ($errLama) hidden @endunless">{{ $errLama }}</p>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Jumlah <span class="text-rose-500">*</span></label>
            <input type="number" min="1" step="1" inputmode="numeric" data-repeater-field="jumlah_diresepkan" value="{{ $rincian?->jumlah_diresepkan ?? 1 }}"
                @if ($errJumlah) aria-invalid="true" @endif
                class="w-full rounded-lg border {{ $errJumlah ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-2.5 py-1.5 text-[12px] text-slate-700 tabular-nums transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
            <p class="mt-1 text-[10px] text-slate-400">Wajib · minimal 1</p>
            <p data-resep-error="jumlah_diresepkan" role="alert" class="mt-0.5 text-[10.5px] font-medium text-rose-600 @unless ($errJumlah) hidden @endunless">{{ $errJumlah }}</p>
            <p data-resep-stok-warning role="status" class="mt-0.5 hidden text-[10.5px] font-medium leading-4 text-amber-700"></p>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Satuan</label>
            <input type="text" maxlength="30" data-repeater-field="satuan_jumlah" value="{{ $rincian?->satuan_jumlah }}" placeholder="tablet / kapsul / botol" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[12px] text-slate-700 placeholder:text-slate-400 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
            <p class="mt-1 text-[10px] text-slate-400">Otomatis dari katalog</p>
        </div>
    </div>

    <div class="mt-2.5">
        <label class="mb-1 block text-[11px] font-semibold text-slate-600">Petunjuk penggunaan</label>
        <input type="text" maxlength="500" data-repeater-field="petunjuk_penggunaan" value="{{ $rincian?->petunjuk_penggunaan }}" placeholder="Contoh: diminum setelah makan" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[12px] text-slate-700 placeholder:text-slate-400 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
    </div>
</div>
