/** The company lives by Kyiv time whatever the phone or laptop is set to. */
const ZONE = 'Europe/Kyiv';

const partsFormat = new Intl.DateTimeFormat('en-CA', {
    timeZone: ZONE, hourCycle: 'h23',
    year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit',
});

function kyivParts(date: Date): Record<string, string> {
    return Object.fromEntries(partsFormat.formatToParts(date).map((part) => [part.type, part.value]));
}

/** Y-m-d in Kyiv. */
export function kyivDate(date: Date): string {
    const p = kyivParts(date);
    return `${p['year']}-${p['month']}-${p['day']}`;
}

/** Y-m in Kyiv. */
export function kyivMonth(date: Date): string {
    return kyivDate(date).slice(0, 7);
}

/** HH:mm in Kyiv. */
export function kyivTime(iso: string): string {
    const p = kyivParts(new Date(iso));
    return `${p['hour']}:${p['minute']}`;
}

/** Kyiv wall clock to an ISO moment. A time skipped in spring moves an hour forward. */
export function kyivToIso(date: string, time: string): string {
    const wall = Date.parse(`${date}T${time}:00Z`);
    const offsetAt = (moment: number): number => {
        const p = kyivParts(new Date(moment));
        return Date.parse(`${p['year']}-${p['month']}-${p['day']}T${p['hour']}:${p['minute']}:${p['second']}Z`) - moment;
    };
    // The first guess may sit on the other side of a clock change, so the offset is taken again there.
    return new Date(wall - offsetAt(wall - offsetAt(wall))).toISOString();
}

export function addDays(date: string, days: number): string {
    return new Date(Date.parse(`${date}T00:00:00Z`) + days * 86_400_000).toISOString().slice(0, 10);
}

export function addMonths(month: string, count: number): string {
    const [year = 0, number = 1] = month.split('-').map(Number);
    return new Date(Date.UTC(year, number - 1 + count, 1)).toISOString().slice(0, 7);
}

/** All days of a month, Y-m-d. */
export function daysOf(month: string): string[] {
    const days: string[] = [];
    for (let day = `${month}-01`; day.startsWith(month); day = addDays(day, 1)) days.push(day);
    return days;
}

export function isWeekend(date: string): boolean {
    return [0, 6].includes(new Date(`${date}T00:00:00Z`).getUTCDay());
}

const monthFormat = new Intl.DateTimeFormat('uk-UA', { month: 'long', year: 'numeric', timeZone: 'UTC' });
const dayFormat = new Intl.DateTimeFormat('uk-UA', { day: 'numeric', month: 'long', timeZone: 'UTC' });
const weekdayFormat = new Intl.DateTimeFormat('uk-UA', { weekday: 'short', timeZone: 'UTC' });

/** "Листопад 2026" */
export function monthTitle(month: string): string {
    const text = monthFormat.format(new Date(`${month}-01T00:00:00Z`)).replace(/\s*р\.$/, '');
    return text.charAt(0).toUpperCase() + text.slice(1);
}

/** "10 листопада" */
export function dayTitle(date: string): string {
    return dayFormat.format(new Date(`${date}T00:00:00Z`));
}

/** "вт" */
export function weekday(date: string): string {
    return weekdayFormat.format(new Date(`${date}T00:00:00Z`));
}

/** "10 листопада" or "10 листопада – 12 листопада" */
export function periodTitle(from: string, to: string): string {
    return from === to ? dayTitle(from) : `${dayTitle(from)} – ${dayTitle(to)}`;
}
