import type { TeamMetrics } from '@/types';

const people = (n: number) => `${n} ${n === 1 ? 'pessoa' : 'pessoas'}`;

/** What is going well for a team, in plain words. */
export function positiveSignal(team: TeamMetrics): string {
    const parts: string[] = [];

    if (team.peer_share !== null && team.peer_share >= 40) {
        parts.push(
            `Participação dos colegas em ${team.peer_share}% das mensagens.`,
        );
    }

    if (team.median_latency_days !== null && team.median_latency_days <= 2) {
        parts.push(
            `Reconhecimentos chegam em ${team.median_latency_days} ${team.median_latency_days === 1 ? 'dia' : 'dias'} após a contribuição.`,
        );
    }

    if (parts.length === 0 && team.recognized > 0) {
        parts.push(`${people(team.recognized)} reconhecidas neste mês.`);
    }

    return parts.join(' ') || 'Ainda sem reconhecimentos neste mês.';
}

/** Where the team could use support. */
export function attentionSignal(team: TeamMetrics): string {
    const parts: string[] = [];

    if (team.unrecognized > 0) {
        parts.push(
            `${people(team.unrecognized)} sem reconhecimento neste mês.`,
        );
    }

    if (team.peer_share !== null && team.peer_share < 30) {
        parts.push('Pouca participação entre colegas.');
    }

    if (team.median_latency_days !== null && team.median_latency_days > 3) {
        parts.push('O reconhecimento demora a chegar depois da entrega.');
    }

    return parts.join(' ') || 'Nenhum ponto de atenção no momento.';
}
