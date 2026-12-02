/**
 * Heartbeat presence.
 *
 * Mengirim sinyal ringan ke server secara berkala selama pengguna masih login dan
 * tab sedang terlihat. Saat tab disembunyikan, interval dihentikan agar tidak ada
 * request sia-sia; begitu tab kembali aktif, satu denyut langsung dikirim supaya
 * status di dashboard orang lain cepat pulih.
 */

const INTERVAL_HEARTBEAT_MS = 40000;

let sudahBerjalan = false;

/**
 * @param {{ url?: string, intervalMs?: number }} [opsi]
 */
export function inisialisasiPresence({ url, intervalMs = INTERVAL_HEARTBEAT_MS } = {}) {
    if (sudahBerjalan || !url || typeof window.fetch !== 'function') {
        return;
    }

    sudahBerjalan = true;

    const tokenCsrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    let timer = null;
    let sedangKirim = false;

    const hentikan = () => {
        if (timer !== null) {
            window.clearInterval(timer);
            timer = null;
        }
    };

    const kirim = async () => {
        if (sedangKirim || document.visibilityState !== 'visible') {
            return;
        }

        sedangKirim = true;

        try {
            await window.fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                keepalive: true,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': tokenCsrf,
                },
                body: '{}',
            });
        } catch {
            // Offline atau server sesaat tidak tersedia; denyut berikutnya akan mencoba lagi.
        } finally {
            sedangKirim = false;
        }
    };

    const jalankan = () => {
        hentikan();
        timer = window.setInterval(kirim, intervalMs);
    };

    const padaVisibilitas = () => {
        if (document.visibilityState === 'visible') {
            kirim();
            jalankan();

            return;
        }

        hentikan();
    };

    document.addEventListener('visibilitychange', padaVisibilitas);
    window.addEventListener('online', kirim);

    if (document.visibilityState === 'visible') {
        kirim();
        jalankan();
    }
}
