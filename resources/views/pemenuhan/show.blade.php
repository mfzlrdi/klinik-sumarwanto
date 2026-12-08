@extends('layouts.app')

@section('title', 'Detail Tindak Lanjut')

@section('content')
    <x-page-header judul="Tindak Lanjut {{ $pemenuhanResep->resep->nomor_resep }}" deskripsi="Proses penyerahan obat untuk {{ $pemenuhanResep->resep->kunjungan->pasien->nama_lengkap }}.">
        @if ($pemenuhanResep->status_pemenuhan?->value === 'dirujuk_ke_apotek_luar' && auth()->user()?->can('view', $pemenuhanResep->resep))
            <a href="{{ route('resep.cetak', ['resep' => $pemenuhanResep->resep, 'kembali' => route('pemenuhan.show', $pemenuhanResep)]) }}"
                target="_blank" rel="noopener"
                class="inline-flex items-center gap-1.5 rounded-lg bg-teal-solid px-3.5 py-2 text-[12px] font-semibold text-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:bg-teal-deep">
                <i data-lucide="printer" class="size-4"></i>Cetak Resep
            </a>
        @endif
        <a href="{{ route('pemenuhan.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3.5 py-2 text-[12px] font-semibold text-slate-600 hover:bg-slate-50"><i data-lucide="arrow-left" class="size-4"></i>Kembali</a>
    </x-page-header>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)]">
        <section class="h-fit rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
                <h2 class="text-[13.5px] font-semibold text-slate-800">Status penyerahan</h2>
                <x-status-pemenuhan :status="$pemenuhanResep->status_pemenuhan" />
            </div>

            @can('update', $pemenuhanResep)
                <div class="mt-4 flex flex-wrap gap-2">
                    @if (in_array($pemenuhanResep->status_pemenuhan?->value, ['menunggu'], true))
                        <form method="POST" action="{{ route('pemenuhan.status', $pemenuhanResep) }}">@csrf<input type="hidden" name="status_pemenuhan" value="sedang_diproses"><button class="inline-flex items-center gap-1.5 rounded-lg bg-teal-solid px-3 py-2 text-[11.5px] font-semibold text-white hover:bg-teal-deep"><i data-lucide="play" class="size-3.5"></i>Mulai Proses</button></form>
                    @endif
                    @if ($pemenuhanResep->status_pemenuhan?->value === 'sedang_diproses')
                        <form method="POST" action="{{ route('pemenuhan.status', $pemenuhanResep) }}">@csrf<input type="hidden" name="status_pemenuhan" value="siap_diserahkan"><button class="inline-flex items-center gap-1.5 rounded-lg bg-teal-solid px-3 py-2 text-[11.5px] font-semibold text-white hover:bg-teal-deep"><i data-lucide="package-check" class="size-3.5"></i>Tandai Siap</button></form>
                    @endif
                    @if (in_array($pemenuhanResep->status_pemenuhan?->value, ['menunggu', 'sedang_diproses', 'siap_diserahkan'], true))
                        <form method="POST" action="{{ route('pemenuhan.status', $pemenuhanResep) }}">@csrf<input type="hidden" name="status_pemenuhan" value="dirujuk_ke_apotek_luar"><button class="inline-flex items-center gap-1.5 rounded-lg border border-violet-200 bg-violet-50 px-3 py-2 text-[11.5px] font-semibold text-violet-700 hover:bg-violet-100"><i data-lucide="truck" class="size-3.5"></i>Rujuk Apotek Luar</button></form>
                        <form method="POST" action="{{ route('pemenuhan.status', $pemenuhanResep) }}">@csrf<input type="hidden" name="status_pemenuhan" value="terhambat"><button class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-[11.5px] font-semibold text-rose-800 hover:bg-rose-100"><i data-lucide="triangle-alert" class="size-3.5"></i>Terhambat</button></form>
                    @endif
                    @if ($pemenuhanResep->status_pemenuhan?->value === 'terhambat')
                        <form method="POST" action="{{ route('pemenuhan.status', $pemenuhanResep) }}">@csrf<input type="hidden" name="status_pemenuhan" value="menunggu"><button class="inline-flex items-center gap-1.5 rounded-lg bg-teal-solid px-3 py-2 text-[11.5px] font-semibold text-white hover:bg-teal-deep"><i data-lucide="refresh-cw" class="size-3.5"></i>Buka Kembali</button></form>
                    @endif
                </div>
            @endcan

            <dl class="mt-5 space-y-3 border-t border-slate-100 pt-4 text-[12.5px]">
                <div class="flex justify-between"><dt class="text-slate-600">Pasien</dt><dd class="font-semibold text-slate-700">{{ $pemenuhanResep->resep->kunjungan->pasien->nama_lengkap }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-600">Antrean</dt><dd class="font-semibold text-slate-700">{{ $pemenuhanResep->resep->kunjungan->kodeAntrean() }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-600">Penanggung jawab</dt><dd class="font-semibold text-slate-700">{{ $pemenuhanResep->penanggungJawab?->nama_lengkap ?? '-' }}</dd></div>
            </dl>
        </section>

        <div class="space-y-4">
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
                    <h2 class="text-[13.5px] font-semibold text-slate-800">Rincian obat</h2>
                    <span class="text-[11px] font-medium text-slate-600">{{ $pemenuhanResep->resep->rincianResep->count() }} item diresepkan</span>
                </div>

                @if ($errors->any())
                    <div role="alert" data-penyerahan-server-error class="mx-5 mt-4 flex items-start gap-3 rounded-xl border border-rose-200/90 bg-rose-50/80 px-4 py-3 text-rose-800">
                        <i data-lucide="alert-circle" class="mt-0.5 size-4 shrink-0 text-rose-600"></i>
                        <div class="min-w-0 text-[12px] leading-5">
                            <p class="font-semibold">Penyerahan obat tidak dapat diproses:</p>
                            <ul class="mt-1 list-disc space-y-0.5 pl-4 text-[11.5px] text-rose-700">
                                @foreach (collect($errors->all())->unique() as $pesanError)
                                    <li>{{ $pesanError }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                @if (in_array($pemenuhanResep->status_pemenuhan?->value, ['siap_diserahkan', 'diserahkan_sebagian'], true) && auth()->user()?->can('serahkan', $pemenuhanResep))
                    @php
                        $kekuranganAwal = [];
                        $totalAwalPerObat = [];
                        $obatPerId = [];

                        foreach ($pemenuhanResep->resep->rincianResep as $itemCek) {
                            $sisaItem = max(0, $itemCek->jumlah_diresepkan - $itemCek->totalTerserahkan());
                            $nilaiItem = (int) old('jumlah.'.$itemCek->id_rincian_resep, $sisaItem);

                            if ($nilaiItem <= 0) {
                                continue;
                            }

                            if ($itemCek->id_obat === null || $itemCek->obat === null) {
                                $kekuranganAwal[] = $itemCek->nama_obat_saat_diresepkan.' (tidak terhubung ke katalog)';

                                continue;
                            }

                            $idObatItem = (int) $itemCek->id_obat;
                            $totalAwalPerObat[$idObatItem] = ($totalAwalPerObat[$idObatItem] ?? 0) + $nilaiItem;
                            $obatPerId[$idObatItem] = $itemCek->obat;
                        }

                        foreach ($totalAwalPerObat as $idObatItem => $totalItem) {
                            $masterObat = $obatPerId[$idObatItem];

                            if ($masterObat->stok < $totalItem) {
                                $kekuranganAwal[] = "{$masterObat->namaLengkap()} (diminta: {$totalItem} {$masterObat->satuan_obat}, tersedia: {$masterObat->stok} {$masterObat->satuan_obat})";
                            }
                        }
                    @endphp

                    <div role="alert"
                        data-penyerahan-stok-banner
                        class="{{ $kekuranganAwal !== [] ? 'flex' : 'hidden' }} mx-5 mt-4 items-start gap-3 rounded-xl border border-rose-200/90 bg-rose-50/80 px-4 py-3 text-[12px] leading-5 text-rose-800">
                        <i data-lucide="triangle-alert" class="mt-0.5 size-4 shrink-0 text-rose-600"></i>
                        <div class="min-w-0">
                            <p class="font-semibold">Stok tidak mencukupi untuk penyerahan penuh.</p>
                            <p data-penyerahan-stok-banner-pesan class="mt-0.5 text-[11.5px] text-rose-700">
                                @if ($kekuranganAwal !== [])
                                    {{ implode('; ', $kekuranganAwal) }}. Sesuaikan jumlah yang diserahkan atau pilih status Rujuk Apotek Luar.
                                @endif
                            </p>
                        </div>
                    </div>

                    <form method="POST"
                        action="{{ route('pemenuhan.serahkan', $pemenuhanResep) }}"
                        data-form-penyerahan
                        @if ($kekuranganAwal === []) data-confirm @endif
                        data-confirm-title="Catat penyerahan"
                        data-confirm-message="Jumlah yang dimasukkan akan dicatat sebagai penyerahan obat dan otomatis mengurangi stok di katalog."
                        data-confirm-label="Ya, catat"
                        class="mt-2 border-b border-slate-100">
                        @csrf
                        <ul class="divide-y divide-slate-50">
                            @foreach ($pemenuhanResep->resep->rincianResep as $rincian)
                                @php
                                    $obat = $rincian->obat;
                                    $terserahkan = $rincian->totalTerserahkan();
                                    $sisa = max(0, $rincian->jumlah_diresepkan - $terserahkan);
                                    $satuan = $rincian->satuan_jumlah ?: ($obat?->satuan_obat ?? 'unit');
                                    $nilaiInput = (int) old('jumlah.'.$rincian->id_rincian_resep, $sisa);
                                    $stokTersedia = $obat?->stok ?? 0;
                                    $errItem = $errors->first("jumlah.{$rincian->id_rincian_resep}");
                                    $kurangItem = $sisa > 0 && ($obat === null || $stokTersedia < $nilaiInput);

                                    if ($obat === null) {
                                        $badgeLabel = 'Tidak Ada di Katalog';
                                        $badgeKelas = 'bg-rose-50 text-rose-800 ring-rose-200/80';
                                    } elseif ($stokTersedia <= 0 && $sisa > 0) {
                                        $badgeLabel = 'Habis';
                                        $badgeKelas = 'bg-rose-50 text-rose-800 ring-rose-200/80';
                                    } elseif ($kurangItem) {
                                        $badgeLabel = 'Stok Tidak Cukup';
                                        $badgeKelas = 'bg-rose-50 text-rose-800 ring-rose-200/80';
                                    } else {
                                        $badgeLabel = $obat->labelStatusStok();
                                        $badgeKelas = $obat->kelasBadgeStok();
                                    }
                                @endphp
                                <li data-penyerahan-row class="px-5 py-3.5">
                                    <div class="flex flex-wrap items-center gap-4">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="truncate text-[12.5px] font-semibold text-slate-700">{{ $rincian->nama_obat_saat_diresepkan }}</p>
                                                <span data-penyerahan-badge
                                                    data-default-label="{{ $obat?->labelStatusStok() ?? 'Tidak Ada di Katalog' }}"
                                                    data-default-class="{{ $obat?->kelasBadgeStok() ?? 'bg-rose-50 text-rose-800 ring-rose-200/80' }}"
                                                    class="inline-flex items-center rounded-full px-2 py-0.5 text-[10.5px] font-semibold ring-1 ring-inset {{ $badgeKelas }}">
                                                    {{ $badgeLabel }}
                                                </span>
                                            </div>
                                            <p class="mt-0.5 text-[11px] text-slate-500">
                                                {{ $rincian->dosis ?? '-' }}
                                                · Diminta: <span class="font-semibold text-slate-700 tabular-nums">{{ $sisa }} {{ $satuan }}</span>
                                                <span class="text-slate-600">(terserahkan {{ $terserahkan }}/{{ $rincian->jumlah_diresepkan }})</span>
                                                · Stok tersedia:
                                                <span class="font-semibold tabular-nums {{ $obat === null || $kurangItem || $stokTersedia <= 0 ? 'text-rose-600' : ($obat->statusStok() === 'menipis' ? 'text-amber-700' : 'text-emerald-700') }}">
                                                    {{ $obat ? $stokTersedia.' '.$obat->satuan_obat : 'Tidak ditemukan' }}
                                                </span>
                                            </p>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <input type="number"
                                                name="jumlah[{{ $rincian->id_rincian_resep }}]"
                                                min="0"
                                                max="{{ $sisa }}"
                                                value="{{ $nilaiInput }}"
                                                data-penyerahan-input
                                                data-obat-id="{{ $rincian->id_obat ?? '' }}"
                                                data-obat-nama="{{ $obat?->namaLengkap() ?? $rincian->nama_obat_saat_diresepkan }}"
                                                data-stok="{{ $stokTersedia }}"
                                                data-stok-min="{{ $obat?->stok_minimum ?? 0 }}"
                                                data-stok-ada="{{ $obat ? '1' : '0' }}"
                                                data-sisa="{{ $sisa }}"
                                                data-satuan="{{ $obat?->satuan_obat ?? $satuan }}"
                                                @disabled($sisa === 0)
                                                class="w-20 rounded-lg border {{ $errItem || $kurangItem ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200' }} bg-white px-3 py-2 text-[12.5px] font-medium text-slate-700 tabular-nums focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20"
                                                aria-label="Jumlah diserahkan {{ $rincian->nama_obat_saat_diresepkan }}">
                                            <span class="text-[11px] text-slate-600">{{ $satuan }}</span>
                                        </div>
                                    </div>
                                    <p data-penyerahan-item-error role="alert" class="mt-1.5 text-[11px] font-medium text-rose-600 @unless ($errItem || $kurangItem) hidden @endunless">
                                        @if ($errItem)
                                            {{ $errItem }}
                                        @elseif ($kurangItem)
                                            @if ($obat === null)
                                                Obat tidak lagi terhubung ke katalog stok. Gunakan opsi Rujuk Apotek Luar.
                                            @else
                                                Stok {{ $obat->namaLengkap() }} tidak mencukupi (diminta: {{ $nilaiInput }} {{ $obat->satuan_obat }}, tersedia: {{ $stokTersedia }} {{ $obat->satuan_obat }}).
                                            @endif
                                        @endif
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/60 px-5 py-4">
                            <input type="text" name="catatan_penyerahan" value="{{ old('catatan_penyerahan') }}" placeholder="Catatan penyerahan (opsional)" class="min-w-[200px] flex-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12.5px] text-slate-700 placeholder:text-slate-500 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                            <button type="submit"
                                data-penyerahan-submit
                                @disabled($kekuranganAwal !== [])
                                class="inline-flex items-center gap-1.5 rounded-lg bg-teal-solid px-4 py-2.5 text-[12px] font-semibold text-white shadow-sm transition-colors hover:bg-teal-deep disabled:cursor-not-allowed disabled:opacity-50">
                                <i data-lucide="check" class="size-4"></i>Catat Penyerahan
                            </button>
                        </div>
                    </form>
                @else
                    @php
                        $statusNilai = $pemenuhanResep->status_pemenuhan?->value;
                        $resepSelesaiAtauDirujuk = in_array($statusNilai, ['selesai_diserahkan', 'dirujuk_ke_apotek_luar'], true);
                    @endphp
                    <ul class="divide-y divide-slate-50">
                        @foreach ($pemenuhanResep->resep->rincianResep as $rincian)
                            @php
                                $obat = $rincian->obat;
                                $terserahkan = $rincian->totalTerserahkan();
                                $sisa = max(0, $rincian->jumlah_diresepkan - $terserahkan);
                                $satuan = $rincian->satuan_jumlah ?: ($obat?->satuan_obat ?? 'unit');
                                $kurangTampil = ! $resepSelesaiAtauDirujuk && $sisa > 0 && ($obat === null || $obat->stok < $sisa);

                                if ($obat === null) {
                                    $badgeLabel = 'Tidak Ada di Katalog';
                                    $badgeKelas = 'bg-rose-50 text-rose-800 ring-rose-200/80';
                                } elseif ($kurangTampil) {
                                    $badgeLabel = $obat->stok <= 0 ? 'Habis' : 'Stok Tidak Cukup';
                                    $badgeKelas = 'bg-rose-50 text-rose-800 ring-rose-200/80';
                                } else {
                                    $badgeLabel = $obat->labelStatusStok();
                                    $badgeKelas = $obat->kelasBadgeStok();
                                }
                            @endphp
                            <li class="flex items-center gap-4 px-5 py-3.5">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-violet-50 text-violet-600"><i data-lucide="pill" class="size-4"></i></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="truncate text-[12.5px] font-semibold text-slate-700">{{ $rincian->nama_obat_saat_diresepkan }}</p>
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10.5px] font-semibold ring-1 ring-inset {{ $badgeKelas }}">{{ $badgeLabel }}</span>
                                    </div>
                                    <p class="mt-0.5 text-[11px] text-slate-500">
                                        {{ $rincian->dosis ?? '-' }}
                                        · Diminta: <span class="font-semibold text-slate-700 tabular-nums">{{ $rincian->jumlah_diresepkan }} {{ $satuan }}</span>
                                        @if ($obat)
                                            · Stok tersedia:
                                            <span class="font-semibold tabular-nums {{ $kurangTampil || $obat->stok <= 0 ? 'text-rose-600' : ($obat->statusStok() === 'menipis' ? 'text-amber-700' : 'text-emerald-700') }}">
                                                {{ $obat->stok }} {{ $obat->satuan_obat }}
                                            </span>
                                        @else
                                            · <span class="font-semibold text-rose-600">Tidak ditemukan di katalog</span>
                                        @endif
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            @if ($pemenuhanResep->penyerahan->isNotEmpty())
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-100 px-5 py-4"><h2 class="text-[13.5px] font-semibold text-slate-800">Riwayat penyerahan</h2></div>
                    <ul class="divide-y divide-slate-50">
                        @foreach ($pemenuhanResep->penyerahan as $serah)
                            <li class="flex items-center gap-3 px-5 py-3.5">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600"><i data-lucide="check" class="size-4"></i></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[12.5px] font-semibold text-slate-700">{{ $serah->rincianResep->nama_obat_saat_diresepkan }} - {{ $serah->jumlah_diserahkan }} {{ $serah->rincianResep->satuan_jumlah }}</p>
                                    <p class="mt-0.5 text-[11px] text-slate-600">{{ $serah->penyerah?->nama_lengkap ?? '-' }} · {{ $serah->diserahkan_pada?->translatedFormat('j F Y H:i') }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('[data-form-penyerahan]');
            if (!form) {
                return;
            }

            const semuaInput = Array.from(form.querySelectorAll('[data-penyerahan-input]'));
            const banner = document.querySelector('[data-penyerahan-stok-banner]');
            const bannerPesan = document.querySelector('[data-penyerahan-stok-banner-pesan]');
            const tombolSubmit = form.querySelector('[data-penyerahan-submit]');

            const evaluasi = () => {
                const totalPerObat = new Map();
                let totalSemua = 0;

                semuaInput.forEach((input) => {
                    const nilai = Number.parseInt(input.value || '0', 10);
                    const jumlah = Number.isNaN(nilai) ? 0 : Math.max(0, nilai);
                    totalSemua += jumlah;

                    const idObat = input.dataset.obatId || '';
                    if (idObat && jumlah > 0) {
                        totalPerObat.set(idObat, (totalPerObat.get(idObat) || 0) + jumlah);
                    }
                });

                let adaError = false;
                const daftarMasalah = [];

                semuaInput.forEach((input) => {
                    const baris = input.closest('[data-penyerahan-row]');
                    const errorEl = baris?.querySelector('[data-penyerahan-item-error]');
                    const badgeEl = baris?.querySelector('[data-penyerahan-badge]');
                    const idObat = input.dataset.obatId || '';
                    const nama = input.dataset.obatNama || 'Obat';
                    const stok = Number.parseInt(input.dataset.stok || '0', 10) || 0;
                    const stokAda = input.dataset.stokAda === '1';
                    const sisa = Number.parseInt(input.dataset.sisa || '0', 10) || 0;
                    const satuan = input.dataset.satuan || 'unit';

                    const mentah = (input.value ?? '').trim();
                    const angka = Number(mentah);
                    const jumlah = mentah === '' ? 0 : angka;
                    const totalDimintaObat = idObat ? (totalPerObat.get(idObat) || 0) : jumlah;

                    let pesan = '';

                    if (mentah === '' || !Number.isInteger(angka) || angka < 0) {
                        pesan = 'Jumlah diserahkan harus berupa bilangan bulat minimal 0.';
                    } else if (jumlah > sisa) {
                        pesan = `Jumlah melebihi sisa resep (${sisa} ${satuan}).`;
                    } else if (jumlah > 0 && !stokAda) {
                        pesan = 'Obat tidak lagi terhubung ke katalog stok. Gunakan opsi Rujuk Apotek Luar.';
                    } else if (jumlah > 0 && totalDimintaObat > stok) {
                        pesan = `Stok ${nama} tidak mencukupi (diminta: ${totalDimintaObat} ${satuan}, tersedia: ${stok} ${satuan}).`;
                    }

                    if (pesan) {
                        adaError = true;
                        if (!daftarMasalah.includes(pesan)) {
                            daftarMasalah.push(pesan);
                        }
                    }

                    input.classList.toggle('border-rose-400', Boolean(pesan));
                    input.classList.toggle('ring-2', Boolean(pesan));
                    input.classList.toggle('ring-rose-500/15', Boolean(pesan));
                    input.classList.toggle('border-slate-200', !pesan);

                    if (errorEl) {
                        errorEl.textContent = pesan;
                        errorEl.classList.toggle('hidden', !pesan);
                    }

                    if (badgeEl) {
                        if (jumlah > 0 && stokAda && totalDimintaObat > stok) {
                            badgeEl.textContent = stok <= 0 ? 'Habis' : 'Stok Tidak Cukup';
                            badgeEl.className = 'inline-flex items-center rounded-full px-2 py-0.5 text-[10.5px] font-semibold ring-1 ring-inset bg-rose-50 text-rose-800 ring-rose-200/80';
                        } else {
                            badgeEl.textContent = badgeEl.dataset.defaultLabel || 'Tersedia';
                            badgeEl.className = `inline-flex items-center rounded-full px-2 py-0.5 text-[10.5px] font-semibold ring-1 ring-inset ${badgeEl.dataset.defaultClass || 'bg-emerald-50 text-emerald-800 ring-emerald-200/80'}`;
                        }
                    }
                });

                const kosongSemua = totalSemua <= 0;
                const tidakValid = adaError || kosongSemua;

                if (banner && bannerPesan) {
                    if (adaError) {
                        bannerPesan.textContent = `${daftarMasalah.join(' ')} Sesuaikan jumlah atau pilih status Rujuk Apotek Luar.`;
                        banner.classList.remove('hidden');
                        banner.classList.add('flex');
                    } else {
                        bannerPesan.textContent = '';
                        banner.classList.add('hidden');
                        banner.classList.remove('flex');
                    }
                }

                if (tombolSubmit) {
                    tombolSubmit.disabled = tidakValid;
                }

                if (tidakValid) {
                    form.removeAttribute('data-confirm');
                } else {
                    form.setAttribute('data-confirm', '');
                }

                return !tidakValid;
            };

            semuaInput.forEach((input) => {
                input.addEventListener('input', evaluasi);
                input.addEventListener('change', evaluasi);
            });

            form.addEventListener('submit', (event) => {
                if (!evaluasi()) {
                    event.preventDefault();
                    return;
                }

                if (form.dataset.confirmed === 'true' && tombolSubmit) {
                    tombolSubmit.disabled = true;
                }
            });

            evaluasi();
        })();
    </script>
@endpush
