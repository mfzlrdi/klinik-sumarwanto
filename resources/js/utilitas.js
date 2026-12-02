/**
 * Utilitas kecil yang dipakai bersama oleh shell aplikasi dan fitur halaman.
 */

/**
 * Amankan teks sebelum disisipkan lewat innerHTML.
 *
 * @param {unknown} nilai
 * @returns {string}
 */
export function escapeHtml(nilai) {
    const wadah = document.createElement('div');
    wadah.textContent = nilai ?? '';

    return wadah.innerHTML;
}

/**
 * @param {number} milidetik
 * @returns {Promise<void>}
 */
export function tunggu(milidetik) {
    return new Promise((selesai) => {
        window.setTimeout(selesai, milidetik);
    });
}
