import { escapeHtml } from './utilitas';

/**
 * Searchable Combobox global untuk seluruh elemen <select> di aplikasi.
 *
 * Menggunakan progressive enhancement: elemen <select> asli tetap berada di DOM
 * sebagai source of truth (name, value, form submit, onchange, validasi),
 * sementara pengguna berinteraksi dengan tombol pemicu + panel pencarian floating
 * yang di-portal ke document.body agar tidak terpotong oleh card overflow-hidden.
 */

let aktif = null;
let listenerGlobalTerpasang = false;

const isPlaceholderOpsi = (opsi) => {
    if (!opsi) {
        return false;
    }

    const teks = opsi.textContent.trim();

    return opsi.value === '' && (teks.startsWith('-') || teks.toLowerCase().startsWith('pilih '));
};

const bacaOpsi = (selectEl) => Array.from(selectEl.options)
    .filter((opsi) => !opsi.disabled && ! (selectEl.required && isPlaceholderOpsi(opsi)))
    .map((opsi) => {
        const label = opsi.textContent.trim();
        const placeholder = isPlaceholderOpsi(opsi);
        const nama = opsi.dataset.nama || label;
        const meta = opsi.dataset.meta || opsi.dataset.email || '';

        return {
            value: opsi.value,
            label,
            nama,
            meta,
            placeholder,
            cari: `${label} ${nama} ${meta}`.toLowerCase(),
        };
    });

const sinkronLabel = (selectEl) => {
    const trigger = selectEl._comboboxTrigger;
    const labelEl = trigger?.querySelector('[data-combobox-label]');
    if (!trigger || !labelEl) {
        return;
    }

    const terpilih = selectEl.selectedOptions?.[0] ?? selectEl.options?.[0];
    const teks = terpilih ? terpilih.textContent.trim() : '- Pilih -';
    const placeholder = isPlaceholderOpsi(terpilih);

    labelEl.textContent = teks;
    labelEl.classList.toggle('text-slate-400', placeholder);
    labelEl.classList.toggle('font-normal', placeholder);
    labelEl.classList.toggle('text-slate-700', !placeholder);
    labelEl.classList.toggle('font-medium', !placeholder);
};

const sinkronStatusVisual = (selectEl) => {
    const trigger = selectEl._comboboxTrigger;
    if (!trigger) {
        return;
    }

    const adaError = selectEl.getAttribute('aria-invalid') === 'true'
        || selectEl.classList.contains('border-rose-400')
        || selectEl.classList.contains('border-rose-300');

    trigger.classList.toggle('border-rose-400', adaError);
    trigger.classList.toggle('ring-2', adaError);
    trigger.classList.toggle('ring-rose-500/15', adaError);
    trigger.classList.toggle('border-slate-200', !adaError);
    trigger.setAttribute('aria-invalid', adaError ? 'true' : 'false');

    const nonaktif = selectEl.disabled;
    trigger.disabled = nonaktif;
    trigger.classList.toggle('opacity-60', nonaktif);
    trigger.classList.toggle('cursor-not-allowed', nonaktif);
    trigger.classList.toggle('cursor-pointer', !nonaktif);
};

const posisikanPanel = () => {
    if (!aktif) {
        return;
    }

    const { trigger, panel, wadahOpsi } = aktif;
    if (!trigger.isConnected) {
        tutupAktif(false);
        return;
    }

    const rect = trigger.getBoundingClientRect();
    const lebar = Math.min(Math.max(rect.width, 220), window.innerWidth - 16);
    const kiri = Math.min(Math.max(8, rect.left), window.innerWidth - lebar - 8);

    const ruangBawah = window.innerHeight - rect.bottom - 12;
    const ruangAtas = rect.top - 12;
    const bukaKeBawah = ruangBawah >= 220 || ruangBawah >= ruangAtas;

    panel.style.width = `${lebar}px`;
    panel.style.left = `${kiri}px`;

    if (bukaKeBawah) {
        panel.style.top = `${rect.bottom + 6}px`;
        panel.style.bottom = 'auto';
        const maksTinggi = Math.max(120, Math.min(240, ruangBawah - 56));
        wadahOpsi.style.maxHeight = `${maksTinggi}px`;
    } else {
        panel.style.top = 'auto';
        panel.style.bottom = `${window.innerHeight - rect.top + 6}px`;
        const maksTinggi = Math.max(120, Math.min(240, ruangAtas - 56));
        wadahOpsi.style.maxHeight = `${maksTinggi}px`;
    }
};

const perbaruiSorotan = () => {
    if (!aktif) {
        return;
    }

    const tombolDaftar = Array.from(aktif.wadahOpsi.querySelectorAll('[data-combobox-nilai]'));
    if (tombolDaftar.length === 0) {
        aktif.indeks = -1;
        return;
    }

    if (aktif.indeks < 0) aktif.indeks = tombolDaftar.length - 1;
    if (aktif.indeks >= tombolDaftar.length) aktif.indeks = 0;

    tombolDaftar.forEach((btn, idx) => {
        const sorot = idx === aktif.indeks;
        btn.classList.toggle('bg-teal-50/90', sorot);
        if (sorot) {
            btn.scrollIntoView({ block: 'nearest' });
        }
    });
};

const renderOpsi = (kueriMentah = '') => {
    if (!aktif) {
        return;
    }

    const { selectEl, wadahOpsi, kosongEl, tombolBersih } = aktif;
    const kueri = kueriMentah.trim().toLowerCase();
    const kata = kueri === '' ? [] : kueri.split(/\s+/).filter(Boolean);
    const nilaiSaatIni = selectEl.value ?? '';

    tombolBersih.classList.toggle('hidden', kueri === '');

    const cocok = bacaOpsi(selectEl).filter((item) => kata.every((k) => item.cari.includes(k)));

    if (cocok.length === 0) {
        wadahOpsi.innerHTML = '';
        kosongEl.classList.remove('hidden');
        aktif.indeks = -1;
        return;
    }

    kosongEl.classList.add('hidden');
    wadahOpsi.innerHTML = cocok.map((item) => {
        const terpilih = item.value === nilaiSaatIni;
        const duaBaris = item.meta !== '';
        const warnaTeks = item.placeholder
            ? 'text-slate-400 italic'
            : (terpilih ? 'text-teal-800' : 'text-slate-700');

        return `<button type="button" role="option" data-combobox-nilai="${escapeHtml(item.value)}" aria-selected="${terpilih ? 'true' : 'false'}" class="flex w-full items-center justify-between gap-2 px-3 py-2 text-left transition-colors hover:bg-teal-50/80 ${terpilih ? 'bg-teal-50/60' : ''}">
            <span class="min-w-0 flex-1">
                <span class="block truncate ${duaBaris ? 'text-[12px] font-semibold' : 'text-[12.5px] font-medium'} ${warnaTeks}">${escapeHtml(item.nama)}</span>
                ${duaBaris ? `<span class="mt-0.5 block truncate text-[10.5px] text-slate-400">${escapeHtml(item.meta)}</span>` : ''}
            </span>
            ${terpilih ? '<i data-lucide="check" class="size-3.5 shrink-0 text-teal-600"></i>' : ''}
        </button>`;
    }).join('');

    window.renderLucide?.(wadahOpsi);

    const idxTerpilih = cocok.findIndex((item) => item.value === nilaiSaatIni);
    aktif.indeks = kueri !== '' ? 0 : (idxTerpilih >= 0 ? idxTerpilih : 0);
    perbaruiSorotan();
};

const pilihNilai = (nilai) => {
    if (!aktif) {
        return;
    }

    const { selectEl } = aktif;
    const berubah = selectEl.value !== nilai;

    selectEl.value = nilai;
    sinkronLabel(selectEl);
    tutupAktif(true);

    if (berubah) {
        selectEl.dispatchEvent(new Event('input', { bubbles: true }));
        selectEl.dispatchEvent(new Event('change', { bubbles: true }));
    }
};

export function tutupAktif(kembalikanFokus = false) {
    if (!aktif) {
        return;
    }

    const { trigger, panel } = aktif;
    const ikon = trigger.querySelector('[data-combobox-ikon]');
    trigger.setAttribute('aria-expanded', 'false');
    ikon?.classList.remove('rotate-180');
    panel.remove();
    aktif = null;

    if (kembalikanFokus && trigger.isConnected) {
        trigger.focus();
    }
}

const bukaPanel = (selectEl) => {
    const trigger = selectEl._comboboxTrigger;
    if (!trigger || selectEl.disabled) {
        return;
    }

    if (aktif?.selectEl === selectEl) {
        tutupAktif(false);
        return;
    }

    tutupAktif(false);

    const placeholderCari = selectEl.dataset.comboboxPlaceholder || 'Cari pilihan…';
    const panel = document.createElement('div');
    panel.dataset.comboboxPanel = '1';
    panel.className = 'fixed z-[90] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_14px_36px_rgba(15,40,35,.15)]';
    panel.innerHTML = `
        <div class="border-b border-slate-100 bg-slate-50/70 p-2">
            <div class="relative">
                <i data-lucide="search" class="pointer-events-none absolute left-2.5 top-1/2 size-3.5 -translate-y-1/2 text-slate-400"></i>
                <input type="search" data-combobox-cari autocomplete="off" placeholder="${escapeHtml(placeholderCari)}" class="w-full rounded-lg border border-slate-200 bg-white py-1.5 pl-8 pr-7 text-[12px] text-slate-700 placeholder:text-slate-400 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                <button type="button" data-combobox-bersih class="hidden absolute right-2 top-1/2 -translate-y-1/2 rounded p-0.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600" title="Bersihkan pencarian" aria-label="Bersihkan pencarian">
                    <i data-lucide="x" class="size-3"></i>
                </button>
            </div>
        </div>
        <div data-combobox-opsi role="listbox" class="dashboard-scrollbar max-h-[240px] overflow-y-auto py-1"></div>
        <p data-combobox-kosong class="hidden px-3 py-5 text-center text-[11.5px] text-slate-400">Pilihan tidak ditemukan.</p>
    `;

    document.body.appendChild(panel);
    window.renderLucide?.(panel);

    const inputCari = panel.querySelector('[data-combobox-cari]');
    const tombolBersih = panel.querySelector('[data-combobox-bersih]');
    const wadahOpsi = panel.querySelector('[data-combobox-opsi]');
    const kosongEl = panel.querySelector('[data-combobox-kosong]');

    aktif = {
        selectEl,
        trigger,
        panel,
        inputCari,
        tombolBersih,
        wadahOpsi,
        kosongEl,
        indeks: 0,
    };

    trigger.setAttribute('aria-expanded', 'true');
    trigger.querySelector('[data-combobox-ikon]')?.classList.add('rotate-180');

    renderOpsi('');
    posisikanPanel();

    inputCari.addEventListener('input', () => renderOpsi(inputCari.value));

    inputCari.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            if (aktif) {
                aktif.indeks += 1;
                perbaruiSorotan();
            }
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            if (aktif) {
                aktif.indeks -= 1;
                perbaruiSorotan();
            }
        } else if (event.key === 'Enter') {
            event.preventDefault();
            const daftar = Array.from(wadahOpsi.querySelectorAll('[data-combobox-nilai]'));
            const target = daftar[aktif?.indeks ?? 0] ?? daftar[0];
            if (target) {
                pilihNilai(target.dataset.comboboxNilai ?? '');
            }
        } else if (event.key === 'Escape') {
            event.preventDefault();
            tutupAktif(true);
        } else if (event.key === 'Tab') {
            tutupAktif(false);
        }
    });

    tombolBersih.addEventListener('click', () => {
        inputCari.value = '';
        renderOpsi('');
        inputCari.focus();
    });

    wadahOpsi.addEventListener('click', (event) => {
        const opsi = event.target instanceof Element ? event.target.closest('[data-combobox-nilai]') : null;
        if (opsi) {
            pilihNilai(opsi.dataset.comboboxNilai ?? '');
        }
    });

    window.requestAnimationFrame(() => inputCari.focus());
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

        // Klik pada <label for="..."> mengarahkan fokus ke tombol combobox yang terlihat.
        if (target instanceof Element) {
            const label = target.closest('label[for]');
            if (label) {
                const targetId = label.getAttribute('for');
                if (targetId) {
                    const el = document.getElementById(targetId);
                    if (el instanceof HTMLSelectElement && el._comboboxTrigger) {
                        event.preventDefault();
                        el._comboboxTrigger.focus();
                        bukaPanel(el);
                        return;
                    }
                }
            }
        }

        if (!aktif) {
            return;
        }

        if (!aktif.panel.contains(target) && !aktif.trigger.contains(target)) {
            tutupAktif(false);
        }
    });

    window.addEventListener('resize', posisikanPanel);
    window.addEventListener('scroll', (event) => {
        if (!aktif) {
            return;
        }
        if (event.target instanceof Node && aktif.panel.contains(event.target)) {
            return;
        }
        posisikanPanel();
    }, true);
};

const tingkatkanSelect = (selectEl) => {
    if (selectEl.closest('[data-obat-combobox]')) {
        return;
    }

    if (selectEl.dataset.comboboxSiap === '1' && selectEl._comboboxTrigger?.isConnected) {
        sinkronLabel(selectEl);
        sinkronStatusVisual(selectEl);
        return;
    }

    // Jika select hasil kloning dari DOM yang sudah memiliki trigger lama, bersihkan referensi.
    const kelasAsli = selectEl.className
        .split(/\s+/)
        .filter((k) => k !== '' && k !== 'hidden' && k !== 'combobox-select-tersembunyi')
        .join(' ');

    const isKompak = selectEl.name === 'per_page' || kelasAsli.includes('py-1');
    const butuhLebarMin = kelasAsli.includes('sm:w-auto');

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.dataset.comboboxTrigger = '1';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');

    const deskripsi = selectEl.getAttribute('aria-describedby');
    if (deskripsi) {
        trigger.setAttribute('aria-describedby', deskripsi);
    }

    trigger.className = [
        kelasAsli,
        'inline-flex items-center justify-between gap-2 text-left transition-colors hover:border-slate-300',
        isKompak ? 'min-w-[68px]' : '',
        butuhLebarMin ? 'sm:min-w-[175px]' : '',
    ].filter(Boolean).join(' ');

    trigger.innerHTML = `
        <span data-combobox-label class="min-w-0 flex-1 truncate"></span>
        <i data-lucide="chevron-down" data-combobox-ikon class="${isKompak ? 'size-3.5' : 'size-4'} shrink-0 text-slate-400 transition-transform duration-150"></i>
    `;

    selectEl.dataset.comboboxSiap = '1';
    selectEl._comboboxTrigger = trigger;
    selectEl.classList.add('combobox-select-tersembunyi');
    selectEl.tabIndex = -1;
    selectEl.setAttribute('aria-hidden', 'true');

    selectEl.insertAdjacentElement('afterend', trigger);
    window.renderLucide?.(trigger);

    sinkronLabel(selectEl);
    sinkronStatusVisual(selectEl);

    trigger.addEventListener('click', () => bukaPanel(selectEl));

    trigger.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp' || event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            bukaPanel(selectEl);
        }
    });

    selectEl.addEventListener('change', () => sinkronLabel(selectEl));
    selectEl.addEventListener('focus', () => trigger.focus());
    selectEl.addEventListener('invalid', (event) => {
        event.preventDefault();
        sinkronStatusVisual(selectEl);
        trigger.focus();
        bukaPanel(selectEl);
    });

    const pengamat = new MutationObserver(() => {
        sinkronStatusVisual(selectEl);
        sinkronLabel(selectEl);
    });
    pengamat.observe(selectEl, { attributes: true, attributeFilter: ['class', 'aria-invalid', 'disabled'] });
};

/**
 * Tingkatkan seluruh elemen <select> di dalam root menjadi searchable combobox.
 *
 * @param {ParentNode} root
 */
export function inisialisasiCombobox(root = document) {
    pasangListenerGlobal();

    const daftar = root.querySelectorAll('select:not([multiple]):not([size]):not([data-combobox-native])');
    daftar.forEach((selectEl) => {
        if (selectEl instanceof HTMLSelectElement) {
            tingkatkanSelect(selectEl);
        }
    });
}
