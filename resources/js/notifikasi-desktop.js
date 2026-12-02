/**
 * Modul Notifikasi Desktop (Web Notifications API + Service Worker opsional).
 *
 * Melakukan polling ringan ke /notifikasi/terbaru, menyinkronkan badge angka
 * belum dibaca, mencegah ledakan notifikasi awal saat halaman dibuka, dan
 * mendeduplikasi notifikasi antar-tab menggunakan localStorage (UUID-safe).
 */

const INTERVAL_POLLING_MS = 12000;
const BATAS_SIMPAN_ID = 50;
const BATAS_POPUP_SEKALI = 3;

export function inisialisasiNotifikasiDesktop({ kontainer, onUnreadBerubah } = {}) {
    if (!kontainer) {
        return;
    }

    const idPengguna = kontainer.dataset.penggunaId || '0';
    const kunciState = `klinik_notif_desktop_state_u${idPengguna}`;
    const kunciSelalu = `klinik_notif_desktop_selalu_u${idPengguna}`;

    const kotakKontrol = kontainer.querySelector('[data-notif-desktop]');
    const panelDefault = kontainer.querySelector('[data-notif-desktop-state="default"]');
    const panelGranted = kontainer.querySelector('[data-notif-desktop-state="granted"]');
    const panelDenied = kontainer.querySelector('[data-notif-desktop-state="denied"]');
    const tombolAktifkan = kontainer.querySelector('[data-notif-desktop-aktifkan]');
    const tombolUji = kontainer.querySelector('[data-notif-desktop-uji]');
    const cekSelalu = kontainer.querySelector('[data-notif-desktop-selalu]');

    const dukungNotifikasi = typeof window !== 'undefined' && 'Notification' in window && window.isSecureContext !== false;
    let swRegistrasi = null;
    let sedangMemeriksa = false;

    const bacaState = () => {
        try {
            const mentah = window.localStorage.getItem(kunciState);
            if (!mentah) {
                return { initialized: false, last_notified_id: null, notified_ids: [] };
            }
            const data = JSON.parse(mentah);

            return {
                initialized: Boolean(data?.initialized),
                last_notified_id: typeof data?.last_notified_id === 'string' ? data.last_notified_id : null,
                notified_ids: Array.isArray(data?.notified_ids)
                    ? data.notified_ids.filter((id) => typeof id === 'string')
                    : [],
            };
        } catch {
            return { initialized: false, last_notified_id: null, notified_ids: [] };
        }
    };

    const tulisState = (state) => {
        try {
            window.localStorage.setItem(kunciState, JSON.stringify({
                initialized: Boolean(state.initialized),
                last_notified_id: state.last_notified_id ?? null,
                notified_ids: (state.notified_ids ?? []).slice(0, BATAS_SIMPAN_ID),
            }));
        } catch {
            /* mode privat / kuota penuh */
        }
    };

    const bacaSelaluTampil = () => {
        try {
            return window.localStorage.getItem(kunciSelalu) === '1';
        } catch {
            return false;
        }
    };

    const simpanSelaluTampil = (aktif) => {
        try {
            window.localStorage.setItem(kunciSelalu, aktif ? '1' : '0');
        } catch {
            /* abaikan */
        }
    };

    const bukaTautanNotifikasi = async (url, idNotifikasi) => {
        if (idNotifikasi && !String(idNotifikasi).startsWith('uji-')) {
            try {
                await window.axios.post(`/notifikasi/${encodeURIComponent(idNotifikasi)}/baca`);
            } catch {
                /* tetap lanjut arahkan ke halaman tujuan */
            }
        }

        try {
            const tujuan = new URL(url || '/notifikasi', window.location.origin);
            if (tujuan.origin === window.location.origin) {
                window.location.assign(tujuan.href);

                return;
            }
        } catch {
            /* fallback ke daftar notifikasi */
        }

        window.location.assign('/notifikasi');
    };

    const aturPanelStatus = (el, tampil, pakaiFlex) => {
        if (!el) {
            return;
        }
        el.classList.toggle('hidden', !tampil);
        if (pakaiFlex) {
            el.classList.toggle('flex', tampil);
        }
    };

    const perbaruiUiIzin = () => {
        if (!kotakKontrol) {
            return;
        }

        if (!dukungNotifikasi) {
            kotakKontrol.classList.add('hidden');

            return;
        }

        kotakKontrol.classList.remove('hidden');
        const izin = window.Notification.permission;

        aturPanelStatus(panelDefault, izin === 'default', true);
        aturPanelStatus(panelGranted, izin === 'granted', false);
        aturPanelStatus(panelDenied, izin === 'denied', true);

        if (cekSelalu) {
            cekSelalu.checked = bacaSelaluTampil();
        }
    };

    const daftarkanServiceWorker = async () => {
        if (!dukungNotifikasi || !('serviceWorker' in navigator)) {
            return null;
        }

        try {
            const reg = await navigator.serviceWorker.register('/sw.js');
            swRegistrasi = reg;

            return reg;
        } catch {
            return null;
        }
    };

    const tampilkanOsNotifikasi = async ({ id, title, message, url, tag }) => {
        if (!dukungNotifikasi || window.Notification.permission !== 'granted') {
            return false;
        }

        const opsi = {
            body: message || 'Ada pembaruan baru di sistem klinik.',
            icon: '/favicon.ico',
            badge: '/favicon.ico',
            tag: tag || `klinik-notif-${id}`,
            renotify: false,
            data: {
                id: id ?? null,
                url: url || '/notifikasi',
            },
        };

        try {
            const reg = swRegistrasi ?? (await navigator.serviceWorker?.getRegistration?.('/sw.js').catch(() => null));
            if (reg && typeof reg.showNotification === 'function') {
                await reg.showNotification(title || 'Notifikasi Klinik', opsi);

                return true;
            }
        } catch {
            /* lanjut fallback Notification langsung */
        }

        try {
            const notif = new window.Notification(title || 'Notifikasi Klinik', opsi);
            notif.onclick = (event) => {
                event?.preventDefault?.();
                window.focus();
                notif.close();
                bukaTautanNotifikasi(url, id);
            };

            return true;
        } catch {
            return false;
        }
    };

    const prosesPollingTerbaru = (data) => {
        const latest = Array.isArray(data?.latest) ? data.latest : [];
        const state = bacaState();

        if (!state.initialized) {
            const idsAwal = latest
                .map((item) => item?.id)
                .filter((id) => typeof id === 'string');

            tulisState({
                initialized: true,
                last_notified_id: idsAwal[0] ?? null,
                notified_ids: idsAwal,
            });

            return;
        }

        const baru = latest.filter((item) => typeof item?.id === 'string' && !state.notified_ids.includes(item.id));
        if (baru.length === 0) {
            return;
        }

        // Tulis lebih dulu ke localStorage agar tab lain tidak ikut memunculkan event yang sama.
        const daftarIdBaru = baru.map((item) => item.id);
        tulisState({
            initialized: true,
            last_notified_id: daftarIdBaru[0] ?? state.last_notified_id,
            notified_ids: [...daftarIdBaru, ...state.notified_ids],
        });

        if (!dukungNotifikasi || window.Notification.permission !== 'granted') {
            return;
        }

        const bolehTampil = document.hidden || !document.hasFocus() || bacaSelaluTampil();
        if (!bolehTampil) {
            return;
        }

        baru.slice(0, BATAS_POPUP_SEKALI)
            .reverse()
            .forEach((item) => {
                tampilkanOsNotifikasi({
                    id: item.id,
                    title: item.title,
                    message: item.message,
                    url: item.url,
                    tag: `klinik-notif-${item.id}`,
                });
            });
    };

    const periksaNotifikasiTerbaru = async () => {
        if (sedangMemeriksa || !window.axios) {
            return;
        }

        sedangMemeriksa = true;
        try {
            const { data } = await window.axios.get('/notifikasi/terbaru');
            if (typeof onUnreadBerubah === 'function' && typeof data?.unread_count === 'number') {
                onUnreadBerubah(data.unread_count);
            }
            prosesPollingTerbaru(data);
        } catch {
            /* kegagalan polling sementara diabaikan */
        } finally {
            sedangMemeriksa = false;
        }
    };

    tombolAktifkan?.addEventListener('click', async () => {
        if (!dukungNotifikasi) {
            return;
        }

        try {
            const hasil = await window.Notification.requestPermission();
            perbaruiUiIzin();

            if (hasil === 'granted') {
                await daftarkanServiceWorker();
                tampilkanOsNotifikasi({
                    id: `uji-aktif-${Date.now()}`,
                    title: 'Notifikasi Desktop Aktif',
                    message: 'Anda akan menerima pemberitahuan Windows saat ada pasien, antrean, resep, atau info stok baru.',
                    url: '/notifikasi',
                    tag: 'klinik-notif-uji-aktif',
                });
            }
        } catch {
            perbaruiUiIzin();
        }
    });

    tombolUji?.addEventListener('click', async () => {
        await daftarkanServiceWorker();
        tampilkanOsNotifikasi({
            id: `uji-${Date.now()}`,
            title: 'Uji Notifikasi Desktop',
            message: 'Praktik Dokter dr. Sumarwanto: pop-up notifikasi Windows berfungsi normal.',
            url: '/notifikasi',
            tag: `klinik-notif-uji-${Date.now()}`,
        });
    });

    cekSelalu?.addEventListener('change', () => {
        simpanSelaluTampil(Boolean(cekSelalu.checked));
    });

    if (dukungNotifikasi && 'serviceWorker' in navigator) {
        navigator.serviceWorker.addEventListener('message', (event) => {
            if (event?.data?.jenis === 'klinik:buka-notifikasi') {
                bukaTautanNotifikasi(event.data.url, event.data.id);
            }
        });

        if (window.Notification.permission === 'granted') {
            daftarkanServiceWorker();
        }
    }

    window.addEventListener('storage', (event) => {
        if (event.key === kunciSelalu && cekSelalu) {
            cekSelalu.checked = bacaSelaluTampil();
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            periksaNotifikasiTerbaru();
        }
    });

    perbaruiUiIzin();
    periksaNotifikasiTerbaru();
    window.setInterval(periksaNotifikasiTerbaru, INTERVAL_POLLING_MS);

    return {
        periksa: periksaNotifikasiTerbaru,
        perbaruiUiIzin,
    };
}
