@props([
    'kode' => '404',
    'judul' => 'Halaman tidak ditemukan',
    'deskripsi' => 'Halaman yang Anda cari tidak tersedia atau sudah dipindahkan.',
    'ikon' => 'search-x',
    'warna' => 'teal',
])

@php
    $palet = match ($warna) {
        'amber' => [
            'chip' => 'bg-amber-50 text-amber-600 ring-amber-100',
            'kode' => 'text-amber-700',
            'tombol' => 'bg-amber-600 hover:bg-amber-700',
            'garis' => 'bg-amber-500',
            'bar' => 'bg-amber-400',
        ],
        default => [
            'chip' => 'bg-teal-50 text-teal-700 ring-teal-100',
            'kode' => 'text-teal-700',
            'tombol' => 'bg-teal-solid hover:bg-teal-deep',
            'garis' => 'bg-teal-600',
            'bar' => 'bg-teal-500',
        ],
    };
@endphp

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0d5c56">
    <meta name="robots" content="noindex">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $kode }} · {{ $judul }} - Praktik Dokter dr. Sumarwanto</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400..800&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="relative min-h-screen overflow-hidden bg-[#f4f8f7] font-sans text-slate-800 antialiased">
    <div class="pointer-events-none absolute inset-0" aria-hidden="true">
        <span class="error-blob absolute -left-24 -top-24 size-80 rounded-full bg-teal-100/70"></span>
        <span class="error-blob error-blob-2 absolute -right-24 top-1/3 size-72 rounded-full bg-teal-200/50"></span>
        <span class="error-blob error-blob-3 absolute -bottom-28 left-1/3 size-72 rounded-full bg-emerald-100/60"></span>
    </div>

    <main class="relative z-10 flex min-h-screen items-center justify-center px-4 py-10 sm:px-6">
        <div class="w-full max-w-lg">
            <div class="relative overflow-hidden rounded-3xl border border-slate-200/80 bg-white p-7 shadow-[0_34px_90px_-48px_rgba(13,92,86,.45)] sm:p-9">
                <svg class="pointer-events-none absolute -right-8 -top-8 size-40 text-teal-50" viewBox="0 0 200 200" fill="none" aria-hidden="true">
                    <path class="error-dash" d="M0 110h40l16-34 22 62 18-44 20 16h84" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                </svg>

                <div class="animate-rise relative flex items-center gap-2.5">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-teal-solid text-white shadow-sm">
                        <x-logo-ikon kelas="size-[19px]" />
                    </span>
                    <span class="leading-tight">
                        <span class="block text-[12.5px] font-bold tracking-[-.01em] text-slate-900">Praktik Dokter</span>
                        <span class="block text-xs font-medium text-slate-600">dr. Sumarwanto</span>
                    </span>
                    <span class="ml-auto rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold tracking-[.06em] text-slate-700 tabular-nums">{{ $kode }}</span>
                </div>

                <div class="relative mt-8 flex items-start gap-4 sm:gap-5">
                    <div class="min-w-0">
                        <p class="error-pop font-display text-[52px] font-extrabold leading-none tracking-[-.04em] tabular-nums sm:text-[62px] {{ $palet['kode'] }}" style="animation-delay:.1s">{{ $kode }}</p>
                        <h1 class="animate-rise mt-2 text-[17px] font-bold leading-snug tracking-[-.01em] text-slate-900 sm:text-[19px]" style="animation-delay:.18s">{{ $judul }}</h1>
                    </div>
                </div>

                <p class="animate-rise mt-4 max-w-[42ch] text-sm leading-relaxed text-slate-600" style="animation-delay:.24s">{{ $deskripsi }}</p>

                <div class="animate-rise mt-7 flex flex-col gap-2.5 sm:flex-row" style="animation-delay:.3s">
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl px-4 py-3 text-[12.5px] font-semibold text-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 {{ $palet['tombol'] }}">
                            <i data-lucide="layout-dashboard" class="size-4"></i>Kembali ke Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl px-4 py-3 text-[12.5px] font-semibold text-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 {{ $palet['tombol'] }}">
                            <i data-lucide="log-in" class="size-4"></i>Masuk ke Sistem
                        </a>
                    @endauth

                    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('login') }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-[12.5px] font-semibold text-slate-600 transition-all duration-200 hover:-translate-y-0.5 hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="arrow-left" class="size-4"></i>Halaman Sebelumnya
                    </a>
                </div>

                <div class="animate-rise mt-7 flex items-center gap-3 border-t border-slate-100 pt-5" style="animation-delay:.36s">
                    <span class="h-1 w-10 rounded-full {{ $palet['bar'] }}"></span>
                    <p class="text-xs leading-relaxed text-slate-600">Jika menurut Anda ini sebuah kesalahan, hubungi administrator praktik.</p>
                </div>
            </div>

            <p class="animate-rise mt-5 text-center text-xs text-slate-600" style="animation-delay:.42s">© {{ date('Y') }} Praktik Dokter dr. Sumarwanto</p>
        </div>
    </main>
</body>

</html>
