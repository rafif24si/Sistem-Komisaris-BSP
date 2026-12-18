/**
 * Date and time formatting utility functions for SIAK (Sistem Informasi Administrasi Komisaris) PT Bumi Siak Pusako.
 */

/**
 * Format a date string (ISO or standard) to dd-mm-yyyy.
 * Example: '2026-11-10T00:00:00.000000Z' -> '10-11-2026'
 *
 * @param {string|Date|null} dateStr
 * @returns {string}
 */
export const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    const cleanStr = String(dateStr).trim();

    // Pure YYYY-MM-DD or naive SQL datetime (without T/Z/offset) -> direct calendar split without UTC shift
    if (/^\d{4}-\d{2}-\d{2}($|\s\d{2}:\d{2}(:\d{2})?$)/.test(cleanStr)) {
        const parts = cleanStr.substring(0, 10).split('-');
        return `${parts[2]}-${parts[1]}-${parts[0]}`;
    }

    const d = new Date(cleanStr);
    if (isNaN(d.getTime())) return dateStr;

    try {
        return new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Jakarta',
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
        })
            .format(d)
            .replace(/\//g, '-');
    } catch {
        const day = String(d.getDate()).padStart(2, '0');
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const year = d.getFullYear();
        return `${day}-${month}-${year}`;
    }
};

/**
 * Format a time string to HH:mm (strip seconds).
 * Example: '09:00:00' -> '09:00'
 *
 * @param {string|null} timeStr
 * @returns {string}
 */
export const formatTime = (timeStr) => {
    if (!timeStr) return '';
    return String(timeStr).substring(0, 5);
};

/**
 * Get current local calendar date as YYYY-MM-DD (avoids UTC drift from toISOString()).
 *
 * @param {number} offsetDays Optional day offset (e.g. 7 for +7 days)
 * @returns {string}
 */
export const getTodayLocalDate = (offsetDays = 0) => {
    const d = new Date();
    if (offsetDays) {
        d.setDate(d.getDate() + offsetDays);
    }
    const year = d.getFullYear();
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
};

