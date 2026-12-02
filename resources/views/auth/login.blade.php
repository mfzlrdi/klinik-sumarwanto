@php
    $ic =
        'fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"';
    $adaError = $errors->any();
    $logoIkon = $pengaturanSistem['logo_ikon'] ?? 'activity';
    $logoNama = $pengaturanSistem['logo_nama'] ?? 'Praktik Dokter';
    $logoSubjudul = $pengaturanSistem['logo_subjudul'] ?? 'dr. Sumarwanto';
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0d5c56">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk - {{ $logoNama }}</title>
    <meta name="description" content="Masuk ke portal administrasi pelayanan pasien Praktik Dokter Umum dr. Sumarwanto.">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" as="image" href="{{ asset('images/dokter-clay-pasangan-1x.webp') }}"
        imagesrcset="{{ asset('images/dokter-clay-pasangan-1x.webp') }} 1x, {{ asset('images/dokter-clay-pasangan.webp') }} 2x"
        media="(min-width: 1024px)" fetchpriority="high">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    @vite(['resources/css/login.css', 'resources/js/login.js'])
</head>

<body class="bg-background font-sans text-foreground">
    <main class="login-page lg:grid lg:grid-cols-[1.08fr_1fr]">

        {{-- Panggung kiri: hero bergelombang di ponsel, panel claymorphism di desktop --}}
        <section class="login-stage" aria-label="Informasi layanan">
            <svg class="pointer-events-none absolute h-0 w-0" aria-hidden="true" focusable="false">
                <defs>
                    <clipPath id="login-clay-blob" clipPathUnits="objectBoundingBox">
                        <path
                            d="M0.07 0.03C0.18 0 0.34 0.015 0.48 0.008C0.62 0 0.76 0.005 0.86 0.03C0.95 0.055 0.985 0.11 0.975 0.17C0.965 0.225 1 0.265 0.985 0.33C0.97 0.395 0.945 0.425 0.965 0.49C0.985 0.555 0.955 0.6 0.975 0.665C0.995 0.73 0.965 0.775 0.94 0.82C0.915 0.865 0.9 0.92 0.84 0.945C0.78 0.97 0.72 0.945 0.65 0.965C0.58 0.985 0.52 1 0.44 0.985C0.36 0.97 0.32 0.935 0.25 0.95C0.18 0.965 0.12 0.99 0.07 0.955C0.02 0.92 0.04 0.85 0.025 0.78C0.01 0.71 0.035 0.665 0.015 0.6C-0.005 0.535 0.02 0.49 0.008 0.425C-0.004 0.36 0.02 0.315 0.01 0.25C0 0.185 0.025 0.14 0.015 0.09C0.01 0.06 0.04 0.045 0.07 0.03Z" />
                    </clipPath>
                </defs>
            </svg>
            <div class="login-clay-shell">
                <div class="login-clay-panel">

                    <div class="pointer-events-none absolute -right-24 -top-28 h-80 w-80 rounded-full bg-white/10 blur-2xl"
                        aria-hidden="true"></div>
                    <div class="pointer-events-none absolute -bottom-32 -left-20 h-72 w-72 rounded-full bg-teal-200/20 blur-3xl"
                        aria-hidden="true"></div>

                    <header class="mt-8 relative z-[2] flex animate-rise items-center gap-3">
                        <div
                            class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white text-teal-700 shadow-[0_12px_24px_-12px_rgba(2,40,37,.7)]">
                            <x-logo-ikon :ikon="$logoIkon" kelas="size-6" />
                        </div>
                        <div class="min-w-0">
                            <p class="truncate font-bold">{{ $logoNama }}</p>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-teal-100/80">
                                {{ $logoSubjudul }}</p>
                        </div>
                    </header>

                    <div class="relative z-[2] mt-7 max-w-md animate-rise lg:mt-12" style="animation-delay:.08s">
                        <h1 class="login-headline">
                            Administrasi lebih teratur, pelayanan terasa
                            <span class="relative inline-block">lebih dekat.
                                <svg class="absolute -bottom-2 left-0 w-full text-teal-200/80" viewBox="0 0 220 12"
                                    fill="none" aria-hidden="true">
                                    <path d="M3 8c40-5 80-6 120-4 35 2 65 3 94 1" stroke="currentColor" stroke-width="4"
                                        stroke-linecap="round" />
                                </svg>
                            </span>
                        </h1>
                        <p class="login-hero-sub">
                            Satu ruang kerja untuk pendaftaran, antrean, pemeriksaan, dan riwayat pasien.
                        </p>
                    </div>

                    {{-- Gelombang panel tebal untuk tampilan ponsel --}}
                    <div class="login-hero-waves" aria-hidden="true">
                        <svg viewBox="0 0 480 140" preserveAspectRatio="none" focusable="false">
                            <path class="login-wave login-wave--back"
                                d="M-30 62C12 40 52 70 96 70C140 70 176 44 226 42C276 40 312 64 360 66C408 68 470 48 510 54L510 140L-30 140Z" />
                            <path class="login-wave login-wave--mid"
                                d="M-30 82C16 56 58 88 104 90C150 92 186 62 234 58C282 54 318 84 366 86C414 88 470 66 510 72L510 140L-30 140Z" />
                            <path class="login-wave login-wave--front"
                                d="M-30 100C18 74 62 96 110 104C158 112 196 82 244 78C292 74 330 100 378 102C426 104 470 86 510 92L510 140L-30 140Z" />
                        </svg>
                    </div>

                    <div class="login-duo relative z-[2] mt-auto hidden pt-8 lg:block">
                        <div class="relative mx-auto flex w-full max-w-[560px] items-end justify-center">
                            <img src="{{ asset('images/dokter-clay-pasangan-1x.webp') }}"
                                srcset="{{ asset('images/dokter-clay-pasangan-1x.webp') }} 1x, {{ asset('images/dokter-clay-pasangan.webp') }} 2x"
                                alt="Ilustrasi dokter dan perawat dengan jas putih dan seragam teal" width="304"
                                height="560" fetchpriority="high" decoding="async"
                                class="relative z-10 w-auto animate-rise" style="animation-delay:.3s">
                        </div>
                    </div>

                    <div
                        class="animate-floaty absolute right-[7%] top-[22%] z-30 hidden w-max rounded-2xl bg-white px-3 py-2.5 text-slate-800 shadow-[0_16px_30px_-14px_rgba(2,40,37,.55)] ring-1 ring-teal-100 lg:block">
                        <div class="flex items-center gap-2.5">
                            <span class="grid h-8 w-8 place-items-center rounded-lg bg-teal-50 text-teal-700">
                                <svg class="h-4 w-4" {!! $ic !!}>
                                    <path d="M12 6v6l4 2M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20" />
                                </svg>
                            </span>
                            <div class="leading-tight">
                                <p class="text-[9px] font-bold uppercase tracking-[0.14em] text-slate-400">Antrean aktif
                                </p>
                                <p class="mt-0.5 text-[12px] font-semibold"><span
                                        class="text-teal-700">{{ $antreanAktif ?? '-' }}</span> · Sedang dilayani</p>
                            </div>
                        </div>
                    </div>

                    <div class="animate-floaty absolute bottom-[14%] left-[7%] z-30 hidden w-max rounded-2xl bg-white px-3 py-2.5 text-slate-800 shadow-[0_16px_30px_-14px_rgba(2,40,37,.55)] ring-1 ring-teal-100 lg:block"
                        style="animation-delay:1.4s">
                        <div class="flex items-center gap-2.5">
                            <span class="grid h-8 w-8 place-items-center rounded-lg bg-teal-50 text-teal-700">
                                <svg class="h-4 w-4" {!! $ic !!}>
                                    <path
                                        d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8" />
                                </svg>
                            </span>
                            <div class="leading-tight">
                                <p class="text-[9px] font-bold uppercase tracking-[0.14em] text-slate-400">Pasien hari ini</p>
                                <p class="mt-0.5 text-[14px] font-bold text-teal-700">{{ $pasienHariIni ?? 0 }} <span
                                        class="text-[10px] font-medium text-slate-400">pasien</span></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Panel kanan: formulir --}}
        <section class="login-form-panel">
            <div class="login-form-inner">
                <div id="login-card" data-has-error="{{ $adaError ? 1 : 0 }}" class="login-form-card">

                    <p class="mt-8 text-[12px] font-bold uppercase tracking-[0.22em] text-primary">Portal Administrasi Klinik</p>
                    <h2 class="mt-2 text-[1.75rem] font-extrabold tracking-tight sm:text-3xl"><span
                            id="greeting">Selamat datang</span></h2>
                    <p class="mt-1.5 text-sm leading-6 text-muted-foreground">Masuk untuk melanjutkan ke ruang kerja
                        Anda. Sistem akan mengarahkan sesuai peran akun.</p>

                    @if (session('status'))
                        <p class="mt-5 rounded-xl bg-secondary px-3.5 py-2.5 text-sm font-medium text-primary"
                            role="status">{{ session('status') }}</p>
                    @endif

                    <form id="login-form" method="POST" action="{{ route('login.store') }}" novalidate
                        class="mt-7 space-y-5">
                        @csrf

                        <div>
                            <label for="email" class="field-label">Alamat email</label>
                            <div class="field-wrap">
                                <svg class="field-icon" {!! $ic !!}>
                                    <path d="M4 4h16v16H4zM22 6l-10 7L2 6" />
                                </svg>
                                <input id="email" name="alamat_email" type="email" inputmode="email"
                                    value="{{ old('alamat_email') }}" autocomplete="email" autocapitalize="none"
                                    spellcheck="false" required autofocus placeholder="nama@praktik.test"
                                    aria-describedby="email-error"
                                    @if ($errors->has('alamat_email')) aria-invalid="true" @endif class="field-input">
                                <svg id="email-ok"
                                    class="absolute right-3.5 top-1/2 hidden h-4 w-4 -translate-y-1/2 text-primary"
                                    {!! $ic !!}>
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                            </div>
                            <p id="email-error" class="field-error" role="alert"
                                @if (!$errors->has('alamat_email')) hidden @endif>{{ $errors->first('alamat_email') }}
                            </p>
                        </div>

                        <div>
                            <div class="flex items-center justify-between gap-3">
                                <label for="password" class="field-label">Kata sandi</label>
                                @if (Route::has('password.request'))
                                    <a href="{{ route('password.request') }}"
                                        class="rounded text-xs font-semibold text-primary hover:underline">Lupa kata
                                        sandi?</a>
                                @endif
                            </div>
                            <div class="field-wrap">
                                <svg class="field-icon" {!! $ic !!}>
                                    <path d="M5 11h14v10H5zM8 11V7a4 4 0 0 1 8 0v4" />
                                </svg>
                                <input id="password" name="kata_sandi" type="password"
                                    autocomplete="current-password" required placeholder="Masukkan kata sandi"
                                    aria-describedby="password-error caps"
                                    @if ($errors->has('kata_sandi')) aria-invalid="true" @endif
                                    class="field-input field-input--password">
                                <button type="button" id="pw-toggle" class="field-toggle"
                                    aria-label="Tampilkan kata sandi" aria-controls="password" aria-pressed="false">
                                    <svg id="eye-open" class="h-4 w-4" {!! $ic !!}>
                                        <path
                                            d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6" />
                                    </svg>
                                    <svg id="eye-closed" class="hidden h-4 w-4" {!! $ic !!}>
                                        <path
                                            d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.1A10 10 0 0 1 22 12a14 14 0 0 1-2.2 3.2M6.6 6.6A14 14 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6" />
                                    </svg>
                                </button>
                            </div>
                            <p id="caps" class="field-support" hidden aria-live="polite">
                                <svg class="h-3.5 w-3.5 shrink-0" {!! $ic !!}>
                                    <path d="M4 6h16v12H4zM7 10h10" />
                                </svg>
                                Caps Lock aktif — periksa huruf besar/kecil.
                            </p>
                            <p id="password-error" class="field-error" role="alert"
                                @if (!$errors->has('kata_sandi')) hidden @endif>{{ $errors->first('kata_sandi') }}</p>
                        </div>

                        <label class="remember">
                            <input type="checkbox" id="ingat_saya" name="ingat_saya" value="1"
                                @checked(old('ingat_saya'))>
                            Ingat saya di perangkat ini
                        </label>

                        <button id="submit-btn" type="submit" class="btn-primary" data-loading="0">
                            <span class="btn-idle inline-flex items-center gap-2">Masuk ke aplikasi
                                <svg class="btn-arrow h-4 w-4" {!! $ic !!}>
                                    <path d="M5 12h14M13 6l6 6-6 6" />
                                </svg>
                            </span>
                            <span class="btn-loading"><span class="btn-spinner"></span>Memverifikasi…</span>
                        </button>
                    </form>
                </div>

                <p class="login-copyright">© {{ date('Y') }} {{ $logoNama }} · Sistem administrasi pelayanan
                    pasien</p>
            </div>
        </section>
    </main>
</body>

</html>
