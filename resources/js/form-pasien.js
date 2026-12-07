/**
 * Validasi real-time, normalisasi NIK/telepon, cek duplikat berbasis Fetch/AbortController,
 * dan pratinjau biodata untuk halaman Tambah & Edit Pasien (/pasien/buat & /pasien/{id}/edit).
 *
 * Dimuat secara kondisional (lazy-load) hanya saat [data-form-pasien] tersedia di halaman.
 */

const POLA_NIK = /^\d{16}$/;
const POLA_TELEPON = /^0\d{9,14}$/;
const POLA_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

/**
 * Normalisasi NIK: ambil digit saja maksimal 16 karakter.
 *
 * @param {string} nilai
 * @returns {string}
 */
export function normalisasiNik(nilai) {
    return String(nilai ?? '').replace(/\D+/g, '').slice(0, 16);
}

/**
 * Normalisasi nomor telepon Indonesia: hapus non-digit dan ubah awalan 62 menjadi 0.
 *
 * @param {string} nilai
 * @returns {string}
 */
export function normalisasiTelepon(nilai) {
    const digit = String(nilai ?? '').replace(/\D+/g, '');
    if (digit === '') {
        return '';
    }

    if (digit.startsWith('62')) {
        return `0${digit.slice(2)}`;
    }

    return digit;
}

/**
 * @param {string} nama
 * @returns {string}
 */
function buatInisial(nama) {
    const bagian = nama.trim().split(/\s+/).filter(Boolean).slice(0, 2);
    if (!bagian.length) {
        return 'PS';
    }

    return bagian.map((kata) => kata.charAt(0).toUpperCase()).join('');
}

/**
 * @param {string} nilaiTanggal
 * @returns {{ valid: boolean, teks: string }}
 */
function hitungUsia(nilaiTanggal) {
    if (!nilaiTanggal) {
        return { valid: true, teks: '' };
    }

    const lahir = new Date(`${nilaiTanggal}T00:00:00`);
    if (Number.isNaN(lahir.getTime())) {
        return { valid: false, teks: '' };
    }

    const hariIni = new Date();
    hariIni.setHours(0, 0, 0, 0);

    if (lahir > hariIni) {
        return { valid: false, teks: '' };
    }

    let tahun = hariIni.getFullYear() - lahir.getFullYear();
    let bulan = hariIni.getMonth() - lahir.getMonth();
    if (hariIni.getDate() < lahir.getDate()) {
        bulan -= 1;
    }
    if (bulan < 0) {
        tahun -= 1;
        bulan += 12;
    }

    if (tahun <= 0) {
        return { valid: true, teks: `${Math.max(0, bulan)} bulan` };
    }

    return { valid: true, teks: `${tahun} tahun` };
}

/**
 * Bangun elemen ikon Lucide secara aman tanpa innerHTML.
 *
 * @param {string} namaIkon
 * @param {string} kelas
 * @returns {HTMLElement}
 */
function buatIkon(namaIkon, kelas) {
    const ikon = document.createElement('i');
    ikon.setAttribute('data-lucide', namaIkon);
    ikon.className = kelas;

    return ikon;
}

/**
 * @param {(fn: () => void) => void} saatDibersihkan
 */
export function inisialisasiFormPasien(saatDibersihkan) {
    const form = document.querySelector('[data-form-pasien]');
    if (!(form instanceof HTMLFormElement) || form.dataset.formPasienSiap === '1') {
        return;
    }
    form.dataset.formPasienSiap = '1';

    const urlCekDuplikat = form.dataset.cekDuplikatUrl || '';
    const ignoreId = form.dataset.ignoreId || '';
    const teleponAwal = form.dataset.teleponAwal || '';

    const inputNama = form.querySelector('#nama_lengkap');
    const inputNik = form.querySelector('#nomor_identitas');
    const inputTglLahir = form.querySelector('#tanggal_lahir');
    const selectJk = form.querySelector('#jenis_kelamin');
    const inputTelepon = form.querySelector('#nomor_telepon');
    const inputEmail = form.querySelector('#alamat_email');
    const inputCatatan = form.querySelector('#catatan_administratif');

    const nikCounter = form.querySelector('[data-nik-counter]');
    const nikSpinner = form.querySelector('[data-nik-spinner]');
    const nikValidFeedback = form.querySelector('[data-nik-valid-feedback]');
    const bannerNik = form.querySelector('[data-nik-duplikat-banner]');

    const teleponSpinner = form.querySelector('[data-telepon-spinner]');
    const teleponNormalisasiHint = form.querySelector('[data-telepon-normalisasi-hint]');
    const bannerTelepon = form.querySelector('[data-telepon-duplikat-banner]');

    const usiaBadge = form.querySelector('[data-usia-badge]');
    const catatanCounter = form.querySelector('[data-catatan-counter]');
    const previewInisial = form.querySelector('[data-preview-inisial]');
    const previewNama = form.querySelector('[data-preview-nama]');
    const previewDemografi = form.querySelector('[data-preview-demografi]');
    const previewNik = form.querySelector('[data-preview-nik]');
    const previewTelepon = form.querySelector('[data-preview-telepon]');
    const alertBox = form.querySelector('[data-pasien-alert]');
    const alertPesan = form.querySelector('[data-pasien-alert-pesan]');
    const submitBtn = form.querySelector('[data-pasien-submit]');
    const submitGatePesan = form.querySelector('[data-submit-gate-pesan]');
    const submitInfoDefault = form.querySelector('[data-submit-info-default]');

    let nikDuplikatAktif = form.dataset.nikDuplikatAwal === '1';
    let nikTerverifikasiUnik = '';
    let nikTerakhirDicek = nikDuplikatAktif ? normalisasiNik(inputNik?.value ?? '') : '';
    let teleponDuplikatAktif = form.dataset.teleponDuplikatAwal === '1';
    let teleponTerakhirDicek = teleponDuplikatAktif ? normalisasiTelepon(inputTelepon?.value ?? '') : '';

    let timerNik = null;
    let ctrlNik = null;
    let seqNik = 0;

    let timerTelepon = null;
    let ctrlTelepon = null;
    let seqTelepon = 0;

    const aturAlert = (pesan) => {
        if (!alertBox || !alertPesan) {
            return;
        }
        alertPesan.textContent = pesan || '';
        alertBox.classList.toggle('hidden', !pesan);
        alertBox.classList.toggle('flex', Boolean(pesan));
    };

    const aturSpinner = (elemen, aktif, refTimer) => {
        if (refTimer.id !== null) {
            window.clearTimeout(refTimer.id);
            refTimer.id = null;
        }

        if (!elemen) {
            return;
        }

        if (!aktif) {
            elemen.classList.add('hidden');
            elemen.classList.remove('flex');
            return;
        }

        refTimer.id = window.setTimeout(() => {
            elemen.classList.remove('hidden');
            elemen.classList.add('flex');
        }, 150);
    };

    const timerRefNik = { id: null };
    const timerRefTelepon = { id: null };

    const ambilCheckboxKonfirmasi = () => form.querySelector('[data-konfirmasi-telepon]');

    const apakahKonfirmasiTeleponTercapai = () => {
        if (!teleponDuplikatAktif) {
            return true;
        }
        const cb = ambilCheckboxKonfirmasi();

        return cb instanceof HTMLInputElement && cb.checked;
    };

    const segarkanGerbangSubmit = () => {
        const perluKonfirmasiTelepon = teleponDuplikatAktif && !apakahKonfirmasiTeleponTercapai();
        const terkunci = nikDuplikatAktif || perluKonfirmasiTelepon;

        if (submitBtn instanceof HTMLButtonElement && form.dataset.simpanSedangProses !== '1') {
            submitBtn.disabled = terkunci;
        }

        if (submitGatePesan) {
            if (nikDuplikatAktif) {
                submitGatePesan.textContent = 'Perbaiki NIK yang duplikat sebelum menyimpan data pasien.';
                submitGatePesan.className = 'text-[11.5px] font-medium text-rose-700';
            } else if (perluKonfirmasiTelepon) {
                submitGatePesan.textContent = 'Centang konfirmasi nomor HP keluarga untuk melanjutkan.';
                submitGatePesan.className = 'text-[11.5px] font-medium text-amber-800';
            } else {
                submitGatePesan.textContent = '';
                submitGatePesan.className = 'hidden text-[11.5px] font-medium';
            }
        }

        submitInfoDefault?.classList.toggle('hidden', terkunci);
    };

    const aturCek = (kunci, valid, gagal = false) => {
        const baris = form.querySelector(`[data-cek-item="${kunci}"]`);
        if (!baris) {
            return;
        }
        const titik = baris.querySelector('[data-cek-titik]');
        if (valid) {
            baris.className = 'flex items-center gap-2 text-teal-700 font-medium';
            if (titik) titik.className = 'size-2 shrink-0 rounded-full bg-emerald-500';
        } else if (gagal) {
            baris.className = 'flex items-center gap-2 text-rose-600 font-medium';
            if (titik) titik.className = 'size-2 shrink-0 rounded-full bg-rose-500';
        } else {
            baris.className = 'flex items-center gap-2 text-slate-400';
            if (titik) titik.className = 'size-2 shrink-0 rounded-full bg-slate-300';
        }
    };

    const aturGayaInput = (inputEl, status) => {
        if (!inputEl) {
            return;
        }

        inputEl.classList.remove(
            'border-slate-200',
            'border-rose-400',
            'border-rose-500',
            'border-amber-400',
            'ring-2',
            'ring-rose-500/15',
            'ring-amber-500/15',
        );

        if (status === 'error') {
            inputEl.classList.add('border-rose-500', 'ring-2', 'ring-rose-500/15');
            inputEl.setAttribute('aria-invalid', 'true');
            return;
        }

        if (status === 'warning') {
            inputEl.classList.add('border-amber-400', 'ring-2', 'ring-amber-500/15');
            inputEl.setAttribute('aria-invalid', 'false');
            return;
        }

        inputEl.classList.add('border-slate-200');
        inputEl.setAttribute('aria-invalid', 'false');
    };

    const aturPesan = (kunci, pesan, inputEl, gaya = 'error') => {
        const el = form.querySelector(`[data-validasi-pesan="${kunci}"]`);
        if (el) {
            el.textContent = pesan || '';
            el.classList.toggle('hidden', !pesan);
        }
        if (inputEl) {
            aturGayaInput(inputEl, pesan ? gaya : 'normal');
        }
    };

    const tampilkanFeedbackNikUnik = (tampil) => {
        if (!nikValidFeedback) {
            return;
        }
        nikValidFeedback.classList.toggle('hidden', !tampil);
        nikValidFeedback.classList.toggle('flex', tampil);
    };

    /**
     * Render Banner Hard Block NIK memakai DOM API murni (anti-XSS, bebas double-escaping).
     *
     * @param {{ nama_lengkap: string, nomor_rekam_medis: string, url_kunjungan: string, url_detail: string } | null} pasien
     */
    const renderBannerNik = (pasien) => {
        if (!bannerNik) {
            return;
        }

        if (!pasien) {
            nikDuplikatAktif = false;
            bannerNik.classList.add('hidden');
            bannerNik.replaceChildren();
            segarkanGerbangSubmit();
            return;
        }

        nikDuplikatAktif = true;
        tampilkanFeedbackNikUnik(false);
        aturPesan('nomor_identitas', '', null);
        aturGayaInput(inputNik, 'error');

        const baris = document.createElement('div');
        baris.className = 'flex items-start gap-2.5';

        const lencana = document.createElement('span');
        lencana.className = 'mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-600';
        lencana.appendChild(buatIkon('shield-x', 'size-3.5'));

        const isi = document.createElement('div');
        isi.className = 'min-w-0 flex-1';

        const paragraf = document.createElement('p');
        paragraf.className = 'text-[12px] leading-5 text-rose-900';
        paragraf.appendChild(document.createTextNode('NIK ini sudah terdaftar atas nama '));

        const namaEl = document.createElement('strong');
        namaEl.className = 'font-semibold';
        namaEl.textContent = pasien.nama_lengkap;
        paragraf.appendChild(namaEl);

        paragraf.appendChild(document.createTextNode(' ('));
        const rmEl = document.createElement('span');
        rmEl.className = 'font-medium tabular-nums';
        rmEl.textContent = pasien.nomor_rekam_medis;
        paragraf.appendChild(rmEl);
        paragraf.appendChild(document.createTextNode('). Satu NIK hanya dapat dimiliki satu pasien.'));

        const aksi = document.createElement('div');
        aksi.className = 'mt-2.5 flex flex-wrap items-center gap-3';

        const linkKunjungan = document.createElement('a');
        linkKunjungan.href = pasien.url_kunjungan;
        linkKunjungan.className = 'inline-flex items-center gap-1 text-[12px] font-semibold text-teal-800 underline decoration-teal-300 underline-offset-2 transition-colors hover:text-teal-900';
        const labelKunjungan = document.createElement('span');
        labelKunjungan.textContent = 'Daftarkan kunjungan pasien ini';
        linkKunjungan.appendChild(labelKunjungan);
        linkKunjungan.appendChild(buatIkon('arrow-right', 'size-3.5'));
        aksi.appendChild(linkKunjungan);

        if (pasien.url_detail) {
            const linkProfil = document.createElement('a');
            linkProfil.href = pasien.url_detail;
            linkProfil.className = 'text-[11.5px] font-medium text-rose-700 transition-colors hover:text-rose-900 hover:underline';
            linkProfil.textContent = 'Lihat profil';
            aksi.appendChild(linkProfil);
        }

        isi.appendChild(paragraf);
        isi.appendChild(aksi);
        baris.appendChild(lencana);
        baris.appendChild(isi);

        bannerNik.replaceChildren(baris);
        bannerNik.classList.remove('hidden');
        window.renderLucide?.(bannerNik);
        segarkanGerbangSubmit();
    };

    /**
     * Render Banner Soft Warning No. Telepon + checkbox konfirmasi memakai DOM API murni.
     *
     * @param {{ total: number, daftar_pasien: Array<{ nama_lengkap: string, nomor_rekam_medis: string, url_kunjungan: string }> } | null} data
     */
    const renderBannerTelepon = (data) => {
        if (!bannerTelepon) {
            return;
        }

        if (!data || !Array.isArray(data.daftar_pasien) || data.daftar_pasien.length === 0) {
            teleponDuplikatAktif = false;
            bannerTelepon.classList.add('hidden');
            bannerTelepon.replaceChildren();
            aturPesan('konfirmasi_telepon_duplikat', '', null);
            if (!form.querySelector('[data-validasi-pesan="nomor_telepon"]')?.textContent) {
                aturGayaInput(inputTelepon, 'normal');
            }
            segarkanGerbangSubmit();
            return;
        }

        const sudahTercetak = Boolean(ambilCheckboxKonfirmasi()?.checked);
        const pertama = data.daftar_pasien[0];
        const sisaLainnya = Math.max(0, Number(data.total || data.daftar_pasien.length) - 1);

        teleponDuplikatAktif = true;
        aturGayaInput(inputTelepon, 'warning');

        const baris = document.createElement('div');
        baris.className = 'flex items-start gap-2.5';

        const lencana = document.createElement('span');
        lencana.className = 'mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700';
        lencana.appendChild(buatIkon('triangle-alert', 'size-3.5'));

        const isi = document.createElement('div');
        isi.className = 'min-w-0 flex-1';

        const paragraf = document.createElement('p');
        paragraf.className = 'text-[12px] leading-5 text-amber-950';
        paragraf.appendChild(document.createTextNode('Nomor ini sudah digunakan oleh '));

        const namaEl = document.createElement('strong');
        namaEl.className = 'font-semibold';
        namaEl.textContent = pertama.nama_lengkap;
        paragraf.appendChild(namaEl);

        paragraf.appendChild(document.createTextNode(' ('));
        const rmEl = document.createElement('span');
        rmEl.className = 'font-medium tabular-nums';
        rmEl.textContent = pertama.nomor_rekam_medis;
        paragraf.appendChild(rmEl);
        paragraf.appendChild(document.createTextNode(sisaLainnya > 0 ? `) dan ${sisaLainnya} pasien lainnya.` : ').'));

        const aksi = document.createElement('div');
        aksi.className = 'mt-2';

        const linkKunjungan = document.createElement('a');
        linkKunjungan.href = pertama.url_kunjungan;
        linkKunjungan.className = 'inline-flex items-center gap-1 text-[12px] font-semibold text-teal-800 underline decoration-teal-300 underline-offset-2 transition-colors hover:text-teal-900';
        const labelKunjungan = document.createElement('span');
        labelKunjungan.textContent = 'Daftarkan kunjungan pasien ini';
        linkKunjungan.appendChild(labelKunjungan);
        linkKunjungan.appendChild(buatIkon('arrow-right', 'size-3.5'));
        aksi.appendChild(linkKunjungan);

        const labelCb = document.createElement('label');
        labelCb.setAttribute('data-konfirmasi-telepon-box', '');
        labelCb.className = 'mt-2.5 flex cursor-pointer items-start gap-2.5 rounded-lg border border-amber-200/90 bg-white/85 px-3 py-2 text-[12px] font-medium text-slate-700 transition-colors hover:border-amber-300 hover:bg-white';

        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.name = 'konfirmasi_telepon_duplikat';
        checkbox.value = '1';
        checkbox.checked = sudahTercetak;
        checkbox.setAttribute('data-konfirmasi-telepon', '');
        checkbox.className = 'mt-0.5 size-4 rounded border-amber-300 text-teal-700 focus:ring-teal-600/30';

        const teksCb = document.createElement('span');
        teksCb.textContent = 'Pasien berbeda (menggunakan nomor HP keluarga yang sama)';

        labelCb.appendChild(checkbox);
        labelCb.appendChild(teksCb);

        isi.appendChild(paragraf);
        isi.appendChild(aksi);
        isi.appendChild(labelCb);
        baris.appendChild(lencana);
        baris.appendChild(isi);

        bannerTelepon.replaceChildren(baris);
        bannerTelepon.classList.remove('hidden');
        window.renderLucide?.(bannerTelepon);
        segarkanGerbangSubmit();
    };

    const validasiNama = (tampilError = false) => {
        const v = inputNama?.value.trim() ?? '';
        let pesan = '';
        if (v === '') {
            pesan = 'Nama lengkap pasien wajib diisi.';
        } else if (v.length < 3) {
            pesan = 'Nama lengkap minimal 3 karakter.';
        }
        if (tampilError || pesan === '') {
            aturPesan('nama_lengkap', pesan, inputNama);
        }

        return pesan === '';
    };

    const validasiNik = (tampilError = false) => {
        const v = normalisasiNik(inputNik?.value ?? '');
        let pesan = '';
        if (v !== '' && !POLA_NIK.test(v)) {
            pesan = 'NIK harus terdiri dari tepat 16 digit angka.';
        }
        if (nikDuplikatAktif) {
            aturGayaInput(inputNik, 'error');
            return false;
        }
        if (tampilError || pesan === '') {
            aturPesan('nomor_identitas', pesan, inputNik);
        }

        return pesan === '';
    };

    const validasiTanggal = (tampilError = false) => {
        const v = inputTglLahir?.value ?? '';
        const info = hitungUsia(v);
        const pesan = v !== '' && !info.valid ? 'Tanggal lahir tidak boleh melebihi hari ini.' : '';
        if (tampilError || pesan === '') {
            aturPesan('tanggal_lahir', pesan, inputTglLahir);
        }

        return pesan === '';
    };

    const validasiTelepon = (tampilError = false) => {
        const mentah = inputTelepon?.value.trim() ?? '';
        const bersih = normalisasiTelepon(mentah);
        let pesan = '';
        if (mentah !== '' && !POLA_TELEPON.test(bersih)) {
            pesan = 'Nomor telepon harus diawali angka 0 dan terdiri dari 10–15 digit angka.';
        }
        if (tampilError || pesan === '') {
            aturPesan('nomor_telepon', pesan, inputTelepon);
            if (!pesan && teleponDuplikatAktif) {
                aturGayaInput(inputTelepon, 'warning');
            }
        }

        return pesan === '';
    };

    const validasiEmail = (tampilError = false) => {
        const v = inputEmail?.value.trim() ?? '';
        let pesan = '';
        if (v !== '' && !POLA_EMAIL.test(v)) {
            pesan = 'Masukkan format alamat email yang valid (mis. nama@email.com).';
        }
        if (tampilError || pesan === '') {
            aturPesan('alamat_email', pesan, inputEmail);
        }

        return pesan === '';
    };

    const segarkanHintNormalisasiTelepon = () => {
        if (!teleponNormalisasiHint || !inputTelepon) {
            return;
        }

        const mentah = inputTelepon.value.trim();
        const bersih = normalisasiTelepon(mentah);
        const berbeda = mentah !== '' && bersih !== '' && mentah !== bersih && POLA_TELEPON.test(bersih);

        if (berbeda) {
            teleponNormalisasiHint.textContent = `Akan disimpan sebagai ${bersih}`;
            teleponNormalisasiHint.classList.remove('hidden');
        } else {
            teleponNormalisasiHint.textContent = '';
            teleponNormalisasiHint.classList.add('hidden');
        }
    };

    const segarkanPreview = () => {
        const nama = inputNama?.value.trim() ?? '';
        const nik = normalisasiNik(inputNik?.value ?? '');
        const tgl = inputTglLahir?.value ?? '';
        const jk = selectJk?.value ?? '';
        const teleponMentah = inputTelepon?.value.trim() ?? '';
        const teleponBersih = normalisasiTelepon(teleponMentah);
        const email = inputEmail?.value.trim() ?? '';
        const catatan = inputCatatan?.value ?? '';

        const usia = hitungUsia(tgl);
        const labelJk = jk === 'laki_laki' ? 'Laki-laki' : (jk === 'perempuan' ? 'Perempuan' : '');

        if (nikCounter) {
            if (nik === '') {
                nikCounter.textContent = '0/16 · Opsional';
                nikCounter.className = 'text-[10.5px] font-medium tabular-nums text-slate-400';
            } else {
                const cocok = POLA_NIK.test(nik);
                nikCounter.textContent = `${nik.length}/16`;
                if (nikDuplikatAktif) {
                    nikCounter.className = 'text-[10.5px] font-semibold tabular-nums text-rose-600';
                } else if (cocok) {
                    nikCounter.className = 'text-[10.5px] font-semibold tabular-nums text-teal-700';
                } else {
                    nikCounter.className = 'text-[10.5px] font-semibold tabular-nums text-slate-500';
                }
            }
        }

        if (usiaBadge) {
            if (usia.valid && usia.teks !== '') {
                usiaBadge.textContent = `Usia: ${usia.teks}`;
                usiaBadge.classList.remove('hidden');
            } else {
                usiaBadge.classList.add('hidden');
            }
        }

        if (catatanCounter) {
            catatanCounter.textContent = `${catatan.length} karakter`;
        }

        if (previewInisial) {
            previewInisial.textContent = buatInisial(nama);
        }
        if (previewNama) {
            previewNama.textContent = nama || 'Nama Pasien Belum Diisi';
        }
        if (previewDemografi) {
            const teks = [usia.valid ? usia.teks : '', labelJk].filter(Boolean).join(' · ');
            previewDemografi.textContent = teks || 'Usia & jenis kelamin belum diisi';
        }
        if (previewNik) {
            previewNik.textContent = nik || 'Belum diisi';
        }
        if (previewTelepon) {
            previewTelepon.textContent = teleponBersih || teleponMentah || 'Belum diisi';
        }

        const okNama = nama.length >= 3;
        const okNik = (nik === '' || POLA_NIK.test(nik)) && !nikDuplikatAktif;
        const okTelepon = teleponMentah === '' || POLA_TELEPON.test(teleponBersih);
        const okEmail = email === '' || POLA_EMAIL.test(email);

        aturCek('nama', okNama, nama !== '' && !okNama);
        aturCek('nik', okNik, (nik !== '' && !POLA_NIK.test(nik)) || nikDuplikatAktif);
        aturCek('kontak', okTelepon && okEmail, (teleponMentah !== '' && !okTelepon) || (email !== '' && !okEmail));
    };

    const cekDuplikatNik = async (nik) => {
        if (!urlCekDuplikat || !POLA_NIK.test(nik)) {
            return;
        }
        if (nik === nikTerakhirDicek && (nikDuplikatAktif || nikTerverifikasiUnik === nik)) {
            return;
        }

        const id = ++seqNik;
        ctrlNik?.abort();
        ctrlNik = new AbortController();
        nikTerakhirDicek = nik;
        aturSpinner(nikSpinner, true, timerRefNik);

        try {
            const params = new URLSearchParams({ nomor_identitas: nik });
            if (ignoreId !== '') {
                params.set('ignore_id', ignoreId);
            }

            const respons = await window.fetch(`${urlCekDuplikat}?${params.toString()}`, {
                signal: ctrlNik.signal,
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });

            if (id !== seqNik || !form.isConnected || !respons.ok) {
                return;
            }

            const data = await respons.json();
            if (id !== seqNik || !form.isConnected) {
                return;
            }

            if (data?.nik?.duplikat && data.nik.pasien) {
                nikTerverifikasiUnik = '';
                renderBannerNik(data.nik.pasien);
            } else {
                nikTerverifikasiUnik = nik;
                renderBannerNik(null);
                aturGayaInput(inputNik, 'normal');
                tampilkanFeedbackNikUnik(true);
            }

            segarkanPreview();
        } catch (kesalahan) {
            if (kesalahan?.name === 'AbortError') {
                return;
            }
            // Gagal jaringan tidak memblokir form; validasi backend tetap menjadi penentu akhir.
            nikTerakhirDicek = '';
        } finally {
            if (id === seqNik) {
                aturSpinner(nikSpinner, false, timerRefNik);
            }
        }
    };

    const cekDuplikatTelepon = async (telepon) => {
        if (!urlCekDuplikat || !POLA_TELEPON.test(telepon)) {
            return;
        }

        // Mode Edit: nomor sama persis dengan milik pasien sebelum diedit tidak perlu peringatan ulang.
        if (ignoreId !== '' && teleponAwal !== '' && telepon === teleponAwal) {
            renderBannerTelepon(null);
            return;
        }

        if (telepon === teleponTerakhirDicek) {
            return;
        }

        const id = ++seqTelepon;
        ctrlTelepon?.abort();
        ctrlTelepon = new AbortController();
        teleponTerakhirDicek = telepon;
        aturSpinner(teleponSpinner, true, timerRefTelepon);

        try {
            const params = new URLSearchParams({ nomor_telepon: telepon });
            if (ignoreId !== '') {
                params.set('ignore_id', ignoreId);
            }

            const respons = await window.fetch(`${urlCekDuplikat}?${params.toString()}`, {
                signal: ctrlTelepon.signal,
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });

            if (id !== seqTelepon || !form.isConnected || !respons.ok) {
                return;
            }

            const data = await respons.json();
            if (id !== seqTelepon || !form.isConnected) {
                return;
            }

            if (data?.telepon?.duplikat && Array.isArray(data.telepon.daftar_pasien) && data.telepon.daftar_pasien.length > 0) {
                renderBannerTelepon(data.telepon);
            } else {
                renderBannerTelepon(null);
            }
        } catch (kesalahan) {
            if (kesalahan?.name === 'AbortError') {
                return;
            }
            teleponTerakhirDicek = '';
        } finally {
            if (id === seqTelepon) {
                aturSpinner(teleponSpinner, false, timerRefTelepon);
            }
        }
    };

    const jadwalkanCekNik = (langsung = false) => {
        window.clearTimeout(timerNik);
        const nik = normalisasiNik(inputNik?.value ?? '');

        if (!POLA_NIK.test(nik)) {
            ctrlNik?.abort();
            aturSpinner(nikSpinner, false, timerRefNik);
            nikTerakhirDicek = '';
            nikTerverifikasiUnik = '';
            renderBannerNik(null);
            tampilkanFeedbackNikUnik(false);
            return;
        }

        if (langsung) {
            cekDuplikatNik(nik);
            return;
        }

        timerNik = window.setTimeout(() => cekDuplikatNik(nik), 250);
    };

    const jadwalkanCekTelepon = (langsung = false) => {
        window.clearTimeout(timerTelepon);
        const telepon = normalisasiTelepon(inputTelepon?.value ?? '');

        if (!POLA_TELEPON.test(telepon)) {
            ctrlTelepon?.abort();
            aturSpinner(teleponSpinner, false, timerRefTelepon);
            teleponTerakhirDicek = '';
            renderBannerTelepon(null);
            return;
        }

        if (ignoreId !== '' && teleponAwal !== '' && telepon === teleponAwal) {
            ctrlTelepon?.abort();
            aturSpinner(teleponSpinner, false, timerRefTelepon);
            teleponTerakhirDicek = telepon;
            renderBannerTelepon(null);
            return;
        }

        if (langsung) {
            cekDuplikatTelepon(telepon);
            return;
        }

        timerTelepon = window.setTimeout(() => cekDuplikatTelepon(telepon), 300);
    };

    /* ===================== Event Listeners ===================== */
    inputNama?.addEventListener('blur', () => validasiNama(true));
    inputNama?.addEventListener('input', () => {
        validasiNama(false);
        aturAlert('');
        segarkanPreview();
    });

    inputNik?.addEventListener('input', () => {
        const nilaiBersih = normalisasiNik(inputNik.value);
        if (inputNik.value !== nilaiBersih) {
            inputNik.value = nilaiBersih;
        }

        if (nilaiBersih !== nikTerakhirDicek) {
            nikTerverifikasiUnik = '';
            tampilkanFeedbackNikUnik(false);
            renderBannerNik(null);
        }

        validasiNik(false);
        aturAlert('');
        segarkanPreview();
        jadwalkanCekNik(false);
    });

    inputNik?.addEventListener('blur', () => {
        const nilaiBersih = normalisasiNik(inputNik.value);
        if (inputNik.value !== nilaiBersih) {
            inputNik.value = nilaiBersih;
        }
        validasiNik(true);
        segarkanPreview();
        jadwalkanCekNik(true);
    });

    inputTglLahir?.addEventListener('change', () => {
        validasiTanggal(true);
        aturAlert('');
        segarkanPreview();
    });
    selectJk?.addEventListener('change', segarkanPreview);

    inputTelepon?.addEventListener('input', () => {
        const bersih = normalisasiTelepon(inputTelepon.value);
        if (bersih !== teleponTerakhirDicek) {
            renderBannerTelepon(null);
        }

        segarkanHintNormalisasiTelepon();
        validasiTelepon(false);
        aturAlert('');
        segarkanPreview();
        jadwalkanCekTelepon(false);
    });

    inputTelepon?.addEventListener('blur', () => {
        const mentah = inputTelepon.value.trim();
        const bersih = normalisasiTelepon(mentah);
        if (mentah !== '' && bersih !== '' && mentah !== bersih && POLA_TELEPON.test(bersih)) {
            inputTelepon.value = bersih;
        }

        segarkanHintNormalisasiTelepon();
        validasiTelepon(true);
        segarkanPreview();
        jadwalkanCekTelepon(true);
    });

    bannerTelepon?.addEventListener('change', (event) => {
        if (!(event.target instanceof HTMLInputElement) || !event.target.matches('[data-konfirmasi-telepon]')) {
            return;
        }

        if (event.target.checked) {
            aturPesan('konfirmasi_telepon_duplikat', '', null);
        }
        aturAlert('');
        segarkanGerbangSubmit();
    });

    inputEmail?.addEventListener('blur', () => validasiEmail(true));
    inputEmail?.addEventListener('input', () => {
        validasiEmail(false);
        aturAlert('');
        segarkanPreview();
    });

    inputCatatan?.addEventListener('input', segarkanPreview);

    form.addEventListener('submit', (event) => {
        // Pastikan format akhir bersih sebelum submit.
        if (inputNik) {
            inputNik.value = normalisasiNik(inputNik.value);
        }
        if (inputTelepon && inputTelepon.value.trim() !== '') {
            const bersih = normalisasiTelepon(inputTelepon.value);
            if (POLA_TELEPON.test(bersih)) {
                inputTelepon.value = bersih;
            }
        }

        const cekNama = validasiNama(true);
        const cekNik = validasiNik(true);
        const cekTgl = validasiTanggal(true);
        const cekTelp = validasiTelepon(true);
        const cekEmail = validasiEmail(true);

        segarkanPreview();

        if (nikDuplikatAktif) {
            event.preventDefault();
            aturAlert('NIK yang dimasukkan sudah terdaftar pada pasien lain. Gunakan NIK berbeda atau daftarkan kunjungan untuk pasien tersebut.');
            inputNik?.focus();
            return;
        }

        if (teleponDuplikatAktif && !apakahKonfirmasiTeleponTercapai()) {
            event.preventDefault();
            const cb = ambilCheckboxKonfirmasi();
            const kotak = form.querySelector('[data-konfirmasi-telepon-box]');
            aturPesan('konfirmasi_telepon_duplikat', 'Centang konfirmasi nomor HP keluarga untuk melanjutkan.', null);
            kotak?.classList.remove('pasien-konfirmasi-sorot');
            window.requestAnimationFrame(() => kotak?.classList.add('pasien-konfirmasi-sorot'));
            cb?.focus();
            return;
        }

        if (!cekNama || !cekNik || !cekTgl || !cekTelp || !cekEmail) {
            event.preventDefault();
            aturAlert('Periksa kembali kolom yang ditandai merah sebelum menyimpan biodata pasien.');
            const sasaran = !cekNama
                ? inputNama
                : (!cekNik ? inputNik : (!cekTgl ? inputTglLahir : (!cekTelp ? inputTelepon : inputEmail)));
            sasaran?.focus();
            return;
        }

        aturAlert('');
    });

    form.addEventListener('pasien:validasi-duplikat', (event) => {
        const detail = event instanceof CustomEvent ? event.detail : null;
        if (!detail || typeof detail !== 'object') {
            return;
        }
        if (detail.nik_duplikat_pasien) {
            renderBannerNik(detail.nik_duplikat_pasien);
            segarkanPreview();
        }
        if (detail.peringatan_telepon_duplikat) {
            renderBannerTelepon(detail.peringatan_telepon_duplikat);
        }
    });

    segarkanHintNormalisasiTelepon();
    segarkanPreview();
    segarkanGerbangSubmit();

    saatDibersihkan(() => {
        window.clearTimeout(timerNik);
        window.clearTimeout(timerTelepon);
        aturSpinner(nikSpinner, false, timerRefNik);
        aturSpinner(teleponSpinner, false, timerRefTelepon);
        ctrlNik?.abort();
        ctrlTelepon?.abort();
    });
}
