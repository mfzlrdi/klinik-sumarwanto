/**
 * Navigasi klien untuk shell aplikasi (persistent application shell).
 *
 * Sidebar dan navbar tidak pernah dibuat ulang: hanya wadah [data-halaman]
 * yang diganti. URL, Back/Forward, refresh, deep link, dan bookmark tetap
 * berperilaku normal karena seluruh riwayat memakai History API.
 *
 * Bila apa pun gagal (server error, sesi habis, bukan halaman shell, browser
 * tanpa dukungan), navigasi otomatis jatuh ke pemuatan halaman penuh.
 */

const SELEKTOR_HALAMAN = '[data-halaman]';
const SELEKTOR_SKRIP = '[data-skrip-halaman]';
const SELEKTOR_KEMAJUAN = '[data-kemajuan-navigasi]';
const SELEKTOR_PENGUMUMAN = '[data-pengumuman-navigasi]';

const KUNCI_RIWAYAT = 'klinikShell';
const KUNCI_GRUP_SIDEBAR = 'klinik_sidebar_groups_v1';
const JEDA_KEMAJUAN = 150;
const KELAS_GULIR_INSTAN = 'gulir-instan';

/** @type {AbortController|null} */
let pembatal = null;
let nomorPermintaan = 0;
let siap = false;
let grupSidebarSiap = false;
let gulirTersimpan = new Map();
let gulirBerikutnya = null;

/** @type {((info: { url: string, arah: 'maju'|'mundur' }) => void)|null} */
let setelahGanti = null;

/** @type {(() => void)|null} */
let sebelumGanti = null;

/**
 * @param {string} url
 * @returns {string}
 */
function kunciGulir(url) {
    try {
        const alamat = new URL(url, window.location.href);

        return `${alamat.pathname}${alamat.search}`;
    } catch {
        return url;
    }
}

/**
 * @param {string} a
 * @param {string} b
 * @returns {boolean}
 */
function urlSetara(a, b) {
    try {
        const pertama = new URL(a, window.location.href);
        const kedua = new URL(b, window.location.href);

        return pertama.origin === kedua.origin
            && pertama.pathname === kedua.pathname
            && pertama.search === kedua.search;
    } catch {
        return false;
    }
}

/**
 * @returns {boolean}
 */
function halamanShellTersedia() {
    return document.querySelector(SELEKTOR_HALAMAN) !== null;
}

/**
 * @param {boolean} aktif
 */
function aturKemajuan(aktif) {
    const bar = document.querySelector(SELEKTOR_KEMAJUAN);
    if (!bar) {
        return;
    }

    bar.dataset.aktif = aktif ? '1' : '0';
}

/**
 * @param {string} judul
 */
function umumkan(judul) {
    const wadah = document.querySelector(SELEKTOR_PENGUMUMAN);
    if (wadah) {
        wadah.textContent = judul;
    }
}

/**
 * Gulir tanpa animasi agar perpindahan halaman tidak terasa "meluncur".
 *
 * @param {number} posisi
 */
function gulirKe(posisi) {
    const akar = document.documentElement;
    akar.classList.add(KELAS_GULIR_INSTAN);

    window.scrollTo({ top: posisi, left: 0, behavior: 'auto' });

    window.requestAnimationFrame(() => {
        window.requestAnimationFrame(() => akar.classList.remove(KELAS_GULIR_INSTAN));
    });
}

/**
 * Simpan posisi gulir halaman yang sedang aktif sebelum ditinggalkan.
 */
function simpanGulir() {
    gulirTersimpan.set(kunciGulir(window.location.href), window.scrollY);
}

/**
 * Bungkus elemen <script> dari dokumen hasil fetch agar ikut dieksekusi ulang.
 *
 * @param {Element|null} sumber
 * @returns {HTMLDivElement}
 */
function siapkanSkrip(sumber) {
    const wadah = document.createElement('div');
    wadah.setAttribute('data-skrip-halaman', '');

    if (!sumber) {
        return wadah;
    }

    for (const simpul of Array.from(sumber.childNodes)) {
        const adalahSkrip = simpul.nodeType === Node.ELEMENT_NODE && simpul.tagName === 'SCRIPT';

        if (!adalahSkrip) {
            wadah.appendChild(simpul.cloneNode(true));
            continue;
        }

        const skrip = document.createElement('script');
        for (const atribut of Array.from(simpul.attributes)) {
            skrip.setAttribute(atribut.name, atribut.value);
        }
        skrip.textContent = simpul.textContent;
        wadah.appendChild(skrip);
    }

    return wadah;
}

/**
 * Terapkan dokumen hasil fetch ke shell yang sedang hidup.
 *
 * @param {Document} dokumen
 * @param {URL} alamat
 * @param {{ tambahRiwayat: boolean, fokus: boolean, pulihkanGulir: boolean }} opsi
 */
function terapkanDokumen(dokumen, alamat, opsi) {
    const isiBaru = dokumen.querySelector(SELEKTOR_HALAMAN);
    const isiLama = document.querySelector(SELEKTOR_HALAMAN);

    if (!isiBaru || !isiLama) {
        throw new Error('Halaman tujuan bukan bagian dari shell aplikasi.');
    }

    const judul = dokumen.title;
    const csrf = dokumen.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    if (csrf && window.axios) {
        window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrf;
    }

    if (typeof sebelumGanti === 'function') {
        sebelumGanti();
    }

    if (opsi.tambahRiwayat && !urlSetara(alamat.href, window.location.href)) {
        window.history.pushState(
            { [KUNCI_RIWAYAT]: true, url: alamat.href },
            '',
            alamat.href,
        );
    }

    isiLama.replaceWith(document.importNode(isiBaru, true));

    const skripLama = document.querySelector(SELEKTOR_SKRIP);
    const skripBaru = siapkanSkrip(dokumen.querySelector(SELEKTOR_SKRIP));

    if (skripLama) {
        skripLama.replaceWith(skripBaru);
    } else {
        document.body.appendChild(skripBaru);
    }

    if (judul) {
        document.title = judul;
    }

    if (typeof window.renderLucide === 'function') {
        window.renderLucide(document.querySelector(SELEKTOR_HALAMAN));
    }

    document.dispatchEvent(new CustomEvent('klinik:halaman-diganti', { detail: { url: alamat.href } }));

    if (typeof setelahGanti === 'function') {
        try {
            setelahGanti({ url: alamat.href, arah: opsi.tambahRiwayat ? 'maju' : 'mundur' });
        } catch (kesalahan) {
            // Gangguan pada fitur satu halaman tidak boleh membatalkan navigasi.
            console.error('Gagal menyiapkan halaman:', kesalahan);
        }
    }

    pastikanGrupAktifTerbuka();
    sinkronBadgeSidebarDariDokumen(dokumen);

    umumkan(document.title);

    if (opsi.fokus) {
        const sasaran = document.querySelector(SELEKTOR_HALAMAN);
        sasaran?.focus?.({ preventScroll: true });
    }
}

/**
 * Jalankan pergantian konten dengan View Transition bila tersedia.
 *
 * @param {Document} dokumen
 * @param {URL} alamat
 * @param {{ tambahRiwayat: boolean, fokus: boolean, pulihkanGulir: boolean, nomor: number }} opsi
 * @returns {Promise<void>}
 */
async function jalankanTransisi(dokumen, alamat, opsi) {
    const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const tanpaTransisi = () => {
        terapkanDokumen(dokumen, alamat, opsi);
    };

    if (opsi.pulihkanGulir) {
        gulirBerikutnya = gulirTersimpan.get(kunciGulir(alamat.href)) ?? 0;
    } else {
        gulirBerikutnya = 0;
    }

    const bolehTransisi = typeof document.startViewTransition === 'function'
        && !kurangiGerak
        && document.visibilityState === 'visible';

    if (bolehTransisi) {
        const transisi = document.startViewTransition(tanpaTransisi);

        // Ketiga promise dapat ditolak saat transisi dibatalkan (mis. tab
        // disembunyikan); semuanya ditangani agar tidak jadi unhandled rejection.
        transisi.ready.catch(() => {});
        transisi.updateCallbackDone.catch(() => {});

        try {
            await transisi.finished;
        } catch {
            /* Transisi dibatalkan browser; konten sudah terpasang. */
        }
    } else {
        tanpaTransisi();

        if (!kurangiGerak) {
            const wadah = document.querySelector(SELEKTOR_HALAMAN);

            wadah?.classList.add('halaman-masuk');
            wadah?.addEventListener('animationend', () => wadah.classList.remove('halaman-masuk'), { once: true });
        }

        await new Promise((selesai) => {
            window.requestAnimationFrame(() => window.requestAnimationFrame(selesai));
        });
    }

    if (opsi.nomor !== nomorPermintaan) {
        return;
    }

    gulirKe(gulirBerikutnya ?? 0);
    gulirBerikutnya = null;
}

/**
 * Muat URL tujuan dan ganti konten halaman tanpa memuat ulang dokumen.
 *
 * @param {string} tujuan
 * @param {{ tambahRiwayat?: boolean, fokus?: boolean, pulihkanGulir?: boolean }} [opsi]
 * @returns {Promise<void>}
 */
export async function navigasiKe(tujuan, opsi = {}) {
    if (!siap) {
        return;
    }

    const alamat = new URL(tujuan, window.location.href);

    if (alamat.origin !== window.location.origin) {
        window.location.assign(alamat.href);

        return;
    }

    if (!urlSetara(alamat.href, window.location.href)) {
        simpanGulir();
    }

    const tambahRiwayat = opsi.tambahRiwayat ?? true;
    const nomor = ++nomorPermintaan;

    pembatal?.abort();
    pembatal = new AbortController();
    const pembatalIni = pembatal;

    const timerKemajuan = window.setTimeout(() => {
        if (nomor === nomorPermintaan) {
            aturKemajuan(true);
        }
    }, JEDA_KEMAJUAN);

    try {
        const respons = await fetch(alamat.href, {
            signal: pembatalIni.signal,
            credentials: 'same-origin',
            headers: {
                Accept: 'text/html',
                'X-Requested-With': 'XMLHttpRequest',
                'X-Klinik-Navigasi': '1',
            },
        });

        if (nomor !== nomorPermintaan) {
            return;
        }

        if (!respons.ok) {
            throw new Error(`Status ${respons.status}`);
        }

        const tipe = respons.headers.get('content-type') ?? '';
        if (!tipe.includes('text/html')) {
            throw new Error('Respons bukan HTML.');
        }

        const dokumen = new DOMParser().parseFromString(await respons.text(), 'text/html');

        if (!dokumen.querySelector(SELEKTOR_HALAMAN)) {
            throw new Error('Respons bukan halaman shell.');
        }

        await jalankanTransisi(dokumen, alamat, {
            tambahRiwayat,
            fokus: opsi.fokus ?? false,
            pulihkanGulir: opsi.pulihkanGulir ?? false,
            nomor,
        });
    } catch (kesalahan) {
        if (kesalahan?.name === 'AbortError' || nomor !== nomorPermintaan) {
            return;
        }

        // Jaring pengaman: perilaku browser standar, bukan halaman kosong.
        window.location.assign(alamat.href);
    } finally {
        window.clearTimeout(timerKemajuan);

        if (nomor === nomorPermintaan) {
            aturKemajuan(false);
        }
    }
}

/**
 * Apakah tautan boleh ditangani navigasi klien?
 *
 * @param {HTMLAnchorElement} tautan
 * @returns {boolean}
 */
function tautanBolehDinavigasi(tautan) {
    if (tautan.hasAttribute('download') || tautan.hasAttribute('data-navigasi-penuh')) {
        return false;
    }

    if (tautan.target && tautan.target !== '_self') {
        return false;
    }

    if (tautan.dataset.navigasi === 'penuh') {
        return false;
    }

    const href = tautan.getAttribute('href') ?? '';
    if (href === '' || href.startsWith('#') || /^(mailto|tel|sms|javascript):/i.test(href)) {
        return false;
    }

    try {
        const alamat = new URL(tautan.href, window.location.href);

        return alamat.origin === window.location.origin && /^https?:$/.test(alamat.protocol);
    } catch {
        return false;
    }
}

/**
 * @param {MouseEvent} event
 */
function tanganiKlik(event) {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    const tautan = event.target instanceof Element ? event.target.closest('a[href]') : null;
    if (!tautan || !tautanBolehDinavigasi(tautan)) {
        return;
    }

    const alamat = new URL(tautan.href, window.location.href);

    // Tautan ke bagian halaman yang sama: biarkan browser menggulir.
    if (alamat.hash && urlSetara(alamat.href, window.location.href)) {
        return;
    }

    event.preventDefault();
    navigasiKe(alamat.href, { fokus: event.detail === 0 });
}

/**
 * Formulir GET (pencarian, filter, pagination) juga dinavigasi tanpa reload.
 *
 * @param {SubmitEvent} event
 */
function tanganiKirim(event) {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || event.defaultPrevented) {
        return;
    }

    if ((form.method || 'get').toLowerCase() !== 'get') {
        return;
    }

    if (form.target && form.target !== '_self') {
        return;
    }

    if (form.dataset.navigasi === 'penuh' || form.hasAttribute('data-navigasi-penuh')) {
        return;
    }

    event.preventDefault();

    const parameter = new URLSearchParams();
    for (const [kunci, nilai] of new FormData(form).entries()) {
        if (typeof nilai === 'string' && nilai !== '') {
            parameter.append(kunci, nilai);
        }
    }

    const alamat = new URL(form.getAttribute('action') || window.location.href, window.location.href);
    alamat.search = parameter.toString();

    navigasiKe(alamat.href);
}

/**
 * @param {PopStateEvent} event
 */
function tanganiPopstate() {
    if (!siap) {
        return;
    }

    navigasiKe(window.location.href, {
        tambahRiwayat: false,
        pulihkanGulir: true,
        fokus: false,
    });
}

/**
 * Aktifkan navigasi klien pada shell aplikasi.
 *
 * @param {{
 *   sebelumGanti?: () => void,
 *   setelahGanti?: (info: { url: string, arah: 'maju'|'mundur' }) => void,
 * }} [opsi]
 * @returns {boolean} true bila navigasi klien aktif.
 */
export function inisialisasiNavigasi(opsi = {}) {
    inisialisasiGrupSidebar();

    if (siap) {
        return true;
    }

    const didukung = typeof window.fetch === 'function'
        && typeof window.history?.pushState === 'function'
        && typeof window.DOMParser === 'function';

    if (!didukung || !halamanShellTersedia()) {
        return false;
    }

    siap = true;
    setelahGanti = opsi.setelahGanti ?? null;
    sebelumGanti = opsi.sebelumGanti ?? null;

    if ('scrollRestoration' in window.history) {
        window.history.scrollRestoration = 'manual';
    }

    document.addEventListener('click', tanganiKlik);
    document.addEventListener('submit', tanganiKirim);
    window.addEventListener('popstate', tanganiPopstate);
    window.addEventListener('pagehide', simpanGulir);

    // Tandai entri riwayat awal agar konsisten dengan entri hasil pushState.
    try {
        window.history.replaceState(
            { [KUNCI_RIWAYAT]: true, url: window.location.href },
            '',
            window.location.href,
        );
    } catch {
        /* Beberapa browser membatasi replaceState; abaikan. */
    }

    return true;
}

/**
 * Apakah navigasi klien sedang aktif di halaman ini.
 *
 * @returns {boolean}
 */
export function navigasiKlienAktif() {
    return siap;
}

/* ==========================================================================
   GRUP SIDEBAR COLLAPSIBLE & SINKRONISASI BADGE ANGKA REAL-TIME
   ========================================================================== */

/**
 * @returns {Record<string, boolean>}
 */
function bacaStateGrupSidebar() {
    try {
        const mentah = window.localStorage.getItem(KUNCI_GRUP_SIDEBAR);
        if (!mentah) {
            return {};
        }
        const hasil = JSON.parse(mentah);

        return hasil && typeof hasil === 'object' ? hasil : {};
    } catch {
        return {};
    }
}

/**
 * @param {Record<string, boolean>} state
 */
function simpanStateGrupSidebar(state) {
    try {
        window.localStorage.setItem(KUNCI_GRUP_SIDEBAR, JSON.stringify(state));
    } catch {
        /* mode privat / kuota penuh */
    }
}

/**
 * @param {Element} grupEl
 * @param {boolean} terbuka
 */
function terapkanStateGrupEl(grupEl, terbuka) {
    grupEl.setAttribute('data-terbuka', terbuka ? '1' : '0');
    grupEl.querySelector('[data-sidebar-group]')?.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
}

/**
 * Pastikan grup yang memuat rute aktif saat ini selalu terbuka agar indikator menu terlihat.
 */
export function pastikanGrupAktifTerbuka() {
    const tautanAktif = document.querySelector('#sidebar [data-aktif="1"]');
    const grup = tautanAktif?.closest('[data-sidebar-group-wrap]');
    if (!grup || grup.getAttribute('data-terbuka') !== '0') {
        return;
    }

    terapkanStateGrupEl(grup, true);

    const slug = grup.getAttribute('data-sidebar-group-wrap');
    if (slug) {
        const state = bacaStateGrupSidebar();
        state[slug] = true;
        simpanStateGrupSidebar(state);
    }
}

/**
 * Hitung ulang badge ringkas pada header tiap grup berdasarkan jumlah badge item di dalamnya.
 */
export function perbaruiRingkasanGrupSidebar() {
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) {
        return;
    }

    for (const grup of sidebar.querySelectorAll('[data-sidebar-group-wrap]')) {
        const badgeGrup = grup.querySelector('[data-sidebar-group-badge]');
        if (!badgeGrup) {
            continue;
        }

        let total = 0;
        for (const badgeItem of grup.querySelectorAll('[data-sidebar-badge]')) {
            total += Math.max(0, Number.parseInt(badgeItem.dataset.badgeAngka || '0', 10) || 0);
        }

        const targetTeks = badgeGrup.querySelector('[data-sidebar-group-badge-teks]') || badgeGrup;
        targetTeks.textContent = total > 99 ? '99+' : String(total);
        badgeGrup.classList.toggle('hidden', total <= 0);

        const judul = badgeGrup.getAttribute('data-group-judul') || '';
        if (total > 0 && judul !== '') {
            badgeGrup.setAttribute('title', `${total} item aktif pada ${judul}`);
        } else {
            badgeGrup.removeAttribute('title');
        }
    }
}

/**
 * Perbarui angka badge notifikasi pada menu sidebar secara real-time tanpa reload.
 *
 * @param {Record<string, number>} petaBadge
 */
export function perbaruiBadgeSidebar(petaBadge) {
    if (!petaBadge || typeof petaBadge !== 'object') {
        return;
    }

    const sidebar = document.getElementById('sidebar');
    if (!sidebar) {
        return;
    }

    for (const [kunci, nilai] of Object.entries(petaBadge)) {
        const badge = sidebar.querySelector(`[data-sidebar-badge="${kunci}"]`);
        if (!(badge instanceof HTMLElement)) {
            continue;
        }

        const angka = Math.max(0, Number.parseInt(String(nilai ?? 0), 10) || 0);
        badge.dataset.badgeAngka = String(angka);
        const targetTeks = badge.querySelector('[data-sidebar-badge-teks]') || badge;
        targetTeks.textContent = angka > 99 ? '99+' : String(angka);
        badge.classList.toggle('hidden', angka <= 0);

        const link = badge.closest('.sidebar-link');
        const labelDasar = link?.getAttribute('data-label-dasar') || '';
        const ket = link?.getAttribute('data-badge-ket') || '';

        if (angka > 0 && ket !== '') {
            badge.setAttribute('title', `${angka} ${ket}`);
        } else {
            badge.removeAttribute('title');
        }

        if (link instanceof HTMLElement && labelDasar !== '') {
            const judulBaru = angka > 0 && ket !== '' ? `${labelDasar} (${angka} ${ket})` : labelDasar;
            if (link.dataset.judulAsli !== undefined) {
                link.dataset.judulAsli = judulBaru;
            } else {
                link.setAttribute('title', judulBaru);
            }
        }
    }

    perbaruiRingkasanGrupSidebar();
}

/**
 * Sinkronkan angka badge sidebar dari dokumen HTML hasil navigasi SPA klien (0 request tambahan).
 *
 * @param {Document} dokumen
 */
function sinkronBadgeSidebarDariDokumen(dokumen) {
    const peta = {};
    let ada = false;

    for (const badgeBaru of dokumen.querySelectorAll('#sidebar [data-sidebar-badge]')) {
        const kunci = badgeBaru.getAttribute('data-sidebar-badge');
        if (!kunci) {
            continue;
        }
        peta[kunci] = Number.parseInt(badgeBaru.getAttribute('data-badge-angka') || '0', 10) || 0;
        ada = true;
    }

    if (ada) {
        perbaruiBadgeSidebar(peta);
    }
}

/**
 * Aktifkan interaksi expand/collapse per kategori menu sidebar + sinkronisasi lintas tab.
 */
export function inisialisasiGrupSidebar() {
    if (grupSidebarSiap) {
        return;
    }

    const sidebar = document.getElementById('sidebar');
    if (!sidebar) {
        return;
    }

    grupSidebarSiap = true;

    sidebar.addEventListener('click', (event) => {
        const tombol = event.target instanceof Element ? event.target.closest('[data-sidebar-group]') : null;
        if (!tombol) {
            return;
        }

        const grup = tombol.closest('[data-sidebar-group-wrap]');
        const slug = tombol.getAttribute('data-sidebar-group');
        if (!grup || !slug) {
            return;
        }

        const terbukaSekarang = grup.getAttribute('data-terbuka') !== '0';
        const terbukaBaru = !terbukaSekarang;

        terapkanStateGrupEl(grup, terbukaBaru);

        const state = bacaStateGrupSidebar();
        state[slug] = terbukaBaru;
        simpanStateGrupSidebar(state);
    });

    window.addEventListener('storage', (event) => {
        if (event.key !== KUNCI_GRUP_SIDEBAR) {
            return;
        }

        const state = bacaStateGrupSidebar();
        for (const grup of sidebar.querySelectorAll('[data-sidebar-group-wrap]')) {
            const slug = grup.getAttribute('data-sidebar-group-wrap');
            if (!slug) {
                continue;
            }
            terapkanStateGrupEl(grup, state[slug] !== false);
        }

        pastikanGrupAktifTerbuka();
    });

    pastikanGrupAktifTerbuka();
    perbaruiRingkasanGrupSidebar();
}
