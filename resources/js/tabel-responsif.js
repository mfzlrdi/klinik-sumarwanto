/**
 * Utilitas tabel responsif (Hybrid Responsive Table).
 *
 * - Accordion "Lihat detail" pada kartu mobile: delegasi klik di level dokumen,
 *   sehingga tetap bekerja setelah fragmen hasil filter diganti via AJAX.
 * - Sticky table (laporan): menandai posisi gulir horizontal untuk bayangan tepi
 *   dinamis dan menampilkan petunjuk geser hanya bila tabel memang meluap.
 */

let eventSiap = false;

/**
 * @param {HTMLElement} pemicu
 */
function togglePanel(pemicu) {
    const idPanel = pemicu.getAttribute('aria-controls');
    const panel = idPanel ? document.getElementById(idPanel) : null;
    if (!panel) {
        return;
    }

    const terbuka = pemicu.getAttribute('aria-expanded') !== 'true';
    pemicu.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
    panel.dataset.open = terbuka ? 'true' : 'false';
    panel.setAttribute('aria-hidden', terbuka ? 'false' : 'true');

    const label = pemicu.querySelector('[data-expand-label]');
    if (label) {
        label.textContent = terbuka ? 'Tutup detail' : 'Lihat detail';
    }
}

/**
 * Pasang delegasi klik accordion satu kali untuk seluruh aplikasi.
 */
export function inisialisasiEventTabelResponsif() {
    if (eventSiap) {
        return;
    }

    eventSiap = true;

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        const pemicu = target?.closest('[data-expand-trigger]');
        if (!(pemicu instanceof HTMLElement)) {
            return;
        }

        event.preventDefault();
        togglePanel(pemicu);
    });
}

/**
 * @param {HTMLElement} wadah
 */
function perbaruiStatusGulir(wadah) {
    const gulir = wadah.querySelector('[data-sticky-scroll]') ?? wadah;
    const meluap = gulir.scrollWidth > gulir.clientWidth + 2;

    wadah.dataset.scrolledLeft = gulir.scrollLeft > 2 ? 'true' : 'false';
    wadah.dataset.canScrollRight = gulir.scrollLeft + gulir.clientWidth < gulir.scrollWidth - 2 ? 'true' : 'false';

    const akar = wadah.closest('[data-sticky-root]') ?? wadah.parentElement;
    const petunjuk = akar?.querySelector('[data-sticky-hint]');
    if (petunjuk) {
        petunjuk.classList.toggle('hidden', !meluap);
    }
}

/**
 * Siapkan observer gulir untuk setiap tabel sticky di dalam akar tertentu.
 * Aman dipanggil berulang (idempoten per elemen).
 *
 * @param {ParentNode} [akar]
 * @returns {() => void} fungsi pembersih
 */
export function inisialisasiStickyTable(akar = document) {
    const pembersih = [];

    for (const wadah of akar.querySelectorAll('[data-sticky-table-wrap]')) {
        if (!(wadah instanceof HTMLElement) || wadah.dataset.stickySiap === '1') {
            continue;
        }

        wadah.dataset.stickySiap = '1';
        const gulir = wadah.querySelector('[data-sticky-scroll]') ?? wadah;
        let bingkai = 0;

        const jadwalkan = () => {
            if (bingkai) {
                return;
            }
            bingkai = window.requestAnimationFrame(() => {
                bingkai = 0;
                perbaruiStatusGulir(wadah);
            });
        };

        gulir.addEventListener('scroll', jadwalkan, { passive: true });

        let pengamat = null;
        if ('ResizeObserver' in window) {
            pengamat = new ResizeObserver(jadwalkan);
            pengamat.observe(gulir);
        } else {
            window.addEventListener('resize', jadwalkan);
        }

        perbaruiStatusGulir(wadah);

        pembersih.push(() => {
            gulir.removeEventListener('scroll', jadwalkan);
            pengamat?.disconnect();
            window.removeEventListener('resize', jadwalkan);
            if (bingkai) {
                window.cancelAnimationFrame(bingkai);
            }
            delete wadah.dataset.stickySiap;
        });
    }

    return () => {
        for (const bersihkan of pembersih) {
            bersihkan();
        }
    };
}
