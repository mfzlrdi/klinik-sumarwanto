/**
 * Modul Notifikasi Desktop & True Web Push (VAPID + Service Worker).
 *
 * - Memunculkan pop-up banner Windows di 4 kondisi: tab aktif, pindah tab, minimize,
 *   dan seluruh tab ditutup total (via Web Push API + public/sw.js).
 * - Deduplikasi sinkron antara Web Push & polling /notifikasi/terbaru lewat
 *   BroadcastChannel + localStorage sehingga tidak pernah memunculkan pop-up ganda.
 * - Melepaskan langganan push secara otomatis saat logout demi privasi perangkat bersama.
 */

import { perbaruiBadgeSidebar } from './navigasi';

const INTERVAL_POLLING_MS = 12000;
const BATAS_SIMPAN_ID = 60;
const BATAS_POPUP_SEKALI = 3;
const JEDA_TUNGGU_WEBPUSH_MS = 3500;
const IKON_NOTIFIKASI = '/images/ikon-notifikasi.png';

/**
 * @param {string} base64String
 * @returns {Uint8Array}
 */
function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);

    for (let i = 0; i < rawData.length; i += 1) {
        outputArray[i] = rawData.charCodeAt(i);
    }

    return outputArray;
}

/**
 * Bandingkan kunci VAPID subscription eksisting dengan kunci VAPID server saat ini.
 *
 * @param {PushSubscription} subscription
 * @param {Uint8Array} targetBytes
 * @returns {boolean}
 */
function kunciLanggananCocok(subscription, targetBytes) {
    const existing = subscription?.options?.applicationServerKey;
    if (!existing) {
        return true;
    }

    const existingBytes = new Uint8Array(existing);
    if (existingBytes.length !== targetBytes.length) {
        return false;
    }

    for (let i = 0; i < existingBytes.length; i += 1) {
        if (existingBytes[i] !== targetBytes[i]) {
            return false;
        }
    }

    return true;
}

/**
 * Deteksi pesan diagnostik manusiawi saat pendaftaran Web Push gagal di Brave/Chromium/non-HTTPS.
 *
 * @param {unknown} kesalahan
 * @returns {string}
 */
function petakanDiagnostikPush(kesalahan) {
    if (window.isSecureContext === false) {
        return 'Akses lewat HTTPS (Laragon SSL) atau http://127.0.0.1:8000 agar notifikasi tetap masuk saat tab ditutup.';
    }

    const nama = String(kesalahan?.name || '');
    const pesan = String(kesalahan?.message || '');
    const gabungan = `${nama} ${pesan}`.toLowerCase();

    const kemungkinanBrave = Boolean(navigator.brave) || /brave/i.test(navigator.userAgent || '');
    if (nama === 'AbortError' || gabungan.includes('push service') || gabungan.includes('registration failed')) {
        if (kemungkinanBrave) {
            return 'Layanan push diblokir Brave. Aktifkan “Use Google services for push messaging” di Settings → Privacy and security, lalu klik Aktifkan/Uji lagi.';
        }

        return 'Browser tidak dapat terhubung ke layanan Web Push (FCM/Autopush). Periksa koneksi internet atau izin layanan push di pengaturan browser.';
    }

    if (nama === 'NotAllowedError') {
        return 'Izin notifikasi belum diberikan oleh browser.';
    }

    return 'Web Push latar belakang belum aktif; notifikasi tetap berjalan selama tab terbuka.';
}

export function inisialisasiNotifikasiDesktop({ kontainer, onUnreadBerubah, onPushDiterima } = {}) {
    if (!kontainer) {
        return;
    }

    const idPengguna = kontainer.dataset.penggunaId || '0';
    const kunciState = `klinik_notif_desktop_state_u${idPengguna}`;

    const kotakKontrol = kontainer.querySelector('[data-notif-desktop]');
    const panelDefault = kontainer.querySelector('[data-notif-desktop-state="default"]');
    const panelGranted = kontainer.querySelector('[data-notif-desktop-state="granted"]');
    const panelDenied = kontainer.querySelector('[data-notif-desktop-state="denied"]');
    const panelUnsupported = kontainer.querySelector('[data-notif-desktop-state="unsupported"]');
    const labelStatusPush = kontainer.querySelector('[data-notif-push-label]');
    const titikStatusPush = kontainer.querySelector('[data-notif-push-titik]');
    const kotakDiagnostik = kontainer.querySelector('[data-notif-desktop-diagnostik]');
    const tombolAktifkan = kontainer.querySelector('[data-notif-desktop-aktifkan]');
    const tombolUji = kontainer.querySelector('[data-notif-desktop-uji]');
    const tombolMatikan = kontainer.querySelector('[data-notif-desktop-matikan]');

    const konteksAman = typeof window !== 'undefined' && window.isSecureContext !== false;
    const dukungNotifikasi = typeof window !== 'undefined' && 'Notification' in window && konteksAman;
    const dukungWebPush = dukungNotifikasi && 'serviceWorker' in navigator && 'PushManager' in window;

    let swRegistrasi = null;
    let sedangMemeriksa = false;
    let langgananPushAktif = false;
    let endpointAktif = null;
    let sedangSinkronPush = false;
    let vapidPublicKey = document.querySelector('meta[name="vapid-public-key"]')?.getAttribute('content')?.trim() || '';

    const timerFallbackPolling = new Map();
    const kanalTab = typeof window !== 'undefined' && 'BroadcastChannel' in window
        ? new window.BroadcastChannel(`klinik-notif-u${idPengguna}`)
        : null;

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

    const tandaiIdSudahTampil = (idNotifikasi, siarkan = true) => {
        if (typeof idNotifikasi !== 'string' || idNotifikasi === '') {
            return;
        }

        const timerLama = timerFallbackPolling.get(idNotifikasi);
        if (timerLama) {
            window.clearTimeout(timerLama);
            timerFallbackPolling.delete(idNotifikasi);
        }

        const state = bacaState();
        if (!state.notified_ids.includes(idNotifikasi)) {
            tulisState({
                initialized: true,
                last_notified_id: idNotifikasi,
                notified_ids: [idNotifikasi, ...state.notified_ids],
            });
        }

        if (siarkan) {
            try {
                kanalTab?.postMessage({ type: 'NOTIF_TAMPIL', id: idNotifikasi });
            } catch {
                /* abaikan jika kanal tertutup */
            }
        }
    };

    const tampilkanDiagnostik = (pesan, jenis = 'info') => {
        if (!kotakDiagnostik) {
            return;
        }

        if (!pesan) {
            kotakDiagnostik.textContent = '';
            kotakDiagnostik.className = 'mt-1.5 hidden rounded-lg px-2.5 py-1.5 text-[10.5px] leading-4';
            return;
        }

        const warna = jenis === 'sukses'
            ? 'border border-emerald-200/80 bg-white/90 text-emerald-800'
            : (jenis === 'peringatan'
                ? 'border border-amber-200/90 bg-amber-50 text-amber-900'
                : 'border border-slate-200 bg-white/90 text-slate-600');

        kotakDiagnostik.textContent = pesan;
        kotakDiagnostik.className = `mt-1.5 rounded-lg px-2.5 py-1.5 text-[10.5px] leading-4 ${warna}`;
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

    const perbaruiLabelPush = () => {
        if (labelStatusPush) {
            labelStatusPush.textContent = langgananPushAktif
                ? 'Web Push aktif · semua kondisi tab'
                : 'Notifikasi desktop aktif · mode tab terbuka';
        }
        if (titikStatusPush) {
            titikStatusPush.className = langgananPushAktif
                ? 'size-1.5 rounded-full bg-emerald-500'
                : 'size-1.5 rounded-full bg-amber-500';
        }
        if (tombolMatikan) {
            tombolMatikan.classList.toggle('hidden', !langgananPushAktif);
        }
    };

    const perbaruiUiIzin = () => {
        if (!kotakKontrol) {
            return;
        }

        if (!dukungNotifikasi) {
            kotakKontrol.classList.remove('hidden');
            aturPanelStatus(panelDefault, false, true);
            aturPanelStatus(panelGranted, false, false);
            aturPanelStatus(panelDenied, false, true);
            aturPanelStatus(panelUnsupported, true, true);
            return;
        }

        kotakKontrol.classList.remove('hidden');
        aturPanelStatus(panelUnsupported, false, true);
        const izin = window.Notification.permission;

        aturPanelStatus(panelDefault, izin === 'default', true);
        aturPanelStatus(panelGranted, izin === 'granted', false);
        aturPanelStatus(panelDenied, izin === 'denied', true);
        perbaruiLabelPush();
    };

    const bukaTautanNotifikasi = async (url, idNotifikasi) => {
        if (idNotifikasi && !String(idNotifikasi).startsWith('uji-')) {
            try {
                const { data } = await window.axios.post(`/notifikasi/${encodeURIComponent(idNotifikasi)}/baca`);
                if (typeof data?.belum_dibaca === 'number') {
                    perbaruiBadgeSidebar({ riwayat_notifikasi: data.belum_dibaca });
                }
            } catch {
                /* tetap lanjut arahkan ke halaman tujuan */
            }
        }

        try {
            const tujuan = new URL(url || '/dashboard', window.location.origin);
            if (tujuan.origin === window.location.origin) {
                window.location.assign(tujuan.href);

                return;
            }
        } catch {
            /* fallback ke daftar notifikasi */
        }

        window.location.assign('/notifikasi');
    };

    const ambilKunciVapid = async () => {
        if (vapidPublicKey !== '') {
            return vapidPublicKey;
        }

        try {
            const { data } = await window.axios.get('/notifikasi/push/konfigurasi');
            if (typeof data?.public_key === 'string' && data.public_key.trim() !== '') {
                vapidPublicKey = data.public_key.trim();
            }
        } catch {
            /* abaikan */
        }

        return vapidPublicKey;
    };

    const kirimLanggananKeServer = async (subscription) => {
        const json = typeof subscription.toJSON === 'function' ? subscription.toJSON() : subscription;
        if (!json?.endpoint || !json?.keys?.p256dh || !json?.keys?.auth) {
            throw new Error('Data langganan push tidak lengkap.');
        }

        const supported = Array.isArray(window.PushManager?.supportedContentEncodings)
            ? window.PushManager.supportedContentEncodings
            : [];
        const contentEncoding = supported.includes('aes128gcm')
            ? 'aes128gcm'
            : (supported[0] || 'aes128gcm');

        await window.axios.post('/notifikasi/push/langganan', {
            endpoint: json.endpoint,
            keys: {
                p256dh: json.keys.p256dh,
                auth: json.keys.auth,
            },
            contentEncoding,
        });

        langgananPushAktif = true;
        endpointAktif = json.endpoint;
        perbaruiLabelPush();
    };

    const daftarkanServiceWorker = async () => {
        if (!dukungNotifikasi || !('serviceWorker' in navigator)) {
            return null;
        }

        try {
            const reg = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
            await navigator.serviceWorker.ready;
            swRegistrasi = reg;

            return reg;
        } catch {
            return null;
        }
    };

    const sinkronkanLanggananPush = async ({ tampilkanError = false } = {}) => {
        if (!dukungWebPush || window.Notification.permission !== 'granted' || sedangSinkronPush) {
            return langgananPushAktif;
        }

        sedangSinkronPush = true;
        try {
            const kunci = await ambilKunciVapid();
            if (!kunci) {
                langgananPushAktif = false;
                perbaruiLabelPush();
                if (tampilkanError) {
                    tampilkanDiagnostik('Kunci VAPID server belum dikonfigurasi. Jalankan php artisan webpush:vapid.', 'peringatan');
                }
                return false;
            }

            const reg = await daftarkanServiceWorker();
            if (!reg?.pushManager) {
                langgananPushAktif = false;
                perbaruiLabelPush();
                return false;
            }

            const targetKeyBytes = urlBase64ToUint8Array(kunci);
            let sub = await reg.pushManager.getSubscription();

            // Jika kunci VAPID server berubah, lepaskan langganan lama lalu buat ulang dengan kunci baru.
            if (sub && !kunciLanggananCocok(sub, targetKeyBytes)) {
                try {
                    await sub.unsubscribe();
                } catch {
                    /* lanjut buat langganan baru */
                }
                sub = null;
            }

            if (!sub) {
                sub = await reg.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: targetKeyBytes,
                });
            }

            await kirimLanggananKeServer(sub);
            if (tampilkanError) {
                tampilkanDiagnostik('');
            }

            return true;
        } catch (kesalahan) {
            langgananPushAktif = false;
            endpointAktif = null;
            perbaruiLabelPush();
            if (tampilkanError) {
                tampilkanDiagnostik(petakanDiagnostikPush(kesalahan), 'peringatan');
            }

            return false;
        } finally {
            sedangSinkronPush = false;
        }
    };

    const tampilkanOsNotifikasi = async ({ id, title, message, url, tag }) => {
        if (!dukungNotifikasi || window.Notification.permission !== 'granted') {
            return false;
        }

        const opsi = {
            body: message || 'Ada pembaruan baru di sistem klinik.',
            icon: IKON_NOTIFIKASI,
            badge: IKON_NOTIFIKASI,
            tag: tag || `klinik-notif-${id}`,
            renotify: true,
            silent: false,
            data: {
                id_notifikasi: id ?? null,
                id: id ?? null,
                url: url || '/dashboard',
            },
        };

        try {
            const reg = swRegistrasi ?? (await navigator.serviceWorker?.getRegistration?.('/sw.js').catch(() => null));
            if (reg && typeof reg.showNotification === 'function') {
                await reg.showNotification(title || 'Praktik Dokter dr. Sumarwanto', opsi);

                return true;
            }
        } catch {
            /* lanjut fallback Notification langsung */
        }

        try {
            const notif = new window.Notification(title || 'Praktik Dokter dr. Sumarwanto', opsi);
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

    const prosesPollingTerbaru = (data, { hanyaSinkronBadge = false } = {}) => {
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

        if (hanyaSinkronBadge) {
            return;
        }

        const baru = latest.filter((item) => typeof item?.id === 'string' && !state.notified_ids.includes(item.id));
        if (baru.length === 0) {
            return;
        }

        if (!dukungNotifikasi || window.Notification.permission !== 'granted') {
            baru.forEach((item) => tandaiIdSudahTampil(item.id, false));
            return;
        }

        const kandidat = baru.slice(0, BATAS_POPUP_SEKALI).reverse();

        // Jika Web Push aktif, beri jendela singkat agar SW 'push' yang menampilkan pop-up (cegah ganda).
        // Bila dalam 3,5 detik SW belum menerima (mis. layanan push terganggu), tampilkan fallback lokal.
        if (langgananPushAktif) {
            kandidat.forEach((item) => {
                if (timerFallbackPolling.has(item.id)) {
                    return;
                }

                const timer = window.setTimeout(() => {
                    timerFallbackPolling.delete(item.id);
                    const stateTerkini = bacaState();
                    if (stateTerkini.notified_ids.includes(item.id)) {
                        return;
                    }

                    tandaiIdSudahTampil(item.id, true);
                    tampilkanOsNotifikasi({
                        id: item.id,
                        title: item.title,
                        message: item.message,
                        url: item.url,
                        tag: `klinik-notif-${item.id}`,
                    });
                }, JEDA_TUNGGU_WEBPUSH_MS);

                timerFallbackPolling.set(item.id, timer);
            });

            return;
        }

        // Mode tanpa Web Push: tampilkan langsung di SEMUA kondisi tab (termasuk saat tab sedang aktif).
        kandidat.forEach((item) => {
            tandaiIdSudahTampil(item.id, true);
            tampilkanOsNotifikasi({
                id: item.id,
                title: item.title,
                message: item.message,
                url: item.url,
                tag: `klinik-notif-${item.id}`,
            });
        });
    };

    const periksaNotifikasiTerbaru = async ({ hanyaSinkronBadge = false } = {}) => {
        if (sedangMemeriksa || !window.axios) {
            return;
        }

        sedangMemeriksa = true;
        try {
            const { data } = await window.axios.get('/notifikasi/terbaru');
            if (typeof onUnreadBerubah === 'function' && typeof data?.unread_count === 'number') {
                onUnreadBerubah(data.unread_count);
            }
            if (data?.sidebar_badges && typeof data.sidebar_badges === 'object') {
                perbaruiBadgeSidebar(data.sidebar_badges);
            }
            prosesPollingTerbaru(data, { hanyaSinkronBadge });
        } catch {
            /* kegagalan polling sementara diabaikan */
        } finally {
            sedangMemeriksa = false;
        }
    };

    const lepaskanLanggananSaatLogout = () => {
        const endpoint = endpointAktif;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        if (endpoint) {
            try {
                window.fetch('/notifikasi/push/langganan', {
                    method: 'DELETE',
                    credentials: 'same-origin',
                    keepalive: true,
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ endpoint }),
                }).catch(() => {});
            } catch {
                /* lanjut proses logout */
            }
        }

        if (swRegistrasi?.pushManager) {
            swRegistrasi.pushManager.getSubscription()
                .then((sub) => sub?.unsubscribe?.())
                .catch(() => {});
        }

        langgananPushAktif = false;
        endpointAktif = null;
    };

    /* ===================== Event Kontrol UI ===================== */
    tombolAktifkan?.addEventListener('click', async () => {
        if (!dukungNotifikasi) {
            return;
        }

        tombolAktifkan.disabled = true;
        try {
            const hasil = await window.Notification.requestPermission();
            perbaruiUiIzin();

            if (hasil === 'granted') {
                const pushSiap = await sinkronkanLanggananPush({ tampilkanError: true });
                if (pushSiap) {
                    tampilkanDiagnostik('Web Push aktif. Notifikasi akan tetap muncul walau seluruh tab ditutup.', 'sukses');
                }

                await tampilkanOsNotifikasi({
                    id: `uji-aktif-${Date.now()}`,
                    title: 'Notifikasi Desktop Aktif',
                    message: pushSiap
                        ? 'Web Push terhubung: Anda akan menerima banner Windows di semua kondisi tab.'
                        : 'Pop-up Windows aktif selama tab terbuka.',
                    url: '/notifikasi',
                    tag: `klinik-uji-aktif-${Date.now()}`,
                });
            }
        } catch (kesalahan) {
            perbaruiUiIzin();
            tampilkanDiagnostik(petakanDiagnostikPush(kesalahan), 'peringatan');
        } finally {
            tombolAktifkan.disabled = false;
        }
    });

    tombolUji?.addEventListener('click', async () => {
        if (!dukungNotifikasi || window.Notification.permission !== 'granted') {
            return;
        }

        const teksAsli = tombolUji.textContent;
        tombolUji.disabled = true;
        tombolUji.textContent = 'Menguji…';

        try {
            let pushSiap = langgananPushAktif;
            if (!pushSiap && dukungWebPush) {
                pushSiap = await sinkronkanLanggananPush({ tampilkanError: true });
            }

            if (pushSiap) {
                try {
                    const { data } = await window.axios.post('/notifikasi/push/uji', {
                        endpoint: endpointAktif,
                    });

                    if (data?.berhasil) {
                        tampilkanDiagnostik(data.pesan || 'Web Push terkirim dari server ke browser ini.', 'sukses');

                        return;
                    }
                } catch (kesalahan) {
                    const pesanServer = kesalahan?.response?.data?.pesan;
                    tampilkanDiagnostik(
                        pesanServer
                            ? `${pesanServer} Menampilkan uji lokal sebagai cadangan.`
                            : 'Pengiriman Web Push server gagal. Menampilkan uji lokal sebagai cadangan.',
                        'peringatan',
                    );
                }
            }

            await daftarkanServiceWorker();
            await tampilkanOsNotifikasi({
                id: `uji-${Date.now()}`,
                title: 'Uji Notifikasi Desktop',
                message: 'Praktik Dokter dr. Sumarwanto: pop-up notifikasi Windows berfungsi normal.',
                url: '/notifikasi',
                tag: `klinik-uji-${Date.now()}`,
            });
        } finally {
            tombolUji.disabled = false;
            tombolUji.textContent = teksAsli;
        }
    });

    tombolMatikan?.addEventListener('click', async () => {
        if (!endpointAktif) {
            return;
        }

        tombolMatikan.disabled = true;
        try {
            const endpointHapus = endpointAktif;
            await window.axios.delete('/notifikasi/push/langganan', {
                data: { endpoint: endpointHapus },
            });

            const sub = await swRegistrasi?.pushManager?.getSubscription?.();
            await sub?.unsubscribe?.();

            langgananPushAktif = false;
            endpointAktif = null;
            perbaruiLabelPush();
            tampilkanDiagnostik('Web Push latar belakang dimatikan untuk browser ini.', 'info');
        } catch {
            tampilkanDiagnostik('Gagal menonaktifkan Web Push. Coba lagi.', 'peringatan');
        } finally {
            tombolMatikan.disabled = false;
        }
    });

    /* ===================== Listener Service Worker, Tab & Logout ===================== */
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.addEventListener('message', (event) => {
            const data = event?.data;
            if (!data || typeof data !== 'object') {
                return;
            }

            if (data.type === 'WEBPUSH_DITERIMA') {
                if (typeof data.id_notifikasi === 'string' && data.id_notifikasi !== '') {
                    tandaiIdSudahTampil(data.id_notifikasi, true);
                }
                periksaNotifikasiTerbaru({ hanyaSinkronBadge: true });
                onPushDiterima?.(data);
                return;
            }

            if (data.type === 'WEBPUSH_ROTASI_LANGGANAN' && data.subscription) {
                kirimLanggananKeServer(data.subscription).catch(() => {});
                return;
            }

            if (data.type === 'KLINIK_BUKA_NOTIFIKASI' || data.jenis === 'klinik:buka-notifikasi') {
                bukaTautanNotifikasi(data.url, data.id);
            }
        });
    }

    kanalTab?.addEventListener('message', (event) => {
        if (event?.data?.type === 'NOTIF_TAMPIL' && typeof event.data.id === 'string') {
            tandaiIdSudahTampil(event.data.id, false);
        }
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const aksi = form.getAttribute('action') || '';
        const adalahLogout = aksi.endsWith('/keluar') || aksi === '/keluar';
        if (!adalahLogout) {
            return;
        }

        // Jalankan hanya setelah modal konfirmasi disetujui (bukan saat modal baru terbuka).
        if (form.matches('[data-confirm]') && form.dataset.confirmed !== 'true') {
            return;
        }

        if (endpointAktif) {
            let inputEndpoint = form.querySelector('input[name="push_endpoint"]');
            if (!(inputEndpoint instanceof HTMLInputElement)) {
                inputEndpoint = document.createElement('input');
                inputEndpoint.type = 'hidden';
                inputEndpoint.name = 'push_endpoint';
                form.appendChild(inputEndpoint);
            }
            inputEndpoint.value = endpointAktif;
        }

        lepaskanLanggananSaatLogout();
    });

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            periksaNotifikasiTerbaru();
        }
    });

    perbaruiUiIzin();
    if (dukungWebPush && window.Notification.permission === 'granted') {
        sinkronkanLanggananPush({ tampilkanError: false });
    } else if (dukungNotifikasi && window.Notification.permission === 'granted') {
        daftarkanServiceWorker();
    }

    periksaNotifikasiTerbaru();
    window.setInterval(() => periksaNotifikasiTerbaru(), INTERVAL_POLLING_MS);

    return {
        periksa: periksaNotifikasiTerbaru,
        perbaruiUiIzin,
        sinkronkanLanggananPush,
        lepaskanLanggananSaatLogout,
    };
}
