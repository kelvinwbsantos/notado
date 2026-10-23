const relativeTime = new Intl.RelativeTimeFormat('pt-BR', { numeric: 'auto' });

const units: [Intl.RelativeTimeFormatUnit, number][] = [
    ['year', 31_536_000],
    ['month', 2_592_000],
    ['week', 604_800],
    ['day', 86_400],
    ['hour', 3_600],
    ['minute', 60],
];

/** "Há 2 horas", "Ontem", "Há 2 meses"… */
export function timeAgo(date: string, now: number = Date.now()): string {
    const seconds = Math.round((new Date(date).getTime() - now) / 1000);

    for (const [unit, size] of units) {
        if (Math.abs(seconds) >= size) {
            return capitalize(
                relativeTime.format(Math.trunc(seconds / size), unit),
            );
        }
    }

    return 'Agora';
}

export function firstName(name: string): string {
    return name.trim().split(/\s+/u)[0] ?? name;
}

function capitalize(text: string): string {
    return text.charAt(0).toUpperCase() + text.slice(1);
}
