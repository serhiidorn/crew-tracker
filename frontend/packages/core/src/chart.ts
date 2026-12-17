/** Round axis steps (1, 2 or 5 times a power of ten) that cover the maximum. */
export function axisTicks(max: number, count = 4): number[] {
    if (max <= 0) return [0];
    const rough = max / count;
    const power = 10 ** Math.floor(Math.log10(rough));
    const step = [1, 2, 5, 10].map((factor) => factor * power).find((value) => value >= rough) ?? 10 * power;
    return Array.from({ length: Math.ceil(max / step) + 1 }, (_, index) => index * step);
}

/** Change against the previous period in whole percent, null when there is nothing to compare with. */
export function percentChange(current: number, previous: number): number | null {
    return previous === 0 ? null : Math.round(((current - previous) / previous) * 100);
}
