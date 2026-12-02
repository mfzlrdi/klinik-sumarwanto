self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const data = event.notification.data || {};
    const targetUrl = typeof data.url === 'string' && data.url !== '' ? data.url : '/notifikasi';
    const idNotifikasi = typeof data.id === 'string' ? data.id : null;

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(async (clientList) => {
            const origin = self.location.origin;
            const klienSama = clientList.find((client) => client.url && client.url.startsWith(origin));

            if (klienSama) {
                if (typeof klienSama.focus === 'function') {
                    await klienSama.focus();
                }

                klienSama.postMessage({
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
