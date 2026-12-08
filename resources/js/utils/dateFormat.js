const DAYS_ID = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

const MONTHS_ID = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

function parseDateValue(val) {
    if (!val) return null;

    if (val instanceof Date) {
        if (Number.isNaN(val.getTime())) return null;
        return { date: val, hasTime: true };
    }

    const str = String(val).trim();
    if (!str) return null;

    // Match YYYY-MM-DD with optional time (space or T)
    const match = str.match(/^(\d{4})-(\d{2})-(\d{2})(?:[T\s](\d{2}):(\d{2})(?::(\d{2}))?)?/);
    if (match) {
        const year = Number(match[1]);
        const month = Number(match[2]) - 1;
        const day = Number(match[3]);
        const hasTime = match[4] !== undefined;

        // If ISO UTC string ending in Z, convert to local Date so time matches user's timezone
        if (hasTime && str.endsWith('Z')) {
            const utcDate = new Date(str);
            if (!Number.isNaN(utcDate.getTime())) {
                return { date: utcDate, hasTime: true };
            }
        }

        const hour = Number(match[4] ?? 0);
        const minute = Number(match[5] ?? 0);
        const second = Number(match[6] ?? 0);
        return {
            date: new Date(year, month, day, hour, minute, second),
            hasTime,
        };
    }

    const parsed = new Date(str);
    if (Number.isNaN(parsed.getTime())) return null;
    return { date: parsed, hasTime: /\d{2}:\d{2}/.test(str) };
}

function pad2(n) {
    return String(n).padStart(2, '0');
}

/**
 * Format tanggal Indonesia: "Selasa, 26 November 2026 18:41:01"
 * Jika input tidak memiliki komponen waktu, hanya menampilkan "Selasa, 26 November 2026".
 */
export function formatDateTime(val, fallback = '-') {
    const parsed = parseDateValue(val);
    if (!parsed) return fallback;

    const { date, hasTime } = parsed;
    const dayName = DAYS_ID[date.getDay()];
    const dayNum = date.getDate();
    const monthName = MONTHS_ID[date.getMonth()];
    const year = date.getFullYear();

    const datePart = `${dayName}, ${dayNum} ${monthName} ${year}`;
    if (!hasTime) return datePart;

    const timePart = `${pad2(date.getHours())}:${pad2(date.getMinutes())}:${pad2(date.getSeconds())}`;
    return `${datePart} ${timePart}`;
}

/**
 * Format tanggal Indonesia tanpa waktu: "Selasa, 26 November 2026"
 */
export function formatDate(val, fallback = '-') {
    const parsed = parseDateValue(val);
    if (!parsed) return fallback;

    const { date } = parsed;
    return `${DAYS_ID[date.getDay()]}, ${date.getDate()} ${MONTHS_ID[date.getMonth()]} ${date.getFullYear()}`;
}

/**
 * Format rentang tanggal Indonesia: "Rabu, 25 Maret 2026 s/d Jumat, 25 September 2026"
 */
export function formatDateRange(from, to, fallback = '-') {
    if (!from && !to) return fallback;
    if (from && to) return `${formatDate(from)} s/d ${formatDate(to)}`;
    return from ? formatDate(from) : formatDate(to);
}
