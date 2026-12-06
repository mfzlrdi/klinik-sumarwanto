@php
    $sidebarBadges = $sidebarBadges ?? [];

    $jalurSekarang = '/'.ltrim(request()->path(), '/');
    $jalurSekarang = rtrim($jalurSekarang, '/') !== '' ? rtrim($jalurSekarang, '/') : '/';

    $menuUtama = [
        ['route' => 'dashboard', 'icon' => 'home', 'label' => 'Dashboard', 'aktif' => ['/dashboard']],
    ];

    $menuLayanan = [
        ['route' => 'pasien.index', 'icon' => 'users', 'label' => 'Data Pasien', 'aktif' => ['/pasien']],
        [
            'route' => 'kunjungan.index',
            'icon' => 'clipboard-list',
            'label' => 'Antrean & Kunjungan',
            'aktif' => ['/kunjungan', '/pemeriksaan'],
            'badge_key' => 'antrean_kunjungan',
            'badge_varian' => 'terang',
            'badge_ket' => 'antrean aktif hari ini',
        ],
    ];
    if ($pengguna->memilikiPeran('resepsionis', 'administrator')) {
        $menuLayanan[] = ['route' => 'kunjungan.create', 'icon' => 'user-plus', 'label' => 'Pendaftaran', 'aktif' => ['/kunjungan/buat']];
        $menuLayanan[] = [
            'route' => 'pemenuhan.index',
            'icon' => 'package-check',
            'label' => 'Tindak Lanjut Obat',
            'aktif' => ['/pemenuhan'],
            'badge_key' => 'tindak_lanjut_obat',
            'badge_varian' => 'amber',
            'badge_ket' => 'resep perlu tindak lanjut',
        ];
    }
    if ($pengguna->memilikiPeran('dokter', 'administrator')) {
        $menuLayanan[] = [
            'route' => 'resep.index',
            'icon' => 'pill',
            'label' => 'Resep',
            'aktif' => ['/resep'],
            'badge_key' => 'resep',
            'badge_varian' => 'teal',
            'badge_ket' => 'resep draf belum difinalisasi',
        ];
    }

    $menuAdmin = [];
    if ($pengguna->memilikiPeran('administrator')) {
        $menuAdmin = [
            [
                'route' => 'obat.index',
                'icon' => 'pill-bottle',
                'label' => 'Katalog Obat',
                'aktif' => ['/obat'],
                'badge_key' => 'katalog_obat',
                'badge_varian' => 'amber',
                'badge_ket' => 'obat stok menipis/habis',
            ],
            ['route' => 'pengguna.index', 'icon' => 'user-cog', 'label' => 'Pengguna', 'aktif' => ['/pengguna']],
            ['route' => 'dokter.index', 'icon' => 'stethoscope', 'label' => 'Data Dokter', 'aktif' => ['/dokter']],
            ['route' => 'laporan.index', 'icon' => 'bar-chart-3', 'label' => 'Laporan', 'aktif' => ['/laporan']],
            ['route' => 'analitik.index', 'icon' => 'trending-up', 'label' => 'Analitik Praktik', 'aktif' => ['/analitik']],
            ['route' => 'pengaturan.index', 'icon' => 'settings', 'label' => 'Pengaturan', 'aktif' => ['/pengaturan']],
            ['route' => 'catatan-aktivitas.index', 'icon' => 'scroll-text', 'label' => 'Catatan Aktivitas', 'aktif' => ['/catatan-aktivitas']],
        ];
    }

    $menuAkun = [
        [
            'route' => 'notifikasi.index',
            'icon' => 'bell',
            'label' => 'Riwayat Notifikasi',
            'aktif' => ['/notifikasi'],
            'badge_key' => 'riwayat_notifikasi',
            'badge_varian' => 'rose',
            'badge_ket' => 'notifikasi belum dibaca',
        ],
    ];

    $kelompokMenu = collect([
        ['slug' => 'menu-utama', 'judul' => 'Menu Utama', 'menu' => $menuUtama],
        ['slug' => 'layanan', 'judul' => 'Layanan', 'menu' => $menuLayanan],
        ['slug' => 'administrasi', 'judul' => 'Administrasi', 'menu' => $menuAdmin],
        ['slug' => 'akun', 'judul' => 'Akun', 'menu' => $menuAkun],
    ])->filter(fn (array $kelompok) => count($kelompok['menu']) > 0);

    // Menu aktif = awalan terpanjang yang cocok, sama dengan aturan di JavaScript.
    // Contoh: /kunjungan/buat hanya mengaktifkan Pendaftaran, bukan Antrean.
    $ruteAktif = null;
    $panjangAktif = -1;
    foreach ($kelompokMenu as $kelompok) {
        foreach ($kelompok['menu'] as $item) {
            foreach ($item['aktif'] as $pola) {
                $cocok = $jalurSekarang === $pola || str_starts_with($jalurSekarang, $pola.'/');
                if ($cocok && strlen($pola) > $panjangAktif) {
                    $panjangAktif = strlen($pola);
                    $ruteAktif = $item['route'];
                }
            }
        }
    }

    $logoIkon = $pengaturanSistem['logo_ikon'] ?? 'activity';
    $logoNama = $pengaturanSistem['logo_nama'] ?? 'Praktik Dokter';
    $logoSubjudul = $pengaturanSistem['logo_subjudul'] ?? 'dr. Sumarwanto';
@endphp

<aside id="sidebar" data-sidebar data-sidebar-panel class="sidebar-panel no-print fixed inset-y-0 left-0 z-40 flex flex-col">
    <a href="{{ route('dashboard') }}" class="sidebar-brand" title="{{ $logoNama }} — {{ $logoSubjudul }}">
        <span class="sidebar-brand-mark">
            <x-logo-ikon-cetak :ikon="$logoIkon" kelas="size-[21px]" />
        </span>
        <span class="sidebar-brand-text">
            <span class="sidebar-brand-nama">{{ $logoNama }}</span>
            <span class="sidebar-brand-sub">{{ $logoSubjudul }}</span>
        </span>
    </a>

    <div class="sidebar-user">
        <x-avatar :akun="$pengguna" ukuran="size-10" teks="text-[12px]" warna="bg-white/10 text-teal-50" class="ring-1 ring-white/15" />
        <span class="sidebar-user-meta">
            <span class="sidebar-user-nama">{{ $pengguna->nama_lengkap }}</span>
            <span class="sidebar-user-peran">{{ $pengguna->namaPeran() }}</span>
        </span>
        <span class="sidebar-status" title="Akun aktif">
            <span class="sidebar-status-denyut"></span>
            <span class="sidebar-status-titik"></span>
        </span>
    </div>

    <nav class="sidebar-nav sidebar-scrollbar" aria-label="Navigasi utama">
        @foreach ($kelompokMenu as $kelompok)
            @php
                $totalGrup = 0;
                foreach ($kelompok['menu'] as $menuItem) {
                    if (isset($menuItem['badge_key'])) {
                        $totalGrup += (int) ($sidebarBadges[$menuItem['badge_key']] ?? 0);
                    }
                }
                $teksTotalGrup = $totalGrup > 99 ? '99+' : (string) $totalGrup;
            @endphp
            <div class="sidebar-group" data-sidebar-group-wrap="{{ $kelompok['slug'] }}" data-terbuka="1">
                <button type="button"
                    class="sidebar-group-header"
                    data-sidebar-group="{{ $kelompok['slug'] }}"
                    aria-expanded="true"
                    aria-controls="sidebar-grup-{{ $kelompok['slug'] }}">
                    <span class="sidebar-group-title">{{ $kelompok['judul'] }}</span>
                    <span class="sidebar-group-meta">
                        <span data-sidebar-group-badge="{{ $kelompok['slug'] }}"
                            data-group-judul="{{ $kelompok['judul'] }}"
                            @if ($totalGrup > 0) title="{{ $totalGrup }} item aktif pada {{ $kelompok['judul'] }}" @endif
                            class="sidebar-group-badge inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1.5 font-semibold leading-none tracking-normal normal-case tabular-nums ring-1 ring-inset ring-white/20 {{ $totalGrup > 0 ? '' : 'hidden' }}"><span class="sidebar-group-badge-teks" data-sidebar-group-badge-teks>{{ $teksTotalGrup }}</span></span>
                        <x-ikon nama="chevron-down" kelas="sidebar-group-chevron" />
                    </span>
                </button>
                <div id="sidebar-grup-{{ $kelompok['slug'] }}" class="sidebar-group-panel">
                    <div class="sidebar-group-inner">
                        <ul class="sidebar-list">
                            @foreach ($kelompok['menu'] as $item)
                                @php
                                    $aktif = $ruteAktif === $item['route'];
                                    $kunciBadge = $item['badge_key'] ?? null;
                                    $angkaBadge = $kunciBadge !== null ? (int) ($sidebarBadges[$kunciBadge] ?? 0) : 0;
                                    $ketBadge = $item['badge_ket'] ?? '';
                                    $teksBadge = $angkaBadge > 99 ? '99+' : (string) $angkaBadge;
                                    $judulTautan = $angkaBadge > 0 && $ketBadge !== ''
                                        ? "{$item['label']} ({$angkaBadge} {$ketBadge})"
                                        : $item['label'];
                                @endphp
                                <li>
                                    <a href="{{ route($item['route']) }}"
                                        class="sidebar-link"
                                        data-menu-aktif="{{ implode(' ', $item['aktif']) }}"
                                        data-label-dasar="{{ $item['label'] }}"
                                        @if ($kunciBadge) data-badge-ket="{{ $ketBadge }}" @endif
                                        style="--i: {{ $loop->index }}"
                                        title="{{ $judulTautan }}"
                                        @if ($aktif) data-aktif="1" aria-current="page" @endif>
                                        <x-ikon :nama="$item['icon']" kelas="sidebar-icon" />
                                        <span class="sidebar-label">{{ $item['label'] }}</span>
                                        @if ($kunciBadge)
                                            <span data-sidebar-badge="{{ $kunciBadge }}"
                                                data-badge-varian="{{ $item['badge_varian'] }}"
                                                data-badge-angka="{{ $angkaBadge }}"
                                                @if ($angkaBadge > 0) title="{{ $angkaBadge }} {{ $ketBadge }}" @endif
                                                class="sidebar-badge sidebar-badge--{{ $item['badge_varian'] }} tracking-normal normal-case tabular-nums {{ $angkaBadge > 0 ? '' : 'hidden' }}"><span class="sidebar-badge-teks" data-sidebar-badge-teks>{{ $teksBadge }}</span></span>
                                        @endif
                                        <span class="sidebar-indicator" aria-hidden="true"></span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endforeach
    </nav>

    <div class="sidebar-footer">
        <form method="POST" action="{{ route('logout') }}" data-confirm data-confirm-title="Keluar dari aplikasi?" data-confirm-message="Sesi Anda akan diakhiri dan Anda perlu masuk kembali untuk melanjutkan." data-confirm-label="Ya, keluar" data-confirm-ikon="log-out">
            @csrf
            <button type="submit" class="sidebar-link sidebar-link-keluar" title="Keluar dari aplikasi">
                <x-ikon nama="log-out" kelas="sidebar-icon" />
                <span class="sidebar-label">Keluar dari aplikasi</span>
            </button>
        </form>
    </div>

    <script>
        // Terapkan state buka/tutup grup sidebar sebelum paint pertama (anti-FOUC) + jaga grup rute aktif tetap terbuka.
        (() => {
            try {
                const mentah = localStorage.getItem('klinik_sidebar_groups_v1');
                if (!mentah) return;
                const state = JSON.parse(mentah);
                if (!state || typeof state !== 'object') return;
                let berubah = false;
                document.querySelectorAll('#sidebar [data-sidebar-group-wrap]').forEach((grup) => {
                    const slug = grup.getAttribute('data-sidebar-group-wrap');
                    if (!slug) return;
                    const punyaAktif = Array.from(grup.querySelectorAll('.sidebar-link')).some((el) => el.dataset.aktif === '1');
                    if (punyaAktif) {
                        if (state[slug] === false) {
                            state[slug] = true;
                            berubah = true;
                        }
                        return;
                    }
                    if (state[slug] === false) {
                        grup.setAttribute('data-terbuka', '0');
                        grup.querySelector('[data-sidebar-group]')?.setAttribute('aria-expanded', 'false');
                    }
                });
                if (berubah) {
                    localStorage.setItem('klinik_sidebar_groups_v1', JSON.stringify(state));
                }
            } catch {
                /* mode privat */
            }
        })();
    </script>
</aside>
