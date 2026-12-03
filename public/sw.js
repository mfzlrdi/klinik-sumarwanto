const IKON_DEFAULT = '/images/ikon-notifikasi.png';

self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

/**
 * Konversi base64url VAPID public key menjadi Uint8Array untuk PushManager.subscribe().
 *
 * @param {string} base64String
 * @returns {Uint8Array}
 */
function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = atob(base64);
    const outputArray = new Uint8Array(rawData.length);

    for (let i = 0; i < rawData.length; i += 1) {
        outputArray[i] = rawData.charCodeAt(i);
    }

    return outputArray;
}

/**
 * Event Web Push: selalu tampilkan banner notifikasi OS di semua kondisi tab
 * (aktif, pindah tab, minimize, maupun seluruh tab ditutup total).
 */
self.addEventListener('push', (event) => {
    let payload = {};

    if (event.data) {
        try {
            payload = event.data.json() || {};
        } catch {
            try {
                payload = { pesan: event.data.text() };
            } catch {
                payload = {};
            }
        }
    }

    const idNotifikasi = typeof payload.id_notifikasi === 'string' && payload.id_notifikasi !== ''
        ? payload.id_notifikasi
        : null;
    const judul = typeof payload.judul === 'string' && payload.judul !== ''
        ? payload.judul
        : 'Praktik Dokter dr. Sumarwanto';
    const pesan = typeof payload.pesan === 'string' && payload.pesan !== ''
        ? payload.pesan
        : 'Ada pembaruan baru di sistem klinik.';
    const targetUrl = typeof payload.url === 'string' && payload.url !== ''
        ? payload.url
        : '/dashboard';
    const jenis = typeof payload.jenis === 'string' ? payload.jenis : 'umum';
    const tag = typeof payload.tag === 'string' && payload.tag !== ''
        ? payload.tag
        : (idNotifikasi ? `klinik-notif-${idNotifikasi}` : `klinik-notif-${Date.now()}`);

    const opsi = {
        body: pesan,
        icon: typeof payload.ikon === 'string' && payload.ikon !== '' ? payload.ikon : IKON_DEFAULT,
        badge: typeof payload.badge === 'string' && payload.badge !== '' ? payload.badge : IKON_DEFAULT,
        tag,
        renotify: true,
        silent: false,
        data: {
            url: targetUrl,
            id_notifikasi: idNotifikasi,
            id: idNotifikasi,
            jenis,
        },
    };

    event.waitUntil(
        Promise.all([
            self.registration.showNotification(judul, opsi),
            self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
                const origin = self.location.origin;
                for (const client of clientList) {
                    if (client.url && client.url.startsWith(origin)) {
                        client.postMessage({
                            type: 'WEBPUSH_DITERIMA',
                            id_notifikasi: idNotifikasi,
                            jenis,
                        });
                    }
                }
            }),
        ]),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const data = event.notification.data || {};
    const targetUrl = typeof data.url === 'string' && data.url !== '' ? data.url : '/dashboard';
    const idNotifikasi = typeof data.id_notifikasi === 'string'
        ? data.id_notifikasi
        : (typeof data.id === 'string' ? data.id : null);

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(async (clientList) => {
            const origin = self.location.origin;
            const klienSama = clientList.find((client) => client.url && client.url.startsWith(origin));

            if (klienSama) {
                if (typeof klienSama.focus === 'function') {
                    await klienSama.focus();
                }

                klienSama.postMessage({
                    type: 'KLINIK_BUKA_NOTIFIKASI',
                    jenis: 'klinik:buka-notifikasi',
                    url: targetUrl,
                    id: idNotifikasi,
                });

                return;
            }

            if (typeof self.clients.openWindow === 'function') {
                await self.clients.openWindow(targetUrl);
            }
        }),
    );
});

/**
 * Tangani rotasi langganan otomatis oleh browser (FCM / Mozilla Autopush).
 */
self.addEventListener('pushsubscriptionchange', (event) => {
    event.waitUntil((async () => {
        try {
            let applicationServerKey = event.oldSubscription?.options?.applicationServerKey || null;

            if (!applicationServerKey) {
                const resp = await fetch('/notifikasi/push/konfigurasi', {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                });
                if (resp.ok) {
                    const konfig = await resp.json();
                    if (typeof konfig?.public_key === 'string' && konfig.public_key !== '') {
                        applicationServerKey = urlBase64ToUint8Array(konfig.public_key);
                    }
                }
            }

            if (!applicationServerKey) {
                return;
            }

            const langgananBaru = await self.registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey,
            });

            const klien = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
            const origin = self.location.origin;
            for (const client of klien) {
                if (client.url && client.url.startsWith(origin)) {
                    client.postMessage({
                        type: 'WEBPUSH_ROTASI_LANGGANAN',
                        subscription: langgananBaru.toJSON(),
                    });
                }
            }
        } catch {
            /* Abaikan jika sesi pengguna sudah berakhir; sinkronisasi akan terjadi saat login berikutnya. */
        }
    })());
});
