@props(['pengguna'])

<header data-navbar class="no-print sticky top-0 z-20 flex h-[72px] items-center gap-2 border-b border-slate-200/70 bg-white px-4 sm:gap-3 sm:px-6 lg:px-8">
    <button data-sidebar-toggle type="button" aria-label="Buka atau tutup navigasi" aria-controls="sidebar" aria-expanded="true" class="group flex size-9 shrink-0 items-center justify-center rounded-xl text-slate-600 transition-colors hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-teal-600">
        <i data-lucide="panel-left-close" data-ikon-sidebar class="size-5 transition-transform duration-200 group-hover:scale-110"></i>
    </button>

    <form class="relative hidden w-[260px] md:block" action="{{ route('pasien.index') }}" method="GET" role="search">
        <x-filter-search
            name="cari"
            :value="request()->routeIs('pasien.index') ? (string) request('cari', '') : ''"
            placeholder="Cari pasien…"
            aria-label="Cari pasien global"
            shortcut="mod+k"
            :primary="false"
            :global="true"
            size="sm"
            rounded="xl" />
    </form>

    <div class="ml-auto flex items-center gap-1 sm:gap-1.5">
        <div class="navbar-jam-widget group hidden items-center gap-2.5 rounded-xl border border-slate-200/80 bg-slate-50/70 px-2.5 py-1.5 transition-colors hover:border-teal-200 hover:bg-teal-50/40 lg:flex" title="Waktu lokal">
            <span class="flex size-7 items-center justify-center rounded-lg bg-teal-50 text-teal-600 transition-colors group-hover:bg-white">
                <i data-lucide="clock" class="navbar-jam size-[15px]"></i>
            </span>
            <span class="leading-none">
                <span data-jam class="block font-mono text-[13px] font-semibold tabular-nums tracking-tight text-slate-800">00.00</span>
                <span data-tanggal class="mt-1 block whitespace-nowrap text-[11px] font-medium tabular-nums text-slate-600">-</span>
            </span>
        </div>

        <a href="{{ route('antrean.monitor') }}" target="_blank" rel="noopener" aria-label="Buka monitor antrean" title="Monitor antrean (TV) di tab baru" class="group flex size-9 items-center justify-center rounded-xl text-slate-600 transition-colors hover:bg-slate-100 hover:text-[#0f5c52] focus-visible:outline-2 focus-visible:outline-teal-600">
            <i data-lucide="monitor" class="size-[19px] transition-transform duration-300 ease-out group-hover:scale-110 group-hover:-rotate-3"></i>
        </a>

        <button type="button" data-layar-penuh aria-pressed="false" aria-keyshortcuts="F" aria-label="Masuk layar penuh (F)"
            class="group relative flex size-9 items-center justify-center rounded-xl text-slate-600 transition-colors duration-200 hover:bg-slate-100 hover:text-[#0f5c52] focus-visible:outline-2 focus-visible:outline-teal-600">
            <i data-lucide="maximize" class="layar-penuh-masuk size-[19px] transition-transform duration-300 ease-out group-hover:scale-110 group-hover:-rotate-3"></i>
            <span class="pointer-events-none absolute left-1/2 top-[calc(100%+8px)] z-40 flex -translate-x-1/2 -translate-y-1 items-center gap-1.5 whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1.5 text-[11px] font-semibold text-white opacity-0 shadow-lg transition-all duration-200 group-hover:translate-y-0 group-hover:opacity-100 group-focus-visible:translate-y-0 group-focus-visible:opacity-100">
                <span data-layar-penuh-label>Layar penuh</span>
                <kbd class="rounded bg-white/20 px-1 py-0.5 text-[10px] leading-none">F</kbd>
            </span>
        </button>

        <div class="relative" data-notifikasi data-pengguna-id="{{ $pengguna->id_pengguna }}">
            <button type="button" data-notifikasi-trigger data-unread="{{ $pengguna->jumlahNotifikasiBelumDibaca() > 0 ? '1' : '0' }}" aria-haspopup="true" aria-expanded="false" class="navbar-bell relative flex size-9 items-center justify-center rounded-xl text-slate-600 transition-colors hover:bg-slate-100 hover:text-[#0f5c52] focus-visible:outline-2 focus-visible:outline-teal-600" aria-label="Notifikasi">
                <i data-lucide="bell" class="size-[19px]"></i>
                <span data-notifikasi-badge class="absolute -right-0.5 -top-0.5 hidden min-w-[18px] items-center justify-center rounded-full bg-rose-600 px-1 text-[10.5px] font-bold leading-[18px] text-white tabular-nums ring-2 ring-white">0</span>
            </button>

            <div data-notifikasi-panel class="navbar-dropdown absolute right-0 top-[calc(100%+10px)] z-30 hidden w-[340px] max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_18px_50px_rgba(15,40,35,.16)] sm:w-[380px]">
                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                    <div class="flex items-center gap-2">
                        <i data-lucide="bell" class="size-4 text-teal-600"></i>
                        <span class="text-[13px] font-semibold text-slate-900">Notifikasi</span>
                    </div>
                    @php $awalBelumDibaca = $pengguna->jumlahNotifikasiBelumDibaca(); @endphp
                    <button type="button"
                        data-notifikasi-tandai-semua
                        data-url="{{ route('notifikasi.tandai-semua') }}"
                        data-label-awal="Tandai semua dibaca"
                        data-label-sukses="Semua dibaca"
                        data-label-selesai="Semua dibaca"
                        data-state="{{ $awalBelumDibaca > 0 ? 'idle' : 'settled' }}"
                        @disabled($awalBelumDibaca === 0)
                        class="notif-action-btn notif-action-btn--dropdown inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-[11px] font-semibold text-teal-700 hover:bg-teal-50 hover:text-teal-800 focus-visible:outline-2 focus-visible:outline-teal-600">
                        <x-ikon-centang-animasi varian="ganda" kelas="size-3.5" />
                        <span data-notif-btn-label>{{ $awalBelumDibaca > 0 ? 'Tandai semua dibaca' : 'Semua dibaca' }}</span>
                    </button>
                </div>

                {{-- Kontrol Izin Notifikasi Desktop & Web Push --}}
                <div data-notif-desktop class="hidden">
                    <div data-notif-desktop-state="default" class="hidden flex-wrap items-center justify-between gap-2.5 border-b border-teal-100/90 bg-teal-soft/55 px-4 py-2.5">
                        <div class="flex min-w-0 flex-1 items-center gap-2 text-[11px] leading-4 text-slate-600">
                            <i data-lucide="monitor" class="size-3.5 shrink-0 text-teal-solid"></i>
                            <span>Terima pop-up Windows di semua kondisi tab, termasuk saat tab ditutup.</span>
                        </div>
                        <button type="button" data-notif-desktop-aktifkan class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-teal-solid px-2.5 py-1.5 text-[11px] font-semibold text-white transition-colors hover:bg-teal-deep disabled:opacity-60">
                            <i data-lucide="bell-ring" class="size-3.5"></i>Aktifkan Notifikasi Desktop
                        </button>
                    </div>

                    <div data-notif-desktop-state="granted" class="hidden border-b border-emerald-100 bg-emerald-50/70 px-4 py-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex min-w-0 items-center gap-1.5 text-[11px] font-semibold text-emerald-800">
                                <span data-notif-push-titik class="size-1.5 shrink-0 rounded-full bg-emerald-500"></span>
                                <span data-notif-push-label class="truncate">Web Push aktif · semua kondisi tab</span>
                            </span>
                            <div class="flex shrink-0 items-center gap-1.5">
                                <button type="button" data-notif-desktop-uji class="inline-flex items-center gap-1 rounded-md border border-emerald-200 bg-white px-2 py-0.5 text-[10.5px] font-semibold text-emerald-700 transition-colors hover:bg-emerald-50 disabled:opacity-60">
                                    Uji Notifikasi Desktop
                                </button>
                                <button type="button" data-notif-desktop-matikan title="Matikan Web Push latar belakang di browser ini" class="hidden rounded-md px-1.5 py-0.5 text-[11px] font-medium text-slate-600 transition-colors hover:bg-white hover:text-rose-700 disabled:opacity-60">
                                    Matikan
                                </button>
                            </div>
                        </div>
                        <div data-notif-desktop-diagnostik role="status" aria-live="polite" class="mt-1.5 hidden rounded-lg px-2.5 py-1.5 text-[11px] leading-4"></div>
                        <p class="mt-1.5 text-[11px] leading-4 text-slate-600">
                            Jika hanya masuk panel notifikasi Windows, pastikan “Show notification banners” aktif dan “Do Not Disturb” nonaktif.
                        </p>
                    </div>

                    <div data-notif-desktop-state="denied" class="hidden flex items-start gap-2 border-b border-amber-200/80 bg-amber-50/80 px-4 py-2.5 text-[11px] leading-4 text-amber-800">
                        <i data-lucide="triangle-alert" class="mt-0.5 size-3.5 shrink-0 text-amber-600"></i>
                        <p>
                            <span class="font-semibold">Notifikasi desktop diblokir browser.</span>
                            Klik ikon gembok/info di bilah alamat URL, ubah izin Notifikasi menjadi <strong class="font-semibold">Izinkan</strong>, lalu muat ulang halaman.
                        </p>
                    </div>

                    <div data-notif-desktop-state="unsupported" class="hidden flex items-start gap-2 border-b border-slate-200/80 bg-slate-50 px-4 py-2.5 text-[11px] leading-4 text-slate-600">
                        <i data-lucide="info" class="mt-0.5 size-3.5 shrink-0 text-slate-500"></i>
                        <p>
                            Akses lewat <strong class="font-semibold text-slate-700">HTTPS (Laragon SSL)</strong> atau <code class="rounded bg-white px-1 py-0.5 text-[10.5px] text-teal-800">http://127.0.0.1:8000</code> agar notifikasi desktop &amp; Web Push dapat aktif.
                        </p>
                    </div>
                </div>

                <div data-notifikasi-daftar class="dashboard-scrollbar max-h-[420px] overflow-y-auto"></div>
                <a href="{{ route('notifikasi.index') }}" class="flex items-center justify-center gap-1.5 border-t border-slate-100 px-4 py-2.5 text-[11.5px] font-semibold text-teal-700 transition-colors hover:bg-slate-50 hover:text-teal-800">
                    Lihat Semua Notifikasi <i data-lucide="chevron-right" class="size-3.5"></i>
                </a>
            </div>
        </div>

        <span class="mx-0.5 hidden h-6 w-px bg-slate-200 sm:block"></span>

        <div class="relative" data-profile-menu>
            <button type="button" aria-haspopup="true" aria-expanded="false" class="group flex items-center gap-2 rounded-xl border border-transparent py-1 pl-1 pr-1.5 transition-colors hover:border-slate-200 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-teal-600">
                <x-avatar :akun="$pengguna" ukuran="size-8" teks="text-[10px]" />
                <span class="hidden text-left sm:block">
                    <span class="block max-w-[140px] truncate text-[12px] font-semibold text-slate-900">{{ $pengguna->nama_lengkap }}</span>
                    <span class="mt-0.5 block text-[11px] font-medium text-slate-600">{{ $pengguna->namaPeran() }}</span>
                </span>
                <i data-lucide="chevron-down" class="hidden size-4 text-slate-500 transition-transform duration-200 group-hover:text-slate-700 sm:block"></i>
            </button>

            <div data-profile-dropdown class="navbar-dropdown absolute right-0 top-[calc(100%+10px)] z-20 hidden w-60 overflow-hidden rounded-xl border border-slate-200 bg-white p-1.5 shadow-[0_10px_34px_rgba(15,40,35,.14)]">
                <div class="px-3 py-2.5">
                    <p class="truncate text-[12.5px] font-semibold text-slate-900">{{ $pengguna->nama_lengkap }}</p>
                    <p class="mt-0.5 truncate text-xs text-slate-600">{{ $pengguna->alamat_email }}</p>
                </div>
                <div class="my-1 border-t border-slate-100"></div>
                <a href="{{ route('profil.index') }}" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-[12.5px] font-medium text-slate-700 transition-colors hover:bg-teal-50 hover:text-[#0f5c52]">
                    <i data-lucide="user-round" class="size-4"></i>Edit Profil
                </a>
                <form method="POST" action="{{ route('logout') }}" data-confirm data-confirm-title="Keluar dari aplikasi?" data-confirm-message="Sesi Anda akan diakhiri dan Anda perlu masuk kembali untuk melanjutkan." data-confirm-label="Ya, keluar" data-confirm-ikon="log-out">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-[12.5px] font-medium text-slate-700 transition-colors hover:bg-rose-50 hover:text-rose-700">
                        <i data-lucide="log-out" class="size-4"></i>Keluar dari aplikasi
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
