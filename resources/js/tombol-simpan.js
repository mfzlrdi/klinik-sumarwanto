/**
 * Koreografi mikro-interaksi terpadu & Progressive AJAX submission untuk seluruh
 * tombol Simpan Data & Simpan Perubahan (<x-tombol-simpan>) di aplikasi klinik.
 *
 * 4 Fase:
 * - State 0 (idle)    : tombol teal klinis (#0F5C52) + ikon centang SVG presisi
 * - State 1 (press)   : tactile scale(0.97) + radial ripple burst dari koordinat kursor
 * - State 2 (loading) : kunci min-width (anti-jitter), morph ke SVG circular spinner + "Menyimpan..."
 * - State 3 (success) : aksen emerald-teal + ring pulse + SVG checkmark stroke-draw & spring pop + Toast
 * - State Error       : lepas kunci, horizontal micro-shake ±3px, tampilkan pesan 422 & fokus input pertama
 */

import { navigasiKe, navigasiKlienAktif, perbaruiBadgeSidebar } from './navigasi';
import { tunggu } from './utilitas';

const KUNCI_TOAST_TUNDA = 'klinik_pending_toast_v1';
const DURASI_MIN_LOADING_MS = 160;
const DURASI_KONFIRMASI_MS = 550;
const DURASI_KONFIRMASI_REDUCED_MS = 45;
const DURASI_RIPPLE_MS = 400;
const DURASI_SHAKE_MS = 280;

const mediaReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const timerRipple = new WeakMap();
const timerShake = new WeakMap();
const pendingInvalidShake = new WeakSet();

let sudahDiinisialisasi = false;

/**
 * @returns {boolean}
 */
function gerakDikurangi() {
    return mediaReducedMotion.matches;
}

/**
 * Cari tombol simpan target di dalam form (prioritas event.submitter).
 *
 * @param {HTMLFormElement} form
 * @param {HTMLElement | null} [submitter]
 * @returns {HTMLButtonElement | null}
 */
function cariTombolSimpan(form, submitter = null) {
    if (submitter instanceof HTMLButtonElement && submitter.matches('[data-tombol-simpan]')) {
        return submitter;
    }

    const tombol = form.querySelector('[data-tombol-simpan]');

    return tombol instanceof HTMLButtonElement ? tombol : null;
}

/**
 * Kunci lebar minimum tombol sebelum teks berubah agar tombol & tombol Batal di sebelahnya tidak melompat.
 *
 * @param {HTMLButtonElement} tombol
 */
function kunciLebarTombol(tombol) {
    if (tombol.dataset.lebarTerkunci === '1') {
        return;
    }

    const lebar = Math.ceil(tombol.getBoundingClientRect().width);
    if (lebar > 0) {
        tombol.style.minWidth = `${lebar}px`;
        tombol.dataset.lebarTerkunci = '1';
    }
}

/**
 * Lepas kunci lebar minimum tombol saat kembali ke state idle.
 *
 * @param {HTMLButtonElement} tombol
 */
function lepasLebarTombol(tombol) {
    tombol.style.removeProperty('min-width');
    delete tombol.dataset.lebarTerkunci;
}

/**
 * Atur fase state tombol simpan ('idle' | 'loading' | 'success').
 *
 * @param {HTMLButtonElement} tombol
 * @param {'idle' | 'loading' | 'success'} state
 */
export function aturStateTombolSimpan(tombol, state) {
    if (!(tombol instanceof HTMLButtonElement)) {
        return;
    }

    const teksEl = tombol.querySelector('[data-tombol-simpan-teks]');
    const labelAwal = tombol.dataset.labelAwal || 'Simpan';
    const labelLoading = tombol.dataset.loadingText || 'Menyimpan...';
    const labelSukses = tombol.dataset.successText || 'Data Tersimpan';

    if (state === 'loading') {
        kunciLebarTombol(tombol);
        tombol.dataset.state = 'loading';
        tombol.disabled = true;
        tombol.setAttribute('aria-busy', 'true');
        if (teksEl) {
            teksEl.textContent = labelLoading;
        }

        return;
    }

    if (state === 'success') {
        kunciLebarTombol(tombol);
        // Paksa restart animasi SVG stroke-dashoffset & spring pop.
        tombol.dataset.state = 'idle';
        void tombol.offsetWidth;
        tombol.dataset.state = 'success';
        tombol.disabled = true;
        tombol.removeAttribute('aria-busy');
        if (teksEl) {
            teksEl.textContent = labelSukses;
        }

        return;
    }

    tombol.dataset.state = 'idle';
    tombol.disabled = false;
    tombol.removeAttribute('aria-busy');
    if (teksEl) {
        teksEl.textContent = labelAwal;
    }
    lepasLebarTombol(tombol);
}

/**
 * Jalankan micro-shake horizontal tertahan (±3px) pada tombol ketika validasi/simpan gagal.
 *
 * @param {HTMLButtonElement | null} tombol
 */
export function picuErrorTombolSimpan(tombol) {
    if (!(tombol instanceof HTMLButtonElement) || gerakDikurangi()) {
        return;
    }

    const lama = timerShake.get(tombol);
    if (lama) {
        window.clearTimeout(lama);
    }

    tombol.classList.remove('is-error-shake');
    void tombol.offsetWidth;
    tombol.classList.add('is-error-shake');

    timerShake.set(tombol, window.setTimeout(() => {
        tombol.classList.remove('is-error-shake');
        timerShake.delete(tombol);
    }, DURASI_SHAKE_MS));
}

/**
 * Pancarkan pointer ripple burst dari titik klik/sentuhan pada tombol simpan.
 *
 * @param {HTMLButtonElement} tombol
 * @param {PointerEvent} event
 */
function picuRipple(tombol, event) {
    if (gerakDikurangi() || tombol.disabled || tombol.dataset.state !== 'idle') {
        return;
    }

    const ripple = tombol.querySelector('[data-tombol-simpan-ripple]');
    if (!(ripple instanceof HTMLElement)) {
        return;
    }

    const kotak = tombol.getBoundingClientRect();
    const ukuran = Math.max(kotak.width, kotak.height, 44);
    const x = event.clientX ? event.clientX - kotak.left : kotak.width / 2;
    const y = event.clientY ? event.clientY - kotak.top : kotak.height / 2;

    const lama = timerRipple.get(ripple);
    if (lama) {
        window.clearTimeout(lama);
    }

    ripple.classList.remove('is-rippling');
    ripple.style.setProperty('--ripple-x', `${x}px`);
    ripple.style.setProperty('--ripple-y', `${y}px`);
    ripple.style.setProperty('--ripple-size', `${Math.ceil(ukuran)}px`);
    void ripple.offsetWidth;
    ripple.classList.add('is-rippling');

    timerRipple.set(ripple, window.setTimeout(() => {
        ripple.classList.remove('is-rippling');
        timerRipple.delete(ripple);
    }, DURASI_RIPPLE_MS));
}

/**
 * Bersihkan pesan error validasi 422 sebelumnya di dalam form.
 *
 * @param {HTMLFormElement} form
 */
function bersihkanErrorValidasi(form) {
    form.querySelectorAll('[data-validasi-pesan]').forEach((el) => {
        el.textContent = '';
        el.classList.add('hidden');
    });

    form.querySelectorAll('[aria-invalid="true"]').forEach((input) => {
        input.setAttribute('aria-invalid', 'false');
        input.classList.remove('border-rose-500', 'border-rose-400', 'border-rose-300', 'ring-2', 'ring-rose-500/15');
        input.classList.add('border-slate-200');
    });

    const alertBox = form.querySelector('[data-pasien-alert], [data-pengguna-alert], [data-ajax-alert]');
    if (alertBox instanceof HTMLElement) {
        alertBox.classList.add('hidden');
        alertBox.classList.remove('flex');
    }
}

/**
 * Cari elemen input yang sesuai dengan nama field error Laravel (mendukung array seperti peran.*).
 *
 * @param {HTMLFormElement} form
 * @param {string} kunci
 * @returns {HTMLElement | null}
 */
function cariInputField(form, kunci) {
    const dasar = kunci.split('.')[0];
    const kandidat = [
        `#${CSS.escape(kunci)}`,
        `[name="${CSS.escape(kunci)}"]`,
        `[name="${CSS.escape(dasar)}"]`,
        `[name="${CSS.escape(dasar)}[]"]`,
    ];

    for (const selektor of kandidat) {
        const el = form.querySelector(selektor);
        if (el instanceof HTMLElement) {
            return el;
        }
    }

    return null;
}

/**
 * Render pesan error validasi 422 dari server ke masing-masing field form dan fokus ke field bermasalah pertama.
 *
 * @param {HTMLFormElement} form
 * @param {Record<string, string[]>} errors
 * @param {string} [pesanUtama]
 */
function tampilkanErrorValidasi(form, errors, pesanUtama = '') {
    let inputPertama = null;
    const daftarPesan = [];

    for (const [kunci, pesanList] of Object.entries(errors || {})) {
        const pesan = Array.isArray(pesanList) ? String(pesanList[0] ?? '') : String(pesanList ?? '');
        if (!pesan) {
            continue;
        }
        daftarPesan.push(pesan);

        const dasar = kunci.split('.')[0];
        const targetPesan = form.querySelector(`[data-validasi-pesan="${CSS.escape(kunci)}"]`)
            ?? form.querySelector(`[data-validasi-pesan="${CSS.escape(dasar)}"]`);

        if (targetPesan instanceof HTMLElement) {
            targetPesan.textContent = pesan;
            targetPesan.classList.remove('hidden');
        }

        const inputEl = cariInputField(form, kunci);
        if (inputEl) {
            if (!inputPertama) {
                inputPertama = inputEl;
            }
            const wadah = inputEl.closest('.flex.overflow-hidden') ?? inputEl;
            wadah.classList.remove('border-slate-200');
            wadah.classList.add('border-rose-500', 'ring-2', 'ring-rose-500/15');
            inputEl.setAttribute('aria-invalid', 'true');
        }
    }

    const alertBox = form.querySelector('[data-pasien-alert], [data-pengguna-alert]');
    const alertPesan = form.querySelector('[data-pasien-alert-pesan], [data-pengguna-alert-pesan]');
    const ringkasan = daftarPesan[0] || pesanUtama || 'Periksa kembali kolom yang ditandai merah sebelum menyimpan.';

    if (alertBox instanceof HTMLElement && alertPesan instanceof HTMLElement) {
        alertPesan.textContent = ringkasan;
        alertBox.classList.remove('hidden');
        alertBox.classList.add('flex');
    } else {
        window.tampilkanToast?.({
            jenis: 'galat',
            judul: 'Validasi belum lengkap',
            pesan: ringkasan,
        });
    }

    if (inputPertama && typeof inputPertama.focus === 'function') {
        inputPertama.scrollIntoView({ behavior: gerakDikurangi() ? 'auto' : 'smooth', block: 'center' });
        inputPertama.focus({ preventScroll: true });
    }
}

/**
 * Sinkronkan badge sidebar secara senyap bila endpoint mengembalikan sidebar_badges atau via polling ringan.
 *
 * @param {object | null | undefined} sidebarBadges
 */
function sinkronBadgeJikaAda(sidebarBadges) {
    if (sidebarBadges && typeof sidebarBadges === 'object') {
        perbaruiBadgeSidebar(sidebarBadges);
    }
}

/**
 * Tampilkan toast yang ditunda melintasi reload halaman penuh (mis. setelah menyimpan /pengaturan).
 */
function tampilkanToastTertunda() {
    try {
        const mentah = window.sessionStorage.getItem(KUNCI_TOAST_TUNDA);
        if (!mentah) {
            return;
        }
        window.sessionStorage.removeItem(KUNCI_TOAST_TUNDA);
        const data = JSON.parse(mentah);
        if (data && typeof data === 'object' && (data.judul || data.pesan)) {
            window.tampilkanToast?.(data);
        }
    } catch {
        /* Abaikan bila sessionStorage tidak tersedia */
    }
}

/**
 * Simpan toast sementara untuk ditampilkan tepat setelah reload halaman penuh.
 *
 * @param {{ jenis: string, judul: string, pesan: string }} toast
 */
function simpanToastTertunda(toast) {
    try {
        window.sessionStorage.setItem(KUNCI_TOAST_TUNDA, JSON.stringify(toast));
    } catch {
        /* Mode privat */
    }
}

/**
 * Tangani pengiriman form Progressive AJAX untuk form dengan data-ajax-submit="true".
 *
 * @param {HTMLFormElement} form
 * @param {HTMLButtonElement} tombol
 */
async function kirimFormAjax(form, tombol) {
    form.dataset.simpanSedangProses = '1';
    aturStateTombolSimpan(tombol, 'loading');

    const mulai = Date.now();
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        || form.querySelector('input[name="_token"]')?.value
        || '';

    try {
        const formData = new FormData(form);
        const respons = await window.fetch(form.action, {
            method: (form.getAttribute('method') || 'POST').toUpperCase(),
            body: formData,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
            },
        });

        // Jaga fase spinner minimal 160ms agar transisi morph terbaca halus (tanpa flicker).
        const sisaMin = gerakDikurangi() ? 0 : Math.max(0, DURASI_MIN_LOADING_MS - (Date.now() - mulai));
        if (sisaMin > 0) {
            await tunggu(sisaMin);
        }

        if (!tombol.isConnected) {
            return;
        }

        const tipeKonten = respons.headers.get('content-type') || '';
        const adalahJson = tipeKonten.includes('application/json');
        const data = adalahJson ? await respons.json().catch(() => null) : null;

        if (respons.ok && data?.berhasil === true) {
            bersihkanErrorValidasi(form);
            aturStateTombolSimpan(tombol, 'success');
            sinkronBadgeJikaAda(data.sidebar_badges);

            const payloadToast = {
                jenis: data.jenis || 'sukses',
                judul: data.judul || tombol.dataset.toastJudul || 'Berhasil',
                pesan: data.pesan || 'Data berhasil disimpan.',
            };

            const perluReloadPenuh = Boolean(data.reload_penuh) || form.dataset.ajaxReload === 'true';
            const redirectUrl = typeof data.redirect_url === 'string' && data.redirect_url !== ''
                ? data.redirect_url
                : null;

            // Tampilkan toast segera pada momen konfirmasi State 3 (kecuali reload penuh: tampilkan juga & tahan lintas reload).
            window.tampilkanToast?.(payloadToast);

            await tunggu(gerakDikurangi() ? DURASI_KONFIRMASI_REDUCED_MS : DURASI_KONFIRMASI_MS);

            if (!tombol.isConnected) {
                return;
            }

            delete form.dataset.simpanSedangProses;

            if (redirectUrl) {
                if (!perluReloadPenuh && navigasiKlienAktif()) {
                    await navigasiKe(redirectUrl);
                } else {
                    simpanToastTertunda(payloadToast);
                    window.location.assign(redirectUrl);
                }

                return;
            }

            aturStateTombolSimpan(tombol, 'idle');

            return;
        }

        // Validasi gagal (HTTP 422)
        if (respons.status === 422 && data && typeof data === 'object') {
            delete form.dataset.simpanSedangProses;
            aturStateTombolSimpan(tombol, 'idle');
            picuErrorTombolSimpan(tombol);
            tampilkanErrorValidasi(form, data.errors || {}, data.message || '');

            // Khusus form pasien: beri tahu modul form-pasien agar banner duplikat NIK/telepon tetap sinkron.
            if (form.matches('[data-form-pasien]') && (data.nik_duplikat_pasien || data.peringatan_telepon_duplikat)) {
                form.dispatchEvent(new CustomEvent('pasien:validasi-duplikat', { detail: data }));
            }

            return;
        }

        // CSRF kadaluarsa (HTTP 419) atau sesi berakhir (HTTP 401)
        if (respons.status === 419 || respons.status === 401) {
            delete form.dataset.simpanSedangProses;
            aturStateTombolSimpan(tombol, 'idle');
            picuErrorTombolSimpan(tombol);
            window.tampilkanToast?.({
                jenis: 'peringatan',
                judul: 'Sesi halaman berakhir',
                pesan: 'Muat ulang halaman untuk melanjutkan penyimpanan data.',
            });

            return;
        }

        // Kesalahan server lain (5xx / non-JSON tak terduga)
        delete form.dataset.simpanSedangProses;
        aturStateTombolSimpan(tombol, 'idle');
        picuErrorTombolSimpan(tombol);
        window.tampilkanToast?.({
            jenis: 'galat',
            judul: 'Gagal menyimpan data',
            pesan: data?.message || 'Terjadi kendala saat menyimpan ke server. Silakan coba lagi.',
        });
    } catch {
        if (!tombol.isConnected) {
            return;
        }
        delete form.dataset.simpanSedangProses;
        aturStateTombolSimpan(tombol, 'idle');
        picuErrorTombolSimpan(tombol);
        window.tampilkanToast?.({
            jenis: 'galat',
            judul: 'Koneksi terganggu',
            pesan: 'Periksa sambungan internet Anda lalu tekan tombol simpan kembali.',
        });
    }
}

/**
 * Pulihkan seluruh tombol simpan yang mungkin membeku saat pengguna menekan tombol Back browser (bfcache).
 */
function pulihkanTombolDariBfcache() {
    document.querySelectorAll('[data-tombol-simpan]').forEach((el) => {
        if (!(el instanceof HTMLButtonElement)) {
            return;
        }

        const form = el.form;
        if (form) {
            delete form.dataset.simpanSedangProses;
        }

        if (el.dataset.state === 'loading' || el.dataset.state === 'success') {
            aturStateTombolSimpan(el, 'idle');
        }
    });
}

/**
 * Inisialisasi sistem animasi & interaksi tombol simpan (dipanggil sekali di app.js).
 */
export function inisialisasiTombolSimpan() {
    if (sudahDiinisialisasi) {
        return;
    }
    sudahDiinisialisasi = true;

    tampilkanToastTertunda();

    // State 1: Pointer ripple burst langsung saat ditekan.
    document.addEventListener('pointerdown', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }
        const tombol = event.target.closest('[data-tombol-simpan]');
        if (tombol instanceof HTMLButtonElement) {
            picuRipple(tombol, event);
        }
    }, { passive: true });

    // State Error: tangkap validasi HTML5 native (required/email/min/max) dalam fase capture.
    document.addEventListener('invalid', (event) => {
        const input = event.target;
        if (!(input instanceof HTMLElement)) {
            return;
        }
        const form = input.closest('form');
        if (!(form instanceof HTMLFormElement) || pendingInvalidShake.has(form)) {
            return;
        }

        const tombol = cariTombolSimpan(form);
        if (!tombol) {
            return;
        }

        pendingInvalidShake.add(form);
        picuErrorTombolSimpan(tombol);
        window.requestAnimationFrame(() => pendingInvalidShake.delete(form));
    }, true);

    // State 2 & 3: delegasi submit (fase bubble agar validator khusus form berjalan lebih dulu).
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const tombol = cariTombolSimpan(form, event.submitter instanceof HTMLElement ? event.submitter : null);
        if (!tombol) {
            return;
        }

        // Validator khusus form (seperti form-pasien.js atau pengguna/_form) membatalkan submit -> micro-shake error.
        if (event.defaultPrevented) {
            picuErrorTombolSimpan(tombol);

            return;
        }

        // Anti double-submit.
        if (form.dataset.simpanSedangProses === '1' || tombol.dataset.state === 'loading' || tombol.dataset.state === 'success') {
            event.preventDefault();

            return;
        }

        // Validasi HTML5 tambahan bila dipicu secara programatik.
        if (!form.noValidate && typeof form.checkValidity === 'function' && !form.checkValidity()) {
            event.preventDefault();
            picuErrorTombolSimpan(tombol);
            form.reportValidity?.();

            return;
        }

        // Mode Progressive AJAX untuk menampilkan State 3 (SVG checkmark stroke-draw + toast) mulus sebelum navigasi.
        if (form.dataset.ajaxSubmit === 'true') {
            event.preventDefault();
            void kirimFormAjax(form, tombol);

            return;
        }

        // Fallback non-AJAX: kunci tombol & tampilkan State 2 loading sampai server merespons redirect.
        form.dataset.simpanSedangProses = '1';
        aturStateTombolSimpan(tombol, 'loading');
    });

    // Tangani tombol Back browser (bfcache) agar tombol tidak pernah membeku di status loading.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            pulihkanTombolDariBfcache();
        }
    });
}
