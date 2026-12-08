const nf = (dec) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: dec });

/** 1234.5 → "1.234,5" */
export function num(value, dec = 3) {
    if (value === null || value === undefined || value === '') return '-';
    return nf(dec).format(Number(value));
}

/** 2848.516, "kg" → "2.848,52 kg" */
export function qty(value, unit = 'kg', dec = 2) {
    if (value === null || value === undefined || value === '') return '-';
    return `${num(value, dec)} ${unit}`;
}

/** 1250000 → "Rp1.250.000" */
export function rp(value, dec = 0) {
    if (value === null || value === undefined || value === '') return '-';
    return 'Rp' + nf(dec).format(Number(value));
}

/** Ringkas untuk kartu: 62326769 → "Rp62,3 jt" */
export function rpShort(value) {
    if (value === null || value === undefined) return '-';
    const v = Number(value);
    if (Math.abs(v) >= 1e9) return 'Rp' + nf(1).format(v / 1e9) + ' M';
    if (Math.abs(v) >= 1e6) return 'Rp' + nf(1).format(v / 1e6) + ' jt';
    return rp(v);
}

const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

function parse(value) {
    if (!value) return null;
    const [y, m, d] = String(value).slice(0, 10).split('-').map(Number);
    return new Date(y, m - 1, d);
}

/** "2026-12-08" → "8 Des 2026" */
export function date(value) {
    const d = parse(value);
    return d ? `${d.getDate()} ${months[d.getMonth()]} ${d.getFullYear()}` : '-';
}

/** "2026-12-08" → "Selasa, 8 Des 2026" */
export function dateLong(value) {
    const d = parse(value);
    return d ? `${days[d.getDay()]}, ${date(value)}` : '-';
}

export function pct(value, dec = 2) {
    if (value === null || value === undefined) return '-';
    const v = Number(value);
    return (v > 0 ? '+' : '') + nf(dec).format(v) + '%';
}

export function today() {
    const d = new Date();
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

/**
 * Telur disimpan dalam butir, ditampilkan sebagai rak penuh plus sisa butir.
 * 1000, 30 → "33 rak + 10 butir"; 300 → "10 rak"; 12 → "12 butir"
 */
export function eggs(value, perTray = 30) {
    if (value === null || value === undefined || value === '') return '-';
    const v = Math.trunc(Number(value));
    const sign = v < 0 ? '-' : '';
    const abs = Math.abs(v);
    const trays = Math.floor(abs / perTray);
    const rest = abs % perTray;
    const parts = [];
    if (trays > 0) parts.push(`${nf(0).format(trays)} rak`);
    if (rest > 0 || trays === 0) parts.push(`${nf(0).format(rest)} butir`);
    return sign + parts.join(' + ');
}
