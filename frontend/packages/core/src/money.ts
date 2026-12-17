const uah = new Intl.NumberFormat('uk-UA', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const uahWhole = new Intl.NumberFormat('uk-UA', { maximumFractionDigits: 0 });

/** Kopecks to "1 500,50 ₴". Whole hryvnias are shown without kopecks. */
export function formatMoney(kopecks: number): string {
    const value = kopecks % 100 === 0 ? uahWhole.format(kopecks / 100) : uah.format(kopecks / 100);
    return `${value.replace('-', '−')} ₴`;
}

/** "1 500,5" to 150050 kopecks, null if it is not an amount. Works on digits, so there are no float errors. */
export function parseMoney(input: string): number | null {
    const match = /^(\d{1,9})(?:[.,](\d{1,2}))?$/.exec(input.replace(/[\s ]/g, ''));
    if (!match) return null;
    return Number(match[1]) * 100 + Number((match[2] ?? '').padEnd(2, '0'));
}
