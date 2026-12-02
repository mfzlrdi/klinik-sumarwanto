import { tutupAktif as tutupCombobox } from './combobox';
import { escapeHtml } from './utilitas';

/**
 * Custom Date Picker reusable untuk seluruh aplikasi klinik-sumarwanto.
 *
 * Pola arsitektur:
 * - Menyimpan nilai ISO standar (YYYY-MM-DD) pada <input type="hidden" data-datepicker>
 *   sehingga payload form ke backend 100% kompatibel tanpa perubahan controller.
 * - Menampilkan format tanggal Bahasa Indonesia yang ramah pembaca pada tombol pemicu.
 * - Popover kalender di-portal ke document.body dengan smart positioning & animasi
 *   composite-only (transform + opacity).
 * - Mendukung sinkronisasi rentang tanggal (data-range-start / data-range-end),
 *   highlight rentang, kalkulasi durasi inklusif otomatis, dan tombol preset cepat.
 */

const NAMA_BULAN = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

const NAMA_BULAN_PENDEK = [
    'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
];

const NAMA_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const NAMA_HARI_PENDEK = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

let aktif = null;
let timerTutup = null;
let listenerGlobalTerpasang = false;

/**
 * Parse string YYYY-MM-DD secara aman tanpa bias UTC timezone.
 *
 * @param {string|null|undefined} iso
 * @returns {{ y: number, m: number, d: number, date: Date, iso: string } | null}
 */
export function parseIsoDate(iso) {
    if (typeof iso !== 'string') {
        return null;
    }

    const bersih = iso.trim();
    const cocok = /^(\d{4})-(\d{2})-(\d{2})$/.exec(bersih);
    if (!cocok) {
        return null;
    }

    const y = Number(cocok[1]);
    const m = Number(cocok[2]);
    const d = Number(cocok[3]);

    if (m < 1 || m > 12 || d < 1 || d > 31) {
        return null;
    }

    const dt = new Date(y, m - 1, d);
    if (dt.getFullYear() !== y || dt.getMonth() !== m - 1 || dt.getDate() !== d) {
        return null;
    }

    return { y, m, d, date: dt, iso: bersih };
}

/**
 * Konversi objek Date lokal ke string YYYY-MM-DD.
 *
 * @param {Date} dt
 * @returns {string}
 */
export function toIsoDate(dt) {
    const y = dt.getFullYear();
    const m = String(dt.getMonth() + 1).padStart(2, '0');
    const d = String(dt.getDate()).padStart(2, '0');

    return `${y}-${m}-${d}`;
}

/**
 * @returns {string}
 */
export function isoHariIni() {
    return toIsoDate(new Date());
}

/**
 * Tambah/kurangi hari dari tanggal ISO secara presisi.
 *
 * @param {string} iso
 * @param {number} deltaHari
 * @returns {string}
 */
export function tambahHariIso(iso, deltaHari) {
    const parsed = parseIsoDate(iso);
    if (!parsed) {
        return isoHariIni();
    }

    const baru = new Date(parsed.y, parsed.m - 1, parsed.d + deltaHari);

    return toIsoDate(baru);
}

/**
 * Hitung selisih hari inklusif (mis. 25 Nov s/d 27 Nov = 3 hari).
 *
 * @param {string} isoMulai
 * @param {string} isoSelesai
 * @returns {number|null}
 */
export function selisihHariInklusif(isoMulai, isoSelesai) {
    const mulai = parseIsoDate(isoMulai);
    const selesai = parseIsoDate(isoSelesai);
    if (!mulai || !selesai) {
        return null;
    }

    const utcMulai = Date.UTC(mulai.y, mulai.m - 1, mulai.d);
    const utcSelesai = Date.UTC(selesai.y, selesai.m - 1, selesai.d);
    const hari = Math.round((utcSelesai - utcMulai) / 86400000) + 1;

    return hari >= 1 ? hari : null;
}

/**
 * Format tanggal YYYY-MM-DD menjadi teks Bahasa Indonesia.
 *
 * @param {string} iso
 * @param {'lengkap'|'pendek'|'penuh'} [mode='lengkap']
 * @returns {string}
 */
export function formatTampilanIndonesia(iso, mode = 'lengkap') {
    const parsed = parseIsoDate(iso);
    if (!parsed) {
        return '';
    }

    const namaHari = NAMA_HARI[parsed.date.getDay()];
    const bulanPendek = NAMA_BULAN_PENDEK[parsed.m - 1];
    const bulanPenuh = NAMA_BULAN[parsed.m - 1];

    if (mode === 'pendek') {
        return `${parsed.d} ${bulanPendek} ${parsed.y}`;
    }

    if (mode === 'penuh') {
        return `${namaHari}, ${parsed.d} ${bulanPenuh} ${parsed.y}`;
    }

    return `${namaHari}, ${parsed.d} ${bulanPendek} ${parsed.y}`;
}

const cariPasangan = (inputEl, atribut) => {
    const selektor = inputEl.getAttribute(atribut);
    if (!selektor) {
        return null;
    }

    const form = inputEl.closest('form') || document;

    return form.querySelector(selektor) ?? document.querySelector(selektor);
};

const batasEfektif = (inputEl) => {
    let min = parseIsoDate(inputEl.dataset.min)?.iso ?? null;
    const max = parseIsoDate(inputEl.dataset.max)?.iso ?? null;

    const startEl = cariPasangan(inputEl, 'data-range-start');
    const nilaiStart = parseIsoDate(startEl?.value)?.iso ?? null;
    if (nilaiStart && (!min || nilaiStart > min)) {
        min = nilaiStart;
    }

    return { min, max };
};

const sinkronTampilanInput = (inputEl) => {
    const wrapper = inputEl._dpWrapper;
    const trigger = inputEl._dpTrigger;
    const display = trigger?.querySelector('[data-datepicker-display]');
    const content = trigger?.querySelector('[data-datepicker-content]');
    const clearBtn = wrapper?.querySelector('[data-datepicker-clear]');
    if (!trigger || !display) {
        return;
    }

    const mode = inputEl.dataset.format || 'lengkap';
    const placeholder = inputEl.dataset.placeholder || 'Pilih tanggal…';
    const parsed = parseIsoDate(inputEl.value);
    const teks = parsed ? formatTampilanIndonesia(parsed.iso, mode) : '';

    display.textContent = teks !== '' ? teks : placeholder;
    display.classList.toggle('font-medium', teks !== '');
    display.classList.toggle('text-slate-700', teks !== '');
    display.classList.toggle('text-slate-400', teks === '');

    const adaError = inputEl.getAttribute('aria-invalid') === 'true'
        || inputEl.classList.contains('border-rose-400')
        || inputEl.classList.contains('border-rose-300');

    trigger.classList.toggle('border-rose-400', adaError);
    trigger.classList.toggle('ring-2', adaError);
    trigger.classList.toggle('ring-rose-500/15', adaError);
    trigger.classList.toggle('border-slate-200', !adaError);
    trigger.setAttribute('aria-invalid', adaError ? 'true' : 'false');

    const nonaktif = inputEl.disabled;
    trigger.disabled = nonaktif;

    const tampilClear = Boolean(clearBtn) && Boolean(parsed) && !nonaktif && inputEl.dataset.required !== '1';
    if (clearBtn) {
        clearBtn.classList.toggle('flex', tampilClear);
        clearBtn.classList.toggle('hidden', !tampilClear);
    }
    content?.classList.toggle('pr-7', tampilClear);
};

const sinkronPresetDanDurasiGlobal = () => {
    const hariIni = isoHariIni();

    // 1. Quick chips relatif terhadap hari ini (mis. Hari ini / Besok di Pendaftaran Kunjungan)
    document.querySelectorAll('[data-dp-quick]').forEach((btn) => {
        const target = document.querySelector(btn.dataset.dpQuick || '');
        if (!(target instanceof HTMLInputElement)) {
            return;
        }

        const offset = Number.parseInt(btn.dataset.dpOffset ?? '0', 10) || 0;
        const tglTarget = tambahHariIso(hariIni, offset);
        const sedangAktif = target.value === tglTarget;

        btn.setAttribute('aria-pressed', String(sedangAktif));
        btn.classList.toggle('bg-teal-solid', sedangAktif);
        btn.classList.toggle('text-white', sedangAktif);
        btn.classList.toggle('ring-teal-solid', sedangAktif);
        btn.classList.toggle('shadow-xs', sedangAktif);
        btn.classList.toggle('bg-white', !sedangAktif);
        btn.classList.toggle('text-slate-600', !sedangAktif);
        btn.classList.toggle('ring-slate-200', !sedangAktif);
    });

    // 2. Badge durasi rentang inklusif (mis. Durasi istirahat: 3 hari di Surat Sakit)
    document.querySelectorAll('[data-dp-duration-start][data-dp-duration-end]').forEach((el) => {
        const startEl = document.querySelector(el.dataset.dpDurationStart || '');
        const endEl = document.querySelector(el.dataset.dpDurationEnd || '');
        if (!(startEl instanceof HTMLInputElement) || !(endEl instanceof HTMLInputElement)) {
            return;
        }

        const hari = selisihHariInklusif(startEl.value, endEl.value);
        el.textContent = hari !== null ? `${hari} hari` : '-';
    });

    // 3. Quick chips durasi rentang (mis. 1 hari, 2 hari, 3 hari, 5 hari)
    document.querySelectorAll('[data-dp-duration-preset]').forEach((btn) => {
        const startEl = document.querySelector(btn.dataset.dpStart || '');
        const endEl = document.querySelector(btn.dataset.dpEnd || '');
        if (!(startEl instanceof HTMLInputElement) || !(endEl instanceof HTMLInputElement)) {
            return;
        }

        const targetHari = Number.parseInt(btn.dataset.dpDurationPreset ?? '0', 10) || 0;
        const hariSaatIni = selisihHariInklusif(startEl.value, endEl.value);
        const sedangAktif = targetHari > 0 && hariSaatIni === targetHari;

        btn.setAttribute('aria-pressed', String(sedangAktif));
        btn.classList.toggle('bg-sky-600', sedangAktif);
        btn.classList.toggle('text-white', sedangAktif);
        btn.classList.toggle('ring-sky-600', sedangAktif);
        btn.classList.toggle('shadow-xs', sedangAktif);
        btn.classList.toggle('bg-white', !sedangAktif);
        btn.classList.toggle('text-slate-600', !sedangAktif);
        btn.classList.toggle('ring-slate-200', !sedangAktif);
    });
};

/**
 * Tetapkan nilai YYYY-MM-DD ke input date picker beserta sinkronisasi rentang & UI.
 *
 * @param {HTMLInputElement|string|null} target
 * @param {string} nilaiBaru
 * @param {{ picuEvent?: boolean }} [opsi]
 */
export function tetapkanNilaiDatepicker(target, nilaiBaru, { picuEvent = true } = {}) {
    const inputEl = typeof target === 'string' ? document.querySelector(target) : target;
    if (!(inputEl instanceof HTMLInputElement)) {
        return;
    }

    const bersih = nilaiBaru === '' ? '' : (parseIsoDate(nilaiBaru)?.iso ?? '');
    if (nilaiBaru !== '' && bersih === '') {
        return;
    }

    const { min, max } = batasEfektif(inputEl);
    let nilaiFinal = bersih;
    if (nilaiFinal !== '') {
        if (min && nilaiFinal < min) {
            nilaiFinal = min;
        }
        if (max && nilaiFinal > max) {
            nilaiFinal = max;
        }
    }

    const berubah = inputEl.value !== nilaiFinal;
    inputEl.value = nilaiFinal;
    sinkronTampilanInput(inputEl);

    // Jika input ini adalah awal rentang (mis. tanggal_mulai) dan melewati akhir rentang (tanggal_selesai),
    // otomatis sesuaikan tanggal_selesai agar minimal sama dengan tanggal_mulai.
    const endEl = cariPasangan(inputEl, 'data-range-end');
    if (endEl instanceof HTMLInputElement && nilaiFinal !== '') {
        const nilaiEnd = parseIsoDate(endEl.value)?.iso ?? '';
        if (nilaiEnd !== '' && nilaiEnd < nilaiFinal) {
            endEl.value = nilaiFinal;
            sinkronTampilanInput(endEl);
            if (picuEvent) {
                endEl.dispatchEvent(new Event('input', { bubbles: true }));
                endEl.dispatchEvent(new Event('change', { bubbles: true }));
            }
        } else {
            sinkronTampilanInput(endEl);
        }
    }

    sinkronPresetDanDurasiGlobal();

    if (berubah && picuEvent) {
        inputEl.dispatchEvent(new Event('input', { bubbles: true }));
        inputEl.dispatchEvent(new Event('change', { bubbles: true }));
    }
}

const posisikanPopover = () => {
    if (!aktif) {
        return;
    }

    const { trigger, panel } = aktif;
    if (!trigger.isConnected) {
        tutupDatepicker(false, true);
        return;
    }

    const rect = trigger.getBoundingClientRect();
    const lebar = Math.min(312, window.innerWidth - 16);
    const batasKanan = rect.left + lebar > window.innerWidth - 8;
    const kiri = Math.min(Math.max(8, rect.left), window.innerWidth - lebar - 8);

    const tinggiPerkiraan = panel.offsetHeight || 356;
    const ruangBawah = window.innerHeight - rect.bottom - 12;
    const ruangAtas = rect.top - 12;
    const bukaKeBawah = ruangBawah >= tinggiPerkiraan || ruangBawah >= ruangAtas;

    panel.style.width = `${lebar}px`;
    panel.style.left = `${kiri}px`;
    panel.dataset.arah = bukaKeBawah ? 'bawah' : 'atas';

    const originX = batasKanan ? 'right' : 'left';
    if (bukaKeBawah) {
        panel.style.top = `${rect.bottom + 8}px`;
        panel.style.bottom = 'auto';
        panel.style.setProperty('--dp-origin', `top ${originX}`);
    } else {
        panel.style.top = 'auto';
        panel.style.bottom = `${window.innerHeight - rect.top + 8}px`;
        panel.style.setProperty('--dp-origin', `bottom ${originX}`);
    }
};

const bacaRentangAktif = (inputEl) => {
    const startPartner = cariPasangan(inputEl, 'data-range-start');
    const endPartner = cariPasangan(inputEl, 'data-range-end');

    if (startPartner instanceof HTMLInputElement) {
        return {
            mulai: parseIsoDate(startPartner.value)?.iso ?? null,
            selesai: parseIsoDate(inputEl.value)?.iso ?? null,
        };
    }

    if (endPartner instanceof HTMLInputElement) {
        return {
            mulai: parseIsoDate(inputEl.value)?.iso ?? null,
            selesai: parseIsoDate(endPartner.value)?.iso ?? null,
        };
    }

    return { mulai: null, selesai: null };
};

const renderIsiPopover = (animasi = '') => {
    if (!aktif) {
        return;
    }

    const { inputEl, panel, tahunTampil, bulanTampil, modePanel, awalDekade } = aktif;
    const { min, max } = batasEfektif(inputEl);
    const hariIni = isoHariIni();
    const nilaiTerpilih = parseIsoDate(inputEl.value)?.iso ?? '';
    const { mulai: rangeMulai, selesai: rangeSelesai } = bacaRentangAktif(inputEl);
    const wajib = inputEl.dataset.required === '1';

    const hariIniBoleh = (!min || hariIni >= min) && (!max || hariIni <= max);
    const teksFooterKiri = nilaiTerpilih
        ? formatTampilanIndonesia(nilaiTerpilih, 'pendek')
        : 'Belum dipilih';

    let htmlHeader = '';
    let htmlBody = '';

    if (modePanel === 'hari') {
        const awalBulanIni = `${tahunTampil}-${String(bulanTampil + 1).padStart(2, '0')}-01`;
        const akhirBulanSebelumnya = toIsoDate(new Date(tahunTampil, bulanTampil, 0));
        const awalBulanBerikutnya = toIsoDate(new Date(tahunTampil, bulanTampil + 1, 1));
        const prevDisabled = Boolean(min && akhirBulanSebelumnya < min);
        const nextDisabled = Boolean(max && awalBulanBerikutnya > max);

        htmlHeader = `
            <div class="flex items-center justify-between gap-1 border-b border-slate-100 px-3.5 py-2.5">
                <button type="button" data-dp-aksi="prev-bulan" ${prevDisabled ? 'disabled' : ''} aria-label="Bulan sebelumnya" class="flex size-8 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-800 active:scale-95 disabled:pointer-events-none disabled:opacity-35">
                    <i data-lucide="chevron-left" class="size-4"></i>
                </button>
                <button type="button" data-dp-aksi="buka-bulan" class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-[13px] font-bold tracking-tight text-slate-800 transition-colors hover:bg-teal-50 hover:text-teal-800 active:scale-[0.98]" title="Pilih bulan dan tahun dengan cepat">
                    <span>${escapeHtml(NAMA_BULAN[bulanTampil])} ${tahunTampil}</span>
                    <i data-lucide="chevron-down" class="size-3.5 text-slate-400"></i>
                </button>
                <button type="button" data-dp-aksi="next-bulan" ${nextDisabled ? 'disabled' : ''} aria-label="Bulan berikutnya" class="flex size-8 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-800 active:scale-95 disabled:pointer-events-none disabled:opacity-35">
                    <i data-lucide="chevron-right" class="size-4"></i>
                </button>
            </div>
        `;

        const tglPertama = new Date(tahunTampil, bulanTampil, 1);
        const offsetMinggu = tglPertama.getDay();
        const mulaiGrid = new Date(tahunTampil, bulanTampil, 1 - offsetMinggu);

        const selTanggal = [];
        for (let i = 0; i < 42; i++) {
            const dt = new Date(mulaiGrid.getFullYear(), mulaiGrid.getMonth(), mulaiGrid.getDate() + i);
            const iso = toIsoDate(dt);
            const sebulan = dt.getMonth() === bulanTampil && dt.getFullYear() === tahunTampil;
            const nonaktif = Boolean((min && iso < min) || (max && iso > max));
            const terpilih = iso === nilaiTerpilih;
            const adalahUjungRange = Boolean((rangeMulai && iso === rangeMulai) || (rangeSelesai && iso === rangeSelesai));
            const dalamRange = Boolean(
                rangeMulai
                && rangeSelesai
                && rangeMulai <= rangeSelesai
                && iso > rangeMulai
                && iso < rangeSelesai
            );
            const adalahHariIni = iso === hariIni;
            const adalahMinggu = dt.getDay() === 0;

            let kelasSel = 'relative flex h-9 w-full flex-col items-center justify-center rounded-xl text-[12.5px] tabular-nums transition-colors select-none ';

            if (nonaktif) {
                kelasSel += 'cursor-not-allowed text-slate-300 opacity-55';
            } else if (terpilih || adalahUjungRange) {
                kelasSel += 'bg-teal-solid font-semibold text-white shadow-xs hover:bg-teal-deep active:scale-95';
            } else if (dalamRange) {
                kelasSel += 'rounded-lg bg-teal-soft/85 font-medium text-teal-ink hover:bg-teal-100/90 active:scale-95';
            } else if (!sebulan) {
                kelasSel += 'text-slate-400/75 hover:bg-slate-100 hover:text-slate-600 active:scale-95';
            } else if (adalahHariIni) {
                kelasSel += 'font-bold text-teal-solid ring-1 ring-inset ring-teal-500/45 hover:bg-teal-50 active:scale-95';
            } else {
                kelasSel += `${adalahMinggu ? 'text-rose-600/85' : 'text-slate-700'} font-medium hover:bg-teal-50 hover:text-teal-800 active:scale-95`;
            }

            const titikHariIni = adalahHariIni
                ? `<span class="mt-0.5 size-1 rounded-full ${terpilih || adalahUjungRange ? 'bg-white/90' : 'bg-teal-500'}"></span>`
                : '';

            selTanggal.push(`
                <button type="button"
                    data-dp-tgl="${iso}"
                    ${nonaktif ? 'disabled' : ''}
                    aria-selected="${terpilih ? 'true' : 'false'}"
                    aria-label="${escapeHtml(formatTampilanIndonesia(iso, 'penuh'))}"
                    class="${kelasSel}">
                    <span class="leading-none">${dt.getDate()}</span>
                    ${titikHariIni}
                </button>
            `);
        }

        const kelasAnimasiGrid = animasi === 'kanan'
            ? 'datepicker-grid-kanan'
            : (animasi === 'kiri' ? 'datepicker-grid-kiri' : '');

        htmlBody = `
            <div class="px-3 pt-2.5 pb-2" data-awal-bulan="${awalBulanIni}">
                <div class="mb-1 grid grid-cols-7 text-center">
                    ${NAMA_HARI_PENDEK.map((h, idx) => `
                        <span class="py-1 text-[10.5px] font-semibold uppercase tracking-[.04em] ${idx === 0 ? 'text-rose-500/80' : 'text-slate-400'}">${h}</span>
                    `).join('')}
                </div>
                <div class="grid grid-cols-7 gap-y-1 gap-x-0.5 ${kelasAnimasiGrid}">
                    ${selTanggal.join('')}
                </div>
            </div>
        `;
    } else if (modePanel === 'bulan') {
        const tahunMin = min ? Number(min.slice(0, 4)) : 1900;
        const tahunMax = max ? Number(max.slice(0, 4)) : 2100;

        htmlHeader = `
            <div class="flex items-center justify-between gap-1 border-b border-slate-100 px-3.5 py-2.5">
                <button type="button" data-dp-aksi="prev-tahun" ${tahunTampil <= tahunMin ? 'disabled' : ''} aria-label="Tahun sebelumnya" class="flex size-8 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-800 disabled:pointer-events-none disabled:opacity-35">
                    <i data-lucide="chevron-left" class="size-4"></i>
                </button>
                <button type="button" data-dp-aksi="buka-tahun" class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-[13px] font-bold tracking-tight text-slate-800 transition-colors hover:bg-teal-50 hover:text-teal-800" title="Pilih tahun dengan cepat">
                    <span class="tabular-nums">${tahunTampil}</span>
                    <i data-lucide="chevron-down" class="size-3.5 text-slate-400"></i>
                </button>
                <button type="button" data-dp-aksi="next-tahun" ${tahunTampil >= tahunMax ? 'disabled' : ''} aria-label="Tahun berikutnya" class="flex size-8 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-800 disabled:pointer-events-none disabled:opacity-35">
                    <i data-lucide="chevron-right" class="size-4"></i>
                </button>
            </div>
        `;

        const daftarBulan = NAMA_BULAN_PENDEK.map((namaBln, idx) => {
            const awalBln = `${tahunTampil}-${String(idx + 1).padStart(2, '0')}-01`;
            const akhirBln = toIsoDate(new Date(tahunTampil, idx + 1, 0));
            const nonaktif = Boolean((min && akhirBln < min) || (max && awalBln > max));
            const sedangAktif = idx === bulanTampil;

            const kelas = nonaktif
                ? 'cursor-not-allowed text-slate-300 opacity-50'
                : (sedangAktif
                    ? 'bg-teal-solid font-semibold text-white shadow-xs'
                    : 'font-medium text-slate-700 hover:bg-teal-50 hover:text-teal-800');

            return `<button type="button" data-dp-pilih-bulan="${idx}" ${nonaktif ? 'disabled' : ''} class="rounded-xl py-2.5 text-[12.5px] transition-colors active:scale-95 ${kelas}">${namaBln}</button>`;
        }).join('');

        htmlBody = `
            <div class="datepicker-panel-loncat p-3.5">
                <p class="mb-2.5 text-center text-[11px] font-semibold uppercase tracking-[.08em] text-slate-400">Pilih Bulan</p>
                <div class="grid grid-cols-3 gap-2">
                    ${daftarBulan}
                </div>
            </div>
        `;
    } else {
        // modePanel === 'tahun'
        const tahunMin = min ? Number(min.slice(0, 4)) : 1900;
        const tahunMax = max ? Number(max.slice(0, 4)) : 2100;
        const akhirDekade = awalDekade + 11;

        htmlHeader = `
            <div class="flex items-center justify-between gap-1 border-b border-slate-100 px-3.5 py-2.5">
                <button type="button" data-dp-aksi="prev-dekade" ${awalDekade <= tahunMin ? 'disabled' : ''} aria-label="12 tahun sebelumnya" class="flex size-8 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-800 disabled:pointer-events-none disabled:opacity-35">
                    <i data-lucide="chevron-left" class="size-4"></i>
                </button>
                <span class="px-2.5 py-1.5 text-[13px] font-bold tracking-tight text-slate-800 tabular-nums">
                    ${awalDekade} – ${akhirDekade}
                </span>
                <button type="button" data-dp-aksi="next-dekade" ${akhirDekade >= tahunMax ? 'disabled' : ''} aria-label="12 tahun berikutnya" class="flex size-8 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-800 disabled:pointer-events-none disabled:opacity-35">
                    <i data-lucide="chevron-right" class="size-4"></i>
                </button>
            </div>
        `;

        const daftarTahun = [];
        for (let th = awalDekade; th <= akhirDekade; th++) {
            const nonaktif = th < tahunMin || th > tahunMax;
            const sedangAktif = th === tahunTampil;
            const kelas = nonaktif
                ? 'cursor-not-allowed text-slate-300 opacity-50'
                : (sedangAktif
                    ? 'bg-teal-solid font-semibold text-white shadow-xs'
                    : 'font-medium text-slate-700 hover:bg-teal-50 hover:text-teal-800');

            daftarTahun.push(`<button type="button" data-dp-pilih-tahun="${th}" ${nonaktif ? 'disabled' : ''} class="rounded-xl py-2.5 text-[12.5px] tabular-nums transition-colors active:scale-95 ${kelas}">${th}</button>`);
        }

        htmlBody = `
            <div class="datepicker-panel-loncat p-3.5">
                <p class="mb-2.5 text-center text-[11px] font-semibold uppercase tracking-[.08em] text-slate-400">Pilih Tahun</p>
                <div class="grid grid-cols-3 gap-2">
                    ${daftarTahun.join('')}
                </div>
            </div>
        `;
    }

    const tombolKiriFooter = (!wajib && nilaiTerpilih !== '')
        ? `<button type="button" data-dp-aksi="kosongkan" class="rounded-lg px-2.5 py-1.5 text-[11.5px] font-semibold text-rose-600 transition-colors hover:bg-rose-50">Kosongkan</button>`
        : `<span class="truncate px-1 text-[11.5px] font-medium text-slate-500 tabular-nums">${escapeHtml(teksFooterKiri)}</span>`;

    panel.innerHTML = `
        ${htmlHeader}
        ${htmlBody}
        <div class="flex items-center justify-between gap-2 border-t border-slate-100 bg-slate-50/70 px-3 py-2">
            ${tombolKiriFooter}
            <div class="flex items-center gap-1">
                <button type="button" data-dp-aksi="hari-ini" ${hariIniBoleh ? '' : 'disabled'} class="rounded-lg px-2.5 py-1.5 text-[11.5px] font-semibold text-teal-700 transition-colors hover:bg-teal-50 disabled:pointer-events-none disabled:opacity-40">
                    Hari Ini
                </button>
                <button type="button" data-dp-aksi="tutup" class="rounded-lg px-2.5 py-1.5 text-[11.5px] font-semibold text-slate-600 transition-colors hover:bg-slate-200/70 hover:text-slate-800">
                    Tutup
                </button>
            </div>
        </div>
    `;

    window.renderLucide?.(panel);
    posisikanPopover();
};

/**
 * Tutup popover date picker yang sedang terbuka.
 *
 * @param {boolean} [kembalikanFokus=false]
 * @param {boolean} [instan=false]
 */
export function tutupDatepicker(kembalikanFokus = false, instan = false) {
    if (timerTutup !== null) {
        window.clearTimeout(timerTutup);
        timerTutup = null;
    }

    if (!aktif) {
        return;
    }

    const { trigger, panel } = aktif;
    const chevron = trigger.querySelector('[data-datepicker-chevron]');
    trigger.setAttribute('aria-expanded', 'false');
    chevron?.classList.remove('rotate-180');
    aktif = null;

    const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (instan || kurangiGerak) {
        panel.remove();
    } else {
        panel.dataset.state = 'closing';
        timerTutup = window.setTimeout(() => {
            panel.remove();
            timerTutup = null;
        }, 135);
    }

    if (kembalikanFokus && trigger.isConnected) {
        trigger.focus();
    }
}

const bukaPopover = (inputEl) => {
    const trigger = inputEl._dpTrigger;
    if (!trigger || inputEl.disabled) {
        return;
    }

    if (aktif?.inputEl === inputEl) {
        tutupDatepicker(false);
        return;
    }

    tutupCombobox(false);
    tutupDatepicker(false, true);

    const { min, max } = batasEfektif(inputEl);
    const parsedNilai = parseIsoDate(inputEl.value);
    const parsedAcuan = parsedNilai
        ?? (min && min > isoHariIni() ? parseIsoDate(min) : null)
        ?? (max && max < isoHariIni() ? parseIsoDate(max) : null)
        ?? parseIsoDate(isoHariIni());

    const tahunAwal = parsedAcuan.y;
    const bulanAwal = parsedAcuan.m - 1;

    const panel = document.createElement('div');
    panel.dataset.datepickerPopover = '1';
    panel.dataset.state = 'open';
    panel.dataset.arah = 'bawah';
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-modal', 'false');
    panel.setAttribute('aria-label', 'Pilih tanggal');
    panel.className = 'datepicker-popover fixed z-[95] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-900/10';

    document.body.appendChild(panel);

    aktif = {
        inputEl,
        trigger,
        panel,
        tahunTampil: tahunAwal,
        bulanTampil: bulanAwal,
        modePanel: 'hari',
        awalDekade: Math.floor(tahunAwal / 12) * 12,
    };

    trigger.setAttribute('aria-expanded', 'true');
    trigger.querySelector('[data-datepicker-chevron]')?.classList.add('rotate-180');

    renderIsiPopover();

    panel.addEventListener('pointerdown', (event) => {
        event.stopPropagation();
    });

    panel.addEventListener('click', (event) => {
        event.stopPropagation();

        const target = event.target instanceof Element ? event.target : null;
        if (!target || !aktif) {
            return;
        }

        const btnTgl = target.closest('[data-dp-tgl]');
        if (btnTgl && !btnTgl.hasAttribute('disabled')) {
            const isoDipilih = btnTgl.getAttribute('data-dp-tgl') ?? '';
            tetapkanNilaiDatepicker(aktif.inputEl, isoDipilih);
            tutupDatepicker(true);
            return;
        }

        const btnBulan = target.closest('[data-dp-pilih-bulan]');
        if (btnBulan && !btnBulan.hasAttribute('disabled')) {
            aktif.bulanTampil = Number(btnBulan.getAttribute('data-dp-pilih-bulan'));
            aktif.modePanel = 'hari';
            renderIsiPopover();
            return;
        }

        const btnTahun = target.closest('[data-dp-pilih-tahun]');
        if (btnTahun && !btnTahun.hasAttribute('disabled')) {
            aktif.tahunTampil = Number(btnTahun.getAttribute('data-dp-pilih-tahun'));
            aktif.modePanel = 'bulan';
            renderIsiPopover();
            return;
        }

        const btnAksi = target.closest('[data-dp-aksi]');
        if (!btnAksi || btnAksi.hasAttribute('disabled')) {
            return;
        }

        const aksi = btnAksi.getAttribute('data-dp-aksi');
        if (aksi === 'prev-bulan') {
            aktif.bulanTampil -= 1;
            if (aktif.bulanTampil < 0) {
                aktif.bulanTampil = 11;
                aktif.tahunTampil -= 1;
            }
            renderIsiPopover('kiri');
        } else if (aksi === 'next-bulan') {
            aktif.bulanTampil += 1;
            if (aktif.bulanTampil > 11) {
                aktif.bulanTampil = 0;
                aktif.tahunTampil += 1;
            }
            renderIsiPopover('kanan');
        } else if (aksi === 'buka-bulan') {
            aktif.modePanel = aktif.modePanel === 'bulan' ? 'hari' : 'bulan';
            renderIsiPopover();
        } else if (aksi === 'buka-tahun') {
            aktif.awalDekade = Math.floor(aktif.tahunTampil / 12) * 12;
            aktif.modePanel = 'tahun';
            renderIsiPopover();
        } else if (aksi === 'prev-tahun') {
            aktif.tahunTampil -= 1;
            renderIsiPopover();
        } else if (aksi === 'next-tahun') {
            aktif.tahunTampil += 1;
            renderIsiPopover();
        } else if (aksi === 'prev-dekade') {
            aktif.awalDekade -= 12;
            renderIsiPopover();
        } else if (aksi === 'next-dekade') {
            aktif.awalDekade += 12;
            renderIsiPopover();
        } else if (aksi === 'hari-ini') {
            tetapkanNilaiDatepicker(aktif.inputEl, isoHariIni());
            tutupDatepicker(true);
        } else if (aksi === 'kosongkan') {
            tetapkanNilaiDatepicker(aktif.inputEl, '');
            tutupDatepicker(true);
        } else if (aksi === 'tutup') {
            tutupDatepicker(true);
        }
    });

    panel.addEventListener('keydown', (event) => {
        const btnTgl = event.target instanceof Element ? event.target.closest('[data-dp-tgl]') : null;
        if (!btnTgl || !aktif) {
            return;
        }

        const deltaMap = {
            ArrowLeft: -1,
            ArrowRight: 1,
            ArrowUp: -7,
            ArrowDown: 7,
        };

        if (!(event.key in deltaMap)) {
            return;
        }

        event.preventDefault();
        const isoAsal = btnTgl.getAttribute('data-dp-tgl') ?? '';
        const isoTujuan = tambahHariIso(isoAsal, deltaMap[event.key]);
        const { min: bMin, max: bMax } = batasEfektif(aktif.inputEl);
        if ((bMin && isoTujuan < bMin) || (bMax && isoTujuan > bMax)) {
            return;
        }

        const parsedTujuan = parseIsoDate(isoTujuan);
        if (!parsedTujuan) {
            return;
        }

        if (parsedTujuan.y !== aktif.tahunTampil || (parsedTujuan.m - 1) !== aktif.bulanTampil) {
            const arah = deltaMap[event.key] > 0 ? 'kanan' : 'kiri';
            aktif.tahunTampil = parsedTujuan.y;
            aktif.bulanTampil = parsedTujuan.m - 1;
            renderIsiPopover(arah);
        }

        panel.querySelector(`[data-dp-tgl="${isoTujuan}"]`)?.focus();
    });
};

const tingkatkanInputDateNative = (nativeEl) => {
    if (nativeEl.dataset.datepickerSiap === '1') {
        return;
    }

    const wrapper = document.createElement('div');
    wrapper.dataset.datepickerWrapper = '';
    wrapper.className = 'relative';

    const wajib = nativeEl.required;
    const min = nativeEl.getAttribute('min') || '';
    const max = nativeEl.getAttribute('max') || '';
    const invalid = nativeEl.getAttribute('aria-invalid') === 'true'
        || nativeEl.classList.contains('border-rose-400');

    nativeEl.type = 'hidden';
    nativeEl.dataset.datepicker = '';
    nativeEl.dataset.format = nativeEl.dataset.format || 'lengkap';
    if (wajib) nativeEl.dataset.required = '1';
    if (min) nativeEl.dataset.min = min;
    if (max) nativeEl.dataset.max = max;

    nativeEl.parentNode?.insertBefore(wrapper, nativeEl);
    wrapper.appendChild(nativeEl);

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.dataset.datepickerTrigger = '';
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.className = `flex w-full items-center justify-between gap-2 rounded-lg border ${invalid ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200 hover:border-slate-300'} bg-white px-3 py-2.5 text-left text-[13px] transition-colors focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20`;
    trigger.innerHTML = `
        <span data-datepicker-content class="flex min-w-0 flex-1 items-center gap-2.5">
            <span class="flex size-5 shrink-0 items-center justify-center rounded-md bg-teal-soft/80 text-teal-solid">
                <i data-lucide="calendar-days" class="size-3.5"></i>
            </span>
            <span data-datepicker-display class="truncate tabular-nums"></span>
        </span>
        <i data-lucide="chevron-down" data-datepicker-chevron class="size-4 shrink-0 text-slate-400 transition-transform duration-150"></i>
    `;
    wrapper.appendChild(trigger);

    if (!wajib) {
        const clearBtn = document.createElement('button');
        clearBtn.type = 'button';
        clearBtn.dataset.datepickerClear = '';
        clearBtn.title = 'Kosongkan tanggal';
        clearBtn.setAttribute('aria-label', 'Kosongkan tanggal');
        clearBtn.className = 'hidden absolute right-[34px] top-1/2 size-5 -translate-y-1/2 items-center justify-center rounded-md text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-600 focus-visible:outline-2 focus-visible:outline-teal-600';
        clearBtn.innerHTML = '<i data-lucide="x" class="size-3.5"></i>';
        wrapper.appendChild(clearBtn);
    }

    window.renderLucide?.(wrapper);
};

const pasangInstance = (wrapper) => {
    const inputEl = wrapper.querySelector('input[data-datepicker]');
    const trigger = wrapper.querySelector('[data-datepicker-trigger]');
    const clearBtn = wrapper.querySelector('[data-datepicker-clear]');

    if (!(inputEl instanceof HTMLInputElement) || !(trigger instanceof HTMLButtonElement)) {
        return;
    }

    if (inputEl.dataset.datepickerSiap === '1' && inputEl._dpTrigger === trigger) {
        sinkronTampilanInput(inputEl);
        return;
    }

    inputEl.dataset.datepickerSiap = '1';
    inputEl._dpWrapper = wrapper;
    inputEl._dpTrigger = trigger;

    // Arahkan pemanggilan .focus() dari validasi form ke tombol trigger yang terlihat.
    inputEl.focus = (opsi) => trigger.focus(opsi);

    trigger.addEventListener('click', () => bukaPopover(inputEl));

    trigger.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            bukaPopover(inputEl);
        }
    });

    clearBtn?.addEventListener('click', (event) => {
        event.stopPropagation();
        tetapkanNilaiDatepicker(inputEl, '');
        if (aktif?.inputEl === inputEl) {
            tutupDatepicker(false);
        }
    });

    const pengamat = new MutationObserver(() => sinkronTampilanInput(inputEl));
    pengamat.observe(inputEl, { attributes: true, attributeFilter: ['class', 'aria-invalid', 'disabled', 'data-min', 'data-max'] });

    sinkronTampilanInput(inputEl);
};

const pasangListenerGlobal = () => {
    if (listenerGlobalTerpasang) {
        return;
    }
    listenerGlobalTerpasang = true;

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Node)) {
            return;
        }

        if (target instanceof Element) {
            // Klik pada <label for="..."> membuka date picker terkait
            const label = target.closest('label[for]');
            if (label) {
                const targetId = label.getAttribute('for');
                const el = targetId ? document.getElementById(targetId) : null;
                if (el instanceof HTMLInputElement && el._dpTrigger) {
                    event.preventDefault();
                    el._dpTrigger.focus();
                    bukaPopover(el);
                    return;
                }
            }

            // Klik tombol quick preset relatif hari ini (Hari ini / Besok)
            const btnQuick = target.closest('[data-dp-quick]');
            if (btnQuick) {
                const sasaran = document.querySelector(btnQuick.getAttribute('data-dp-quick') || '');
                const offset = Number.parseInt(btnQuick.getAttribute('data-dp-offset') ?? '0', 10) || 0;
                if (sasaran instanceof HTMLInputElement) {
                    tetapkanNilaiDatepicker(sasaran, tambahHariIso(isoHariIni(), offset));
                }
                return;
            }

            // Klik tombol preset durasi rentang (1 hari, 2 hari, 3 hari, 5 hari)
            const btnDurasi = target.closest('[data-dp-duration-preset]');
            if (btnDurasi) {
                const startEl = document.querySelector(btnDurasi.getAttribute('data-dp-start') || '');
                const endEl = document.querySelector(btnDurasi.getAttribute('data-dp-end') || '');
                const jmlHari = Number.parseInt(btnDurasi.getAttribute('data-dp-duration-preset') ?? '1', 10) || 1;
                if (startEl instanceof HTMLInputElement && endEl instanceof HTMLInputElement) {
                    const mulaiIso = parseIsoDate(startEl.value)?.iso ?? isoHariIni();
                    if (!parseIsoDate(startEl.value)) {
                        tetapkanNilaiDatepicker(startEl, mulaiIso);
                    }
                    const selesaiIso = tambahHariIso(mulaiIso, Math.max(0, jmlHari - 1));
                    tetapkanNilaiDatepicker(endEl, selesaiIso);
                }
                return;
            }
        }

        if (!aktif) {
            return;
        }

        const jalur = typeof event.composedPath === 'function' ? event.composedPath() : [];
        const wrapperAktif = aktif.inputEl?._dpWrapper;
        const klikDiDalam = jalur.includes(aktif.panel)
            || jalur.includes(aktif.trigger)
            || (wrapperAktif ? jalur.includes(wrapperAktif) : false)
            || aktif.panel.contains(target)
            || aktif.trigger.contains(target);

        if (klikDiDalam || !document.contains(target)) {
            return;
        }

        tutupDatepicker(false);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && aktif) {
            event.preventDefault();
            event.stopPropagation();
            tutupDatepicker(true);
        }
    }, true);

    window.addEventListener('resize', posisikanPopover);
    window.addEventListener('scroll', (event) => {
        if (!aktif) {
            return;
        }
        if (event.target instanceof Node && aktif.panel.contains(event.target)) {
            return;
        }
        posisikanPopover();
    }, true);
};

/**
 * Inisialisasi seluruh elemen Custom Date Picker di dalam root.
 *
 * @param {ParentNode} [root=document]
 */
export function inisialisasiDatepicker(root = document) {
    pasangListenerGlobal();

    root.querySelectorAll('input[type="date"]:not([data-datepicker-native])').forEach((el) => {
        if (el instanceof HTMLInputElement) {
            tingkatkanInputDateNative(el);
        }
    });

    root.querySelectorAll('[data-datepicker-wrapper]').forEach((wrapper) => {
        pasangInstance(wrapper);
    });

    sinkronPresetDanDurasiGlobal();
}
