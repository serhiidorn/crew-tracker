/** 570 -> "9 год 30 хв" */
export function formatMinutes(minutes: number): string {
    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;
    if (hours === 0) return `${rest} хв`;
    return rest === 0 ? `${hours} год` : `${hours} год ${rest} хв`;
}

/** 570 -> "9:30", for narrow table cells. */
export function formatMinutesShort(minutes: number): string {
    return `${Math.floor(minutes / 60)}:${String(minutes % 60).padStart(2, '0')}`;
}

/** Whole minutes between two moments, never negative: the phone clock may lag behind the server. */
export function minutesBetween(fromIso: string, to: Date): number {
    return Math.max(0, Math.floor((to.getTime() - new Date(fromIso).getTime()) / 60_000));
}
