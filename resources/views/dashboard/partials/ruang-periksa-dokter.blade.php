@php
    $statusRuangPeriksa = $statusRuangPeriksa ?? ($ruangPeriksa?->status_kunjungan?->value ?? 'kosong');

    $formatDurasi = static function (?\Carbon\CarbonInterface $mulai): ?string {
        if ($mulai === null) {
            return null;
        }

        $menit = max(0, (int) floor($mulai->diffInMinutes(now(), false)));

        if ($menit < 1) {
            return 'Baru saja';
        }

        if ($menit < 60) {
            return $menit.' mnt';
        }

        $jam = intdiv($menit, 60);
        $sisa = $menit % 60;

        return $sisa > 0 ? "{$jam} jam {$sisa} mnt" : "{$jam} jam";
    };

    $pasienAktif = $ruangPeriksa?->pasien;
    $namaDokterRuang = $ruangPeriksa?->dokter?->pengguna?->nama_lengkap ?? 'dr. Sumarwanto';
    $noRmAktif = $pasienAktif?->nomor_rekam_medis;
    $metaKlinis = array_values(array_filter([
        $pasienAktif?->jenis_kelamin?->label(),
        $pasienAktif?->usia() !== null ? $pasienAktif->usia().' th' : null,
    ]));

    $durasiTunggu = $ruangPeriksa ? $formatDurasi($ruangPeriksa->dibuat_pada) : null;
    $waktuDipanggil = $ruangPeriksa ? ($ruangPeriksa->dipanggil_pada ?? $ruangPeriksa->diperbarui_pada) : null;
    $waktuMulai = $ruangPeriksa ? ($ruangPeriksa->mulai_konsultasi_pada ?? $ruangPeriksa->diperbarui_pada) : null;
    $durasiKonsultasi = $formatDurasi($waktuMulai);
@endphp

<div data-widget-ruang-periksa class="mt-6 grid grid-cols-1 items-stretch gap-5 lg:grid-cols-12">
    {{-- Panel Kiri: Ruang Periksa --}}
    <section data-ruang-periksa-panel data-state="{{ $statusRuangPeriksa }}"
        class="dashboard-widget-card flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white lg:col-span-7">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <div class="flex min-w-0 items-center gap-3">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-teal-soft text-teal-solid">
                    <i data-lucide="stethoscope" class="size-4"></i>
                </span>
                <div class="min-w-0">
                    <h2 class="text-[13.5px] font-semibold leading-tight text-slate-800">Ruang Periksa</h2>
                    <p class="mt-0.5 truncate text-[11px] text-slate-400">Pasien prioritas untuk layanan konsultasi hari ini.</p>
                </div>
            </div>
            <a href="{{ route('kunjungan.index') }}"
                class="inline-flex shrink-0 items-center gap-1 text-[11.5px] font-semibold text-teal-700 transition-colors hover:text-teal-deep hover:underline">
                Antrean lengkap <i data-lucide="arrow-right" class="size-3.5"></i>
            </a>
        </div>

        @if ($statusRuangPeriksa === 'menunggu' && $ruangPeriksa !== null)
            <div class="ruang-periksa-body flex flex-1 flex-col justify-between">
                <div class="flex flex-1 items-center px-5 py-6">
                    <div class="flex w-full flex-col items-start gap-5 sm:flex-row sm:items-center">
                        <div class="flex h-[96px] w-[108px] shrink-0 flex-col items-center justify-center rounded-2xl border-2 border-dashed border-teal-400/80 bg-teal-50/40 text-teal-800">
                            <span class="font-mono text-[22px] font-bold leading-none tracking-tight tabular-nums">{{ $ruangPeriksa->kodeAntrean() }}</span>
                            <span class="mt-1.5 text-[10px] font-semibold text-teal-700/80">Siap dipanggil</span>
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="text-[10.5px] font-semibold uppercase tracking-[.1em] text-teal-700">Pasien Berikutnya</p>
                            <a href="{{ route('kunjungan.show', $ruangPeriksa) }}"
                                class="mt-1 block truncate text-[17.5px] font-bold leading-snug tracking-[-.02em] text-slate-900 transition-colors hover:text-teal-700">
                                {{ $pasienAktif->nama_lengkap }}
                            </a>
                            <p class="mt-1 flex flex-wrap items-center gap-x-1.5 text-[11.5px] text-slate-500 tabular-nums">
                                <span>Terdaftar {{ $ruangPeriksa->dibuat_pada?->format('H:i') ?? '-' }} WIB</span>
                                @if ($durasiTunggu !== null)
                                    <span aria-hidden="true">·</span>
                                    <span>Menunggu {{ $durasiTunggu }}</span>
                                @endif
                            </p>
                            @if ($ruangPeriksa->keluhan_awal)
                                <p class="mt-2.5 line-clamp-2 text-[12px] leading-relaxed text-slate-600">
                                    <span class="font-semibold text-slate-700">Keluhan awal:</span> {{ $ruangPeriksa->keluhan_awal }}
                                </p>
                            @else
                                <p class="mt-2.5 text-[12px] text-slate-400">Tidak ada keluhan awal tercatat.</p>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/50 px-5 py-3.5">
                    <a href="{{ route('kunjungan.show', $ruangPeriksa) }}"
                        class="text-[11.5px] font-medium text-slate-500 transition-colors hover:text-teal-700 hover:underline">
                        Lihat detail kunjungan
                    </a>
                    @can('panggil', $ruangPeriksa)
                        <button type="button"
                            data-panggil-antrean
                            data-mode="panggil"
                            data-url="{{ route('kunjungan.panggil', $ruangPeriksa) }}"
                            data-dokter="{{ $namaDokterRuang }}"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-teal-solid px-4 py-2.5 text-[12px] font-semibold text-white shadow-xs transition-colors hover:bg-teal-deep active:scale-[.99] disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto">
                            <i data-lucide="volume-2" data-btn-ikon class="size-4 shrink-0"></i>
                            <span data-btn-teks>Panggil Pasien Berikutnya</span>
                        </button>
                    @endcan
                </div>
            </div>
        @elseif ($statusRuangPeriksa === 'dipanggil' && $ruangPeriksa !== null)
            <div class="ruang-periksa-body flex flex-1 flex-col justify-between">
                <div class="flex flex-1 items-center px-5 py-5">
                    <div class="flex w-full flex-col items-start gap-5 sm:flex-row sm:items-start">
                        <div class="flex h-[96px] w-[108px] shrink-0 flex-col items-center justify-center rounded-2xl bg-teal-solid text-white shadow-xs">
                            <span class="font-mono text-[22px] font-bold leading-none tracking-tight tabular-nums">{{ $ruangPeriksa->kodeAntrean() }}</span>
                            <span class="mt-1.5 text-[10px] font-medium text-teal-100/90">Dipanggil</span>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-2.5 py-0.5 text-[10.5px] font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200/80">
                                    <span class="size-1.5 rounded-full bg-indigo-500" aria-hidden="true"></span>
                                    <i data-lucide="volume-2" class="size-3.5 shrink-0" aria-hidden="true"></i>
                                    Dipanggil
                                </span>
                                <span data-waktu-dipanggil class="text-[11px] text-slate-400 tabular-nums">
                                    Dipanggil {{ $waktuDipanggil?->format('H:i') ?? '-' }} WIB
                                </span>
                            </div>

                            <a href="{{ route('kunjungan.show', $ruangPeriksa) }}"
                                class="mt-1.5 block truncate text-[17.5px] font-bold leading-snug tracking-[-.02em] text-slate-900 transition-colors hover:text-teal-700">
                                {{ $pasienAktif->nama_lengkap }}
                            </a>

                            @if ($noRmAktif || count($metaKlinis))
                                <p class="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-[11.5px] text-slate-500 tabular-nums">
                                    @if ($noRmAktif)
                                        <span class="font-mono text-[11px] font-medium text-slate-600">{{ $noRmAktif }}</span>
                                    @endif
                                    @foreach ($metaKlinis as $bagian)
                                        @if ($noRmAktif || ! $loop->first)
                                            <span aria-hidden="true">·</span>
                                        @endif
                                        <span>{{ $bagian }}</span>
                                    @endforeach
                                </p>
                            @endif

                            <div class="mt-3 rounded-xl border border-slate-200/70 bg-slate-50 px-3.5 py-2.5">
                                <p class="line-clamp-2 text-[12px] leading-relaxed text-slate-600">
                                    <span class="font-semibold text-slate-700">Keluhan awal:</span> {{ $ruangPeriksa->keluhan_awal ?: 'Tidak ada keluhan awal tercatat.' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2.5 border-t border-slate-100 bg-slate-50/50 px-5 py-3.5">
                    <div class="flex flex-wrap items-center gap-2">
                        @can('mulaiKonsultasi', $ruangPeriksa)
                            <form method="POST" action="{{ route('kunjungan.mulai-konsultasi', $ruangPeriksa) }}" data-aksi-ruang-periksa>
                                @csrf
                                <input type="hidden" name="lanjut" value="1">
                                <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-teal-solid px-3.5 py-2 text-[12px] font-semibold text-white shadow-xs transition-colors hover:bg-teal-deep active:scale-[.99] disabled:cursor-not-allowed disabled:opacity-60">
                                    <i data-lucide="play" class="size-3.5 shrink-0"></i>
                                    <span data-btn-teks>Mulai Konsultasi</span>
                                </button>
                            </form>
                        @endcan

                        @can('panggilUlang', $ruangPeriksa)
                            <button type="button"
                                data-panggil-antrean
                                data-mode="panggil-ulang"
                                data-url="{{ route('kunjungan.panggil-ulang', $ruangPeriksa) }}"
                                data-dokter="{{ $namaDokterRuang }}"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[12px] font-semibold text-slate-700 transition-colors hover:bg-slate-50 active:scale-[.99] disabled:cursor-not-allowed disabled:opacity-60">
                                <i data-lucide="megaphone" data-btn-ikon class="size-3.5 shrink-0"></i>
                                <span data-btn-teks>Panggil Ulang</span>
                            </button>
                        @endcan

                        @can('kembalikan', $ruangPeriksa)
                            <form method="POST" action="{{ route('kunjungan.kembalikan', $ruangPeriksa) }}" data-aksi-ruang-periksa>
                                @csrf
                                <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[12px] font-semibold text-slate-600 transition-colors hover:bg-slate-50 active:scale-[.99] disabled:cursor-not-allowed disabled:opacity-60">
                                    <i data-lucide="undo-2" class="size-3.5 shrink-0"></i>
                                    <span data-btn-teks>Kembalikan</span>
                                </button>
                            </form>
                        @endcan
                    </div>

                    @can('batalkan', $ruangPeriksa)
                        <form method="POST" action="{{ route('kunjungan.batalkan', $ruangPeriksa) }}"
                            data-confirm
                            data-confirm-title="Batalkan antrean {{ $ruangPeriksa->kodeAntrean() }}"
                            data-confirm-message="Antrean atas nama {{ $pasienAktif->nama_lengkap }} akan dibatalkan dan tidak dapat dikembalikan. Lanjutkan?"
                            data-confirm-label="Ya, batalkan"
                            data-aksi-ruang-periksa>
                            @csrf
                            <input type="hidden" name="alasan_pembatalan" value="Dibatalkan oleh dokter dari ruang periksa.">
                            <button type="submit"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-white px-3 py-2 text-[12px] font-semibold text-rose-600 transition-colors hover:border-rose-300 hover:bg-rose-50 active:scale-[.99] disabled:cursor-not-allowed disabled:opacity-60">
                                <i data-lucide="x" class="size-3.5 shrink-0"></i>
                                <span data-btn-teks>Batalkan</span>
                            </button>
                        </form>
                    @endcan
                </div>
            </div>
        @elseif ($statusRuangPeriksa === 'sedang_konsultasi' && $ruangPeriksa !== null)
            <div class="ruang-periksa-body flex flex-1 flex-col justify-between">
                <div class="flex flex-1 items-center px-5 py-5">
                    <div class="flex w-full flex-col items-start gap-5 sm:flex-row sm:items-start">
                        <div class="flex h-[96px] w-[108px] shrink-0 flex-col items-center justify-center rounded-2xl bg-emerald-700 text-white shadow-xs">
                            <span class="font-mono text-[22px] font-bold leading-none tracking-tight tabular-nums">{{ $ruangPeriksa->kodeAntrean() }}</span>
                            <span class="mt-1.5 text-[10px] font-medium text-emerald-100/90">Konsultasi</span>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10.5px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200/80">
                                    <span class="size-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                    <i data-lucide="stethoscope" class="size-3.5 shrink-0" aria-hidden="true"></i>
                                    Sedang Konsultasi
                                </span>
                                <span class="text-[11px] text-slate-400 tabular-nums">
                                    Mulai {{ $waktuMulai?->format('H:i') ?? '-' }} WIB
                                    @if ($durasiKonsultasi !== null)
                                        · {{ $durasiKonsultasi }}
                                    @endif
                                </span>
                            </div>

                            <a href="{{ route('pemeriksaan.show', $ruangPeriksa) }}"
                                class="mt-1.5 block truncate text-[17.5px] font-bold leading-snug tracking-[-.02em] text-slate-900 transition-colors hover:text-teal-700">
                                {{ $pasienAktif->nama_lengkap }}
                            </a>

                            @if ($noRmAktif || count($metaKlinis))
                                <p class="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-[11.5px] text-slate-500 tabular-nums">
                                    @if ($noRmAktif)
                                        <span class="font-mono text-[11px] font-medium text-slate-600">{{ $noRmAktif }}</span>
                                    @endif
                                    @foreach ($metaKlinis as $bagian)
                                        @if ($noRmAktif || ! $loop->first)
                                            <span aria-hidden="true">·</span>
                                        @endif
                                        <span>{{ $bagian }}</span>
                                    @endforeach
                                </p>
                            @endif

                            <div class="mt-3 rounded-xl border border-slate-200/70 bg-slate-50 px-3.5 py-2.5">
                                <p class="line-clamp-2 text-[12px] leading-relaxed text-slate-600">
                                    <span class="font-semibold text-slate-700">Keluhan awal:</span> {{ $ruangPeriksa->keluhan_awal ?: 'Tidak ada keluhan awal tercatat.' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/50 px-5 py-3.5">
                    <a href="{{ route('kunjungan.show', $ruangPeriksa) }}"
                        class="text-[11.5px] font-medium text-slate-500 transition-colors hover:text-teal-700 hover:underline">
                        Lihat detail kunjungan
                    </a>
                    <a href="{{ route('pemeriksaan.show', $ruangPeriksa) }}"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-teal-solid px-4 py-2.5 text-[12px] font-semibold text-white shadow-xs transition-colors hover:bg-teal-deep active:scale-[.99] sm:w-auto">
                        <i data-lucide="stethoscope" class="size-4 shrink-0"></i>
                        <span>Lanjutkan Pemeriksaan</span>
                        <i data-lucide="arrow-right" class="size-3.5 shrink-0"></i>
                    </a>
                </div>
            </div>
        @else
            <div class="ruang-periksa-body flex flex-1 flex-col items-center justify-center px-6 py-10 text-center">
                <span class="flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                    <i data-lucide="stethoscope" class="size-6"></i>
                </span>
                <p class="mt-3.5 text-[13.5px] font-semibold text-slate-700">Tidak ada antrean aktif</p>
                <p class="mt-1 max-w-[30ch] text-[12px] leading-relaxed text-slate-400">Belum ada pasien yang menunggu konsultasi hari ini.</p>
                <a href="{{ route('kunjungan.index') }}"
                    class="mt-4 inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-600 transition-colors hover:border-teal-300 hover:text-teal-700">
                    Semua kunjungan <i data-lucide="arrow-right" class="size-3.5"></i>
                </a>
            </div>
        @endif
    </section>

    {{-- Panel Kanan: Menunggu giliran --}}
    <section data-menunggu-giliran-panel
        class="dashboard-widget-card flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white lg:col-span-5">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <div class="min-w-0">
                <h2 class="text-[13.5px] font-semibold leading-tight text-slate-800">Menunggu giliran</h2>
                <p class="mt-0.5 truncate text-[11px] text-slate-400">Urutan pasien berikutnya yang menunggu dipanggil.</p>
            </div>
            <span data-jumlah-menunggu
                class="inline-flex shrink-0 items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600 tabular-nums">
                {{ $menungguGiliran->count() }} antrean
            </span>
        </div>

        @if ($menungguGiliran->isEmpty())
            <div class="flex flex-1 flex-col items-center justify-center px-6 py-10 text-center">
                <span class="flex size-10 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                    <i data-lucide="clock" class="size-5"></i>
                </span>
                <p class="mt-3 text-[12.5px] font-semibold text-slate-600">Tidak ada antrean menunggu lagi.</p>
                <p class="mt-1 text-[11px] text-slate-400">Daftar akan terisi saat pasien baru didaftarkan.</p>
            </div>
        @else
            <ul class="dashboard-scrollbar max-h-[260px] flex-1 divide-y divide-slate-100 overflow-y-auto">
                @foreach ($menungguGiliran as $item)
                    @php
                        $adalahBerikutnya = $statusRuangPeriksa === 'menunggu' && $ruangPeriksa?->is($item);
                    @endphp
                    <li>
                        <a href="{{ route('kunjungan.show', $item) }}"
                            class="group flex items-center gap-3 px-5 py-3 transition-colors hover:bg-slate-50/70 {{ $adalahBerikutnya ? 'bg-teal-50/35' : '' }}">
                            <span class="w-[54px] shrink-0 font-mono text-[12.5px] font-semibold tabular-nums text-teal-700">{{ $item->kodeAntrean() }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center gap-2">
                                    <span class="truncate text-[13px] font-medium text-slate-800 transition-colors group-hover:text-teal-700">{{ $item->pasien->nama_lengkap }}</span>
                                    @if ($adalahBerikutnya)
                                        <span class="inline-flex shrink-0 items-center rounded-full bg-teal-soft px-2 py-0.5 text-[10px] font-semibold text-teal-solid">Berikutnya</span>
                                    @endif
                                </span>
                                @if ($item->keluhan_awal)
                                    <span class="mt-0.5 block truncate text-[11px] text-slate-500">{{ $item->keluhan_awal }}</span>
                                @endif
                            </span>
                            <span class="shrink-0 text-[11.5px] text-slate-400 tabular-nums">{{ $item->dibuat_pada?->format('H.i') ?? '-' }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
