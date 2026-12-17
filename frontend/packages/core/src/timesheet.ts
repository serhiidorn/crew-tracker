export type TimesheetStatus = 'open' | 'submitted' | 'approved';

export interface TimesheetLine {
    personId: string;
    name: string;
    crewName: string | null;
    status: TimesheetStatus;
    minutes: number;
    attention: number;
    hasOpenShift: boolean;
}

export interface TimesheetFilter {
    search: string;
    crew: string | null;
    status: TimesheetStatus | null;
    onlyAttention: boolean;
}

export const noFilter: TimesheetFilter = { search: '', crew: null, status: null, onlyAttention: false };

export function filterTimesheet<T extends TimesheetLine>(lines: readonly T[], filter: TimesheetFilter): T[] {
    const search = filter.search.trim().toLocaleLowerCase('uk');
    return lines.filter((line) =>
        (search === '' || line.name.toLocaleLowerCase('uk').includes(search))
        && (filter.crew === null || line.crewName === filter.crew)
        && (filter.status === null || line.status === filter.status)
        && (!filter.onlyAttention || line.attention > 0 || line.hasOpenShift));
}

export function crewsOf(lines: readonly TimesheetLine[]): string[] {
    return [...new Set(lines.flatMap((line) => line.crewName ?? []))].sort((a, b) => a.localeCompare(b, 'uk'));
}

export function totalMinutes(lines: readonly TimesheetLine[]): number {
    return lines.reduce((sum, line) => sum + line.minutes, 0);
}

/** Who can be submitted with one click: the month is over, the sheet is open and nobody is still on shift. */
export function readyToSubmit<T extends TimesheetLine>(lines: readonly T[], month: string, currentMonth: string): T[] {
    return month < currentMonth ? lines.filter((line) => line.status === 'open' && !line.hasOpenShift) : [];
}
