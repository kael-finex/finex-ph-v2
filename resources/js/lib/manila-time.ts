function parts(date: Date): Record<string, string> {
    return Object.fromEntries(new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Manila', year: 'numeric', month: '2-digit', day: '2-digit',
        hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
    }).formatToParts(date).map(({ type, value }) => [type, value]));
}

export function manilaDate(date: Date): string {
    const p = parts(date);
    return `${p.year}-${p.month}-${p.day}`;
}

export function manilaTime(date: Date): string {
    const p = parts(date);
    return `${p.hour}:${p.minute}`;
}
