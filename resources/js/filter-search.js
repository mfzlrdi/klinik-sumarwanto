import { tetapkanNilaiDatepicker } from './datepicker';
import { navigasiKe } from './navigasi';
import { inisialisasiStickyTable } from './tabel-responsif';

let shortcutGlobalTerpasang = false;

/**
 * Cek apakah ada modal, drawer, atau popover kalender aktif yang harus diprioritaskan.
 *
 * @returns {boolean}
 */
function apakahOverlayTerbuka() {
    return Boolean(
        document.querySelector(
            '[data-confirm-modal]:not(.hidden), [data-audit-drawer]:not(.hidden), [data-datepicker-popover]',
        ),
    );
}

/**
 * Cari input yang benar-benar terlihat di layar agar shortcut tidak memfokuskan elemen hidden.
 *
 * @param {string} selektor
 * @param {ParentNode} [akar=document]
 * @returns {HTMLInputElement|null}
 */
function temukanInputTerlihat(selektor, akar = document) {
    for (const el of akar.querySelectorAll(selektor)) {
        if (el instanceof HTMLInputElement && !el.disabled && el.getClientRects().length > 0) {
            return el;
        }
    }

    return null;
}

/**
 * Sinkronkan tampilan badge shortcut <kbd> dengan tombol clear (×) sesuai isi input.
 *
 * @param {HTMLInputElement} input
 */
function sinkronVisibilitasKontrol(input) {
    const box = input.closest('[data-filter-search-box]');
    if (!box) {
        return;
    }

    const kbd = box.querySelector('[data-filter-search-kbd]');
    const clearBtn = box.querySelector('[data-filter-search-clear]');
    const adaIsi = input.value.length > 0;

    if (kbd) {
        kbd.classList.toggle('hidden', adaIsi);
        kbd.classList.toggle('inline-flex', !adaIsi);
    }

    if (clearBtn) {
        clearBtn.classList.toggle('hidden', !adaIsi);
        clearBtn.classList.toggle('flex', adaIsi);
    }
}

/**
 * Ganti tombol modifier shortcut topbar menjadi ⌘ khusus pengguna macOS/iOS.
 */
function terapkanLabelModifierPlatform() {
    const adalahApple = /(Mac|iPhone|iPad|iPod)/i.test(navigator.platform || navigator.userAgent || '');
    if (!adalahApple) {
        return;
    }

    document.querySelectorAll('[data-mod-key]').forEach((el) => {
        el.textContent = '⌘';
    });
}

/**
 * Aktifkan shortcut keyboard global (/) & (Ctrl+K / ⌘K) serta kontrol pencarian topbar.
 * Dipanggil sekali saat shell aplikasi di-boot pada app.js.
 */
export function inisialisasiShortcutPencarianGlobal() {
    terapkanLabelModifierPlatform();

    if (shortcutGlobalTerpasang) {
        return;
    }
    shortcutGlobalTerpasang = true;

    const topbarBox = document.querySelector('[data-filter-search-global]');
    const topbarInput = topbarBox?.querySelector('[data-filter-search-global-input]');
    const topbarClear = topbarBox?.querySelector('[data-filter-search-clear]');

    if (topbarInput instanceof HTMLInputElement) {
        sinkronVisibilitasKontrol(topbarInput);

        topbarInput.addEventListener('input', () => {
            sinkronVisibilitasKontrol(topbarInput);
        });

        topbarInput.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') {
                return;
            }

            event.preventDefault();
            event.stopPropagation();

            if (topbarInput.value !== '') {
                topbarInput.value = '';
                sinkronVisibilitasKontrol(topbarInput);
                return;
            }

            topbarInput.blur();
        });

        topbarClear?.addEventListener('click', () => {
            topbarInput.value = '';
            sinkronVisibilitasKontrol(topbarInput);
            topbarInput.focus();
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.defaultPrevented) {
            return;
        }

        const modTekan = (event.ctrlKey || event.metaKey) && !event.altKey && !event.shiftKey;

        // Ctrl+K / ⌘K -> selalu menuju pencarian global topbar (atau filter utama bila topbar disembunyikan di layar kecil).
        if (modTekan && event.key.toLowerCase() === 'k') {
            if (apakahOverlayTerbuka()) {
                return;
            }

            const halaman = document.querySelector('[data-halaman]') || document;
            const target = temukanInputTerlihat('[data-filter-search-global-input]')
                ?? temukanInputTerlihat('[data-filter-search-primary-input]', halaman);

            if (!target) {
                return;
            }

            event.preventDefault();
            target.focus({ preventScroll: true });
            target.select();
            return;
        }

        // `/` -> fokuskan filter pencarian utama halaman aktif (atau topbar pada halaman tanpa filter lokal).
        if (event.key !== '/' || event.ctrlKey || event.altKey || event.metaKey || event.shiftKey) {
            return;
        }

        const elAktif = event.target;
        const sedangMengetik = elAktif instanceof HTMLElement
            && (elAktif.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(elAktif.tagName));

        if (sedangMengetik || apakahOverlayTerbuka()) {
            return;
        }

        const halaman = document.querySelector('[data-halaman]') || document;
        const target = temukanInputTerlihat('[data-filter-search-primary-input]', halaman)
            ?? temukanInputTerlihat('[data-filter-search-global-input]');

        if (!target) {
            return;
        }

        event.preventDefault();
        target.focus({ preventScroll: true });
        target.select();
    });
}

/**
 * Hapus mark sorotan lama di dalam kontainer secara aman sebelum sorotan ulang.
 *
 * @param {ParentNode} container
 */
function bersihkanSorotan(container) {
    container.querySelectorAll('mark.filter-search-mark').forEach((mark) => {
        const parent = mark.parentNode;
        if (!parent) {
            return;
        }

        parent.replaceChild(document.createTextNode(mark.textContent || ''), mark);
        parent.normalize();
    });
}

/**
 * Sorot kecocokan kata kunci secara aman berbasis DOM TreeWalker (zero innerHTML injection).
 *
 * @param {ParentNode|null} container
 * @param {string} katakunci
 */
export function sorotHasilFilter(container, katakunci) {
    if (!container) {
        return;
    }

    bersihkanSorotan(container);

    const q = katakunci.trim();
    if (!q) {
        return;
    }

    const qLower = q.toLowerCase();

    for (const targetEl of container.querySelectorAll('[data-highlight]')) {
        const walker = document.createTreeWalker(targetEl, NodeFilter.SHOW_TEXT, {
            acceptNode(node) {
                const text = node.nodeValue || '';
                if (!text.trim()) {
                    return NodeFilter.FILTER_REJECT;
                }

                const parent = node.parentElement;
                if (!parent) {
                    return NodeFilter.FILTER_REJECT;
                }

                if (parent.closest('mark, script, style, svg, [data-salin], [data-lucide]')) {
                    return NodeFilter.FILTER_REJECT;
                }

                return text.toLowerCase().includes(qLower)
                    ? NodeFilter.FILTER_ACCEPT
                    : NodeFilter.FILTER_SKIP;
            },
        });

        const simpulCocok = [];
        let simpul;
        while ((simpul = walker.nextNode())) {
            simpulCocok.push(simpul);
        }

        for (const textNode of simpulCocok) {
            const nilai = textNode.nodeValue || '';
            const nilaiLower = nilai.toLowerCase();
            let pos = 0;
            let idx = nilaiLower.indexOf(qLower, pos);

            if (idx === -1) {
                continue;
            }

            const frag = document.createDocumentFragment();
            while (idx !== -1) {
                if (idx > pos) {
                    frag.appendChild(document.createTextNode(nilai.slice(pos, idx)));
                }

                const mark = document.createElement('mark');
                mark.className = 'filter-search-mark';
                mark.textContent = nilai.slice(idx, idx + q.length);
                frag.appendChild(mark);

                pos = idx + q.length;
                idx = nilaiLower.indexOf(qLower, pos);
            }

            if (pos < nilai.length) {
                frag.appendChild(document.createTextNode(nilai.slice(pos)));
            }

            textNode.replaceWith(frag);
        }
    }
}

/**
 * Sinkronkan nilai input tersembunyi, select, & custom datepicker form dari URL target.
 *
 * @param {HTMLFormElement} form
 * @param {URL} urlObj
 */
function sinkronFormDariUrl(form, urlObj) {
    const params = urlObj.searchParams;

    for (const el of form.querySelectorAll('input[type="hidden"], select')) {
        if (!el.name) {
            continue;
        }

        const nilaiUrl = params.get(el.name) ?? '';

        if (el instanceof HTMLInputElement && el.hasAttribute('data-datepicker')) {
            if (el.value !== nilaiUrl) {
                tetapkanNilaiDatepicker(el, nilaiUrl, { picuEvent: false });
            }
            continue;
        }

        if (el instanceof HTMLSelectElement) {
            const adaOpsi = Array.from(el.options).some((opt) => opt.value === nilaiUrl);
            if (adaOpsi) {
                el.value = nilaiUrl;
            } else if (el.options.length > 0) {
                el.selectedIndex = 0;
            }
            continue;
        }

        if (el instanceof HTMLInputElement) {
            el.value = nilaiUrl;
        }
    }
}

/**
 * Aktifkan live filtering, paginasi AJAX, sinkronisasi URL, dan shortcut pada setiap
 * section [data-filter-search-root] di halaman yang sedang aktif.
 *
 * @param {(fn: () => void) => void} saatDibersihkan
 */
export function inisialisasiFilterSearch(saatDibersihkan) {
    terapkanLabelModifierPlatform();

    // Sinkronkan isi topbar search ketika berada di halaman Data Pasien.
    const topbarInput = document.querySelector('[data-filter-search-global-input]');
    if (topbarInput instanceof HTMLInputElement) {
        const jalur = window.location.pathname.replace(/\/+$/, '') || '/';
        if (jalur === '/pasien') {
            topbarInput.value = new URL(window.location.href).searchParams.get('cari') ?? '';
        }
        sinkronVisibilitasKontrol(topbarInput);
    }

    for (const root of document.querySelectorAll('[data-filter-search-root]')) {
        const form = root.querySelector('[data-filter-search-form]');
        const input = (form ?? root).querySelector('[data-filter-search-primary-input]')
            ?? root.querySelector('[data-filter-search-input]');

        if (!(form instanceof HTMLFormElement) || !(input instanceof HTMLInputElement)) {
            continue;
        }

        const box = input.closest('[data-filter-search-box]');
        const clearBtn = box?.querySelector('[data-filter-search-clear]');
        const searchIcon = box?.querySelector('[data-filter-search-icon]');
        const spinnerIcon = box?.querySelector('[data-filter-search-spinner]');

        let debounceTimer = null;
        let spinnerTimer = null;
        let aktifCtrl = null;
        let nomorPermintaan = 0;

        sinkronVisibilitasKontrol(input);
        sorotHasilFilter(root.querySelector('[data-filter-results]'), input.value);

        const aturLoading = (aktif) => {
            window.clearTimeout(spinnerTimer);
            spinnerTimer = null;

            const resultsEl = root.querySelector('[data-filter-results]');
            if (!aktif) {
                spinnerIcon?.classList.add('hidden');
                spinnerIcon?.classList.remove('flex');
                searchIcon?.classList.remove('hidden');
                searchIcon?.classList.add('flex');
                resultsEl?.removeAttribute('aria-busy');
                resultsEl?.classList.remove('opacity-60');
                return;
            }

            // Tunda spinner 150ms agar query lokal yang cepat tidak menimbulkan kedipan visual.
            spinnerTimer = window.setTimeout(() => {
                searchIcon?.classList.add('hidden');
                searchIcon?.classList.remove('flex');
                spinnerIcon?.classList.remove('hidden');
                spinnerIcon?.classList.add('flex');
                resultsEl?.setAttribute('aria-busy', 'true');
                resultsEl?.classList.add('opacity-60');
            }, 150);
        };

        const bangunUrlDariForm = ({ resetPage = true } = {}) => {
            const params = new URLSearchParams();
            for (const [kunci, nilai] of new FormData(form).entries()) {
                if (typeof nilai !== 'string' || nilai === '') {
                    continue;
                }
                if (resetPage && kunci === 'page') {
                    continue;
                }
                params.append(kunci, nilai);
            }

            const alamat = new URL(form.getAttribute('action') || window.location.href, window.location.href);
            alamat.search = params.toString();

            return alamat;
        };

        const muatFragmen = async (tujuan, { sorotTeks = null, sinkronForm = false } = {}) => {
            const urlObj = tujuan instanceof URL ? tujuan : new URL(tujuan, window.location.href);
            const idPermintaan = ++nomorPermintaan;

            aktifCtrl?.abort();
            aktifCtrl = new AbortController();
            const ctrlIni = aktifCtrl;

            aturLoading(true);

            try {
                const respons = await window.fetch(urlObj.href, {
                    signal: ctrlIni.signal,
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-Filter-Search': '1',
                    },
                });

                if (idPermintaan !== nomorPermintaan || !root.isConnected) {
                    return;
                }

                if (!respons.ok) {
                    throw new Error(`HTTP ${respons.status}`);
                }

                const html = await respons.text();
                if (idPermintaan !== nomorPermintaan || !root.isConnected) {
                    return;
                }

                const dokumen = new DOMParser().parseFromString(html, 'text/html');
                const hasilBaru = dokumen.querySelector('[data-filter-results]');
                const hasilLama = root.querySelector('[data-filter-results]');

                if (!hasilBaru || !hasilLama) {
                    navigasiKe(urlObj.href);
                    return;
                }

                const hasilTerpasang = document.importNode(hasilBaru, true);
                hasilLama.replaceWith(hasilTerpasang);

                const syncTerpasang = [];
                for (const syncBaru of dokumen.querySelectorAll('[data-filter-sync]')) {
                    const kunci = syncBaru.getAttribute('data-filter-sync');
                    if (!kunci) {
                        continue;
                    }

                    const syncLama = root.querySelector(`[data-filter-sync="${kunci}"]`);
                    if (syncLama) {
                        const elemenBaru = document.importNode(syncBaru, true);
                        syncLama.replaceWith(elemenBaru);
                        syncTerpasang.push(elemenBaru);
                    }
                }

                if (sinkronForm) {
                    const nilaiCariBaru = urlObj.searchParams.get(input.name) ?? '';
                    input.value = nilaiCariBaru;
                    sinkronVisibilitasKontrol(input);
                    sinkronFormDariUrl(form, urlObj);
                }

                // Sinkronkan URL peramban agar Refresh (F5) atau tombol Back mempertahankan state filter.
                try {
                    window.history.replaceState({ klinikShell: true, url: urlObj.href }, '', urlObj.href);
                } catch {
                    /* Abaikan jika browser membatasi History API. */
                }

                const refreshLink = root.querySelector('[data-refresh]');
                if (refreshLink instanceof HTMLAnchorElement) {
                    refreshLink.href = urlObj.href;
                }

                if (topbarInput instanceof HTMLInputElement && urlObj.pathname.replace(/\/+$/, '') === '/pasien') {
                    topbarInput.value = urlObj.searchParams.get('cari') ?? '';
                    sinkronVisibilitasKontrol(topbarInput);
                }

                // Render ikon Lucide hanya pada fragmen baru agar ikon/spinner di input tidak ikut terganti.
                window.renderLucide?.(hasilTerpasang);
                for (const elemenSync of syncTerpasang) {
                    window.renderLucide?.(elemenSync);
                }
                sorotHasilFilter(hasilTerpasang, sorotTeks ?? input.value);
                saatDibersihkan(inisialisasiStickyTable(hasilTerpasang));
            } catch (kesalahan) {
                if (kesalahan?.name === 'AbortError' || idPermintaan !== nomorPermintaan) {
                    return;
                }

                navigasiKe(urlObj.href);
            } finally {
                if (idPermintaan === nomorPermintaan) {
                    aturLoading(false);
                }
            }
        };

        input.addEventListener('input', (event) => {
            if (event.isComposing) {
                return;
            }

            sinkronVisibilitasKontrol(input);
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(() => {
                muatFragmen(bangunUrlDariForm({ resetPage: true }));
            }, 200);
        });

        input.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') {
                return;
            }

            event.preventDefault();
            event.stopPropagation();

            if (input.value !== '') {
                input.value = '';
                sinkronVisibilitasKontrol(input);
                window.clearTimeout(debounceTimer);
                muatFragmen(bangunUrlDariForm({ resetPage: true }), { sorotTeks: '' });
                return;
            }

            input.blur();
        });

        clearBtn?.addEventListener('click', () => {
            input.value = '';
            sinkronVisibilitasKontrol(input);
            window.clearTimeout(debounceTimer);
            muatFragmen(bangunUrlDariForm({ resetPage: true }), { sorotTeks: '' });
            input.focus();
        });

        form.addEventListener('change', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLSelectElement || (target instanceof HTMLInputElement && target.hasAttribute('data-datepicker')))) {
                return;
            }

            window.clearTimeout(debounceTimer);
            muatFragmen(bangunUrlDariForm({ resetPage: true }));
        });

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            event.stopPropagation();

            window.clearTimeout(debounceTimer);
            muatFragmen(bangunUrlDariForm({ resetPage: true }));
        });

        root.addEventListener('click', (event) => {
            if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            const target = event.target instanceof Element ? event.target : null;
            if (!target) {
                return;
            }

            const resetEl = target.closest('[data-filter-reset]');
            if (resetEl) {
                event.preventDefault();
                event.stopPropagation();
                window.clearTimeout(debounceTimer);

                const modeReset = resetEl.getAttribute('data-filter-reset') || 'cari';
                if (modeReset === 'semua') {
                    const urlReset = resetEl instanceof HTMLAnchorElement
                        ? resetEl.href
                        : (form.getAttribute('action') || window.location.pathname);
                    muatFragmen(urlReset, { sorotTeks: '', sinkronForm: true });
                    input.focus();
                    return;
                }

                input.value = '';
                sinkronVisibilitasKontrol(input);
                muatFragmen(bangunUrlDariForm({ resetPage: true }), { sorotTeks: '' });
                input.focus();
                return;
            }

            const tabLink = target.closest('[data-filter-tab]');
            if (tabLink instanceof HTMLAnchorElement) {
                event.preventDefault();
                event.stopPropagation();
                window.clearTimeout(debounceTimer);

                const hiddenStok = form.querySelector('[data-filter-stok-hidden]');
                if (hiddenStok instanceof HTMLInputElement) {
                    hiddenStok.value = tabLink.getAttribute('data-filter-tab') ?? '';
                }

                muatFragmen(tabLink.href);
                return;
            }

            const refreshEl = target.closest('[data-refresh]');
            if (refreshEl instanceof HTMLAnchorElement) {
                event.preventDefault();
                event.stopPropagation();
                muatFragmen(window.location.href);
                return;
            }

            const linkPaginasi = target.closest('[data-filter-results] nav[aria-label="Navigasi halaman"] a[href]');
            if (linkPaginasi instanceof HTMLAnchorElement) {
                event.preventDefault();
                event.stopPropagation();
                muatFragmen(linkPaginasi.href);
                return;
            }

            const linkSort = target.closest('[data-filter-results] th[aria-sort] a[href], [data-filter-results] a[data-mobile-sort-direction]');
            if (linkSort instanceof HTMLAnchorElement) {
                event.preventDefault();
                event.stopPropagation();
                muatFragmen(linkSort.href, { sinkronForm: true });
            }
        });

        root.addEventListener('submit', (event) => {
            const subForm = event.target;
            if (!(subForm instanceof HTMLFormElement) || !subForm.closest('[data-filter-results]')) {
                return;
            }

            if ((subForm.method || 'get').toLowerCase() !== 'get') {
                return;
            }

            event.preventDefault();
            event.stopPropagation();

            const params = new URLSearchParams();
            for (const [kunci, nilai] of new FormData(subForm).entries()) {
                if (typeof nilai === 'string' && nilai !== '') {
                    params.append(kunci, nilai);
                }
            }

            const alamat = new URL(subForm.getAttribute('action') || window.location.href, window.location.href);
            alamat.search = params.toString();

            muatFragmen(alamat, { sinkronForm: true });
        });

        saatDibersihkan(() => {
            window.clearTimeout(debounceTimer);
            window.clearTimeout(spinnerTimer);
            aktifCtrl?.abort();
            aturLoading(false);
        });
    }
}
