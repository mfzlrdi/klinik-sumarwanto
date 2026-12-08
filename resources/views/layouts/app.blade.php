<!DOCTYPE html>
<html lang="id" class="pra-muat">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0d5c56">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if (config('webpush.vapid.public_key'))
        <meta name="vapid-public-key" content="{{ config('webpush.vapid.public_key') }}">
    @endif
    <title>@yield('title', 'Dashboard') · Praktik Dokter dr. Sumarwanto</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" data-klinik-font-inter
        href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400..800&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>

@php
    $pengguna = $pengguna ?? auth()->user()?->loadMissing('peran');
@endphp

<body data-presence-url="{{ route('presence.heartbeat') }}"
    class="app-shell min-h-screen overflow-x-clip bg-[#f6f9f8] font-sans text-slate-800 antialiased">
    <script>
        // Terapkan status sidebar sebelum paint pertama agar tidak berkedip saat pindah halaman.
        (() => {
            try {
                if (window.innerWidth >= 1024 && localStorage.getItem('klinik-sidebar-terbuka') !== '0') {
                    document.body.classList.add('sidebar-terbuka');
                }
            } catch {
                /* mode privat */
            }
        })();
    </script>

    <noscript>
        <style>
            @media (min-width: 1024px) {
                .sidebar-panel { width: 268px !important; }
                .konten-utama { padding-left: 268px !important; }

                .sidebar-label,
                .sidebar-brand-text,
                .sidebar-user-meta,
                .sidebar-section-title,
                .sidebar-indicator {
                    opacity: 1 !important;
                    transform: none !important;
                }

                [data-kemajuan-navigasi] { display: none; }
            }
        </style>
    </noscript>

    <div data-kemajuan-navigasi data-aktif="0" aria-hidden="true"><span></span></div>

    <div data-sidebar-overlay class="no-print fixed inset-0 z-30 hidden bg-slate-900/50 opacity-0 backdrop-blur-[2px] transition-opacity" aria-hidden="true"></div>

    <x-sidebar :pengguna="$pengguna" />

    <div data-konten class="konten-utama min-h-screen">
        <x-navbar :pengguna="$pengguna" />

        <main class="w-full px-4 pb-12 pt-5 sm:px-6 lg:px-8 lg:pt-7 xl:px-10">
            {{-- Satu-satunya bagian yang diganti oleh navigasi klien. --}}
            <div data-halaman tabindex="-1" class="halaman-isi outline-none">
                <x-breadcrumb />
                @yield('content')
            </div>
        </main>

        {{-- Skrip khusus halaman dieksekusi ulang setiap kali konten diganti. --}}
        <div data-skrip-halaman>@stack('scripts')</div>
    </div>

    <div class="sr-only" role="status" aria-live="polite" aria-atomic="true" data-pengumuman-navigasi></div>

    <x-toast />

    <x-confirm-modal />
</body>

</html>
