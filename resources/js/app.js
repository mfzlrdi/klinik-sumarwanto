import './bootstrap';

import {
    Activity, AlertCircle, ArrowDown, ArrowLeft, ArrowRight, ArrowUp, ArrowUpDown, ArrowUpRight, BadgeCheck, BarChart3, Bell, BellRing,
    Box, Building2, CalendarCheck, CalendarDays, Camera, Check, CheckCircle2, ChevronDown, ChevronLeft, ChevronRight,
    ChevronsUpDown, ChevronUp, CircleCheck, CircleX, ClipboardList,
    Clock, Copy, Download, Edit, Eye, EyeOff, ExternalLink, FileHeart, FileText, Filter,
    FlaskConical, Heart, HeartPulse, History, Home, Hospital, Hourglass, IdCard, Inbox, Info, ListChecks,
    LayoutDashboard, ListFilter, LogIn, LogOut, Mail, MapPin, Mars, Maximize, Megaphone, Menu, Microscope, Minimize, Minus, Monitor, MoveHorizontal, Package, PackageCheck,
    PanelLeftClose, PanelLeftOpen,
    Pencil, Phone, PhoneCall, PhoneOff, Pill, PillBottle, Play, Plus, Printer, RefreshCw, RotateCcw, Ruler, Save, Scale,
    ScrollText, Search, SearchX, Send, Settings, Shapes, ShieldCheck, ShieldX, ShieldPlus, Star, Stethoscope, StickyNote, Table2, Thermometer,
    Trash2, TrendingDown, TrendingUp, TriangleAlert, Truck, Undo2, Upload, UserCog, UserPlus, UserRound, Users, Venus, Volume2, Wind, X,
    XCircle, createIcons,
} from 'lucide';

import { bersihkanHalaman, muatHalaman } from './halaman';
import { inisialisasiShortcutPencarianGlobal } from './filter-search';
import { inisialisasiNavigasi, perbaruiBadgeSidebar } from './navigasi';
import { inisialisasiAksiNotifikasi, sinkronTombolDropdownNotif } from './notifikasi-aksi';
import { inisialisasiNotifikasiDesktop } from './notifikasi-desktop';
import { inisialisasiPresence } from './presence';
import { inisialisasiEventTabelResponsif } from './tabel-responsif';
import { inisialisasiTombolSimpan } from './tombol-simpan';
import { escapeHtml } from './utilitas';

const icons = {
    Activity, AlertCircle, ArrowDown, ArrowLeft, ArrowRight, ArrowUp, ArrowUpDown, ArrowUpRight, BadgeCheck, BarChart3, Bell, BellRing,
    Box, Building2, CalendarCheck, CalendarDays, Camera, Check, CheckCircle2, ChevronDown, ChevronLeft, ChevronRight,
    ChevronsUpDown, ChevronUp, CircleCheck, CircleX, ClipboardList,
    Clock, Copy, Download, Edit, Eye, EyeOff, ExternalLink, FileHeart, FileText, Filter,
    FlaskConical, Heart, HeartPulse, History, Home, Hospital, Hourglass, IdCard, Inbox, Info, ListChecks,
    LayoutDashboard, ListFilter, LogIn, LogOut, Mail, MapPin, Mars, Maximize, Megaphone, Menu, Microscope, Minimize, Minus, Monitor, MoveHorizontal, Package, PackageCheck,
    PanelLeftClose, PanelLeftOpen,
    Pencil, Phone, PhoneCall, PhoneOff, Pill, PillBottle, Play, Plus, Printer, RefreshCw, RotateCcw, Ruler, Save, Scale,
    ScrollText, Search, SearchX, Send, Settings, Shapes, ShieldCheck, ShieldX, ShieldPlus, Star, Stethoscope, StickyNote, Table2, Thermometer,
    Trash2, TrendingDown, TrendingUp, TriangleAlert, Truck, Undo2, Upload, UserCog, UserPlus, UserRound, Users, Venus, Volume2, Wind, X,
    XCircle,
};

/**
 * Render ulang ikon Lucide di dalam root tertentu.
 *
 * @param {ParentNode} [root]
 */
window.renderLucide = function renderLucide(root = document) {
    createIcons({ icons, attrs: { 'stroke-width': 1.8, 'aria-hidden': 'true' }, root });
};

/* ===================== CSRF ===================== */
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
if (csrfToken) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfToken;
}

/* ===================== Shell: sidebar ===================== */
const KUNCI_SIDEBAR = 'klinik-sidebar-terbuka';
const JEDA_TUTUP_PEEK = 850;
const mediaHover = window.matchMedia('(hover: hover) and (pointer: fine)');

const panelSidebar = document.querySelector('[data-sidebar-panel]');
const tombolSidebar = document.querySelector('[data-sidebar-toggle]');
const overlaySidebar = document.querySelector('[data-sidebar-overlay]');

let timerTutupPeek = null;
let peekAktif = false;
let modeTerakhir = layarDesktop();

/**
 * Selalu baca lebar layar saat dibutuhkan. Nilai yang di-cache bisa basi
 * ketika viewport berubah (rotasi tablet, devtools, dsb).
 *
 * @returns {boolean}
 */
function layarDesktop() {
    return window.innerWidth >= 1024;
}

/**
 * @returns {boolean}
 */
function sidebarTerbuka() {
    return document.body.classList.contains('sidebar-terbuka');
}

/**
 * @returns {boolean}
 */
function sidebarMelebar() {
    return sidebarTerbuka() || peekAktif;
}

/**
 * Peek hanya untuk desktop dengan penunjuk presisi (bukan layar sentuh).
 *
 * @returns {boolean}
 */
function peekDiizinkan() {
    return Boolean(panelSidebar) && layarDesktop() && mediaHover.matches && !sidebarTerbuka();
}

function batalkanTimerPeek() {
    if (timerTutupPeek !== null) {
        window.clearTimeout(timerTutupPeek);
        timerTutupPeek = null;
    }
}

/**
 * Judul asli tautan hanya diperlukan saat rail tertutup. Saat panel melebar,
 * label sudah terbaca sehingga tooltip bawaan browser justru mengganggu.
 *
 * @param {boolean} tampilLabel
 */
function aturJudulSidebar(tampilLabel) {
    if (!panelSidebar) {
        return;
    }

    for (const elemen of panelSidebar.querySelectorAll('[title], [data-judul-asli]')) {
        if (elemen.hasAttribute('data-sidebar-badge') || elemen.hasAttribute('data-sidebar-group-badge')) {
            continue;
        }
        if (tampilLabel) {
            const judul = elemen.getAttribute('title');
            if (judul !== null) {
                elemen.dataset.judulAsli = judul;
                elemen.removeAttribute('title');
            }
        } else if (elemen.dataset.judulAsli !== undefined) {
            elemen.setAttribute('title', elemen.dataset.judulAsli);
            delete elemen.dataset.judulAsli;
        }
    }
}

/**
 * Sinkronkan seluruh atribut visual sidebar dengan state saat ini.
 */
function segarkanStateSidebar() {
    tombolSidebar?.setAttribute('aria-expanded', String(sidebarTerbuka()));
    panelSidebar?.setAttribute('data-melebar', sidebarMelebar() ? '1' : '0');
    aturJudulSidebar(sidebarMelebar());
    segarkanIkonSidebar();
}

let ikonSidebarTerakhir = 'panel-left-close';

function segarkanIkonSidebar() {
    const target = sidebarTerbuka() ? 'panel-left-close' : 'panel-left-open';

    // Jangan ganti elemen bila ikonnya sudah benar: mengganti DOM akan
    // membuat ikon berkedip setiap kali state hover berubah.
    if (ikonSidebarTerakhir === target) {
        return;
    }

    const ikon = tombolSidebar?.querySelector('[data-ikon-sidebar]') ?? tombolSidebar?.querySelector('svg');
    if (!ikon) {
        return;
    }

    ikonSidebarTerakhir = target;

    const baru = document.createElement('i');
    baru.setAttribute('data-lucide', target);
    baru.setAttribute('data-ikon-sidebar', '');
    baru.className = 'size-5 transition-transform duration-200 group-hover:scale-110';
    ikon.replaceWith(baru);
    window.renderLucide(tombolSidebar);
}

function aturOverlaySidebar() {
    if (!overlaySidebar) {
        return;
    }

    const perluOverlay = sidebarTerbuka() && !layarDesktop();
    overlaySidebar.classList.toggle('hidden', !perluOverlay);
    window.requestAnimationFrame(() => overlaySidebar.classList.toggle('opacity-0', !perluOverlay));
    document.body.classList.toggle('overflow-hidden', perluOverlay);
}

function bukaSidebar() {
    tutupPeek();
    document.body.classList.add('sidebar-terbuka');
    try {
        window.localStorage.setItem(KUNCI_SIDEBAR, '1');
    } catch {
        /* mode privat */
    }
    segarkanStateSidebar();
    aturOverlaySidebar();
}

function tutupSidebar() {
    tutupPeek();
    document.body.classList.remove('sidebar-terbuka');
    try {
        window.localStorage.setItem(KUNCI_SIDEBAR, '0');
    } catch {
        /* mode privat */
    }
    segarkanStateSidebar();
    aturOverlaySidebar();
}

function bukaPeek() {
    batalkanTimerPeek();

    if (peekAktif || !peekDiizinkan()) {
        return;
    }

    peekAktif = true;
    document.body.classList.add('sidebar-peek');
    segarkanStateSidebar();
}

function tutupPeek() {
    if (!peekAktif) {
        return;
    }

    peekAktif = false;
    batalkanTimerPeek();
    document.body.classList.remove('sidebar-peek');
    segarkanStateSidebar();
}

function jadwalkanTutupPeek() {
    // Satu jadwal tutup saja: event susulan (mis. focusout setelah klik)
    // tidak boleh memperpanjang waktu tunggu.
    if (!peekAktif || timerTutupPeek !== null) {
        return;
    }

    timerTutupPeek = window.setTimeout(() => {
        timerTutupPeek = null;

        // Kursor bisa saja kembali sebelum timer habis.
        if (panelSidebar?.matches(':hover')) {
            return;
        }

        tutupPeek();
    }, JEDA_TUTUP_PEEK);
}

panelSidebar?.addEventListener('pointerenter', (event) => {
    if (event.pointerType === 'touch') {
        return;
    }
    bukaPeek();
});

panelSidebar?.addEventListener('pointerdown', (event) => {
    if (event.pointerType === 'touch') {
        return;
    }
    bukaPeek();
});

panelSidebar?.addEventListener('pointerleave', (event) => {
    if (event.pointerType === 'touch') {
        return;
    }
    jadwalkanTutupPeek();
});

// Keyboard: fokus masuk ke rail harus tetap menampilkan label menu.
panelSidebar?.addEventListener('focusin', () => {
    if (peekDiizinkan()) {
        bukaPeek();
    }
});

panelSidebar?.addEventListener('focusout', (event) => {
    if (panelSidebar.contains(event.relatedTarget) || panelSidebar.matches(':hover')) {
        return;
    }

    jadwalkanTutupPeek();
});

tombolSidebar?.addEventListener('click', () => {
    if (sidebarTerbuka()) {
        tutupSidebar();
    } else {
        bukaSidebar();
    }
});

overlaySidebar?.addEventListener('click', tutupSidebar);

/**
 * Selaraskan state sidebar dengan lebar layar, tanpa mengganggu state pin.
 */
function selarasLayar() {
    const desktopSekarang = window.innerWidth >= 1024;

    if (desktopSekarang !== modeTerakhir) {
        modeTerakhir = desktopSekarang;

        if (!desktopSekarang) {
            tutupPeek();
        } else {
            let tersimpan = null;
            try {
                tersimpan = window.localStorage.getItem(KUNCI_SIDEBAR);
            } catch {
                /* mode privat */
            }
            document.body.classList.toggle('sidebar-terbuka', tersimpan !== '0');
            peekAktif = false;
            document.body.classList.remove('sidebar-peek');
        }

        segarkanStateSidebar();
    }

    aturOverlaySidebar();
}

window.addEventListener('resize', selarasLayar);

/**
 * Sinkronkan menu aktif sidebar dengan URL saat ini.
 *
 * Aturan: awalan terpanjang menang, sehingga /kunjungan/buat tidak ikut
 * mengaktifkan menu /kunjungan.
 */
function segarkanMenuAktif() {
    if (!panelSidebar) {
        return;
    }

    const jalur = window.location.pathname.replace(/\/+$/, '') || '/';
    const tautan = Array.from(panelSidebar.querySelectorAll('[data-menu-aktif]'));

    let terpilih = null;
    let panjangTerbaik = -1;

    for (const item of tautan) {
        const awalan = (item.dataset.menuAktif ?? '').split(/\s+/).filter(Boolean);
        const cocok = awalan.filter((pola) => jalur === pola || jalur.startsWith(`${pola}/`));

        if (cocok.length === 0) {
            continue;
        }

        const panjang = Math.max(...cocok.map((pola) => pola.length));
        if (panjang > panjangTerbaik) {
            panjangTerbaik = panjang;
            terpilih = item;
        }
    }

    for (const item of tautan) {
        const aktif = item === terpilih;

        if (aktif) {
            item.dataset.aktif = '1';
            item.setAttribute('aria-current', 'page');
        } else {
            delete item.dataset.aktif;
            item.removeAttribute('aria-current');
        }
    }
}

/* ===================== Shell: sinkronisasi breadcrumb ===================== */
const KUNCI_BREADCRUMB = 'klinik-riwayat-breadcrumb';

/**
 * Sinkronkan salinan riwayat breadcrumb dari server ke sessionStorage
 * dan geser pill ke ujung kanan pada layar sempit agar halaman aktif terlihat.
 */
function sinkronkanBreadcrumb() {
    const akar = document.querySelector('[data-breadcrumb-root]');
    if (!akar) {
        return;
    }

    const tumpukan = akar.getAttribute('data-breadcrumb-stack');
    if (tumpukan) {
        try {
            window.sessionStorage.setItem(KUNCI_BREADCRUMB, tumpukan);
        } catch {
            /* mode privat */
        }
    }

    const penggulir = akar.querySelector('[data-breadcrumb-scroll]');
    if (penggulir && penggulir.scrollWidth > penggulir.clientWidth) {
        penggulir.scrollLeft = penggulir.scrollWidth;
    }
}

/* ===================== Shell: kata sandi ===================== */
for (const toggle of document.querySelectorAll('[data-password-toggle]')) {
    const button = toggle.querySelector('button');
    const input = document.getElementById(button?.dataset.passwordToggle ?? '');

    if (!input) {
        continue;
    }

    button?.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        button.innerHTML = visible ? '<i data-lucide="eye-off"></i>' : '<i data-lucide="eye"></i>';
        window.renderLucide(button);
    });
}

/* ===================== Dropdown umum ===================== */
function tutupDropdown() {
    document.querySelectorAll('[data-profile-dropdown], [data-notifikasi-panel]').forEach((el) => el.classList.add('hidden'));
    document.querySelectorAll('[data-profile-menu] button, [data-notifikasi-trigger]').forEach((el) => el.setAttribute('aria-expanded', 'false'));
}

document.querySelector('[data-profile-menu]')?.addEventListener('click', (event) => {
    const button = event.target.closest('button');
    const menu = document.querySelector('[data-profile-dropdown]');
    if (!button || !menu) {
        return;
    }

    const terbuka = !menu.classList.contains('hidden');
    document.querySelector('[data-notifikasi-panel]')?.classList.add('hidden');
    document.querySelector('[data-notifikasi-trigger]')?.setAttribute('aria-expanded', 'false');
    menu.classList.toggle('hidden');
    button.setAttribute('aria-expanded', String(!terbuka));
});

document.addEventListener('click', (event) => {
    const menu = document.querySelector('[data-profile-menu]');
    const dropdown = document.querySelector('[data-profile-dropdown]');
    if (dropdown && menu && !menu.contains(event.target)) {
        dropdown.classList.add('hidden');
        menu.querySelector('button')?.setAttribute('aria-expanded', 'false');
    }

    const notif = document.querySelector('[data-notifikasi]');
    if (notif && !notif.contains(event.target)) {
        document.querySelector('[data-notifikasi-panel]')?.classList.add('hidden');
        document.querySelector('[data-notifikasi-trigger]')?.setAttribute('aria-expanded', 'false');
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    if (peekAktif) {
        tutupPeek();
    } else if (sidebarTerbuka()) {
        tutupSidebar();
    }

    tutupDropdown();
});

/* ===================== Layar penuh (F) ===================== */
const tombolLayarPenuh = document.querySelector('[data-layar-penuh]');

function layarPenuhAktif() {
    return Boolean(document.fullscreenElement || document.webkitFullscreenElement);
}

function segarkanTombolLayarPenuh() {
    if (!tombolLayarPenuh) {
        return;
    }

    const aktif = layarPenuhAktif();
    const label = tombolLayarPenuh.querySelector('[data-layar-penuh-label]');
    tombolLayarPenuh.setAttribute('aria-pressed', String(aktif));
    tombolLayarPenuh.setAttribute('aria-label', aktif ? 'Keluar dari layar penuh (F)' : 'Masuk layar penuh (F)');
    if (label) {
        label.textContent = aktif ? 'Keluar layar penuh' : 'Layar penuh';
    }

    const ikonLama = tombolLayarPenuh.querySelector('svg');
    const ikonBaru = document.createElement('i');
    ikonBaru.setAttribute('data-lucide', aktif ? 'minimize' : 'maximize');
    ikonBaru.className = 'layar-penuh-masuk size-[19px] transition-transform duration-300 ease-out group-hover:scale-110 group-hover:-rotate-3';
    if (ikonLama) {
        ikonLama.replaceWith(ikonBaru);
    } else {
        tombolLayarPenuh.prepend(ikonBaru);
    }
    window.renderLucide(tombolLayarPenuh);
}

async function ubahLayarPenuh() {
    if (!tombolLayarPenuh) {
        return;
    }

    try {
        if (layarPenuhAktif()) {
            await (document.exitFullscreen?.() ?? document.webkitExitFullscreen?.());
        } else {
            const elemen = document.documentElement;
            await (elemen.requestFullscreen?.() ?? elemen.webkitRequestFullscreen?.());
        }
    } catch (error) {
        console.error('Layar penuh gagal diubah:', error);
    }
}

tombolLayarPenuh?.addEventListener('click', ubahLayarPenuh);
document.addEventListener('fullscreenchange', segarkanTombolLayarPenuh);
document.addEventListener('webkitfullscreenchange', segarkanTombolLayarPenuh);

window.addEventListener('keydown', (event) => {
    if (event.key.toLowerCase() !== 'f' || event.ctrlKey || event.altKey || event.metaKey || event.shiftKey || event.repeat) {
        return;
    }

    const target = event.target;
    const sedangMengetik = target instanceof HTMLElement
        && (target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName));
    if (sedangMengetik || !tombolLayarPenuh) {
        return;
    }

    event.preventDefault();
    ubahLayarPenuh();
});

/* ===================== Toast (dengan progress bar) ===================== */
const DURASI_TOAST = 5000;

const PETA_TOAST = {
    sukses: { icon: 'circle-check', kelas: 'border-emerald-200', ikonWarna: 'text-emerald-500', judulWarna: 'text-emerald-800', barWarna: 'bg-emerald-500' },
    galat: { icon: 'circle-x', kelas: 'border-rose-200', ikonWarna: 'text-rose-500', judulWarna: 'text-rose-800', barWarna: 'bg-rose-500' },
    peringatan: { icon: 'triangle-alert', kelas: 'border-amber-200', ikonWarna: 'text-amber-500', judulWarna: 'text-amber-800', barWarna: 'bg-amber-500' },
    info: { icon: 'info', kelas: 'border-sky-200', ikonWarna: 'text-sky-500', judulWarna: 'text-sky-800', barWarna: 'bg-sky-500' },
};

function tutupToast(toast) {
    if (!toast || toast.dataset.sedangTutup === '1') {
        return;
    }

    toast.dataset.sedangTutup = '1';
    toast.style.setProperty('transition', 'opacity .25s ease, transform .25s ease');
    toast.style.setProperty('opacity', '0');
    toast.style.setProperty('transform', 'translateX(12px)');
    setTimeout(() => toast.remove(), 260);
}

function ikatToast(toast) {
    const tombolTutup = toast.querySelector('[data-toast-tutup]');
    const progress = toast.querySelector('[data-toast-progress]');
    let cadangan = null;

    const selesaikan = () => {
        if (cadangan) {
            clearTimeout(cadangan);
            cadangan = null;
        }
        tutupToast(toast);
    };

    progress?.addEventListener('animationend', selesaikan, { once: true });
    cadangan = setTimeout(selesaikan, DURASI_TOAST + 800);
    tombolTutup?.addEventListener('click', selesaikan);
}

window.tampilkanToast = function tampilkanToast({ jenis = 'sukses', judul = '', pesan = '' } = {}) {
    let stack = document.querySelector('.toast-stack');
    if (!stack) {
        stack = document.createElement('div');
        stack.className = 'no-print toast-stack fixed right-4 top-4 z-[60] flex w-[calc(100vw-2rem)] max-w-[360px] flex-col gap-3 sm:right-6 sm:top-6';
        stack.setAttribute('role', 'region');
        stack.setAttribute('aria-label', 'Pemberitahuan');
        document.body.appendChild(stack);
    }

    const gaya = PETA_TOAST[jenis] ?? PETA_TOAST.sukses;
    const toast = document.createElement('div');
    toast.setAttribute('data-toast', '');
    toast.className = `animate-toast-in relative overflow-hidden rounded-xl border ${gaya.kelas} bg-white p-4 shadow-[0_14px_40px_rgba(15,40,35,.16)]`;
    toast.innerHTML = `
        <div class="flex items-start gap-3">
            <span class="mt-0.5 shrink-0 ${gaya.ikonWarna}"><i data-lucide="${gaya.icon}" class="size-5"></i></span>
            <div class="min-w-0 flex-1">
                ${judul ? `<p class="text-[13px] font-semibold ${gaya.judulWarna}">${escapeHtml(judul)}</p>` : ''}
                ${pesan ? `<p class="mt-0.5 text-xs leading-5 text-slate-700">${escapeHtml(pesan)}</p>` : ''}
            </div>
            <button type="button" data-toast-tutup class="shrink-0 rounded-md p-1 text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-800" aria-label="Tutup pemberitahuan">
                <i data-lucide="x" class="size-4"></i>
            </button>
        </div>
        <span data-toast-progress class="toast-progress absolute inset-x-0 bottom-0 h-[3px] ${gaya.barWarna}"></span>`;

    stack.appendChild(toast);
    window.renderLucide?.(toast);
    ikatToast(toast);
};

for (const toast of document.querySelectorAll('[data-toast]')) {
    ikatToast(toast);
}

/* ===================== Modal konfirmasi ===================== */
const confirmModal = document.querySelector('[data-confirm-modal]');
let confirmTarget = null;

function tampilkanKonfirmasi({ judul, pesan, label, form }) {
    if (!confirmModal) {
        return;
    }
    confirmTarget = form;

    const ikon = confirmModal.querySelector('[data-confirm-ikon] i');
    if (ikon) {
        ikon.setAttribute('data-lucide', form?.dataset.confirmIkon || 'triangle-alert');
        window.renderLucide(confirmModal);
    }

    confirmModal.querySelector('[data-confirm-judul]').textContent = judul;
    confirmModal.querySelector('[data-confirm-pesan]').textContent = pesan;
    confirmModal.querySelector('[data-confirm-label]').textContent = label;
    confirmModal.classList.remove('hidden');
    confirmModal.classList.add('flex');
    confirmModal.setAttribute('aria-hidden', 'false');
}

function sembunyikanKonfirmasi() {
    confirmModal?.classList.add('hidden');
    confirmModal?.classList.remove('flex');
    confirmModal?.setAttribute('aria-hidden', 'true');
    confirmTarget = null;
}

confirmModal?.querySelector('[data-confirm-batal]')?.addEventListener('click', sembunyikanKonfirmasi);
confirmModal?.querySelector('[data-confirm-overlay]')?.addEventListener('click', sembunyikanKonfirmasi);
confirmModal?.querySelector('[data-confirm-ya]')?.addEventListener('click', () => {
    const form = confirmTarget;
    sembunyikanKonfirmasi();
    if (!form) {
        return;
    }

    form.dataset.confirmed = 'true';

    if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
    } else {
        form.submit();
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!form.matches('[data-confirm]') || form.dataset.confirmed === 'true') {
        return;
    }

    event.preventDefault();
    tampilkanKonfirmasi({
        judul: form.dataset.confirmTitle ?? 'Konfirmasi tindakan',
        pesan: form.dataset.confirmMessage ?? 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
        label: form.dataset.confirmLabel ?? 'Ya, lanjutkan',
        form,
    });
}, true);

/* ===================== Notifikasi (poling) ===================== */
const notifTrigger = document.querySelector('[data-notifikasi-trigger]');
const notifPanel = document.querySelector('[data-notifikasi-panel]');
const notifBadge = document.querySelector('[data-notifikasi-badge]');
const notifDaftar = document.querySelector('[data-notifikasi-daftar]');

function setBadge(jumlah) {
    if (notifTrigger) {
        notifTrigger.dataset.unread = jumlah > 0 ? '1' : '0';
    }

    if (!notifBadge) {
        return;
    }

    if (jumlah > 0) {
        notifBadge.textContent = jumlah > 99 ? '99+' : String(jumlah);
        notifBadge.classList.remove('hidden');
        notifBadge.classList.add('flex');
    } else {
        notifBadge.classList.add('hidden');
        notifBadge.classList.remove('flex');
    }
}

function ikonNotifikasi(jenis) {
    const peta = {
        kunjungan_baru: 'user-plus',
        status_antrean: 'clipboard-list',
        resep_difinalisasi: 'pill',
        tindak_lanjut_obat: 'package-check',
        penyerahan_obat: 'package-check',
        stok_obat_menipis: 'package',
        administratif: 'settings',
    };

    return peta[jenis] ?? 'bell';
}

function renderNotifikasi(data) {
    if (!notifDaftar) {
        return;
    }
    setBadge(data.belum_dibaca);
    sinkronTombolDropdownNotif(data.belum_dibaca);

    if (!data.notifikasi.length) {
        notifDaftar.innerHTML = `
            <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
                <span class="flex size-11 items-center justify-center rounded-2xl bg-slate-50 text-slate-500"><i data-lucide="bell" class="size-5"></i></span>
                <p class="mt-2.5 text-xs font-semibold text-slate-800">Belum ada notifikasi</p>
                <p class="mt-1 text-xs text-slate-600">Pemberitahuan akan muncul di sini.</p>
            </div>`;
        window.renderLucide(notifDaftar);

        return;
    }

    notifDaftar.innerHTML = data.notifikasi.map((n) => `
        <button type="button" data-notifikasi-item="${n.id}" data-dibaca="${n.dibaca ? '1' : '0'}" data-tautan="${n.tautan ?? ''}" class="flex w-full items-start gap-3 border-b border-slate-50 px-4 py-3 text-left transition-colors duration-200 hover:bg-slate-50 ${n.dibaca ? '' : 'bg-teal-50/40'}">
            <span data-notifikasi-avatar class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full transition-colors duration-200 ${n.dibaca ? 'bg-slate-100 text-slate-600' : 'bg-teal-solid text-white'}"><i data-lucide="${ikonNotifikasi(n.jenis)}" class="size-4"></i></span>
            <span class="min-w-0 flex-1">
                <span class="flex items-start justify-between gap-2">
                    <span class="truncate text-xs font-semibold text-slate-900">${escapeHtml(n.judul)}</span>
                    ${n.dibaca ? '' : '<span data-notifikasi-titik-unread class="notif-unread-dot mt-1 size-2 shrink-0 rounded-full bg-teal-500"></span>'}
                </span>
                <span class="mt-0.5 block text-xs leading-5 text-slate-700">${escapeHtml(n.pesan)}</span>
                <span class="mt-1 block text-[11px] font-medium text-slate-600 tabular-nums">${escapeHtml(n.waktu ?? '')}</span>
            </span>
        </button>`).join('');

    window.renderLucide(notifDaftar);
}

async function muatNotifikasi() {
    try {
        const { data } = await window.axios.get('/notifikasi');
        renderNotifikasi(data);
    } catch {
        // Kegagalan poling tidak menghapus notifikasi yang sudah tersimpan.
    }
}

notifTrigger?.addEventListener('click', () => {
    const terbuka = !notifPanel.classList.contains('hidden');
    document.querySelector('[data-profile-dropdown]')?.classList.add('hidden');
    notifPanel.classList.toggle('hidden');
    notifTrigger.setAttribute('aria-expanded', String(!terbuka));
    if (!terbuka) {
        muatNotifikasi();
    }
});

notifDaftar?.addEventListener('click', async (event) => {
    const item = event.target.closest('[data-notifikasi-item]');
    if (!item) {
        return;
    }

    const id = item.dataset.notifikasiItem;
    try {
        const { data } = await window.axios.post(`/notifikasi/${id}/baca`, {}, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (data?.sidebar_badges && typeof data.sidebar_badges === 'object') {
            perbaruiBadgeSidebar(data.sidebar_badges);
        } else if (typeof data?.belum_dibaca === 'number') {
            perbaruiBadgeSidebar({ riwayat_notifikasi: data.belum_dibaca });
        }
        if (typeof data?.belum_dibaca === 'number') {
            setBadge(data.belum_dibaca);
            sinkronTombolDropdownNotif(data.belum_dibaca);
        }
    } catch {
        // Abaikan kegagalan pembacaan, tautan tetap diikuti.
    }

    const tautan = item.dataset.tautan;
    if (tautan) {
        window.location.assign(tautan);
    }
});

inisialisasiAksiNotifikasi({ setBadge, notifDaftar });

if (notifTrigger) {
    let jumlahSebelumnya = null;

    const notifKontainer = document.querySelector('[data-notifikasi]');
    const desktopNotif = inisialisasiNotifikasiDesktop({
        kontainer: notifKontainer,
        onUnreadBerubah: (jumlah) => {
            setBadge(jumlah);
            sinkronTombolDropdownNotif(jumlah);
            if (jumlahSebelumnya !== null && jumlah !== jumlahSebelumnya && notifPanel && !notifPanel.classList.contains('hidden')) {
                muatNotifikasi();
            }
            jumlahSebelumnya = jumlah;
        },
        onPushDiterima: () => {
            if (notifPanel && !notifPanel.classList.contains('hidden')) {
                muatNotifikasi();
            }
        },
    });

    notifTrigger.addEventListener('click', () => {
        desktopNotif?.perbaruiUiIzin?.();
    });
}

/* ===================== Jam & tanggal navbar ===================== */
const elemenJam = document.querySelector('[data-jam]');
const elemenTanggal = document.querySelector('[data-tanggal]');
if (elemenJam || elemenTanggal) {
    const perbaruiWaktu = () => {
        const sekarang = new Date();

        if (elemenJam) {
            elemenJam.textContent = sekarang
                .toLocaleTimeString('id-ID', { hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit' })
                .replace(/:/g, '.');
        }

        if (elemenTanggal) {
            elemenTanggal.textContent = sekarang.toLocaleDateString('id-ID', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric',
            });
        }
    };

    perbaruiWaktu();
    setInterval(perbaruiWaktu, 1000);
}

/* ===================== Mulai ===================== */
(() => {
    let tersimpan = null;
    try {
        tersimpan = window.localStorage.getItem(KUNCI_SIDEBAR);
    } catch {
        /* mode privat */
    }

    document.body.classList.toggle('sidebar-terbuka', layarDesktop() && tersimpan !== '0');
    segarkanStateSidebar();
    aturOverlaySidebar();
})();

window.renderLucide();

inisialisasiShortcutPencarianGlobal();
inisialisasiTombolSimpan();
inisialisasiEventTabelResponsif();

segarkanMenuAktif();
sinkronkanBreadcrumb();

inisialisasiNavigasi({
    sebelumGanti: bersihkanHalaman,
    setelahGanti: () => {
        try {
            // Sidebar tidak disentuh: state hover/peek tetap seperti sebelum navigasi.
            segarkanMenuAktif();
            sinkronkanBreadcrumb();

            if (!layarDesktop()) {
                tutupSidebar();
            }

            muatHalaman();
        } catch (kesalahan) {
            console.error('Gagal menyiapkan fitur halaman:', kesalahan);
        }
    },
});

try {
    muatHalaman();
} catch (kesalahan) {
    console.error('Gagal menyiapkan fitur halaman:', kesalahan);
}

// Presence global: satu heartbeat per sesi, tidak terikat pada halaman tertentu.
inisialisasiPresence({ url: document.body.dataset.presenceUrl });

// Transisi sidebar baru diaktifkan setelah paint pertama agar tidak berkedip.
window.requestAnimationFrame(() => {
    window.requestAnimationFrame(() => document.documentElement.classList.remove('pra-muat'));
});