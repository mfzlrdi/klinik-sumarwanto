/**
 * Fitur khusus halaman (form, tabel, grafik, dan sejenisnya).
 *
 * Seluruh fitur didaftarkan lewat muatHalaman() agar dapat diinisialisasi ulang
 * setiap kali navigasi klien mengganti konten. Efek yang menempel ke document
 * atau window wajib mendaftarkan pembersihannya agar tidak menumpuk.
 */

import { inisialisasiCombobox, tutupAktif as tutupCombobox } from './combobox';
import { inisialisasiDatepicker, tetapkanNilaiDatepicker, tutupDatepicker } from './datepicker';
import { navigasiKe, navigasiKlienAktif } from './navigasi';
import { escapeHtml } from './utilitas';

const SELEKTOR_GRAFIK = '[data-grafik-kunjungan], [data-grafik-area], [data-grafik-laporan], [data-grafik-analitik]';

let pembersih = [];
let janjiChart = null;

/**
 * Muat Chart.js satu kali untuk seluruh umur aplikasi.
 *
 * @returns {Promise<any>}
 */
async function muatChart() {
    janjiChart ??= import('chart.js/auto').then((modul) => {
        window.Chart = modul.default;

        return modul.default;
    });

    return janjiChart;
}

/**
 * Daftarkan pembersihan untuk halaman yang sedang aktif.
 *
 * @param {() => void} fn
 */
function saatDibersihkan(fn) {
    pembersih.push(fn);
}

/**
 * Hentikan sisa efek halaman sebelumnya sebelum konten diganti.
 */
export function bersihkanHalaman() {
    tutupCombobox(false);
    tutupDatepicker(false, true);

    for (const fn of pembersih.splice(0)) {
        try {
            fn();
        } catch (kesalahan) {
            console.error('Gagal membersihkan halaman:', kesalahan);
        }
    }

    if (typeof window.Chart?.getChart !== 'function') {
        return;
    }

    for (const kanvas of document.querySelectorAll(SELEKTOR_GRAFIK)) {
        window.Chart.getChart(kanvas)?.destroy();
    }
}

const URL_FONT_INTER_DASHBOARD = 'https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400..800&display=swap';

/**
 * Muat Google Fonts Inter secara idempoten saat navigasi klien masuk ke Dashboard.
 */
function pastikanFontInterDashboard() {
    if (!document.querySelector('[data-page="dashboard"]')) {
        return;
    }

    if (document.querySelector('link[data-dashboard-font-inter]')) {
        return;
    }

    if (!document.querySelector('link[rel="preconnect"][href="https://fonts.googleapis.com"]')) {
        const preApi = document.createElement('link');
        preApi.rel = 'preconnect';
        preApi.href = 'https://fonts.googleapis.com';
        document.head.appendChild(preApi);
    }

    if (!document.querySelector('link[rel="preconnect"][href="https://fonts.gstatic.com"]')) {
        const preStatic = document.createElement('link');
        preStatic.rel = 'preconnect';
        preStatic.href = 'https://fonts.gstatic.com';
        preStatic.crossOrigin = 'anonymous';
        document.head.appendChild(preStatic);
    }

    const link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = URL_FONT_INTER_DASHBOARD;
    link.setAttribute('data-dashboard-font-inter', '');
    document.head.appendChild(link);
}

/**
 * Konfigurasi tipografi Chart.js agar selaras dengan font Inter pada halaman Dashboard.
 *
 * @param {HTMLCanvasElement} kanvas
 * @returns {{
 *   pakaiInter: boolean,
 *   tickFont?: { family: string, size: number, weight: number },
 *   tickColor?: string,
 *   tooltipTitleFont?: { family: string, size: number, weight: number },
 *   tooltipBodyFont?: { family: string, size: number, weight: number },
 * }}
 */
function fontGrafikDashboard(kanvas) {
    if (!kanvas?.closest('.dashboard-inter')) {
        return { pakaiInter: false };
    }

    const family = "'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif";

    return {
        pakaiInter: true,
        tickFont: { family, size: 11.5, weight: 500 },
        tickColor: '#475569',
        tooltipTitleFont: { family, size: 12, weight: 600 },
        tooltipBodyFont: { family, size: 12, weight: 500 },
    };
}

/**
 * Inisialisasi seluruh fitur untuk konten halaman yang sedang terpasang.
 */
export function muatHalaman() {
    pastikanFontInterDashboard();

    /* ===================== Pencarian langsung (debounce) di dashboard ===================== */
    (() => {
        const konten = document.querySelector('main');
        if (!konten) return;

        konten.querySelectorAll('form[method="GET"]').forEach((form) => {
            if (form.closest('header') || form.closest('[data-pasien-cari]')) return;

            // Hanya input teks yang bisa difokuskan/dipilih; form pagination
            // menyimpan kata kunci di input hidden dan tidak perlu di-debounce.
            const input = form.querySelector('input[type="search"], input[name="cari"]:not([type="hidden"])');
            if (!input) return;

            let penunda = null;
            let nilaiTerakhir = input.value;

            const kirim = () => {
                if (input.value === nilaiTerakhir || !form.isConnected) return;
                nilaiTerakhir = input.value;

                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            };

            input.addEventListener('input', () => {
                if (input.composing) return;
                window.clearTimeout(penunda);
                penunda = window.setTimeout(kirim, 350);
            });

            input.addEventListener('compositionstart', () => { input.composing = true; });
            input.addEventListener('compositionend', () => { input.composing = false; });

            form.addEventListener('submit', () => window.clearTimeout(penunda));

            if (input.value.trim() !== '' && (new URL(window.location.href).searchParams.has('cari') || new URL(window.location.href).searchParams.has('q'))) {
                input.focus({ preventScroll: true });

                const panjang = input.value.length;
                try {
                    input.setSelectionRange?.(panjang, panjang);
                } catch {
                    /* Tipe input tidak mendukung pemilihan teks. */
                }
            }
        });
    })();

    /* ===================== Autocomplete pasien ===================== */
    const pasienPilih = document.querySelector('[data-pasien-pilih]');
    const pasienCari = document.querySelector('[data-pasien-cari]');

    if (pasienCari && pasienPilih) {
        const input = pasienCari.querySelector('input[type="search"]');
        const hasil = pasienCari.querySelector('[data-pasien-hasil]');
        const tersimpan = pasienCari.querySelector('input[type="hidden"]');
        const tampil = pasienPilih.querySelector('[data-pasien-terpilih]');
        const batal = pasienPilih.querySelector('[data-pasien-batal]');
        const petaHasil = new Map();
        const urlCari = pasienCari.dataset.cariUrl ?? '/pasien/cari';
        let timer;

        const inisial = (nama) => (nama ?? '')
            .split(/\s+/)
            .filter(Boolean)
            .slice(0, 2)
            .map((kata) => kata.charAt(0).toUpperCase())
            .join('') || '?';

        const isiDetail = (p) => {
            tampil.querySelector('[data-nama]').textContent = p.nama ?? '-';
            tampil.querySelector('[data-rm]').textContent = p.nomor_rekam_medis ?? '-';
            tampil.querySelector('[data-jk]').textContent = p.jenis_kelamin ?? '-';
            tampil.querySelector('[data-inisial]').textContent = inisial(p.nama);
            tampil.querySelector('[data-usia]').textContent = p.usia !== null && p.usia !== undefined ? `${p.usia} tahun` : '-';
            tampil.querySelector('[data-lahir]').textContent = p.tanggal_lahir ?? '-';
            tampil.querySelector('[data-telepon]').textContent = p.nomor_telepon ?? '-';
            tampil.querySelector('[data-nik]').textContent = p.nomor_identitas ?? '-';
            tampil.querySelector('[data-alamat]').textContent = p.alamat ?? '-';
        };

        input?.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(async () => {
                const q = input.value.trim();
                if (q.length < 2) {
                    hasil.innerHTML = '';
                    hasil.classList.add('hidden');
                    return;
                }
                try {
                    const { data } = await window.axios.get(urlCari, { params: { q } });
                    petaHasil.clear();
                    data.hasil.forEach((p) => petaHasil.set(String(p.id), p));

                    hasil.innerHTML = data.hasil.length
                        ? data.hasil.map((p) => `
                            <button type="button" data-pilih-pasien="${p.id}" class="flex w-full items-center gap-3 px-4 py-3 text-left transition-colors hover:bg-slate-50">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-teal-solid text-white"><i data-lucide="user-round" class="size-4"></i></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-[12px] font-semibold text-slate-700">${escapeHtml(p.nama)}</span>
                                    <span class="mt-0.5 block text-[10.5px] text-slate-400">${escapeHtml(p.nomor_rekam_medis)}${p.jenis_kelamin ? ' · ' + escapeHtml(p.jenis_kelamin) : ''}${p.usia !== null && p.usia !== undefined ? ' · ' + p.usia + ' th' : ''}</span>
                                </span>
                            </button>`).join('')
                        : '<p class="px-4 py-3 text-[11.5px] text-slate-400">Tidak ditemukan. <a href="' + (pasienCari.dataset.tambahUrl ?? '#') + '" class="font-semibold text-teal-700 hover:underline">Daftarkan pasien baru</a></p>';
                    hasil.classList.remove('hidden');
                    window.renderLucide(hasil);
                } catch {
                    // Abaikan.
                }
            }, 250);
        });

        hasil?.addEventListener('click', (event) => {
            const tombol = event.target.closest('[data-pilih-pasien]');
            if (!tombol) return;

            const p = petaHasil.get(tombol.dataset.pilihPasien);
            if (!p) return;

            tersimpan.value = p.id;
            tampil.classList.remove('hidden');
            isiDetail(p);
            hasil.classList.add('hidden');
            window.renderLucide(tampil);
        });

        batal?.addEventListener('click', () => {
            tersimpan.value = '';
            tampil.classList.add('hidden');
            input.value = '';
            input.focus();
            hasil.innerHTML = '';
            hasil.classList.add('hidden');
        });

        const tutupHasilPencarian = (event) => {
            if (!pasienPilih.contains(event.target)) {
                hasil.classList.add('hidden');
            }
        };

        document.addEventListener('click', tutupHasilPencarian);
        saatDibersihkan(() => document.removeEventListener('click', tutupHasilPencarian));
    }

    /* ===================== Repeater dinamis ===================== */
    function indeksUlang(kontainer) {
        const prefix = kontainer.dataset.repeaterPrefix;
        kontainer.querySelectorAll('[data-repeater-row]').forEach((baris, indeks) => {
            baris.querySelectorAll('[data-repeater-field]').forEach((field) => {
                const nama = field.dataset.repeaterField;
                field.setAttribute('name', `${prefix}[${indeks}][${nama}]`);
            });
        });
    }

    for (const kontainer of document.querySelectorAll('[data-repeater]')) {
        const templat = kontainer.querySelector('template');
        const tambah = kontainer.querySelector('[data-repeater-tambah]');
        const daftar = kontainer.querySelector('[data-repeater-daftar]');
        const kosong = kontainer.querySelector('[data-repeater-kosong]');

        const perbaruiKosong = () => {
            if (!daftar) return;

            const jumlah = daftar.querySelectorAll('[data-repeater-row]').length;

            if (kosong) kosong.classList.toggle('hidden', jumlah > 0);
            daftar.classList.toggle('hidden', jumlah === 0);
        };

        const tambahBaris = (obat = null) => {
            if (!templat || !daftar) return;

            const klon = templat.content.firstElementChild.cloneNode(true);

            if (obat) {
                const pilih = klon.querySelector('[data-repeater-field="id_obat"]');
                if (pilih) pilih.value = obat.dataset.tambahObat ?? '';

                const satuan = klon.querySelector('[data-repeater-field="satuan_jumlah"]');
                if (satuan && obat.dataset.satuan) satuan.value = obat.dataset.satuan;
            }

            daftar.appendChild(klon);
            window.renderLucide(klon);
            inisialisasiCombobox(klon);
            indeksUlang(kontainer);
            perbaruiKosong();

            const fokus = klon.querySelector('[data-repeater-field="dosis"]') ?? klon.querySelector('[data-repeater-field="id_obat"]');
            fokus?.focus();
            daftar.lastElementChild?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        };

        tambah?.addEventListener('click', () => tambahBaris());

        kontainer.addEventListener('click', (event) => {
            const hapus = event.target.closest('[data-repeater-hapus]');
            if (hapus) {
                hapus.closest('[data-repeater-row]')?.remove();
                indeksUlang(kontainer);
                perbaruiKosong();
                return;
            }

            const pilihObat = event.target.closest('[data-tambah-obat]');
            if (pilihObat) {
                tambahBaris(pilihObat);
            }
        });

        const cariKatalog = kontainer.querySelector('[data-katalog-cari]');
        if (cariKatalog) {
            const itemKatalog = kontainer.querySelectorAll('[data-katalog-item]');
            const kosongKatalog = kontainer.querySelector('[data-katalog-kosong]');

            cariKatalog.addEventListener('input', () => {
                const kueri = cariKatalog.value.trim().toLowerCase();
                let tampil = 0;

                itemKatalog.forEach((item) => {
                    const cocok = (item.dataset.cari ?? '').includes(kueri);
                    item.classList.toggle('hidden', !cocok);
                    if (cocok) tampil++;
                });

                kosongKatalog?.classList.toggle('hidden', tampil > 0);
            });
        }

        perbaruiKosong();
        indeksUlang(kontainer);
    }

    /* ===================== Grafik batang kunjungan (7/30/90 hari) ===================== */
    const grafik = document.querySelector('[data-grafik-kunjungan]');
    if (grafik) {
        (async () => {
            try {
                const Chart = await muatChart();
                if (!grafik.isConnected) return;

                const parseAman = (nilai, cadangan = {}) => {
                    try {
                        return JSON.parse(nilai ?? '{}');
                    } catch {
                        return cadangan;
                    }
                };

                const paket = {
                    7: parseAman(grafik.dataset.tujuh),
                    30: parseAman(grafik.dataset.tigaPuluh),
                    90: parseAman(grafik.dataset.sembilanPuluh),
                };
                const tombol = document.querySelectorAll('[data-bar-periode]');
                const total = document.querySelector('[data-bar-total]');
                const rata = document.querySelector('[data-bar-rata]');
                const deskripsi = document.querySelector('[data-bar-deskripsi]');
                const gayaFont = fontGrafikDashboard(grafik);

                const chart = new Chart(grafik, {
                    type: 'bar',
                    data: {
                        labels: paket[7]?.label ?? [],
                        datasets: [{
                            label: 'Kunjungan',
                            data: paket[7]?.jumlah ?? [],
                            backgroundColor: 'rgba(13, 92, 86, 0.85)',
                            hoverBackgroundColor: '#0a4a45',
                            borderRadius: 8,
                            borderSkipped: false,
                            maxBarThickness: 40,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: { duration: 600 },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                displayColors: false,
                                ...(gayaFont.pakaiInter ? { titleFont: gayaFont.tooltipTitleFont, bodyFont: gayaFont.tooltipBodyFont } : {}),
                                callbacks: {
                                    label: (konteks) => ` ${konteks.parsed.y} kunjungan`,
                                },
                            },
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0,
                                    stepSize: 1,
                                    ...(gayaFont.pakaiInter ? { font: gayaFont.tickFont, color: gayaFont.tickColor } : {}),
                                },
                                grid: { color: '#eef2f1' },
                                border: { display: false },
                            },
                            x: {
                                grid: { display: false },
                                border: { display: false },
                                ticks: {
                                    autoSkip: true,
                                    maxTicksLimit: 12,
                                    maxRotation: 0,
                                    ...(gayaFont.pakaiInter ? { font: gayaFont.tickFont, color: gayaFont.tickColor } : {}),
                                },
                            },
                        },
                    },
                });

                let dibersihkan = false;
                saatDibersihkan(() => {
                    dibersihkan = true;
                    chart.destroy();
                });

                if (gayaFont.pakaiInter && document.fonts?.ready) {
                    document.fonts.ready.then(() => {
                        if (!dibersihkan && grafik.isConnected) {
                            chart.update('none');
                        }
                    });
                }

                const aktifkanTombol = (nilai) => {
                    tombol.forEach((tombolPeriode) => {
                        const aktif = Number(tombolPeriode.dataset.barPeriode) === nilai;
                        tombolPeriode.setAttribute('aria-pressed', String(aktif));
                        tombolPeriode.classList.toggle('bg-white', aktif);
                        tombolPeriode.classList.toggle('text-slate-800', aktif);
                        tombolPeriode.classList.toggle('shadow-sm', aktif);
                        tombolPeriode.classList.toggle('text-slate-500', !aktif);
                    });
                };

                const terapkan = (nilai) => {
                    const data = paket[nilai] ?? paket[7];
                    if (!data) return;

                    chart.data.labels = data.label ?? [];
                    chart.data.datasets[0].data = data.jumlah ?? [];
                    chart.update();

                    if (total) total.textContent = data.total ?? 0;
                    if (rata) rata.textContent = data.rata ?? 0;
                    if (deskripsi) deskripsi.textContent = `Jumlah kunjungan selama ${nilai === 90 ? '3 bulan' : `${nilai} hari`} terakhir.`;

                    aktifkanTombol(nilai);
                };

                tombol.forEach((tombolPeriode) => {
                    tombolPeriode.addEventListener('click', () => terapkan(Number(tombolPeriode.dataset.barPeriode)));
                });
                aktifkanTombol(7);
            } catch (error) {
                console.error('Grafik kunjungan gagal dimuat:', error);
            }
        })();
    }

    /* ===================== Grafik area kunjungan (7/30 hari) ===================== */
    const grafikArea = document.querySelector('[data-grafik-area]');
    if (grafikArea) {
        (async () => {
            try {
                const Chart = await muatChart();
                if (!grafikArea.isConnected) return;

                const parseAman = (nilai, cadangan = {}) => {
                    try {
                        return JSON.parse(nilai ?? '{}');
                    } catch {
                        return cadangan;
                    }
                };

                const data = {
                    7: parseAman(grafikArea.dataset.tujuh),
                    30: parseAman(grafikArea.dataset.tigaPuluh),
                };
                const tombol = document.querySelectorAll('[data-area-periode]');
                const total = document.querySelector('[data-area-total]');
                const persen = document.querySelector('[data-area-persen]');
                const deskripsi = document.querySelector('[data-area-deskripsi]');
                const gayaFont = fontGrafikDashboard(grafikArea);

                const konteks = grafikArea.getContext('2d');
                const gradien = konteks.createLinearGradient(0, 0, 0, 280);
                gradien.addColorStop(0, 'rgba(13, 92, 86, .24)');
                gradien.addColorStop(.65, 'rgba(13, 92, 86, .08)');
                gradien.addColorStop(1, 'rgba(13, 92, 86, 0)');

                const chart = new Chart(grafikArea, {
                    type: 'line',
                    data: {
                        labels: data[7]?.label ?? [],
                        datasets: [{
                            label: 'Kunjungan',
                            data: data[7]?.jumlah ?? [],
                            borderColor: '#0d5c56',
                            backgroundColor: gradien,
                            borderWidth: 2,
                            fill: true,
                            tension: .4,
                            pointRadius: 0,
                            pointHoverRadius: 4,
                            pointHoverBackgroundColor: '#0d5c56',
                            pointHoverBorderColor: '#fff',
                            pointHoverBorderWidth: 2,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: { duration: 700 },
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                displayColors: false,
                                padding: 10,
                                ...(gayaFont.pakaiInter ? { titleFont: gayaFont.tooltipTitleFont, bodyFont: gayaFont.tooltipBodyFont } : {}),
                                callbacks: { label: (konteksTooltip) => ` ${konteksTooltip.parsed.y} kunjungan` },
                            },
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0,
                                    ...(gayaFont.pakaiInter ? { font: gayaFont.tickFont, color: gayaFont.tickColor } : {}),
                                },
                                grid: { color: '#eef2f1' },
                                border: { display: false },
                            },
                            x: {
                                grid: { display: false },
                                border: { display: false },
                                ticks: {
                                    maxRotation: 0,
                                    autoSkip: true,
                                    maxTicksLimit: 10,
                                    ...(gayaFont.pakaiInter ? { font: gayaFont.tickFont, color: gayaFont.tickColor } : {}),
                                },
                            },
                        },
                    },
                });

                let dibersihkan = false;
                saatDibersihkan(() => {
                    dibersihkan = true;
                    chart.destroy();
                });

                if (gayaFont.pakaiInter && document.fonts?.ready) {
                    document.fonts.ready.then(() => {
                        if (!dibersihkan && grafikArea.isConnected) {
                            chart.update('none');
                        }
                    });
                }

                const aktifkanTombol = (nilai) => {
                    tombol.forEach((tombolPeriode) => {
                        const aktif = Number(tombolPeriode.dataset.areaPeriode) === nilai;
                        tombolPeriode.setAttribute('aria-pressed', String(aktif));
                        tombolPeriode.classList.toggle('bg-white', aktif);
                        tombolPeriode.classList.toggle('text-slate-800', aktif);
                        tombolPeriode.classList.toggle('shadow-sm', aktif);
                        tombolPeriode.classList.toggle('text-slate-500', !aktif);
                    });
                };

                const terapkan = (nilai) => {
                    const paket = data[nilai] ?? data[7];
                    if (!paket) {
                        return;
                    }

                    chart.data.labels = paket.label ?? [];
                    chart.data.datasets[0].data = paket.jumlah ?? [];
                    chart.update();

                    if (total) {
                        total.textContent = paket.total ?? 0;
                    }
                    if (deskripsi) {
                        deskripsi.textContent = `Jumlah kunjungan selama ${nilai} hari terakhir.`;
                    }
                    if (persen) {
                        const naik = Boolean(paket.naik);
                        persen.className = `flex items-center gap-1 text-[11.5px] font-semibold ${naik ? 'text-emerald-600' : 'text-rose-600'}`;
                        persen.innerHTML = `<i data-lucide="${naik ? 'trending-up' : 'trending-down'}" class="size-3.5"></i><span>${naik ? '+' : ''}${paket.persen ?? 0}%</span>`;
                        window.renderLucide(persen);
                    }

                    aktifkanTombol(nilai);
                };

                tombol.forEach((tombolPeriode) => {
                    tombolPeriode.addEventListener('click', () => terapkan(Number(tombolPeriode.dataset.areaPeriode)));
                });
                aktifkanTombol(7);
            } catch (error) {
                console.error('Grafik area kunjungan gagal dimuat:', error);
            }
        })();
    }

    /* ===================== Grafik laporan ===================== */
    const grafikLaporan = document.querySelectorAll('[data-grafik-laporan]');
    if (grafikLaporan.length) {
        (async () => {
            try {
                const Chart = await muatChart();
                const abu = '#94a3b8';
                const abuTua = '#64748b';
                const kisi = 'rgba(148, 163, 184, .15)';
                const opsiDasar = { responsive: true, maintainAspectRatio: false, animation: { duration: 650 } };

                for (const kanvas of grafikLaporan) {
                    // Halaman bisa sudah berganti saat Chart.js selesai dimuat.
                    if (!kanvas.isConnected) continue;

                    const jenis = kanvas.dataset.grafikLaporan;
                    const data = JSON.parse(kanvas.dataset.data ?? '{}');

                    if (jenis === 'harian') {
                        new Chart(kanvas, {
                            type: 'bar',
                            data: {
                                labels: data.label ?? [],
                                datasets: [
                                    { label: 'Selesai', data: data.selesai ?? [], backgroundColor: '#0f766e', borderRadius: 4, stack: 'kunjungan' },
                                    { label: 'Dalam proses', data: data.proses ?? [], backgroundColor: '#5eead4', borderRadius: 4, stack: 'kunjungan' },
                                    { label: 'Dibatalkan', data: data.batal ?? [], backgroundColor: '#fda4af', borderRadius: 4, stack: 'kunjungan' },
                                ],
                            },
                            options: {
                                ...opsiDasar,
                                scales: {
                                    x: { stacked: true, grid: { display: false }, ticks: { color: abu, font: { size: 10 } } },
                                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0, color: abu, font: { size: 10 } }, grid: { color: kisi } },
                                },
                                plugins: {
                                    legend: { position: 'bottom', labels: { boxWidth: 8, boxHeight: 8, usePointStyle: true, color: abuTua, font: { size: 10 } } },
                                },
                            },
                        });
                    }

                    if (jenis === 'komposisi') {
                        new Chart(kanvas, {
                            type: 'doughnut',
                            data: {
                                labels: data.label ?? [],
                                datasets: [{ data: data.nilai ?? [], backgroundColor: data.warna ?? [], borderWidth: 0, hoverOffset: 4 }],
                            },
                            options: {
                                ...opsiDasar,
                                cutout: '66%',
                                plugins: {
                                    legend: { position: 'bottom', labels: { boxWidth: 8, boxHeight: 8, usePointStyle: true, color: abuTua, font: { size: 10 } } },
                                },
                            },
                        });
                    }

                    if (jenis === 'diagnosa') {
                        new Chart(kanvas, {
                            type: 'bar',
                            data: {
                                labels: data.label ?? [],
                                datasets: [{ data: data.nilai ?? [], backgroundColor: '#14b8a6', borderRadius: 5, barThickness: 14 }],
                            },
                            options: {
                                ...opsiDasar,
                                indexAxis: 'y',
                                scales: {
                                    x: { beginAtZero: true, ticks: { precision: 0, color: abu, font: { size: 10 } }, grid: { color: kisi } },
                                    y: {
                                        grid: { display: false },
                                        ticks: {
                                            color: abuTua,
                                            font: { size: 10 },
                                            callback: function (value) {
                                                const label = this.getLabelForValue(value) ?? '';
                                                return label.length > 28 ? label.slice(0, 28) + '…' : label;
                                            },
                                        },
                                    },
                                },
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        callbacks: {
                                            title: (items) => data.label?.[items[0]?.dataIndex] ?? '',
                                        },
                                    },
                                },
                            },
                        });
                    }
                }
            } catch (error) {
                console.error('Grafik laporan gagal dimuat:', error);
            }
        })();
    }

    /* ===================== Grafik analitik praktik ===================== */
    const grafikAnalitik = document.querySelectorAll('[data-grafik-analitik]');
    if (grafikAnalitik.length) {
        (async () => {
            try {
                const Chart = await muatChart();
                const abu = '#94a3b8';
                const abuTua = '#64748b';
                const kisi = 'rgba(148, 163, 184, .15)';
                const dasar = { responsive: true, maintainAspectRatio: false, animation: { duration: 650 } };
                const legenda = { position: 'bottom', labels: { boxWidth: 8, boxHeight: 8, usePointStyle: true, color: abuTua, font: { size: 10 } } };

                for (const kanvas of grafikAnalitik) {
                    // Halaman bisa sudah berganti saat Chart.js selesai dimuat.
                    if (!kanvas.isConnected) continue;

                    const jenis = kanvas.dataset.grafikAnalitik;
                    const data = JSON.parse(kanvas.dataset.data ?? '{}');

                    if (jenis === 'tren') {
                        new Chart(kanvas, {
                            type: 'bar',
                            data: {
                                labels: data.map((d) => d.label),
                                datasets: [
                                    { type: 'bar', label: 'Dilayani', data: data.map((d) => d.dilayani), backgroundColor: '#0f766e', borderRadius: 4, stack: 'kunjungan' },
                                    { type: 'bar', label: 'Dibatalkan', data: data.map((d) => d.dibatalkan), backgroundColor: '#fda4af', borderRadius: 4, stack: 'kunjungan' },
                                    { type: 'line', label: 'Pasien baru', data: data.map((d) => d.pasien_baru), borderColor: '#f59e0b', backgroundColor: '#f59e0b', borderWidth: 2, tension: 0.35, pointRadius: 3, pointHoverRadius: 4 },
                                ],
                            },
                            options: {
                                ...dasar,
                                scales: {
                                    x: { stacked: true, grid: { display: false }, ticks: { color: abu, font: { size: 10 } } },
                                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0, color: abu, font: { size: 10 } }, grid: { color: kisi } },
                                },
                                plugins: { legend: legenda },
                            },
                        });
                    }

                    if (jenis === 'demografi_jenis') {
                        new Chart(kanvas, {
                            type: 'doughnut',
                            data: {
                                labels: data.label ?? [],
                                datasets: [{ data: data.nilai ?? [], backgroundColor: ['#0ea5e9', '#f43f5e'], borderWidth: 0, hoverOffset: 4 }],
                            },
                            options: { ...dasar, cutout: '62%', plugins: { legend: legenda } },
                        });
                    }

                    if (jenis === 'demografi_usia') {
                        new Chart(kanvas, {
                            type: 'bar',
                            data: {
                                labels: data.label ?? [],
                                datasets: [{ data: data.nilai ?? [], backgroundColor: '#8b5cf6', borderRadius: 4 }],
                            },
                            options: {
                                ...dasar,
                                scales: {
                                    x: { grid: { display: false }, ticks: { color: abu, font: { size: 8 } } },
                                    y: { beginAtZero: true, ticks: { precision: 0, color: abu, font: { size: 9 } }, grid: { color: kisi } },
                                },
                                plugins: { legend: { display: false } },
                            },
                        });
                    }

                    if (jenis === 'pola_hari' || jenis === 'jam') {
                        const labels = jenis === 'jam' ? (data.label ?? []) : data.map((d) => d.label);
                        const nilai = jenis === 'jam' ? (data.nilai ?? []) : data.map((d) => d.nilai);

                        new Chart(kanvas, {
                            type: 'bar',
                            data: {
                                labels,
                                datasets: [{ data: nilai, backgroundColor: jenis === 'jam' ? '#0ea5e9' : '#0f766e', borderRadius: 3 }],
                            },
                            options: {
                                ...dasar,
                                scales: {
                                    x: { grid: { display: false }, ticks: { color: abu, font: { size: jenis === 'jam' ? 8 : 9 }, maxRotation: 0, autoSkip: true, maxTicksLimit: jenis === 'jam' ? 8 : 7 } },
                                    y: { beginAtZero: true, ticks: { precision: 1, color: abu, font: { size: 9 } }, grid: { color: kisi } },
                                },
                                plugins: { legend: { display: false } },
                            },
                        });
                    }

                    if (jenis === 'waktu') {
                        new Chart(kanvas, {
                            type: 'line',
                            data: {
                                labels: data.map((d) => d.label),
                                datasets: [
                                    { label: 'Tunggu', data: data.map((d) => d.tunggu), borderColor: '#f59e0b', backgroundColor: 'rgba(245, 158, 11, .12)', borderWidth: 2, tension: 0.35, pointRadius: 2.5, fill: true },
                                    { label: 'Konsultasi', data: data.map((d) => d.konsultasi), borderColor: '#0f766e', backgroundColor: 'rgba(15, 118, 110, .08)', borderWidth: 2, tension: 0.35, pointRadius: 2.5, fill: true },
                                ],
                            },
                            options: {
                                ...dasar,
                                scales: {
                                    x: { grid: { display: false }, ticks: { color: abu, font: { size: 10 } } },
                                    y: { beginAtZero: true, ticks: { color: abu, font: { size: 10 } }, grid: { color: kisi } },
                                },
                                plugins: { legend: legenda },
                            },
                        });
                    }

                    if (jenis === 'obat' || jenis === 'diagnosa') {
                        new Chart(kanvas, {
                            type: 'bar',
                            data: {
                                labels: data.label ?? [],
                                datasets: [{ data: data.nilai ?? [], backgroundColor: jenis === 'obat' ? '#0f766e' : '#f59e0b', borderRadius: 5, barThickness: 14 }],
                            },
                            options: {
                                ...dasar,
                                indexAxis: 'y',
                                scales: {
                                    x: { beginAtZero: true, ticks: { precision: 0, color: abu, font: { size: 9 } }, grid: { color: kisi } },
                                    y: {
                                        grid: { display: false },
                                        ticks: {
                                            color: abuTua,
                                            font: { size: 9 },
                                            callback: function (value) {
                                                const label = this.getLabelForValue(value) ?? '';
                                                return label.length > 26 ? label.slice(0, 26) + '…' : label;
                                            },
                                        },
                                    },
                                },
                                plugins: {
                                    legend: { display: false },
                                    tooltip: { callbacks: { title: (items) => data.label?.[items[0]?.dataIndex] ?? '' } },
                                },
                            },
                        });
                    }

                    if (jenis === 'status_obat') {
                        const labelStatus = data.label ?? [];
                        const warnaStatus = data.warna ?? [];
                        const wadahLegenda = document.querySelector('[data-legenda-status-obat]');

                        if (wadahLegenda) {
                            wadahLegenda.replaceChildren(
                                ...labelStatus.map((teks, i) => {
                                    const baris = document.createElement('li');
                                    baris.className = 'flex items-center gap-2';

                                    const titik = document.createElement('span');
                                    titik.className = 'size-2 shrink-0 rounded-full';
                                    titik.style.backgroundColor = warnaStatus[i] ?? '#94a3b8';

                                    const keterangan = document.createElement('span');
                                    keterangan.textContent = teks;

                                    baris.append(titik, keterangan);

                                    return baris;
                                }),
                            );
                        }

                        new Chart(kanvas, {
                            type: 'doughnut',
                            data: {
                                labels: labelStatus,
                                datasets: [{ data: data.nilai ?? [], backgroundColor: warnaStatus, borderWidth: 0, hoverOffset: 4 }],
                            },
                            options: { ...dasar, cutout: '64%', plugins: { legend: { display: false } } },
                        });
                    }
                }
            } catch (error) {
                console.error('Grafik analitik gagal dimuat:', error);
            }
        })();
    }

    /* ===================== Cetak ===================== */
    for (const tombol of document.querySelectorAll('[data-cetak]')) {
        tombol.addEventListener('click', () => window.print());
    }

    /* ===================== Muat ulang daftar ===================== */
    for (const tombol of document.querySelectorAll('[data-refresh]')) {
        tombol.addEventListener('click', () => {
            tombol.classList.add('pointer-events-none', 'opacity-60');
            tombol.querySelector('svg')?.classList.add('animate-spin');
        });
    }

    /* ===================== Pagination: lompat ke halaman ===================== */
    for (const form of document.querySelectorAll('[data-pagination-jump]')) {
        form.addEventListener('submit', () => {
            const input = form.querySelector('input[name="page"]');
            if (!input) return;

            const maksimal = Number(input.max || 1);
            let nilai = Number(input.value || 1);

            if (!Number.isFinite(nilai) || nilai < 1) nilai = 1;
            if (nilai > maksimal) nilai = maksimal;

            input.value = String(nilai);
        });
    }

    /* ===================== Panggilan antrean: ding + suara Indonesia ===================== */
    let konteksAudio = null;

    function pastikanKonteksAudio() {
        try {
            const AudioContextClass = window.AudioContext || window.webkitAudioContext;
            if (!AudioContextClass) return null;
            konteksAudio = konteksAudio || new AudioContextClass();
            if (konteksAudio.state === 'suspended') konteksAudio.resume();
            return konteksAudio;
        } catch {
            return null;
        }
    }

    function bunyikanDing() {
        const ctx = pastikanKonteksAudio();
        if (!ctx) return;
        const mulai = ctx.currentTime;
        [880, 1174.66].forEach((frekuensi, urutan) => {
            const osilator = ctx.createOscillator();
            const gain = ctx.createGain();
            const t = mulai + urutan * 0.3;
            osilator.type = 'sine';
            osilator.frequency.value = frekuensi;
            gain.gain.setValueAtTime(0.0001, t);
            gain.gain.exponentialRampToValueAtTime(0.28, t + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, t + 0.5);
            osilator.connect(gain).connect(ctx.destination);
            osilator.start(t);
            osilator.stop(t + 0.55);
        });
    }

    let suaraIndonesia = null;
    let janjiSuara = null;
    let selesaikanJanjiSuara = null;

    function perbaruiSuaraIndonesia() {
        if (!('speechSynthesis' in window)) return null;

        const daftar = window.speechSynthesis.getVoices() || [];
        suaraIndonesia = daftar.find((suara) => /^id([-_]|$)/i.test(suara.lang || ''))
            ?? daftar.find((suara) => /indonesia/i.test(suara.name || ''))
            ?? null;

        if (suaraIndonesia && selesaikanJanjiSuara) {
            selesaikanJanjiSuara();
            selesaikanJanjiSuara = null;
        }

        return suaraIndonesia;
    }

    function tungguSuaraIndonesia() {
        if (!('speechSynthesis' in window)) return Promise.resolve(null);
        if (suaraIndonesia) return Promise.resolve(suaraIndonesia);
        if (janjiSuara) return janjiSuara;

        janjiSuara = new Promise((selesai) => {
            selesaikanJanjiSuara = () => selesai(suaraIndonesia);
            perbaruiSuaraIndonesia();

            // Suara bawaan browser dimuat asinkron; beri waktu singkat sebelum lanjut.
            if (!suaraIndonesia) {
                setTimeout(() => {
                    if (selesaikanJanjiSuara) {
                        selesaikanJanjiSuara();
                        selesaikanJanjiSuara = null;
                    }
                }, 1800);
            }
        });

        return janjiSuara;
    }

    async function ucapkanTeks(teks) {
        if (!('speechSynthesis' in window)) return;

        await tungguSuaraIndonesia();

        return new Promise((selesai) => {
            const u = new SpeechSynthesisUtterance(teks);
            u.lang = 'id-ID';
            u.rate = 0.9;
            u.pitch = 1;
            u.volume = 1;
            if (suaraIndonesia) u.voice = suaraIndonesia;

            let sudahSelesai = false;
            const akhiri = () => {
                if (sudahSelesai) return;
                sudahSelesai = true;
                selesai();
            };

            u.onend = akhiri;
            u.onerror = akhiri;

            // Jaring pengaman: sebagian browser tidak memicu "onend".
            setTimeout(akhiri, Math.max(8000, teks.length * 150));

            window.speechSynthesis.speak(u);
        });
    }

    function tunggu(ms) {
        return new Promise((selesai) => setTimeout(selesai, ms));
    }

    let sedangMemanggil = false;

    window.panggilAntrean = async function panggilAntrean(kode, dokter) {
        if (sedangMemanggil) return;
        sedangMemanggil = true;

        try {
            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }

            bunyikanDing();
            await tunggu(820);

            const kalimat = `Nomor Antrian ${kode}, silakan memasuki ruangan ${dokter || 'dr. Sumarwanto'}.`;

            // Panggilan dibacakan dua kali dengan jeda singkat.
            await ucapkanTeks(kalimat);
            await tunggu(900);
            await ucapkanTeks(kalimat);
        } finally {
            sedangMemanggil = false;
        }
    };

    if ('speechSynthesis' in window) {
        perbaruiSuaraIndonesia();
        window.speechSynthesis.onvoiceschanged = perbaruiSuaraIndonesia;
    }

    for (const tombol of document.querySelectorAll('[data-panggil-antrean]')) {
        tombol.addEventListener('click', async () => {
            const panel = tombol.closest('[data-ruang-periksa-panel]');
            if (tombol.dataset.sibuk === '1' || panel?.dataset.sedangMemproses === '1') {
                return;
            }

            const isUlang = tombol.dataset.mode === 'panggil-ulang';
            const elTeks = tombol.querySelector('[data-btn-teks]');
            const teksAsli = elTeks?.textContent ?? '';
            const slotIkonAsli = tombol.querySelector('[data-btn-ikon]')?.outerHTML ?? null;

            tombol.dataset.sibuk = '1';
            tombol.disabled = true;
            if (!isUlang && panel) {
                panel.dataset.sedangMemproses = '1';
            }

            const slotIkon = tombol.querySelector('[data-btn-ikon]');
            if (slotIkon) {
                slotIkon.outerHTML = '<i data-lucide="refresh-cw" data-btn-ikon class="size-3.5 shrink-0 animate-spin"></i>';
                window.renderLucide?.(tombol);
            }
            if (elTeks) {
                elTeks.textContent = isUlang ? 'Memanggil ulang...' : 'Memanggil...';
            }

            const pulihkanTombol = () => {
                const slotSekarang = tombol.querySelector('[data-btn-ikon]');
                if (slotSekarang && slotIkonAsli) {
                    slotSekarang.outerHTML = slotIkonAsli;
                    window.renderLucide?.(tombol);
                }
                if (elTeks) {
                    elTeks.textContent = teksAsli;
                }
            };

            try {
                const { data } = await window.axios.post(tombol.dataset.url);

                window.tampilkanToast?.({
                    jenis: 'sukses',
                    judul: isUlang ? 'Panggilan ulang' : 'Pasien dipanggil',
                    pesan: data.pesan,
                });

                if (isUlang) {
                    const elWaktu = panel?.querySelector('[data-waktu-dipanggil]');
                    if (elWaktu && data.dipanggil_pada) {
                        elWaktu.textContent = `Dipanggil ${data.dipanggil_pada} WIB`;
                    }

                    pulihkanTombol();
                    window.panggilAntrean?.(data.kode_antrean, data.nama_dokter)?.catch?.(() => {});

                    window.setTimeout(() => {
                        if (!document.contains(tombol)) {
                            return;
                        }
                        tombol.dataset.sibuk = '0';
                        tombol.disabled = false;
                    }, 3000);

                    return;
                }

                if (navigasiKlienAktif()) {
                    window.panggilAntrean?.(data.kode_antrean, data.nama_dokter)?.catch?.(() => {});
                    await navigasiKe(window.location.href, { tambahRiwayat: false, pulihkanGulir: true });
                } else {
                    await window.panggilAntrean?.(data.kode_antrean, data.nama_dokter);
                    window.location.reload();
                }
            } catch (error) {
                tombol.dataset.sibuk = '0';
                tombol.disabled = false;
                if (panel) {
                    delete panel.dataset.sedangMemproses;
                }
                pulihkanTombol();

                const pesanGalat = error?.response?.data?.message ?? 'Gagal memanggil pasien.';
                if (typeof window.tampilkanToast === 'function') {
                    window.tampilkanToast({ jenis: 'galat', judul: 'Gagal memanggil', pesan: pesanGalat });
                } else {
                    window.alert(pesanGalat);
                }
            }
        });
    }

    for (const form of document.querySelectorAll('[data-aksi-ruang-periksa]')) {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) {
                return;
            }

            const panel = form.closest('[data-ruang-periksa-panel]');
            if (panel?.dataset.sedangMemproses === '1') {
                event.preventDefault();

                return;
            }

            if (panel) {
                panel.dataset.sedangMemproses = '1';
            }

            const tombol = form.querySelector('button[type="submit"]');
            if (tombol) {
                tombol.disabled = true;
                const teks = tombol.querySelector('[data-btn-teks]');
                if (teks) {
                    teks.textContent = 'Memproses...';
                }
            }
        });
    }

    /* ===================== Monitor TV antrean ===================== */
    const monitor = document.querySelector('[data-monitor-antrean]');
    if (monitor) {
        const url = monitor.dataset.url;
        const elemen = {
            kode: monitor.querySelector('[data-monitor-kode]'),
            nama: monitor.querySelector('[data-monitor-nama]'),
            dokter: monitor.querySelector('[data-monitor-dokter]'),
            label: monitor.querySelector('[data-monitor-label-aktif]'),
            kosong: monitor.querySelector('[data-monitor-kosong]'),
            aktif: monitor.querySelector('[data-monitor-aktif]'),
            ucapan: monitor.querySelector('[data-monitor-ucapan]'),
            jam: monitor.querySelector('[data-monitor-jam]'),
            tanggal: monitor.querySelector('[data-monitor-tanggal]'),
            tombolAktifkan: monitor.querySelector('[data-monitor-aktifkan]'),
            labelAktifkan: monitor.querySelector('[data-monitor-aktifkan-label]'),
            tombolFullscreen: monitor.querySelector('[data-monitor-fullscreen]'),
        };

        const petaJumlah = { menunggu: 'menunggu', dipanggil: 'dipanggil', konsultasi: 'sedang_konsultasi', selesai: 'selesai' };
        const petaDaftar = { menunggu: 'menunggu', dipanggil: 'dipanggil', konsultasi: 'sedang_konsultasi', selesai: 'selesai' };
        const warnaBadge = {
            menunggu: 'bg-amber-50 text-amber-800 ring-amber-200/80',
            dipanggil: 'bg-blue-50 text-blue-700 ring-blue-200/80',
            sedang_konsultasi: 'bg-emerald-50 text-emerald-700 ring-emerald-200/80',
            selesai: 'bg-slate-100 text-slate-600 ring-slate-200/90',
        };
        const warnaNomor = {
            menunggu: 'bg-amber-50 text-amber-800 ring-amber-200/90',
            dipanggil: 'bg-blue-600 text-white ring-blue-600 shadow-xs',
            sedang_konsultasi: 'bg-teal-solid text-white ring-teal-solid shadow-xs',
            selesai: 'bg-white text-slate-600 ring-slate-200',
        };

        let terakhirId = null;
        let suaraSiap = false;

        function renderDaftar(kunci, daftar) {
            const wadah = monitor.querySelector(`[data-monitor-daftar="${kunci}"]`);
            if (!wadah) return;

            const isiBaru = JSON.stringify(daftar ?? []);

            if (wadah.dataset.isi === isiBaru) return;
            wadah.dataset.isi = isiBaru;

            if (!daftar || !daftar.length) {
                wadah.innerHTML = `
                    <div class="flex flex-1 flex-col items-center justify-center gap-2 px-3 py-6 text-center">
                        <span class="flex size-10 items-center justify-center rounded-xl bg-slate-100/90 text-slate-400" aria-hidden="true">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>
                        </span>
                        <p class="text-sm font-medium text-slate-400">Belum ada antrean</p>
                    </div>`;
                return;
            }

            wadah.innerHTML = daftar.map((item) => `
                <div data-monitor-item class="flex shrink-0 items-center gap-3 rounded-xl border border-slate-200/80 bg-slate-50/75 px-3 py-2.5 xl:px-3.5 xl:py-3">
                    <span class="flex h-11 min-w-[48px] shrink-0 items-center justify-center rounded-xl px-2 font-heading text-base font-extrabold tracking-tight tabular-nums ring-1 ring-inset xl:h-12 xl:min-w-[54px] xl:text-lg ${warnaNomor[item.status] ?? 'bg-white text-teal-700 ring-slate-200'}">${escapeHtml(item.kode.replace('A-', ''))}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-[15px] font-bold leading-snug text-slate-800 xl:text-[17px]">${escapeHtml(item.nama)}</span>
                        <span class="mt-0.5 block font-mono text-xs font-semibold tracking-wide text-slate-500 tabular-nums xl:text-[13px]">${escapeHtml(item.kode)}</span>
                    </span>
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset xl:text-xs ${warnaBadge[item.status] ?? 'bg-slate-100 text-slate-600 ring-slate-200'}">${escapeHtml(item.status_label ?? '')}</span>
                </div>`).join('');
        }

        function renderAktif(item) {
            if (!elemen.kode) return;

            if (!item) {
                elemen.kosong?.classList.remove('hidden');
                elemen.aktif?.classList.add('hidden');
                elemen.aktif?.classList.remove('flex');
                if (elemen.ucapan) elemen.ucapan.textContent = '';
                return;
            }

            elemen.kosong?.classList.add('hidden');
            elemen.aktif?.classList.remove('hidden');
            elemen.aktif?.classList.add('flex');
            elemen.kode.textContent = item.kode;
            elemen.nama.textContent = item.nama;
            elemen.dokter.textContent = item.dokter;
            if (elemen.label) elemen.label.textContent = item.status === 'dipanggil' ? 'Sedang Dipanggil' : 'Sedang Konsultasi';
            if (elemen.ucapan) elemen.ucapan.textContent = `Nomor antrean ${item.kode}, silakan memasuki ruangan ${item.dokter}.`;
        }

        function renderSemua(data) {
            if (elemen.jam) elemen.jam.textContent = data.jam;
            if (elemen.tanggal) elemen.tanggal.textContent = data.tanggal;
            renderAktif(data.aktif);

            Object.entries(petaDaftar).forEach(([kunci, kunciData]) => renderDaftar(kunci, data.kelompok[kunciData]));
            Object.entries(petaJumlah).forEach(([kunci, kunciData]) => {
                const el = monitor.querySelector(`[data-monitor-jumlah="${kunci}"]`);
                if (el) el.textContent = data.jumlah[kunciData] ?? 0;
            });
        }

        async function muatMonitor() {
            try {
                const { data } = await window.axios.get(url);
                renderSemua(data);

                const item = data.aktif;
                if (item && item.id !== terakhirId) {
                    terakhirId = item.id;
                    if (suaraSiap && item.status === 'dipanggil') {
                        window.panggilAntrean(item.kode, item.dokter);
                    }
                }
            } catch {
                // Pertahankan tampilan terakhir bila koneksi terputus.
            }
        }

        elemen.tombolAktifkan?.addEventListener('click', async () => {
            suaraSiap = true;
            elemen.tombolAktifkan.classList.remove('bg-teal-solid');
            elemen.tombolAktifkan.classList.add('bg-emerald-600');
            if (elemen.labelAktifkan) elemen.labelAktifkan.textContent = 'Suara Aktif';
            bunyikanDing();
            await tunggu(700);
            await ucapkanTeks('Suara panggilan antrean telah aktif.');
            muatMonitor();
        });

        elemen.tombolFullscreen?.addEventListener('click', () => {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen?.();
            } else {
                document.exitFullscreen?.();
            }
        });

        muatMonitor();
        const intervalMonitor = setInterval(muatMonitor, 4000);
        saatDibersihkan(() => clearInterval(intervalMonitor));
    }

    /* ===================== Halaman profil ===================== */
    const formProfilAkun = document.querySelector('[data-profil-form="akun"]');
    const formProfilKeamanan = document.querySelector('[data-profil-form="keamanan"]');
    const formProfilProfesi = document.querySelector('[data-profil-form="profesi"]');

    if (formProfilAkun || formProfilKeamanan || formProfilProfesi) {
        const emailValid = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

        const setError = (form, nama, pesan) => {
            const el = form.querySelector(`[data-profil-error="${nama}"]`);
            if (el) {
                el.textContent = pesan ?? '';
                el.classList.toggle('hidden', !pesan);
            }

            const input = form.querySelector(`[data-profil-field="${nama}"]`);
            if (input) {
                input.classList.toggle('border-rose-300', Boolean(pesan));
                input.classList.toggle('ring-1', Boolean(pesan));
                input.classList.toggle('ring-rose-200', Boolean(pesan));
                input.classList.toggle('border-slate-200', !pesan);
            }

            return !pesan;
        };

        const gulirKeError = (form) => {
            form.querySelector('[data-profil-error]:not(.hidden)')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        };

        if (formProfilAkun) {
            const nama = formProfilAkun.querySelector('[data-profil-field="nama_lengkap"]');
            const email = formProfilAkun.querySelector('[data-profil-field="alamat_email"]');
            const info = formProfilAkun.querySelector('[data-profil-email-info]');
            const url = email?.dataset.profilEmailUrl;
            let timerEmail;

            const validasiNama = () => {
                const nilai = nama.value.trim();
                if (nilai.length === 0) return setError(formProfilAkun, 'nama_lengkap', 'Nama lengkap wajib diisi.');
                if (nilai.length < 3) return setError(formProfilAkun, 'nama_lengkap', 'Nama lengkap minimal 3 karakter.');
                if (nilai.length > 120) return setError(formProfilAkun, 'nama_lengkap', 'Nama lengkap maksimal 120 karakter.');
                return setError(formProfilAkun, 'nama_lengkap', null);
            };

            const validasiEmailLokal = () => {
                const nilai = email.value.trim();
                if (nilai.length === 0) return setError(formProfilAkun, 'alamat_email', 'Alamat email wajib diisi.');
                if (!emailValid.test(nilai)) return setError(formProfilAkun, 'alamat_email', 'Format email tidak valid.');
                return setError(formProfilAkun, 'alamat_email', null);
            };

            const cekEmailServer = async () => {
                if (!url) return;
                const nilai = email.value.trim();
                if (!emailValid.test(nilai)) return;

                try {
                    const { data } = await window.axios.post(url, { alamat_email: nilai });
                    if (!info) return;
                    info.textContent = data.pesan;
                    info.classList.remove('hidden');
                    info.classList.toggle('text-emerald-600', Boolean(data.tersedia));
                    info.classList.toggle('text-rose-600', !data.tersedia);
                    if (!data.tersedia) setError(formProfilAkun, 'alamat_email', data.pesan);
                } catch {
                    info?.classList.add('hidden');
                }
            };

            nama?.addEventListener('blur', validasiNama);
            email?.addEventListener('input', () => {
                validasiEmailLokal();
                info?.classList.add('hidden');
                clearTimeout(timerEmail);
                timerEmail = setTimeout(cekEmailServer, 500);
            });
            email?.addEventListener('blur', cekEmailServer);

            formProfilAkun.addEventListener('submit', (event) => {
                const namaValid = validasiNama();
                const emailLokalValid = validasiEmailLokal();

                if (!namaValid || !emailLokalValid) {
                    event.preventDefault();
                    gulirKeError(formProfilAkun);
                }
            });

            /* Foto profil: pratinjau, validasi ringan, dan hapus. */
            const inputFoto = formProfilAkun.querySelector('[data-foto-input]');
            const pilihFoto = formProfilAkun.querySelector('[data-foto-pilih]');
            const hapusFoto = formProfilAkun.querySelector('[data-foto-hapus]');
            const fieldHapusFoto = formProfilAkun.querySelector('[data-foto-hapus-field]');
            const previewFoto = formProfilAkun.querySelector('[data-foto-preview]');
            const inisialFoto = formProfilAkun.querySelector('[data-foto-inisial]');
            const namaFoto = formProfilAkun.querySelector('[data-foto-nama]');
            const errorFoto = formProfilAkun.querySelector('[data-foto-error]');
            let urlFoto = null;

            const tampilkanFoto = (src) => {
                if (!previewFoto) return;
                if (urlFoto && urlFoto.startsWith('blob:')) {
                    URL.revokeObjectURL(urlFoto);
                }
                urlFoto = src || null;

                if (src) {
                    previewFoto.alt = previewFoto.dataset.fotoAlt || 'Foto profil';
                    previewFoto.src = src;
                    previewFoto.classList.remove('hidden');
                    inisialFoto?.classList.add('hidden');
                    inisialFoto?.setAttribute('aria-hidden', 'true');
                } else {
                    previewFoto.removeAttribute('src');
                    previewFoto.alt = '';
                    previewFoto.classList.add('hidden');
                    inisialFoto?.classList.remove('hidden');
                    inisialFoto?.setAttribute('aria-hidden', 'false');
                }
            };

            const fallbackFotoGagal = () => {
                tampilkanFoto(null);
                if (!inputFoto?.files?.length) {
                    hapusFoto?.classList.add('hidden');
                }
            };

            previewFoto?.addEventListener('error', fallbackFotoGagal);

            if (
                previewFoto &&
                !previewFoto.classList.contains('hidden') &&
                (!previewFoto.getAttribute('src') || (previewFoto.complete && previewFoto.naturalWidth === 0))
            ) {
                fallbackFotoGagal();
            }

            const pesanFoto = (pesan) => {
                if (!errorFoto) return;
                errorFoto.textContent = pesan ?? '';
                errorFoto.classList.toggle('hidden', !pesan);
            };

            pilihFoto?.addEventListener('click', () => inputFoto?.click());

            inputFoto?.addEventListener('change', () => {
                const file = inputFoto.files?.[0];
                if (!file) return;

                if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                    pesanFoto('Foto harus berformat JPG, PNG, atau WebP.');
                    inputFoto.value = '';
                    return;
                }

                if (file.size > 2 * 1024 * 1024) {
                    pesanFoto('Ukuran foto maksimal 2 MB.');
                    inputFoto.value = '';
                    return;
                }

                pesanFoto(null);
                if (fieldHapusFoto) fieldHapusFoto.value = '0';
                tampilkanFoto(URL.createObjectURL(file));
                if (namaFoto) {
                    namaFoto.textContent = file.name;
                    namaFoto.classList.remove('hidden');
                }
                hapusFoto?.classList.remove('hidden');
            });

            hapusFoto?.addEventListener('click', () => {
                if (inputFoto) inputFoto.value = '';
                if (fieldHapusFoto) fieldHapusFoto.value = '1';
                pesanFoto(null);
                tampilkanFoto(null);
                if (namaFoto) {
                    namaFoto.textContent = '';
                    namaFoto.classList.add('hidden');
                }
                hapusFoto.classList.add('hidden');
            });
        }

        if (formProfilKeamanan) {
            const sekarang = formProfilKeamanan.querySelector('[data-profil-field="kata_sandi_sekarang"]');
            const baru = formProfilKeamanan.querySelector('[data-profil-field="kata_sandi"]');
            const konfirmasi = formProfilKeamanan.querySelector('[data-profil-field="kata_sandi_confirmation"]');
            const bars = formProfilKeamanan.querySelectorAll('[data-sandi-bar]');
            const info = formProfilKeamanan.querySelector('[data-sandi-info]');

            const renderKekuatan = () => {
                const nilai = baru.value;
                let skor = 0;
                if (nilai.length >= 8) skor++;
                if (nilai.length >= 12) skor++;
                if (/[A-Z]/.test(nilai) && /[a-z]/.test(nilai)) skor++;
                if (/\d/.test(nilai)) skor++;
                if (/[^A-Za-z0-9]/.test(nilai)) skor++;
                skor = Math.min(4, skor);

                const warna = skor <= 1 ? 'bg-rose-500' : skor === 2 ? 'bg-amber-500' : skor === 3 ? 'bg-sky-500' : 'bg-emerald-500';
                bars.forEach((bar, index) => {
                    bar.classList.toggle(warna, index < skor);
                    bar.classList.toggle('bg-slate-200', index >= skor);
                });

                if (info) {
                    info.textContent = skor === 0 ? '' : skor <= 1 ? 'Lemah' : skor === 2 ? 'Cukup' : skor === 3 ? 'Kuat' : 'Sangat kuat';
                }
            };

            const validasiSandi = () => {
                let valid = true;

                if (sekarang.value.length === 0) {
                    setError(formProfilKeamanan, 'kata_sandi_sekarang', 'Kata sandi saat ini wajib diisi.');
                    valid = false;
                } else {
                    setError(formProfilKeamanan, 'kata_sandi_sekarang', null);
                }

                if (baru.value.length < 8) {
                    setError(formProfilKeamanan, 'kata_sandi', 'Kata sandi baru minimal 8 karakter.');
                    valid = false;
                } else if (!/[A-Za-z]/.test(baru.value) || !/\d/.test(baru.value)) {
                    setError(formProfilKeamanan, 'kata_sandi', 'Kata sandi harus mengandung huruf dan angka.');
                    valid = false;
                } else {
                    setError(formProfilKeamanan, 'kata_sandi', null);
                }

                if (konfirmasi.value.length === 0 || konfirmasi.value !== baru.value) {
                    setError(formProfilKeamanan, 'kata_sandi_confirmation', 'Konfirmasi kata sandi tidak cocok.');
                    valid = false;
                } else {
                    setError(formProfilKeamanan, 'kata_sandi_confirmation', null);
                }

                return valid;
            };

            baru?.addEventListener('input', renderKekuatan);
            [sekarang, baru, konfirmasi].forEach((el) => el?.addEventListener('blur', validasiSandi));
            renderKekuatan();

            formProfilKeamanan.addEventListener('submit', (event) => {
                if (!validasiSandi()) {
                    event.preventDefault();
                    gulirKeError(formProfilKeamanan);
                }
            });
        }

        if (formProfilProfesi) {
            const sip = formProfilProfesi.querySelector('[data-profil-field="nomor_sip"]');
            const telepon = formProfilProfesi.querySelector('[data-profil-field="nomor_telepon_profesional"]');

            const validasi = () => {
                let valid = true;

                if (sip && sip.value.length > 50) {
                    setError(formProfilProfesi, 'nomor_sip', 'Nomor SIP maksimal 50 karakter.');
                    valid = false;
                } else {
                    setError(formProfilProfesi, 'nomor_sip', null);
                }

                if (telepon && telepon.value.length > 30) {
                    setError(formProfilProfesi, 'nomor_telepon_profesional', 'Telepon maksimal 30 karakter.');
                    valid = false;
                } else {
                    setError(formProfilProfesi, 'nomor_telepon_profesional', null);
                }

                return valid;
            };

            [sip, telepon].forEach((el) => el?.addEventListener('blur', validasi));

            formProfilProfesi.addEventListener('submit', (event) => {
                if (!validasi()) {
                    event.preventDefault();
                    gulirKeError(formProfilProfesi);
                }
            });
        }
    }

    /* ===================== Indikator kekuatan kata sandi (form akun petugas) ===================== */
    for (const formSandi of document.querySelectorAll('[data-sandi-form]')) {
        const inputSandi = formSandi.querySelector('[data-sandi-input]');
        const bars = formSandi.querySelectorAll('[data-sandi-bar]');
        const info = formSandi.querySelector('[data-sandi-info]');
        if (!inputSandi || !bars.length) continue;

        const renderKekuatan = () => {
            const nilai = inputSandi.value;
            let skor = 0;
            if (nilai.length >= 8) skor++;
            if (nilai.length >= 12) skor++;
            if (/[A-Z]/.test(nilai) && /[a-z]/.test(nilai)) skor++;
            if (/\d/.test(nilai)) skor++;
            if (/[^A-Za-z0-9]/.test(nilai)) skor++;
            skor = Math.min(4, skor);

            const warna = skor <= 1 ? 'bg-rose-500' : skor === 2 ? 'bg-amber-500' : skor === 3 ? 'bg-sky-500' : 'bg-emerald-500';
            bars.forEach((bar, index) => {
                bar.classList.remove('bg-rose-500', 'bg-amber-500', 'bg-sky-500', 'bg-emerald-500', 'bg-slate-200');
                bar.classList.add(index < skor ? warna : 'bg-slate-200');
            });

            if (info) {
                info.textContent = skor === 0 ? '' : skor <= 1 ? 'Lemah' : skor === 2 ? 'Cukup' : skor === 3 ? 'Kuat' : 'Sangat kuat';
            }
        };

        inputSandi.addEventListener('input', renderKekuatan);
        renderKekuatan();
    }

    /* ===================== Salin nomor rekam medis ===================== */
    document.querySelectorAll('[data-salin]').forEach((tombol) => {
        const ikonSalin = tombol.querySelector('[data-ikon-salin]');
        const ikonTersalin = tombol.querySelector('[data-ikon-tersalin]');

        tombol.addEventListener('click', async () => {
            const teks = tombol.dataset.salin ?? '';
            if (!teks) return;

            try {
                await navigator.clipboard.writeText(teks);
            } catch {
                const bantu = document.createElement('textarea');
                bantu.value = teks;
                bantu.setAttribute('readonly', '');
                bantu.style.position = 'fixed';
                bantu.style.opacity = '0';
                document.body.appendChild(bantu);
                bantu.select();
                document.execCommand('copy');
                bantu.remove();
            }

            ikonSalin?.classList.add('hidden');
            ikonTersalin?.classList.remove('hidden');
            window.setTimeout(() => {
                ikonSalin?.classList.remove('hidden');
                ikonTersalin?.classList.add('hidden');
            }, 1400);
        });
    });

    /* ===================== Slide-over drawer detail catatan aktivitas ===================== */
    const akarAudit = document.querySelector('[data-audit-root]');
    if (akarAudit) {
        for (const sisa of document.querySelectorAll('[data-audit-drawer-portal]')) {
            sisa.remove();
        }

        const drawer = akarAudit.querySelector('[data-audit-drawer]');
        if (drawer) {
            drawer.setAttribute('data-audit-drawer-portal', '1');
            document.body.appendChild(drawer);

            let pemicuTerakhir = null;
            let timerTutup = null;
            let kunciScrollSebelumnya = false;

            const isiDrawer = (info) => {
                const badgeJenis = drawer.querySelector('[data-drawer-jenis]');
                if (badgeJenis) {
                    badgeJenis.className = `inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset ${info.jenis_kelas ?? 'bg-slate-100 text-slate-600 ring-slate-200'}`;
                    badgeJenis.innerHTML = `<span class="size-1.5 shrink-0 rounded-full ${escapeHtml(info.jenis_titik ?? 'bg-slate-400')}"></span><span>${escapeHtml(info.jenis_label ?? '-')}</span>`;
                }

                const modul = drawer.querySelector('[data-drawer-modul]');
                if (modul) {
                    modul.innerHTML = `<i data-lucide="${escapeHtml(info.entitas_ikon ?? 'activity')}" class="size-3.5 text-teal-600"></i><span>${escapeHtml(info.entitas_label ?? '-')}</span>`;
                }

                const elId = drawer.querySelector('[data-drawer-id]');
                if (elId) elId.textContent = `#${info.id_log ?? '-'}`;

                const kalimat = drawer.querySelector('[data-drawer-kalimat]');
                if (kalimat) kalimat.textContent = info.kalimat ?? '-';

                const wrapAlasan = drawer.querySelector('[data-drawer-alasan-wrap]');
                const teksAlasan = drawer.querySelector('[data-drawer-alasan]');
                if (wrapAlasan && teksAlasan) {
                    if (info.alasan) {
                        teksAlasan.textContent = ` ${info.alasan}`;
                        wrapAlasan.classList.remove('hidden');
                    } else {
                        wrapAlasan.classList.add('hidden');
                    }
                }

                const avatar = drawer.querySelector('[data-drawer-avatar]');
                if (avatar) {
                    if (info.aktor_sistem) {
                        avatar.className = 'flex size-10 aspect-square shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 ring-1 ring-inset ring-slate-200';
                        avatar.innerHTML = '<i data-lucide="settings" class="size-4"></i>';
                    } else if (info.aktor_foto) {
                        avatar.className = 'relative inline-grid size-10 aspect-square shrink-0 place-items-center overflow-hidden rounded-full bg-teal-50 font-display text-[12px] font-bold text-teal-700 ring-1 ring-slate-200/80';

                        const img = document.createElement('img');
                        img.src = info.aktor_foto;
                        img.alt = `Foto profil ${info.aktor_nama ?? 'Pengguna'}`;
                        img.loading = 'lazy';
                        img.decoding = 'async';
                        img.className = 'aspect-square size-full bg-slate-100 object-cover object-center';

                        const cadangan = document.createElement('span');
                        cadangan.className = 'hidden select-none';
                        cadangan.setAttribute('aria-hidden', 'true');
                        cadangan.textContent = info.aktor_inisial ?? 'PT';

                        img.addEventListener('error', () => {
                            img.classList.add('hidden');
                            cadangan.classList.remove('hidden');
                            avatar.classList.replace('ring-slate-200/80', 'ring-teal-200/80');
                        }, { once: true });

                        avatar.replaceChildren(img, cadangan);
                    } else {
                        avatar.className = 'relative inline-grid size-10 aspect-square shrink-0 place-items-center overflow-hidden rounded-full bg-teal-50 font-display text-[12px] font-bold text-teal-700 ring-1 ring-teal-200/80';
                        avatar.textContent = info.aktor_inisial ?? 'PT';
                    }
                }

                const aktor = drawer.querySelector('[data-drawer-aktor]');
                if (aktor) aktor.textContent = info.aktor_nama ?? '-';

                const peran = drawer.querySelector('[data-drawer-peran]');
                if (peran) peran.textContent = info.aktor_peran ?? '-';

                const relatif = drawer.querySelector('[data-drawer-relatif]');
                if (relatif) relatif.textContent = info.waktu_relatif ?? '-';

                const waktu = drawer.querySelector('[data-drawer-waktu]');
                if (waktu) waktu.textContent = info.waktu_detail ?? '-';

                const wadahTarget = drawer.querySelector('[data-drawer-target]');
                if (wadahTarget) {
                    const kodeId = Number(info.id_data) > 0 ? `<span class="font-mono text-[11px] text-slate-400">#${Number(info.id_data)}</span>` : '';
                    if (info.tautan) {
                        wadahTarget.innerHTML = `
                            <div class="flex items-center justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <span class="truncate text-[13px] font-semibold text-slate-800">${escapeHtml(info.judul_data ?? '-')}</span>
                                        ${kodeId}
                                    </div>
                                    <p class="mt-0.5 text-[11px] text-slate-500">Data aktif dan dapat ditinjau langsung.</p>
                                </div>
                                <a href="${escapeHtml(info.tautan)}" data-drawer-navigasi class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-teal-solid px-3 py-2 text-[11.5px] font-semibold text-white shadow-sm transition-colors hover:bg-[#0a4a45]">
                                    <span>Buka Data</span>
                                    <i data-lucide="arrow-up-right" class="size-3.5"></i>
                                </a>
                            </div>`;
                    } else if (info.terhapus) {
                        wadahTarget.innerHTML = `
                            <div class="flex items-center gap-2.5 text-slate-600">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-rose-500">
                                    <i data-lucide="trash-2" class="size-4"></i>
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-[12.5px] font-semibold text-slate-700">${escapeHtml(info.judul_data ?? '-')}</p>
                                    <p class="text-[11px] text-slate-400">Entitas ini sudah dihapus sehingga halaman detailnya tidak lagi tersedia.</p>
                                </div>
                            </div>`;
                    } else {
                        wadahTarget.innerHTML = `
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[12.5px] font-semibold text-slate-700">${escapeHtml(info.judul_data ?? '-')}</span>
                                ${kodeId}
                            </div>`;
                    }
                }

                const diffList = Array.isArray(info.diff) ? info.diff : [];
                const hitungDiff = drawer.querySelector('[data-drawer-diff-count]');
                const wadahDiff = drawer.querySelector('[data-drawer-diff]');
                if (hitungDiff) {
                    hitungDiff.textContent = diffList.length > 0 ? `${diffList.length} kolom berubah` : 'Tanpa diff atribut';
                }
                if (wadahDiff) {
                    if (diffList.length > 0) {
                        wadahDiff.innerHTML = `
                            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                                <table class="w-full text-left text-[12px]">
                                    <thead>
                                        <tr class="border-b border-slate-100 bg-slate-50/80 text-[10px] font-bold uppercase tracking-[.05em] text-slate-400">
                                            <th class="w-[32%] px-3.5 py-2.5">Atribut</th>
                                            <th class="w-[34%] px-3.5 py-2.5">Sebelum</th>
                                            <th class="w-[34%] px-3.5 py-2.5">Sesudah</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        ${diffList.map((baris) => `
                                            <tr>
                                                <td class="px-3.5 py-2.5 align-top font-semibold text-slate-700">${escapeHtml(baris.label ?? '-')}</td>
                                                <td class="px-3.5 py-2.5 align-top">
                                                    <span class="inline-block break-words rounded-md bg-rose-50/90 px-2 py-0.5 text-[11.5px] font-medium text-rose-800 ring-1 ring-inset ring-rose-200/70">${escapeHtml(baris.sebelum ?? '-')}</span>
                                                </td>
                                                <td class="px-3.5 py-2.5 align-top">
                                                    <span class="inline-block break-words rounded-md bg-emerald-50/90 px-2 py-0.5 text-[11.5px] font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-200/70">${escapeHtml(baris.sesudah ?? '-')}</span>
                                                </td>
                                            </tr>`).join('')}
                                    </tbody>
                                </table>
                            </div>`;
                    } else {
                        wadahDiff.innerHTML = `
                            <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-3.5 text-[12px] text-slate-500">
                                Aktivitas ini merupakan pencatatan peristiwa tanpa perubahan nilai atribut sebelum/sesudah.
                            </div>`;
                    }
                }

                const metaList = Array.isArray(info.meta) ? info.meta : [];
                const wrapMeta = drawer.querySelector('[data-drawer-meta-wrap]');
                const wadahMeta = drawer.querySelector('[data-drawer-meta]');
                if (wrapMeta && wadahMeta) {
                    if (metaList.length > 0) {
                        wadahMeta.innerHTML = metaList.map((m) => `
                            <div class="flex items-start justify-between gap-4 py-2.5 text-[12px]">
                                <dt class="shrink-0 text-slate-500">${escapeHtml(m.label ?? '-')}</dt>
                                <dd class="min-w-0 text-right font-medium text-slate-700 break-words">${escapeHtml(m.nilai ?? '-')}</dd>
                            </div>`).join('');
                        wrapMeta.classList.remove('hidden');
                    } else {
                        wadahMeta.innerHTML = '';
                        wrapMeta.classList.add('hidden');
                    }
                }

                const metaId = drawer.querySelector('[data-drawer-meta-id]');
                if (metaId) metaId.textContent = `#${info.id_log ?? '-'}`;

                const ip = drawer.querySelector('[data-drawer-ip]');
                if (ip) ip.textContent = info.alamat_ip ?? 'Internal / Lokal';

                const perangkat = drawer.querySelector('[data-drawer-perangkat]');
                if (perangkat) perangkat.textContent = info.perangkat ?? 'Tidak tercatat';

                const ua = drawer.querySelector('[data-drawer-ua]');
                if (ua) {
                    ua.textContent = info.perangkat_mentah ?? '';
                    ua.classList.toggle('hidden', !info.perangkat_mentah);
                }

                window.renderLucide(drawer);
            };

            const bukaDrawer = (info, pemicu = null) => {
                if (!info) return;
                if (timerTutup) {
                    window.clearTimeout(timerTutup);
                    timerTutup = null;
                }

                pemicuTerakhir = pemicu;
                isiDrawer(info);

                if (drawer.classList.contains('hidden')) {
                    kunciScrollSebelumnya = document.body.classList.contains('overflow-hidden');
                    document.body.classList.add('overflow-hidden');
                }

                drawer.classList.remove('hidden');
                drawer.dataset.state = 'open';
                drawer.setAttribute('aria-hidden', 'false');

                const tombolTutup = drawer.querySelector('[data-audit-tutup]');
                tombolTutup?.focus({ preventScroll: true });
            };

            const tutupDrawer = (instan = false) => {
                if (drawer.classList.contains('hidden')) return;

                const selesaikan = () => {
                    drawer.classList.add('hidden');
                    delete drawer.dataset.state;
                    drawer.setAttribute('aria-hidden', 'true');
                    if (!kunciScrollSebelumnya) {
                        document.body.classList.remove('overflow-hidden');
                    }
                    if (!instan && pemicuTerakhir instanceof HTMLElement && pemicuTerakhir.isConnected) {
                        pemicuTerakhir.focus({ preventScroll: true });
                    }
                };

                if (instan || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    selesaikan();
                    return;
                }

                drawer.dataset.state = 'closing';
                timerTutup = window.setTimeout(() => {
                    timerTutup = null;
                    selesaikan();
                }, 175);
            };

            akarAudit.addEventListener('click', (event) => {
                if (event.target.closest('[data-stop-drawer]')) {
                    return;
                }

                const tombolDetail = event.target.closest('[data-audit-detail]');
                const baris = event.target.closest('[data-audit-row]');
                const sumber = tombolDetail ?? baris?.querySelector('[data-audit-detail]');

                if (!sumber) return;
                if (!tombolDetail && event.target.closest('a, button, input, select, label')) {
                    return;
                }

                try {
                    const data = JSON.parse(sumber.dataset.auditDetail ?? '{}');
                    bukaDrawer(data, sumber);
                } catch (kesalahan) {
                    console.error('Gagal mengurai detail catatan aktivitas:', kesalahan);
                }
            });

            drawer.addEventListener('click', (event) => {
                if (event.target.closest('[data-audit-tutup]') || event.target.matches('[data-audit-backdrop]')) {
                    tutupDrawer(false);
                    return;
                }

                if (event.target.closest('[data-drawer-navigasi]')) {
                    tutupDrawer(true);
                }
            });

            const padaKeydown = (event) => {
                if (event.key !== 'Escape' || drawer.classList.contains('hidden') || drawer.dataset.state === 'closing') {
                    return;
                }
                event.preventDefault();
                event.stopImmediatePropagation();
                tutupDrawer(false);
            };

            document.addEventListener('keydown', padaKeydown, true);

            saatDibersihkan(() => {
                if (timerTutup) {
                    window.clearTimeout(timerTutup);
                }
                tutupDrawer(true);
                document.removeEventListener('keydown', padaKeydown, true);
                drawer.remove();
            });
        }
    }

    /* ===================== Widget tim praktik: polling presence ===================== */
    const timPraktik = document.querySelector('[data-tim-praktik]');

    if (timPraktik) {
        const urlTim = timPraktik.dataset.timUrl;
        const daftarTim = timPraktik.querySelector('[data-tim-daftar]');
        const templatTim = timPraktik.querySelector('[data-tim-template]');
        const ringkasTim = timPraktik.querySelector('[data-tim-ringkas]');
        const kosongTim = timPraktik.querySelector('[data-tim-kosong]');
        const JEDA_POLLING_TIM = 18000;
        const DURASI_SOROT_TIM = 950;

        let timerTim = null;
        let sidikTim = '';
        let sedangMuatTim = false;

        const isiTeks = (akar, nama, nilai) => {
            const elemen = akar.querySelector(`[data-field="${nama}"]`);

            if (elemen) {
                elemen.textContent = nilai ?? '';
            }
        };

        const aturAvatar = (item, petugas) => {
            const bingkai = item.querySelector('[data-field="avatar"]');
            const foto = item.querySelector('[data-field="foto"]');
            const inisial = item.querySelector('[data-field="inisial"]');

            if (!bingkai || !foto || !inisial) {
                return;
            }

            const url = petugas.avatar_url || '';

            const terapkanFallbackAvatar = () => {
                foto.removeAttribute('src');
                foto.alt = '';
                foto.classList.add('hidden');
                inisial.classList.remove('hidden');
            };

            if (bingkai.dataset.foto === url) {
                if (url && foto.complete && foto.naturalWidth === 0) {
                    terapkanFallbackAvatar();
                }

                return;
            }

            bingkai.dataset.foto = url;

            if (url) {
                foto.onerror = terapkanFallbackAvatar;
                foto.alt = petugas.nama ? `Foto ${petugas.nama}` : '';
                foto.src = url;
                foto.classList.remove('hidden');
                inisial.classList.add('hidden');

                if (foto.complete && foto.naturalWidth === 0) {
                    terapkanFallbackAvatar();
                }

                return;
            }

            terapkanFallbackAvatar();
        };

        const isiItem = (item, petugas) => {
            item.dataset.id = String(petugas.id);
            item.dataset.online = petugas.is_online ? '1' : '0';
            item.dataset.statusAktif = petugas.is_aktif ? '1' : '0';

            isiTeks(item, 'nama', petugas.nama);
            isiTeks(item, 'peran', petugas.peran);
            isiTeks(item, 'jam', petugas.jam_praktik);
            isiTeks(item, 'inisial', petugas.inisial);
            aturAvatar(item, petugas);

            const status = item.querySelector('[data-field="status"]');

            if (status) {
                status.dataset.online = petugas.is_online ? '1' : '0';
                status.dataset.statusAktif = petugas.is_aktif ? '1' : '0';
                status.setAttribute('title', petugas.status_judul ?? '');
                status.setAttribute('aria-label', petugas.status_judul ?? '');
            }

            isiTeks(item, 'status-teks', petugas.status_label);

            item.querySelector('[data-field="avatar"]')
                ?.classList.toggle('opacity-75', !petugas.is_online);
        };

        const renderTim = (data) => {
            if (!daftarTim || !templatTim) {
                return;
            }

            const anggota = Array.isArray(data?.anggota) ? data.anggota : [];
            const tersisa = new Map(
                Array.from(daftarTim.querySelectorAll('[data-tim-item]')).map((item) => [item.dataset.id, item]),
            );

            let jumlah = 0;

            for (const petugas of anggota) {
                const kunci = String(petugas.id);
                const lama = tersisa.get(kunci);
                const item = lama ?? templatTim.content.firstElementChild?.cloneNode(true);

                if (!item) {
                    continue;
                }

                const statusSebelumnya = lama ? item.dataset.online : null;
                isiItem(item, petugas);
                tersisa.delete(kunci);

                // appendChild memindahkan node yang sudah ada: urutan berubah tanpa render ulang,
                // sehingga posisi scroll dan fokus tidak hilang.
                daftarTim.appendChild(item);
                jumlah++;

                if (statusSebelumnya !== null && statusSebelumnya !== item.dataset.online) {
                    item.classList.remove('tim-item-berubah');
                    void item.offsetWidth;
                    item.classList.add('tim-item-berubah');
                    window.setTimeout(() => item.classList.remove('tim-item-berubah'), DURASI_SOROT_TIM);
                }
            }

            for (const sisa of tersisa.values()) {
                sisa.remove();
            }

            const adaIsi = jumlah > 0;
            daftarTim.classList.toggle('hidden', !adaIsi);
            kosongTim?.classList.toggle('hidden', adaIsi);

            if (ringkasTim) {
                ringkasTim.textContent = data?.ringkasan ?? '';
            }
        };

        const muatTim = async () => {
            if (sedangMuatTim || !urlTim) {
                return;
            }

            sedangMuatTim = true;

            try {
                const respons = await window.fetch(urlTim, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });

                if (!respons.ok) {
                    return;
                }

                const data = await respons.json();
                const sidik = JSON.stringify(
                    (data?.anggota ?? []).map((petugas) => [
                        petugas.id,
                        petugas.nama,
                        petugas.peran,
                        petugas.jam_praktik,
                        petugas.avatar_url,
                        petugas.is_online ? 1 : 0,
                        petugas.is_aktif ? 1 : 0,
                        petugas.status_label,
                    ]),
                );

                // Tidak ada perubahan → jangan sentuh DOM sama sekali (bebas flicker).
                if (sidik === sidikTim) {
                    return;
                }

                sidikTim = sidik;
                renderTim(data);
            } catch {
                // Biarkan data terakhir tetap tampil sampai polling berikutnya berhasil.
            } finally {
                sedangMuatTim = false;
            }
        };

        const aturPutaranTim = () => {
            if (document.visibilityState === 'visible') {
                muatTim();

                if (timerTim === null) {
                    timerTim = window.setInterval(muatTim, JEDA_POLLING_TIM);
                }

                return;
            }

            if (timerTim !== null) {
                window.clearInterval(timerTim);
                timerTim = null;
            }
        };

        document.addEventListener('visibilitychange', aturPutaranTim);
        aturPutaranTim();

        saatDibersihkan(() => {
            document.removeEventListener('visibilitychange', aturPutaranTim);

            if (timerTim !== null) {
                window.clearInterval(timerTim);
                timerTim = null;
            }
        });
    }

    /* ===================== Searchable Combobox & Custom Date Picker global ===================== */
    window.sinkronCombobox = (scope = document) => inisialisasiCombobox(scope);
    window.sinkronDatepicker = (scope = document) => inisialisasiDatepicker(scope);
    window.tetapkanNilaiDatepicker = tetapkanNilaiDatepicker;
    inisialisasiCombobox(document);
    inisialisasiDatepicker(document);
}