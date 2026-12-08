@php
    $logoIkon = $pengaturanSistem['logo_ikon'] ?? 'activity';
    $logoNama = $pengaturanSistem['logo_nama'] ?? 'Praktik Dokter';
    $logoSubjudul = $pengaturanSistem['logo_subjudul'] ?? 'dr. Sumarwanto';

    // Teks berjalan layar panggilan diatur manual di sini agar tidak lagi lewat halaman pengaturan.
    $teksBerjalan =
        'Selamat datang di Praktik Dokter Umum dr. Sumarwanto. Mohon menunggu hingga nomor antrean Anda dipanggil. Siapkan kartu identitas & keluhan Anda.';

    $kolomAntrean = [
        [
            'kunci' => 'menunggu',
            'judul' => 'Menunggu',
            'ikon' => 'hourglass',
            'garisAtas' => 'border-t-amber-400',
            'ikonWarna' => 'bg-amber-50 text-amber-600 ring-amber-200/70',
            'jumlahWarna' => 'bg-amber-50 text-amber-800 ring-amber-200/80',
        ],
        [
            'kunci' => 'dipanggil',
            'judul' => 'Dipanggil',
            'ikon' => 'phone-call',
            'garisAtas' => 'border-t-blue-500',
            'ikonWarna' => 'bg-blue-50 text-blue-600 ring-blue-200/70',
            'jumlahWarna' => 'bg-blue-50 text-blue-800 ring-blue-200/80',
        ],
        [
            'kunci' => 'konsultasi',
            'judul' => 'Sedang Dilayani',
            'ikon' => 'stethoscope',
            'garisAtas' => 'border-t-teal-solid',
            'ikonWarna' => 'bg-teal-50 text-teal-700 ring-teal-200/70',
            'jumlahWarna' => 'bg-teal-50 text-teal-800 ring-teal-200/80',
        ],
        [
            'kunci' => 'selesai',
            'judul' => 'Selesai',
            'ikon' => 'check-circle-2',
            'garisAtas' => 'border-t-emerald-500/70',
            'ikonWarna' => 'bg-slate-100 text-slate-600 ring-slate-200/80',
            'jumlahWarna' => 'bg-slate-100 text-slate-700 ring-slate-200/80',
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0d5c56">
    <title>Monitor Antrean · {{ $logoNama }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400..800&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-optical-sizing: auto;
            font-feature-settings: 'cv02', 'cv03', 'cv04', 'cv11';
        }

        body {
            background: #eef4f3;
        }

        /* Animasi composite-only (transform & opacity) agar konsisten 60fps di TV/kiosk */
        @keyframes monitor-pulse-dot {

            0%,
            100% {
                opacity: 0.45;
                transform: scale(0.92);
            }

            50% {
                opacity: 1;
                transform: scale(1.18);
            }
        }

        .monitor-pulse-dot {
            animation: monitor-pulse-dot 1.9s cubic-bezier(0.4, 0, 0.2, 1) infinite;
        }

        @keyframes monitor-spotlight-halo {

            0%,
            100% {
                opacity: 0.2;
                transform: scale(0.98);
            }

            50% {
                opacity: 0.45;
                transform: scale(1.03);
            }
        }

        .monitor-spotlight-halo {
            animation: monitor-spotlight-halo 2.8s ease-in-out infinite;
        }

        @keyframes monitor-rise {
            from {
                opacity: 0;
                transform: translate3d(0, 8px, 0);
            }

            to {
                opacity: 1;
                transform: translate3d(0, 0, 0);
            }
        }

        .monitor-rise {
            animation: monitor-rise 0.4s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        [data-monitor-daftar]>[data-monitor-item] {
            animation: monitor-rise 0.28s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        @keyframes monitor-pop {
            from {
                opacity: 0;
                transform: scale(0.985);
            }

            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .monitor-pop {
            animation: monitor-pop 0.45s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        @keyframes monitor-marquee {
            from {
                transform: translate3d(0, 0, 0);
            }

            to {
                transform: translate3d(-50%, 0, 0);
            }
        }

        .monitor-ticker {
            animation: monitor-marquee 38s linear infinite;
            will-change: transform;
        }

        .monitor-marquee-mask {
            -webkit-mask-image: linear-gradient(90deg, transparent 0%, #000 4%, #000 96%, transparent 100%);
            mask-image: linear-gradient(90deg, transparent 0%, #000 4%, #000 96%, transparent 100%);
        }

        @media (prefers-reduced-motion: reduce) {

            .monitor-pulse-dot,
            .monitor-spotlight-halo,
            .monitor-rise,
            .monitor-pop,
            .monitor-ticker,
            [data-monitor-daftar]>[data-monitor-item] {
                animation: none !important;
            }
        }
    </style>
</head>

<body class="min-h-screen bg-[#eef4f3] text-slate-800 antialiased lg:h-screen lg:overflow-hidden" data-monitor-antrean
    data-url="{{ route('antrean.monitor.data') }}">

    <div class="flex min-h-screen flex-col lg:h-screen lg:overflow-hidden">
        {{-- ZONA 1: TOP HEADER BAR --}}
        <header class="shrink-0 border-b border-slate-200/80 bg-white/95 backdrop-blur-md">
            <div
                class="mx-auto flex w-full max-w-[1920px] flex-wrap items-center justify-between gap-4 px-5 py-3 sm:px-7 lg:px-8 xl:px-10 xl:py-3.5">
                <div class="flex min-w-0 items-center gap-3.5 xl:gap-4">
                    <span
                        class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-teal-solid text-white shadow-[0_10px_24px_-10px_rgba(13,92,86,.6)] xl:size-13">
                        <x-logo-ikon :ikon="$logoIkon" kelas="size-6 xl:size-7" />
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-[11px] font-bold uppercase tracking-[.22em] text-teal-700 xl:text-xs">
                            {{ $logoSubjudul }}
                        </p>
                        <h1
                            class="truncate font-heading text-xl font-bold leading-tight tracking-[-0.02em] text-slate-900 sm:text-2xl xl:text-[26px]">
                            {{ $logoNama }}
                        </h1>
                    </div>
                </div>

                <div class="flex items-center gap-4 sm:gap-5 xl:gap-6">
                    <div class="text-right">
                        <p data-monitor-jam
                            class="font-heading text-2xl font-bold leading-none tracking-[-0.03em] text-slate-900 tabular-nums sm:text-3xl xl:text-[34px]">
                            --:--:--
                        </p>
                        <p data-monitor-tanggal class="mt-1 text-xs font-medium text-slate-500 xl:text-[13px]">-</p>
                    </div>

                    <span class="hidden h-9 w-px bg-slate-200/90 sm:block" aria-hidden="true"></span>

                    <div class="flex items-center gap-2">
                        <button type="button" data-monitor-aktifkan
                            class="inline-flex h-11 items-center gap-2 rounded-xl bg-teal-solid px-4 text-sm font-semibold text-white shadow-sm transition-colors duration-150 hover:bg-teal-deep active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 xl:h-11 xl:px-5">
                            <i data-lucide="volume-2" class="size-[18px] shrink-0"></i>
                            <span data-monitor-aktifkan-label>Aktifkan Suara</span>
                        </button>
                        <button type="button" data-monitor-fullscreen
                            class="flex size-11 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-xs transition-colors duration-150 hover:border-teal-200 hover:bg-teal-50/50 hover:text-teal-700 active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600"
                            title="Layar penuh" aria-label="Layar penuh">
                            <i data-lucide="maximize" class="size-5"></i>
                        </button>
                    </div>
                </div>
            </div>
        </header>

        {{-- KONTEN UTAMA: HERO SPOTLIGHT + 4-COLUMN BOARD --}}
        <main
            class="mx-auto flex w-full max-w-[1920px] flex-1 flex-col gap-4 px-5 py-4 sm:px-7 lg:min-h-0 lg:gap-4 lg:px-8 lg:py-4 xl:gap-5 xl:px-10 xl:py-5">
            {{-- ZONA 2: HERO SPOTLIGHT AREA (~38–40% tinggi layar pada TV/Desktop) --}}
            <section aria-label="Antrean sedang dipanggil"
                class="monitor-pop relative flex shrink-0 flex-col justify-center overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-[0_22px_54px_-34px_rgba(13,92,86,.32)] lg:h-[38vh] lg:min-h-[250px] lg:max-h-[410px]">

                {{-- Garis aksen identitas klinik di sisi atas kartu spotlight --}}
                <div class="pointer-events-none absolute inset-x-0 top-0 z-20 h-1 bg-gradient-to-r from-teal-solid via-emerald-500 to-teal-solid"
                    aria-hidden="true"></div>

                {{-- STATE KOSONG: Belum ada antrean yang dipanggil --}}
                <div data-monitor-kosong
                    class="relative z-10 flex h-full w-full flex-col items-center justify-center px-6 py-10 text-center lg:py-6">
                    <div class="pointer-events-none absolute -right-24 -top-24 size-72 rounded-full bg-teal-soft/70"
                        aria-hidden="true"></div>
                    <div class="pointer-events-none absolute -bottom-28 -left-24 size-80 rounded-full bg-teal-soft/55"
                        aria-hidden="true"></div>

                    <div class="relative z-10 flex flex-col items-center">
                        <div class="rounded-3xl bg-teal-soft/80 p-3 ring-1 ring-teal-200/50">
                            <span
                                class="flex size-14 items-center justify-center rounded-2xl bg-white text-teal-solid shadow-xs ring-1 ring-teal-100 xl:size-16">
                                <i data-lucide="phone-off" class="size-7 xl:size-8"></i>
                            </span>
                        </div>

                        <h2
                            class="mt-4 font-heading text-2xl font-bold tracking-[-0.02em] text-slate-800 sm:text-3xl xl:text-[36px]">
                            Belum ada antrean yang dipanggil
                        </h2>
                        <p class="mt-1.5 text-sm font-medium text-slate-500 sm:text-base xl:text-lg">
                            Antrean yang dipanggil akan tampil di sini.
                        </p>

                        <div
                            class="mt-4 inline-flex items-center gap-2 rounded-full border border-slate-200/80 bg-slate-50/90 px-4 py-1.5 text-xs font-semibold text-slate-600 xl:text-[13px]">
                            <span class="monitor-pulse-dot size-2 rounded-full bg-teal-500"></span>
                            Menunggu panggilan berikutnya dari ruang periksa
                        </div>
                    </div>
                </div>

                {{-- STATE AKTIF: Antrean sedang dipanggil / konsultasi (JS menukar hidden <-> flex) --}}
                <div data-monitor-aktif class="relative z-10 hidden h-full w-full flex-col lg:flex-row">
                    {{-- Sisi Kiri: Sorotan Nomor Antrean Raksasa (Jarak Pandang 2-5 Meter) --}}
                    <div
                        class="relative flex flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-teal-solid via-teal-deep to-teal-ink px-6 py-7 text-center text-white lg:w-[44%] lg:px-8 lg:py-5">
                        <div class="monitor-spotlight-halo pointer-events-none absolute size-72 rounded-full border border-white/15 xl:size-96"
                            aria-hidden="true"></div>
                        <div class="pointer-events-none absolute -bottom-24 -left-24 size-64 rounded-full bg-emerald-400/10"
                            aria-hidden="true"></div>

                        <div
                            class="relative z-10 inline-flex items-center gap-2 rounded-full bg-white/12 px-4 py-1.5 text-xs font-bold uppercase tracking-[.2em] text-teal-50 ring-1 ring-inset ring-white/20 xl:text-[13px]">
                            <span class="monitor-pulse-dot size-2.5 rounded-full bg-emerald-400"></span>
                            <span data-monitor-label-aktif>Sedang Dipanggil</span>
                        </div>

                        <p
                            class="relative z-10 mt-3 text-xs font-semibold uppercase tracking-[.22em] text-[#bfe3dc] xl:text-xs">
                            Nomor Antrean
                        </p>
                        <p data-monitor-kode
                            class="relative z-10 mt-1 font-heading text-[clamp(3.75rem,7.2vw,8.25rem)] font-black leading-[0.95] tracking-[-0.04em] text-white tabular-nums">
                            A-000
                        </p>
                    </div>

                    {{-- Sisi Kanan: Identitas Pasien, Dokter & Arahan Ruang Periksa --}}
                    <div
                        class="flex flex-1 flex-col items-center justify-center px-6 py-5 text-center lg:items-start lg:px-9 lg:py-4 lg:text-left xl:px-12 xl:py-5">
                        <p class="text-xs font-bold uppercase tracking-[.22em] text-teal-700 xl:text-[13px]">
                            Informasi Pasien
                        </p>
                        <p data-monitor-nama
                            class="mt-1 max-w-full truncate font-heading text-[clamp(1.75rem,2.6vw,2.85rem)] font-bold leading-tight tracking-[-0.02em] text-slate-900">
                            -
                        </p>
                        <div
                            class="mt-1.5 inline-flex items-center gap-2 text-base font-semibold text-slate-600 sm:text-lg xl:text-xl">
                            <span
                                class="flex size-7 items-center justify-center rounded-lg bg-teal-soft text-teal-solid">
                                <i data-lucide="stethoscope" class="size-4"></i>
                            </span>
                            <span data-monitor-dokter>dr. Sumarwanto</span>
                        </div>

                        <div
                            class="mt-3.5 inline-flex items-center gap-2.5 rounded-2xl bg-amber-400 px-5 py-2.5 text-sm font-bold text-slate-950 shadow-[0_10px_24px_-12px_rgba(245,158,11,.7)] sm:px-6 sm:text-base xl:mt-4 xl:py-3 xl:text-lg">
                            <i data-lucide="megaphone" class="size-5 shrink-0 xl:size-6"></i>
                            <span>Silakan menuju Ruang Periksa</span>
                        </div>

                        <p data-monitor-ucapan
                            class="mt-2.5 max-w-[680px] text-sm font-medium leading-snug text-slate-600 sm:text-base xl:mt-3 xl:text-[17px]">
                            Nomor antrean A-000, silakan memasuki ruangan dr. Sumarwanto.
                        </p>
                    </div>
                </div>
            </section>

            {{-- ZONA 3: 4-COLUMN QUEUE BOARD (Mengisi penuh sisa ruang vertikal) --}}
            <section aria-label="Daftar status antrean"
                class="grid flex-1 grid-cols-1 gap-3.5 sm:grid-cols-2 lg:min-h-0 lg:grid-cols-4 xl:gap-4">
                @foreach ($kolomAntrean as $kolom)
                    <div class="monitor-rise flex h-full min-h-[240px] flex-col overflow-hidden rounded-2xl border border-slate-200/90 border-t-[3px] {{ $kolom['garisAtas'] }} bg-white shadow-[0_14px_34px_-28px_rgba(13,92,86,.35)] lg:min-h-0"
                        style="animation-delay: {{ $loop->index * 60 }}ms">

                        <div
                            class="flex shrink-0 items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 xl:px-4.5 xl:py-3.5">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <span
                                    class="flex size-9 shrink-0 items-center justify-center rounded-xl {{ $kolom['ikonWarna'] }} ring-1 ring-inset xl:size-10">
                                    <i data-lucide="{{ $kolom['ikon'] }}" class="size-[18px] xl:size-5"></i>
                                </span>
                                <h3
                                    class="truncate font-heading text-[15px] font-bold tracking-[-0.01em] text-slate-800 xl:text-[17px]">
                                    {{ $kolom['judul'] }}
                                </h3>
                            </div>
                            <span data-monitor-jumlah="{{ $kolom['kunci'] }}"
                                class="inline-flex min-w-[34px] shrink-0 items-center justify-center rounded-lg px-2.5 py-1 font-heading text-sm font-bold tabular-nums ring-1 ring-inset {{ $kolom['jumlahWarna'] }} xl:min-w-[38px] xl:text-[15px]">
                                0
                            </span>
                        </div>

                        <div data-monitor-daftar="{{ $kolom['kunci'] }}"
                            class="dashboard-scrollbar flex flex-1 flex-col gap-2.5 overflow-y-auto p-3 lg:min-h-0 xl:p-3.5">
                            <div class="flex flex-1 flex-col items-center justify-center gap-2 px-3 py-6 text-center">
                                <span
                                    class="flex size-10 items-center justify-center rounded-xl bg-slate-100/90 text-slate-500">
                                    <i data-lucide="inbox" class="size-5"></i>
                                </span>
                                <p class="text-sm font-medium text-slate-600">Belum ada antrean</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </section>
        </main>

        {{-- ZONA 4: BOTTOM MARQUEE BAR --}}
        <footer class="shrink-0 border-t border-teal-800/70 bg-teal-ink text-teal-50">
            <div
                class="mx-auto flex w-full max-w-[1920px] items-center gap-3 px-5 py-2.5 sm:px-7 lg:px-8 xl:px-10 xl:py-3">
                <span
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-white/12 px-3 py-1 text-[11px] font-bold uppercase tracking-[.18em] text-emerald-200 ring-1 ring-inset ring-white/15 xl:text-xs">
                    <i data-lucide="megaphone" class="size-3.5"></i>
                    Info
                </span>

                <div class="monitor-marquee-mask relative min-w-0 flex-1 overflow-hidden">
                    <div
                        class="monitor-ticker flex w-max items-center gap-10 whitespace-nowrap text-sm font-medium tracking-[0.01em] text-teal-50/95 sm:text-base xl:text-[17px]">
                        <span>{{ $teksBerjalan }}</span>
                        <span class="text-emerald-300/80" aria-hidden="true">&bull;</span>
                        <span>{{ $teksBerjalan }}</span>
                        <span class="text-emerald-300/80" aria-hidden="true">&bull;</span>
                    </div>
                </div>
            </div>
        </footer>
    </div>
</body>

</html>
