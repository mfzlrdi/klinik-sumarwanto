/**
 * Koreografi mikro-interaksi & sinkronisasi real-time untuk seluruh tombol
 * penanda baca notifikasi (halaman /notifikasi dan dropdown navbar).
 */

import { perbaruiBadgeSidebar } from './navigasi';

export const EVENT_NOTIFIKASI_DIPERBARUI = 'klinik:notifikasi-diperbarui';

const DURASI_KONFIRMASI_MS = 560;
const DURASI_KONFIRMASI_REDUCED_MS = 40;
const STAGGER_ITEM_MS = 38;
const MAKS_STAGGER_MS = 240;

const mediaReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

/**
 * @returns {boolean}
 */
function gerakDikurangi() {
    return mediaReducedMotion.matches;
}

/**
 * @returns {number}
 */
function jedaKonfirmasi() {
    return gerakDikurangi() ? DURASI_KONFIRMASI_REDUCED_MS : DURASI_KONFIRMASI_MS;
}

/**
 * Umumkan perubahan status untuk pembaca layar (aria-live="polite").
 *
 * @param {string} pesan
 */
function umumkanStatus(pesan) {
    const live = document.querySelector('[data-notif-live-region]');
    if (!live || !pesan) {
        return;
    }

    live.textContent = '';
    window.requestAnimationFrame(() => {
        live.textContent = pesan;
    });
}

/**
 * Atur fase state tombol animasi (idle | loading | success | settled).
 *
 * @param {HTMLButtonElement | null} tombol
 * @param {'idle' | 'loading' | 'success' | 'settled'} state
 */
export function aturStateTombolNotif(tombol, state) {
    if (!(tombol instanceof HTMLButtonElement)) {
        return;
    }

    const labelEl = tombol.querySelector('[data-notif-btn-label]');
    const labelAwal = tombol.dataset.labelAwal || 'Tandai dibaca';
    const labelSukses = tombol.dataset.labelSukses || 'Dibaca';
    const labelSelesai = tombol.dataset.labelSelesai || labelSukses;

    // Paksa restart animasi SVG saat masuk fase sukses.
    if (state === 'success') {
        tombol.dataset.state = 'idle';
        void tombol.offsetWidth;
    }

    tombol.dataset.state = state;

    if (state === 'loading') {
        tombol.disabled = true;
        tombol.setAttribute('aria-busy', 'true');

        return;
    }

    tombol.removeAttribute('aria-busy');

    if (state === 'success') {
        tombol.disabled = true;
        if (labelEl) {
            labelEl.textContent = labelSukses;
        }

        return;
    }

    if (state === 'settled') {
        tombol.disabled = true;
        if (labelEl) {
            labelEl.textContent = labelSelesai;
        }

        return;
    }

    tombol.disabled = false;
    if (labelEl) {
        labelEl.textContent = labelAwal;
    }
}

/**
 * Sinkronkan tombol "Tandai semua dibaca" di dropdown topbar berdasarkan jumlah belum dibaca.
 *
 * @param {number} belumDibaca
 */
export function sinkronTombolDropdownNotif(belumDibaca) {
    const tombol = document.querySelector('[data-notifikasi-tandai-semua]');
    if (!(tombol instanceof HTMLButtonElement)) {
        return;
    }

    // Jangan interupsi animasi loading/success yang sedang berlangsung.
    if (tombol.dataset.state === 'loading' || tombol.dataset.state === 'success') {
        return;
    }

    aturStateTombolNotif(tombol, belumDibaca > 0 ? 'idle' : 'settled');
}

/**
 * Pudarkan titik belum dibaca pada elemen tertentu dengan opsional stagger.
 *
 * @param {Element | null} titik
 * @param {number} [delayMs]
 */
function pudarkanTitikUnread(titik, delayMs = 0) {
    if (!(titik instanceof HTMLElement) || titik.dataset.fading === '1') {
        return;
    }

    titik.dataset.fading = '1';
    if (delayMs > 0 && !gerakDikurangi()) {
        titik.style.setProperty('--notif-stagger', `${delayMs}ms`);
    }
    titik.classList.add('is-fading');
    window.setTimeout(() => {
        titik.remove();
    }, (gerakDikurangi() ? 10 : 240) + delayMs);
}

/**
 * Perbarui ringkasan angka pagination pada tab Belum dibaca ketika item keluar dari daftar.
 *
 * @param {HTMLElement} halaman
 * @param {number} sisaBelumDibaca
 */
function perbaruiRingkasanPagination(halaman, sisaBelumDibaca) {
    const list = halaman.querySelector('[data-notif-list]');
    const sisaDiDom = list ? list.querySelectorAll('[data-notif-card]:not(.is-leaving)').length : 0;
    const paginationWrap = halaman.querySelector('[data-notif-pagination-wrap]');

    if (sisaDiDom <= 0) {
        const kontainer = halaman.querySelector('[data-notif-kontainer-daftar]');
        const templateKosong = halaman.querySelector('[data-notif-empty-template]');
        if (kontainer && templateKosong instanceof HTMLTemplateElement) {
            kontainer.innerHTML = '';
            kontainer.appendChild(templateKosong.content.cloneNode(true));
            window.renderLucide?.(kontainer);
        }

        return;
    }

    if (!paginationWrap) {
        return;
    }

    const totalBaru = Math.max(sisaDiDom, sisaBelumDibaca);
    const teksRentang = paginationWrap.querySelectorAll('p > span.font-semibold');
    if (teksRentang.length >= 2) {
        teksRentang[0].textContent = `1-${sisaDiDom}`;
        teksRentang[1].textContent = String(totalBaru);
    }
}

/**
 * Animasikan kartu keluar dengan collapse grid-row halus (khusus tab Belum dibaca).
 *
 * @param {HTMLElement} kartu
 * @param {HTMLElement} halaman
 * @param {number} sisaBelumDibaca
 */
function keluarkanKartuHalus(kartu, halaman, sisaBelumDibaca) {
    if (kartu.classList.contains('is-leaving')) {
        return;
    }

    kartu.classList.add('is-leaving');
    const durasi = gerakDikurangi() ? 20 : 270;

    window.setTimeout(() => {
        kartu.remove();
        perbaruiRingkasanPagination(halaman, sisaBelumDibaca);
    }, durasi);
}

/**
 * Ubah tampilan satu kartu notifikasi di halaman /notifikasi menjadi status sudah dibaca.
 *
 * @param {HTMLElement} kartu
 * @param {{ delayMs?: number, jalankanAnimasiTombol?: boolean, halaman: HTMLElement, sisaBelumDibaca: number }} opsi
 */
function tandaiKartuDibacaDiDom(kartu, { delayMs = 0, jalankanAnimasiTombol = false, halaman, sisaBelumDibaca }) {
    if (kartu.dataset.dibaca === '1') {
        return;
    }

    kartu.dataset.dibaca = '1';
    const permukaan = kartu.querySelector('[data-notif-card-surface]');
    permukaan?.classList.remove('bg-teal-50/30');

    const titik = kartu.querySelector('[data-notif-card-dot]');
    pudarkanTitikUnread(titik, delayMs);

    const tombol = kartu.querySelector('[data-notif-btn-baca]');
    const filter = halaman.dataset.filter || '';

    if (tombol instanceof HTMLButtonElement) {
        if (jalankanAnimasiTombol) {
            aturStateTombolNotif(tombol, 'success');
        } else {
            aturStateTombolNotif(tombol, 'settled');
        }
    }

    const selesaiSetelah = jalankanAnimasiTombol ? jedaKonfirmasi() : delayMs + (gerakDikurangi() ? 20 : 180);

    window.setTimeout(() => {
        if (!kartu.isConnected) {
            return;
        }

        if (filter === 'belum') {
            keluarkanKartuHalus(kartu, halaman, sisaBelumDibaca);

            return;
        }

        if (tombol instanceof HTMLButtonElement) {
            aturStateTombolNotif(tombol, 'settled');
        }
    }, selesaiSetelah);
}

/**
 * Perbarui tampilan dropdown notifikasi secara in-place tanpa flicker reload HTML.
 *
 * @param {HTMLElement | null} notifDaftar
 * @param {{ tipe: 'single' | 'bulk', idNotifikasi?: string | null }} detail
 */
function sinkronDaftarDropdownInPlace(notifDaftar, { tipe, idNotifikasi }) {
    if (!notifDaftar) {
        return;
    }

    const selector = tipe === 'single' && idNotifikasi
        ? `[data-notifikasi-item="${CSS.escape(idNotifikasi)}"]`
        : '[data-notifikasi-item][data-dibaca="0"]';

    const items = Array.from(notifDaftar.querySelectorAll(selector));
    items.forEach((item, indeks) => {
        const delay = tipe === 'bulk' ? Math.min(indeks * STAGGER_ITEM_MS, MAKS_STAGGER_MS) : 0;
        item.dataset.dibaca = '1';
        item.classList.remove('bg-teal-50/40');

        const avatar = item.querySelector('[data-notifikasi-avatar]');
        if (avatar) {
            avatar.classList.remove('bg-teal-solid', 'text-white');
            avatar.classList.add('bg-slate-100', 'text-slate-600');
        }

        const titik = item.querySelector('[data-notifikasi-titik-unread]');
        pudarkanTitikUnread(titik, delay);
    });
}

/**
 * Terapkan event sinkronisasi ke seluruh permukaan UI (topbar, dropdown, halaman /notifikasi, sidebar).
 *
 * @param {object} detail
 * @param {{ setBadge: (jumlah: number) => void, notifDaftar: HTMLElement | null }} konteks
 */
function terapkanSinkronisasiGlobal(detail, { setBadge, notifDaftar }) {
    const belumDibaca = Math.max(0, Number(detail.belum_dibaca ?? 0));

    // 1. Topbar bell badge
    setBadge(belumDibaca);

    // 2. Sidebar badges (termasuk Riwayat Notifikasi & grup AKUN)
    if (detail.sidebar_badges && typeof detail.sidebar_badges === 'object') {
        perbaruiBadgeSidebar(detail.sidebar_badges);
    } else {
        perbaruiBadgeSidebar({ riwayat_notifikasi: belumDibaca });
    }

    // 3. Dropdown topbar (item + tombol header)
    sinkronDaftarDropdownInPlace(notifDaftar, {
        tipe: detail.tipe,
        idNotifikasi: detail.id_notifikasi,
    });
    if (detail.sumber !== 'dropdown') {
        sinkronTombolDropdownNotif(belumDibaca);
    }

    // 4. Halaman /notifikasi (jika sedang terbuka, termasuk di belakang dropdown!)
    const halaman = document.querySelector('[data-halaman-notifikasi]');
    if (!(halaman instanceof HTMLElement)) {
        return;
    }

    const tabBadge = halaman.querySelector('[data-notif-tab-badge]');
    if (tabBadge) {
        tabBadge.textContent = belumDibaca > 99 ? '99+' : String(belumDibaca);
        tabBadge.classList.toggle('hidden', belumDibaca <= 0);
    }

    const tombolHeader = halaman.querySelector('[data-notif-btn-semua]');
    if (tombolHeader instanceof HTMLButtonElement && detail.sumber !== 'halaman-bulk') {
        if (belumDibaca <= 0 && tombolHeader.dataset.state !== 'loading' && tombolHeader.dataset.state !== 'success') {
            aturStateTombolNotif(tombolHeader, 'settled');
        }
    }

    if (detail.tipe === 'single' && detail.id_notifikasi) {
        const kartu = halaman.querySelector(`[data-notif-card="${CSS.escape(detail.id_notifikasi)}"]`);
        if (kartu instanceof HTMLElement && detail.sumber !== 'halaman-single') {
            tandaiKartuDibacaDiDom(kartu, {
                halaman,
                sisaBelumDibaca: belumDibaca,
                jalankanAnimasiTombol: false,
            });
        }

        return;
    }

    if (detail.tipe === 'bulk') {
        const kartuBelum = Array.from(halaman.querySelectorAll('[data-notif-card][data-dibaca="0"]'));
        kartuBelum.forEach((kartu, indeks) => {
            if (!(kartu instanceof HTMLElement)) {
                return;
            }
            const delay = Math.min(indeks * STAGGER_ITEM_MS, MAKS_STAGGER_MS);
            tandaiKartuDibacaDiDom(kartu, {
                halaman,
                sisaBelumDibaca: belumDibaca,
                delayMs: delay,
                jalankanAnimasiTombol: false,
            });
        });
    }
}

/**
 * Inisialisasi seluruh handler tombol penanda baca notifikasi (sekali per umur aplikasi).
 *
 * @param {{ setBadge: (jumlah: number) => void, notifDaftar: HTMLElement | null }} opsi
 */
export function inisialisasiAksiNotifikasi({ setBadge, notifDaftar }) {
    window.addEventListener(EVENT_NOTIFIKASI_DIPERBARUI, (event) => {
        if (!event.detail) {
            return;
        }
        terapkanSinkronisasiGlobal(event.detail, { setBadge, notifDaftar });
    });

    // Delegasi submit form di halaman /notifikasi (tahan navigasi SPA).
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        // --- Tombol 3: Tandai dibaca (satuan per kartu) ---
        if (form.matches('[data-notif-form-baca]')) {
            event.preventDefault();

            const tombol = form.querySelector('[data-notif-btn-baca]');
            if (!(tombol instanceof HTMLButtonElement) || tombol.disabled) {
                return;
            }

            const kartu = form.closest('[data-notif-card]');
            const halaman = form.closest('[data-halaman-notifikasi]');
            const idNotifikasi = form.dataset.notifId || kartu?.dataset.notifCard || null;

            aturStateTombolNotif(tombol, 'loading');

            try {
                const { data } = await window.axios.post(form.action, {}, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });

                const belumDibaca = Math.max(0, Number(data?.belum_dibaca ?? 0));
                umumkanStatus(data?.pesan || 'Notifikasi ditandai sudah dibaca.');

                if (kartu instanceof HTMLElement && halaman instanceof HTMLElement) {
                    tandaiKartuDibacaDiDom(kartu, {
                        halaman,
                        sisaBelumDibaca: belumDibaca,
                        jalankanAnimasiTombol: true,
                    });
                } else {
                    aturStateTombolNotif(tombol, 'success');
                }

                window.dispatchEvent(new CustomEvent(EVENT_NOTIFIKASI_DIPERBARUI, {
                    detail: {
                        tipe: 'single',
                        sumber: 'halaman-single',
                        id_notifikasi: data?.id_notifikasi ?? idNotifikasi,
                        jumlah_ditandai: data?.jumlah_ditandai ?? 1,
                        belum_dibaca: belumDibaca,
                        sidebar_badges: data?.sidebar_badges ?? null,
                    },
                }));
            } catch {
                aturStateTombolNotif(tombol, 'idle');
                window.tampilkanToast?.({
                    jenis: 'galat',
                    judul: 'Gagal memperbarui notifikasi',
                    pesan: 'Periksa koneksi Anda lalu coba tandai kembali.',
                });
            }

            return;
        }

        // --- Tombol 1: Tandai semua dibaca (header /notifikasi) ---
        if (form.matches('[data-notif-form-semua]')) {
            event.preventDefault();

            const tombol = form.querySelector('[data-notif-btn-semua]');
            if (!(tombol instanceof HTMLButtonElement) || tombol.disabled) {
                return;
            }

            aturStateTombolNotif(tombol, 'loading');

            try {
                const { data } = await window.axios.post(form.action, {}, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });

                const belumDibaca = Math.max(0, Number(data?.belum_dibaca ?? 0));
                aturStateTombolNotif(tombol, 'success');
                umumkanStatus(data?.pesan || 'Semua notifikasi ditandai sudah dibaca.');

                window.dispatchEvent(new CustomEvent(EVENT_NOTIFIKASI_DIPERBARUI, {
                    detail: {
                        tipe: 'bulk',
                        sumber: 'halaman-bulk',
                        id_notifikasi: null,
                        jumlah_ditandai: data?.jumlah_ditandai ?? 0,
                        belum_dibaca: belumDibaca,
                        sidebar_badges: data?.sidebar_badges ?? null,
                    },
                }));

                window.setTimeout(() => {
                    if (tombol.isConnected && tombol.dataset.state === 'success') {
                        aturStateTombolNotif(tombol, belumDibaca > 0 ? 'idle' : 'settled');
                    }
                }, jedaKonfirmasi());
            } catch {
                aturStateTombolNotif(tombol, 'idle');
                window.tampilkanToast?.({
                    jenis: 'galat',
                    judul: 'Gagal menandai semua dibaca',
                    pesan: 'Terjadi gangguan jaringan. Silakan coba beberapa saat lagi.',
                });
            }
        }
    });

    // --- Tombol 2: Tandai semua dibaca (header dropdown topbar) ---
    const tombolDropdown = document.querySelector('[data-notifikasi-tandai-semua]');
    if (tombolDropdown instanceof HTMLButtonElement) {
        tombolDropdown.addEventListener('click', async () => {
            if (tombolDropdown.disabled) {
                return;
            }

            const url = tombolDropdown.dataset.url || '/notifikasi/tandai-semua-dibaca';
            aturStateTombolNotif(tombolDropdown, 'loading');

            try {
                const { data } = await window.axios.post(url, {}, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });

                const belumDibaca = Math.max(0, Number(data?.belum_dibaca ?? 0));
                aturStateTombolNotif(tombolDropdown, 'success');
                umumkanStatus(data?.pesan || 'Semua notifikasi ditandai sudah dibaca.');

                window.dispatchEvent(new CustomEvent(EVENT_NOTIFIKASI_DIPERBARUI, {
                    detail: {
                        tipe: 'bulk',
                        sumber: 'dropdown',
                        id_notifikasi: null,
                        jumlah_ditandai: data?.jumlah_ditandai ?? 0,
                        belum_dibaca: belumDibaca,
                        sidebar_badges: data?.sidebar_badges ?? null,
                    },
                }));

                window.setTimeout(() => {
                    if (tombolDropdown.isConnected && tombolDropdown.dataset.state === 'success') {
                        aturStateTombolNotif(tombolDropdown, belumDibaca > 0 ? 'idle' : 'settled');
                    }
                }, jedaKonfirmasi());
            } catch {
                aturStateTombolNotif(tombolDropdown, 'idle');
                window.tampilkanToast?.({
                    jenis: 'galat',
                    judul: 'Gagal menandai semua dibaca',
                    pesan: 'Terjadi gangguan jaringan. Silakan coba beberapa saat lagi.',
                });
            }
        });
    }
}
