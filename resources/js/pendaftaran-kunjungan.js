import { isoHariIni } from './datepicker';
import { escapeHtml } from './utilitas';

const URL_FONT_INTER_PENDAFTARAN = 'https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400..800&display=swap';

/**
 * Muat Google Fonts Inter secara idempoten saat masuk ke /kunjungan/buat via navigasi klien.
 */
function pastikanFontInterPendaftaran() {
    if (document.querySelector('link[data-kunjungan-font-inter]')) {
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
    link.href = URL_FONT_INTER_PENDAFTARAN;
    link.setAttribute('data-kunjungan-font-inter', '');
    document.head.appendChild(link);
}

/**
 * Normalisasi peta antrean aktif dari JSON agar selalu berupa object biasa { [id]: info }.
 *
 * @param {unknown} raw
 * @returns {Record<string, { kode_antrean: string, status: string, status_label: string, jumlah: number }>}
 */
function normalisasiPetaAntrean(raw) {
    if (!raw || Array.isArray(raw) || typeof raw !== 'object') {
        return {};
    }

    return raw;
}

/**
 * Sorot kecocokan kata kunci secara aman (escape HTML terlebih dahulu agar bebas XSS).
 *
 * @param {string} teks
 * @param {string} katakunci
 * @returns {string}
 */
function sorotTeks(teks, katakunci) {
    const nilai = String(teks ?? '');
    const q = katakunci.trim();
    if (!q || !nilai) {
        return escapeHtml(nilai);
    }

    const qLower = q.toLowerCase();
    const nilaiLower = nilai.toLowerCase();
    if (!nilaiLower.includes(qLower)) {
        return escapeHtml(nilai);
    }

    let hasil = '';
    let posisi = 0;
    let cocok = nilaiLower.indexOf(qLower, posisi);

    while (cocok !== -1) {
        if (cocok > posisi) {
            hasil += escapeHtml(nilai.slice(posisi, cocok));
        }

        const potongan = nilai.slice(cocok, cocok + q.length);
        hasil += `<mark class="pendaftaran-mark">${escapeHtml(potongan)}</mark>`;
        posisi = cocok + q.length;
        cocok = nilaiLower.indexOf(qLower, posisi);
    }

    if (posisi < nilai.length) {
        hasil += escapeHtml(nilai.slice(posisi));
    }

    return hasil;
}

/**
 * Cocokkan baris pasien dengan kata kunci berdasarkan nama, no. RM, telepon, dan NIK.
 *
 * @param {Record<string, any>} pasien
 * @param {string} katakunci
 * @returns {boolean}
 */
function cocokPasien(pasien, katakunci) {
    const q = katakunci.trim().toLowerCase();
    if (!q) {
        return true;
    }

    const bidang = [
        pasien.nama,
        pasien.nomor_rekam_medis,
        pasien.nomor_telepon,
        pasien.nomor_identitas,
    ];

    if (bidang.some((isi) => typeof isi === 'string' && isi.toLowerCase().includes(q))) {
        return true;
    }

    const digit = q.replace(/\D+/g, '');
    if (digit.length >= 2) {
        const teleponDigit = String(pasien.nomor_telepon ?? '').replace(/\D+/g, '');
        const nikDigit = String(pasien.nomor_identitas ?? '').replace(/\D+/g, '');

        return teleponDigit.includes(digit) || nikDigit.includes(digit);
    }

    return false;
}

/**
 * Inisialisasi antarmuka Master-Detail pada halaman /kunjungan/buat.
 *
 * @param {(fn: () => void) => void} saatDibersihkan
 */
export function inisialisasiPendaftaranKunjungan(saatDibersihkan) {
    const workspace = document.querySelector('[data-pendaftaran-workspace]');
    if (!workspace) {
        return;
    }

    pastikanFontInterPendaftaran();

    const dataEl = workspace.querySelector('[data-pendaftaran-data]');
    let payload = {};
    try {
        payload = dataEl ? JSON.parse(dataEl.textContent || '{}') : {};
    } catch {
        payload = {};
    }

    const inputCari = workspace.querySelector('[data-pasien-search]');
    const tombolClearCari = workspace.querySelector('[data-pasien-search-clear]');
    const badgeKbdCari = workspace.querySelector('[data-search-kbd]');
    const ikonCari = workspace.querySelector('[data-search-ikon]');
    const spinnerCari = workspace.querySelector('[data-search-loading]');
    const counterEl = workspace.querySelector('[data-pasien-counter]');
    const totalPasienEl = workspace.querySelector('[data-total-pasien]');
    const daftarEl = workspace.querySelector('[data-pasien-daftar]');

    const form = workspace.querySelector('[data-form-pendaftaran]');
    const inputPasienId = workspace.querySelector('[data-input-pasien-id]');
    const panelKosong = workspace.querySelector('[data-pasien-kosong]');
    const panelTerpilih = workspace.querySelector('[data-pasien-terpilih]');
    const tombolBatal = workspace.querySelector('[data-pasien-batal]');
    const panelDuplikat = workspace.querySelector('[data-pasien-duplikat]');
    const teksDuplikat = workspace.querySelector('[data-duplikat-teks]');

    const inputTanggal = workspace.querySelector('#tanggal_kunjungan');
    const estimasiKodeEl = workspace.querySelector('[data-estimasi-kode]');
    const estimasiTeksEl = workspace.querySelector('[data-estimasi-teks]');
    const inputKeluhan = workspace.querySelector('[data-keluhan-input]');
    const counterKeluhan = workspace.querySelector('[data-keluhan-counter]');
    const submitBtn = workspace.querySelector('[data-submit-pendaftaran]');
    const submitHint = workspace.querySelector('[data-submit-hint]');

    const pasienCariEl = workspace.querySelector('[data-pasien-cari]');
    const urlCari = payload.urlCari || pasienCariEl?.dataset.cariUrl || '/kunjungan/pendaftaran/pasien';
    const urlRingkasan = payload.urlRingkasan || pasienCariEl?.dataset.ringkasanUrl || '/kunjungan/pendaftaran/ringkasan-tanggal';
    const urlTambahPasien = payload.urlTambahPasien || pasienCariEl?.dataset.tambahUrl || '/pasien/buat';

    let pasienAwal = Array.isArray(payload.pasienAwal) ? payload.pasienAwal : [];
    let totalSemua = Number.isFinite(payload.totalSemua) ? Number(payload.totalSemua) : pasienAwal.length;
    let totalCocok = pasienAwal.length;
    const semuaTermuat = Boolean(payload.semuaTermuat);
    let ringkasanTanggal = payload.ringkasanTanggal && typeof payload.ringkasanTanggal === 'object'
        ? payload.ringkasanTanggal
        : { tanggal: isoHariIni(), tanggal_pendek: '', estimasi_kode: 'A-001', antrean_aktif: {} };

    let daftarTampil = pasienAwal.slice();
    let pasienDipilih = payload.pasienTerpilih ?? null;
    let terpilihId = pasienDipilih?.id ? String(pasienDipilih.id) : (inputPasienId?.value || '');
    let indeksSorot = -1;
    let sedangMemuatCari = false;
    let timerCari = null;
    let ctrlCari = null;
    let ctrlTanggal = null;

    const petaPasien = new Map();
    const daftarkanKePeta = (daftar) => {
        for (const p of daftar) {
            if (p && p.id !== undefined) {
                petaPasien.set(String(p.id), p);
            }
        }
    };

    daftarkanKePeta(pasienAwal);
    if (pasienDipilih) {
        petaPasien.set(String(pasienDipilih.id), pasienDipilih);
    }

    const ambilAntreanAktif = (pasien) => {
        if (!pasien) {
            return null;
        }

        const map = normalisasiPetaAntrean(ringkasanTanggal?.antrean_aktif);
        if (Object.prototype.hasOwnProperty.call(map, String(pasien.id))) {
            return map[String(pasien.id)];
        }

        // Ketika ringkasanTanggal baru dimuat dari server untuk suatu tanggal,
        // peta antrean_aktif menjadi sumber kebenaran penuh tanggal tersebut.
        if (ringkasanTanggal?.antrean_aktif !== undefined) {
            return null;
        }

        return pasien.antrean_aktif ?? null;
    };

    const perbaruiKontrolCari = () => {
        const q = inputCari?.value ?? '';
        const adaIsi = q.length > 0;

        if (badgeKbdCari) {
            badgeKbdCari.classList.toggle('hidden', adaIsi);
        }

        if (tombolClearCari) {
            tombolClearCari.classList.toggle('hidden', !adaIsi);
            tombolClearCari.classList.toggle('flex', adaIsi);
        }

        if (ikonCari && spinnerCari) {
            ikonCari.classList.toggle('hidden', sedangMemuatCari);
            ikonCari.classList.toggle('flex', !sedangMemuatCari);
            spinnerCari.classList.toggle('hidden', !sedangMemuatCari);
            spinnerCari.classList.toggle('flex', sedangMemuatCari);
        }
    };

    const perbaruiCounter = () => {
        if (totalPasienEl) {
            totalPasienEl.textContent = String(totalSemua);
        }

        if (!counterEl) {
            return;
        }

        const q = inputCari?.value.trim() ?? '';
        if (q !== '' && totalCocok > daftarTampil.length) {
            counterEl.textContent = `${daftarTampil.length} dari ${totalCocok} cocok`;
            return;
        }

        counterEl.textContent = `${daftarTampil.length} dari ${totalSemua}`;
    };

    const segarkanTombolSubmit = () => {
        const valid = Boolean(terpilihId && inputPasienId?.value);
        if (submitBtn) {
            submitBtn.disabled = !valid || form?.dataset.submitting === '1';
            submitBtn.setAttribute('title', valid ? '' : 'Pilih pasien terlebih dahulu');
        }
        if (submitHint) {
            submitHint.classList.toggle('hidden', valid);
        }
    };

    const segarkanAlertDuplikat = (pasien) => {
        if (!panelDuplikat || !teksDuplikat) {
            return;
        }

        const aktif = ambilAntreanAktif(pasien);
        if (!aktif) {
            panelDuplikat.classList.add('hidden');
            panelDuplikat.classList.remove('flex');
            teksDuplikat.textContent = '';
            return;
        }

        const tglPendek = ringkasanTanggal?.tanggal_pendek || ringkasanTanggal?.tanggal || 'tanggal ini';
        teksDuplikat.innerHTML = `Pasien ini sudah memiliki antrean aktif <strong class="font-semibold tabular-nums">${escapeHtml(aktif.kode_antrean)}</strong> (${escapeHtml(aktif.status_label)}) pada ${escapeHtml(tglPendek)}.`;
        panelDuplikat.classList.remove('hidden');
        panelDuplikat.classList.add('flex');
    };

    const isiPreview = (pasien, animasikan = true) => {
        if (!panelTerpilih || !panelKosong) {
            return;
        }

        if (!pasien) {
            panelTerpilih.classList.add('hidden');
            panelTerpilih.classList.remove('pendaftaran-preview-in');
            panelKosong.classList.remove('hidden');
            panelKosong.classList.add('flex');
            tombolBatal?.classList.add('hidden');
            tombolBatal?.classList.remove('inline-flex');
            segarkanAlertDuplikat(null);
            return;
        }

        panelTerpilih.querySelector('[data-inisial]').textContent = pasien.inisial || 'PS';
        panelTerpilih.querySelector('[data-nama]').textContent = pasien.nama || '—';
        panelTerpilih.querySelector('[data-rm]').textContent = pasien.nomor_rekam_medis || '—';
        panelTerpilih.querySelector('[data-jk]').textContent = pasien.jenis_kelamin || '—';
        panelTerpilih.querySelector('[data-usia]').textContent = pasien.usia !== null && pasien.usia !== undefined ? `${pasien.usia} th` : 'Usia —';
        panelTerpilih.querySelector('[data-lahir]').textContent = pasien.tanggal_lahir || '—';
        panelTerpilih.querySelector('[data-telepon]').textContent = pasien.nomor_telepon || '—';
        panelTerpilih.querySelector('[data-nik]').textContent = pasien.nomor_identitas || '—';
        panelTerpilih.querySelector('[data-kunjungan-terakhir]').textContent = pasien.kunjungan_terakhir || 'Kunjungan pertama';
        panelTerpilih.querySelector('[data-alamat]').textContent = pasien.alamat || '—';

        segarkanAlertDuplikat(pasien);

        panelKosong.classList.add('hidden');
        panelKosong.classList.remove('flex');
        panelTerpilih.classList.remove('hidden');
        tombolBatal?.classList.remove('hidden');
        tombolBatal?.classList.add('inline-flex');

        if (animasikan) {
            panelTerpilih.classList.remove('pendaftaran-preview-in');
            window.requestAnimationFrame(() => {
                if (panelTerpilih.isConnected && !panelTerpilih.classList.contains('hidden')) {
                    panelTerpilih.classList.add('pendaftaran-preview-in');
                }
            });
        }
    };

    const renderDaftar = () => {
        if (!daftarEl) {
            return;
        }

        const q = inputCari?.value.trim() ?? '';
        const tglTerpilih = inputTanggal?.value || ringkasanTanggal?.tanggal || isoHariIni();
        const labelAktif = tglTerpilih === isoHariIni() ? 'Sudah terdaftar hari ini' : 'Sudah terdaftar';

        perbaruiCounter();

        if (daftarTampil.length === 0) {
            if (q !== '') {
                daftarEl.innerHTML = `
                    <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
                        <span class="flex size-12 items-center justify-center rounded-xl border border-slate-200/80 bg-slate-50 text-slate-400">
                            <i data-lucide="search-x" class="size-5"></i>
                        </span>
                        <p class="mt-3.5 max-w-md break-words text-[13.5px] font-semibold leading-snug text-slate-800">Tidak ditemukan pasien untuk <span class="text-teal-800">“${escapeHtml(q)}”</span></p>
                        <p class="mt-1.5 max-w-sm text-[12px] leading-5 text-slate-500">Periksa kembali ejaan nama, nomor rekam medis, telepon, atau NIK.</p>
                        <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                            <button type="button" data-reset-cari class="inline-flex h-8.5 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 text-[12px] font-medium text-slate-700 shadow-2xs transition hover:border-teal-300 hover:bg-teal-50/40 hover:text-teal-900">
                                <i data-lucide="x" class="size-3.5"></i>Reset pencarian
                            </button>
                            <a href="${escapeHtml(urlTambahPasien)}" class="inline-flex h-8.5 items-center gap-1.5 rounded-lg bg-teal-solid px-3.5 text-[12px] font-semibold text-white transition-colors hover:bg-teal-deep">
                                <i data-lucide="user-plus" class="size-3.5"></i>Daftarkan pasien baru
                            </a>
                        </div>
                    </div>`;
            } else {
                daftarEl.innerHTML = `
                    <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                        <span class="flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                            <i data-lucide="users" class="size-6"></i>
                        </span>
                        <p class="mt-3.5 text-[13.5px] font-semibold text-slate-700">Belum ada pasien terdaftar</p>
                        <p class="mt-1 max-w-[32ch] text-[12px] leading-5 text-slate-500">Tambahkan data pasien baru terlebih dahulu sebelum mendaftarkan kunjungan.</p>
                        <a href="${escapeHtml(urlTambahPasien)}" class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-teal-solid px-3.5 py-2 text-[12px] font-semibold text-white transition-colors hover:bg-teal-deep">
                            <i data-lucide="user-plus" class="size-3.5"></i>Daftarkan pasien baru
                        </a>
                    </div>`;
            }

            window.renderLucide?.(daftarEl);
            return;
        }

        daftarEl.innerHTML = daftarTampil.map((p, idx) => {
            const dipilih = String(p.id) === terpilihId;
            const disorot = idx === indeksSorot;
            const aktif = ambilAntreanAktif(p);
            const kelasRow = dipilih
                ? 'border-l-teal-solid bg-teal-50/70'
                : (disorot ? 'border-l-slate-300 bg-slate-100/80' : 'border-l-transparent hover:bg-slate-50/80');

            return `
                <button type="button"
                    role="option"
                    data-pilih-pasien="${p.id}"
                    aria-selected="${dipilih ? 'true' : 'false'}"
                    class="group flex w-full items-center justify-between gap-3 border-l-[3px] px-5 py-3.5 text-left transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-teal-500 ${kelasRow}">
                    <span class="flex min-w-0 items-center gap-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full text-[11.5px] font-bold tracking-tight tabular-nums ${dipilih ? 'bg-teal-solid text-white' : 'bg-teal-soft text-teal-800'}">
                            ${escapeHtml(p.inisial || 'PS')}
                        </span>
                        <span class="min-w-0">
                            <span class="flex flex-wrap items-center gap-1.5">
                                <span class="truncate text-[13.5px] font-semibold text-slate-900">${sorotTeks(p.nama, q)}</span>
                                ${aktif ? `<span class="inline-flex shrink-0 items-center rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800 ring-1 ring-inset ring-amber-200/80">${escapeHtml(labelAktif)} · ${escapeHtml(aktif.kode_antrean)}</span>` : ''}
                            </span>
                            <span class="mt-0.5 block text-[11.5px] font-medium text-slate-500 tabular-nums">
                                ${sorotTeks(p.nomor_rekam_medis, q)}
                            </span>
                        </span>
                    </span>
                    <span class="flex shrink-0 items-center gap-2.5">
                        <span class="text-[12.5px] font-medium text-slate-600 tabular-nums">
                            ${p.nomor_telepon ? sorotTeks(p.nomor_telepon, q) : '—'}
                        </span>
                        ${dipilih
                            ? '<span class="flex size-5 items-center justify-center rounded-full bg-teal-solid text-white"><i data-lucide="check" class="size-3"></i></span>'
                            : '<i data-lucide="chevron-right" class="size-4 text-slate-400 transition-transform group-hover:translate-x-0.5 group-hover:text-teal-700"></i>'}
                    </span>
                </button>`;
        }).join('');

        window.renderLucide?.(daftarEl);

        if (indeksSorot >= 0) {
            const itemAktif = daftarEl.querySelectorAll('[data-pilih-pasien]')[indeksSorot];
            itemAktif?.scrollIntoView({ block: 'nearest' });
        }
    };

    const pilihPasien = (pasien) => {
        if (!pasien) {
            terpilihId = '';
            pasienDipilih = null;
            if (inputPasienId) {
                inputPasienId.value = '';
            }
            isiPreview(null, false);
            segarkanTombolSubmit();
            renderDaftar();
            return;
        }

        const idBaru = String(pasien.id);
        const berubah = idBaru !== terpilihId;
        terpilihId = idBaru;
        pasienDipilih = pasien;
        petaPasien.set(idBaru, pasien);

        if (inputPasienId) {
            inputPasienId.value = idBaru;
        }

        isiPreview(pasien, berubah);
        segarkanTombolSubmit();
        renderDaftar();
    };

    const jalankanPencarian = (qRaw) => {
        const q = qRaw.trim();
        indeksSorot = -1;

        window.clearTimeout(timerCari);
        ctrlCari?.abort();

        if (semuaTermuat) {
            daftarTampil = q === '' ? pasienAwal.slice() : pasienAwal.filter((p) => cocokPasien(p, q));
            totalCocok = daftarTampil.length;
            sedangMemuatCari = false;
            perbaruiKontrolCari();
            renderDaftar();
            return;
        }

        // Saat data > 200: saring langsung cache lokal sembari menunggu respons server agar 0ms terasa responsif.
        daftarTampil = q === '' ? pasienAwal.slice() : pasienAwal.filter((p) => cocokPasien(p, q));
        totalCocok = q === '' ? totalSemua : daftarTampil.length;
        sedangMemuatCari = true;
        perbaruiKontrolCari();
        renderDaftar();

        timerCari = window.setTimeout(async () => {
            ctrlCari = new AbortController();
            try {
                const tanggal = inputTanggal?.value || ringkasanTanggal?.tanggal || isoHariIni();
                const { data } = await window.axios.get(urlCari, {
                    params: { q, tanggal },
                    signal: ctrlCari.signal,
                });

                const hasil = Array.isArray(data?.hasil) ? data.hasil : [];
                daftarkanKePeta(hasil);
                if (q === '') {
                    pasienAwal = hasil;
                }

                daftarTampil = hasil;
                totalSemua = Number.isFinite(data?.total_semua) ? Number(data.total_semua) : totalSemua;
                totalCocok = Number.isFinite(data?.total_cocok) ? Number(data.total_cocok) : hasil.length;
                renderDaftar();
            } catch (kesalahan) {
                if (kesalahan?.name === 'CanceledError' || kesalahan?.code === 'ERR_CANCELED') {
                    return;
                }
            } finally {
                sedangMemuatCari = false;
                perbaruiKontrolCari();
            }
        }, 160);
    };

    const resetPencarian = (fokus = true) => {
        if (inputCari) {
            inputCari.value = '';
            if (fokus) {
                inputCari.focus();
            }
        }
        jalankanPencarian('');
    };

    const segarkanEstimasiTanggal = async (tanggalIso) => {
        if (!tanggalIso) {
            return;
        }

        ctrlTanggal?.abort();
        ctrlTanggal = new AbortController();

        if (estimasiKodeEl) {
            estimasiKodeEl.classList.add('opacity-60');
        }

        try {
            const { data } = await window.axios.get(urlRingkasan, {
                params: { tanggal: tanggalIso },
                signal: ctrlTanggal.signal,
            });

            if (data && typeof data === 'object') {
                ringkasanTanggal = data;
                const mapAktif = normalisasiPetaAntrean(data.antrean_aktif);

                pasienAwal = pasienAwal.map((p) => ({
                    ...p,
                    antrean_aktif: mapAktif[String(p.id)] ?? null,
                }));
                daftarTampil = daftarTampil.map((p) => ({
                    ...p,
                    antrean_aktif: mapAktif[String(p.id)] ?? null,
                }));

                if (pasienDipilih) {
                    pasienDipilih = {
                        ...pasienDipilih,
                        antrean_aktif: mapAktif[String(pasienDipilih.id)] ?? null,
                    };
                }

                if (estimasiKodeEl && data.estimasi_kode) {
                    estimasiKodeEl.textContent = data.estimasi_kode;
                }

                if (estimasiTeksEl && data.estimasi_kode && data.tanggal_pendek) {
                    estimasiTeksEl.innerHTML = `Estimasi nomor berikutnya untuk <strong class="font-semibold text-amber-950">${escapeHtml(data.tanggal_pendek)}</strong>: <strong class="font-semibold text-amber-950 tabular-nums">${escapeHtml(data.estimasi_kode)}</strong>. Nomor final dikunci otomatis saat pendaftaran disimpan.`;
                }

                segarkanAlertDuplikat(pasienDipilih);
                renderDaftar();
            }
        } catch (kesalahan) {
            if (kesalahan?.name === 'CanceledError' || kesalahan?.code === 'ERR_CANCELED') {
                return;
            }
        } finally {
            estimasiKodeEl?.classList.remove('opacity-60');
        }
    };

    const segarkanCounterKeluhan = () => {
        if (!inputKeluhan || !counterKeluhan) {
            return;
        }

        const panjang = inputKeluhan.value.length;
        counterKeluhan.textContent = `${panjang.toLocaleString('id-ID')} / 1.000`;
        counterKeluhan.classList.toggle('text-rose-600', panjang >= 1000);
        counterKeluhan.classList.toggle('text-amber-600', panjang >= 900 && panjang < 1000);
        counterKeluhan.classList.toggle('text-slate-400', panjang < 900);
    };

    daftarEl?.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        if (!target) {
            return;
        }

        if (target.closest('[data-reset-cari]')) {
            resetPencarian(true);
            return;
        }

        const btnPasien = target.closest('[data-pilih-pasien]');
        if (!btnPasien) {
            return;
        }

        const id = btnPasien.getAttribute('data-pilih-pasien');
        const pasien = id ? petaPasien.get(String(id)) : null;
        if (pasien) {
            indeksSorot = -1;
            pilihPasien(pasien);
        }
    });

    inputCari?.addEventListener('input', () => {
        jalankanPencarian(inputCari.value);
    });

    inputCari?.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') {
            if (!daftarTampil.length) {
                return;
            }
            event.preventDefault();
            indeksSorot = indeksSorot < daftarTampil.length - 1 ? indeksSorot + 1 : 0;
            renderDaftar();
            return;
        }

        if (event.key === 'ArrowUp') {
            if (!daftarTampil.length) {
                return;
            }
            event.preventDefault();
            indeksSorot = indeksSorot > 0 ? indeksSorot - 1 : daftarTampil.length - 1;
            renderDaftar();
            return;
        }

        if (event.key === 'Enter') {
            event.preventDefault();
            if (indeksSorot >= 0 && daftarTampil[indeksSorot]) {
                const terpilih = daftarTampil[indeksSorot];
                indeksSorot = -1;
                pilihPasien(terpilih);
            } else if (daftarTampil.length === 1) {
                indeksSorot = -1;
                pilihPasien(daftarTampil[0]);
            }
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            if (inputCari.value !== '') {
                resetPencarian(true);
            } else {
                inputCari.blur();
            }
        }
    });

    tombolClearCari?.addEventListener('click', () => {
        resetPencarian(true);
    });

    tombolBatal?.addEventListener('click', () => {
        pilihPasien(null);
        inputCari?.focus();
    });

    inputTanggal?.addEventListener('change', () => {
        segarkanEstimasiTanggal(inputTanggal.value);
    });

    inputKeluhan?.addEventListener('input', segarkanCounterKeluhan);

    form?.addEventListener('submit', (event) => {
        if (!inputPasienId?.value) {
            event.preventDefault();
            submitHint?.classList.remove('hidden');
            inputCari?.focus();
            return;
        }

        if (form.dataset.submitting === '1') {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = '1';
        if (submitBtn) {
            submitBtn.disabled = true;
            const ikon = submitBtn.querySelector('[data-submit-ikon]');
            const teks = submitBtn.querySelector('[data-submit-teks]');
            if (ikon) {
                const baru = document.createElement('i');
                baru.setAttribute('data-lucide', 'refresh-cw');
                baru.setAttribute('data-submit-ikon', '');
                baru.className = 'size-4 shrink-0 animate-spin';
                ikon.replaceWith(baru);
            }
            if (teks) {
                teks.textContent = 'Mendaftarkan…';
            }
            window.renderLucide?.(submitBtn);
        }
    });

    perbaruiKontrolCari();
    segarkanCounterKeluhan();
    segarkanTombolSubmit();

    saatDibersihkan(() => {
        window.clearTimeout(timerCari);
        ctrlCari?.abort();
        ctrlTanggal?.abort();
    });
}
