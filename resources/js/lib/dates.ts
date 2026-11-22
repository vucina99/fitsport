const TIMEZONE = 'Europe/Belgrade';

/** Today's date (YYYY-MM-DD) in Pančevo, identical on the SSR server and in the browser. */
export function todayInBelgrade(now: Date = new Date()): string {
    const parts = new Intl.DateTimeFormat('en-CA', {
        timeZone: TIMEZONE,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).formatToParts(now);
    const get = (type: string) => parts.find((part) => part.type === type)?.value ?? '';
    return `${get('year')}-${get('month')}-${get('day')}`;
}

/** Add days to a YYYY-MM-DD date string without touching time zones. */
export function addDays(date: string, days: number): string {
    const [y, m, d] = date.split('-').map(Number) as [number, number, number];
    const value = new Date(Date.UTC(y, m - 1, d + days));
    return value.toISOString().slice(0, 10);
}

/** ISO weekday 1 (Monday) .. 7 (Sunday) for a YYYY-MM-DD string. */
export function isoWeekday(date: string): number {
    const [y, m, d] = date.split('-').map(Number) as [number, number, number];
    const day = new Date(Date.UTC(y, m - 1, d)).getUTCDay();
    return day === 0 ? 7 : day;
}

/** "24.11." style label used across the Serbian and English UI. */
export function dayMonth(date: string): string {
    return `${Number(date.slice(8, 10))}.${Number(date.slice(5, 7))}.`;
}
