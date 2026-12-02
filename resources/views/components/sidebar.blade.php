@php
    $jalurSekarang = '/' . ltrim(request()->path(), '/');
    $jalurSekarang = rtrim($jalurSekarang, '/') !== '' ? rtrim($jalurSekarang, '/') : '/';

    $menuUtama = [
        ['route' => 'dashboard', 'icon' => 'home', 'label' => 'Dashboard', 'aktif' => ['/dashboard']],
    ];

    $menuLayanan = [
        ['route' => 'pasien.index', 'icon' => 'users', 'label' => 'Data Pasien', 'aktif' => ['/pasien']],
        ['route' => 'kunjungan.index', 'icon' => 'clipboard-list', 'label' => 'Antrean & Kunjungan', 'aktif' => ['/kunjungan', '/pemeriksaan']],
    ];
    if ($pengguna->memilikiPeran('resepsionis', 'administrator')) {
        $menuLayanan[] = ['route' => 'kunjungan.create', 'icon' => 'user-plus', 'label' => 'Pendaftaran', 'aktif' => ['/kunjungan/buat']];
        $menuLayanan[] = ['route' => 'pemenuhan.index', 'icon' => 'package-check', 'label' => 'Tindak Lanjut Obat', 'aktif' => ['/pemenuhan']];
    }
    if ($pengguna->memilikiPeran('dokter', 'administrator')) {
        $menuLayanan[] = ['route' => 'resep.index', 'icon' => 'pill', 'label' => 'Resep', 'aktif' => ['/resep']];
    }

    $menuAdmin = [];
    if ($pengguna->memilikiPeran('administrator')) {
        $menuAdmin = [
            ['route' => 'obat.index', 'icon' => 'pill-bottle', 'label' => 'Katalog Obat', 'aktif' => ['/obat']],
            ['route' => 'pengguna.index', 'icon' => 'user-cog', 'label' => 'Pengguna', 'aktif' => ['/pengguna']],
            ['route' => 'dokter.index', 'icon' => 'stethoscope', 'label' => 'Data Dokter', 'aktif' => ['/dokter']],
            ['route' => 'laporan.index', 'icon' => 'bar-chart-3', 'label' => 'Laporan', 'aktif' => ['/laporan']],
            ['route' => 'analitik.index', 'icon' => 'trending-up', 'label' => 'Analitik Praktik', 'aktif' => ['/analitik']],
            ['route' => 'pengaturan.index', 'icon' => 'settings', 'label' => 'Pengaturan', 'aktif' => ['/pengaturan']],
            ['route' => 'catatan-aktivitas.index', 'icon' => 'scroll-text', 'label' => 'Catatan Aktivitas', 'aktif' => ['/catatan-aktivitas']],
        ];
    }

    $menuAkun = [
        ['route' => 'notifikasi.index', 'icon' => 'bell', 'label' => 'Riwayat Notifikasi', 'aktif' => ['/notifikasi']],
    ];

    $kelompokMenu = collect([
        ['judul' => 'Menu Utama', 'menu' => $menuUtama],
        ['judul' => 'Layanan', 'menu' => $menuLayanan],
        ['judul' => 'Administrasi', 'menu' => $menuAdmin],
        ['judul' => 'Akun', 'menu' => $menuAkun],
    ])->filter(fn (array $kelompok) => count($kelompok['menu']) > 0);

    // Menu aktif = awalan terpanjang yang cocok, sama dengan aturan di JavaScript.
    // Contoh: /kunjungan/buat hanya mengaktifkan Pendaftaran, bukan Antrean.
    $ruteAktif = null;
    $panjangAktif = -1;
    foreach ($kelompokMenu as $kelompok) {
        foreach ($kelompok['menu'] as $item) {
            foreach ($item['aktif'] as $pola) {
                $cocok = $jalurSekarang === $pola || str_starts_with($jalurSekarang, $pola . '/');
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
            <div class="sidebar-group">
                <p class="sidebar-section-title">{{ $kelompok['judul'] }}</p>
                <ul class="sidebar-list">
                    @foreach ($kelompok['menu'] as $item)
                        @php($aktif = $ruteAktif === $item['route'])
                        <li>
                            <a href="{{ route($item['route']) }}"
                                class="sidebar-link"
                                data-menu-aktif="{{ implode(' ', $item['aktif']) }}"
                                style="--i: {{ $loop->index }}"
                                title="{{ $item['label'] }}"
                                @if ($aktif) data-aktif="1" aria-current="page" @endif>
                                <x-ikon :nama="$item['icon']" kelas="sidebar-icon" />
                                <span class="sidebar-label">{{ $item['label'] }}</span>
                                <span class="sidebar-indicator" aria-hidden="true"></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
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
</aside>
