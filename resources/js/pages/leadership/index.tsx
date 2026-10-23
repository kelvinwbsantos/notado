import { Head, router } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { PageHeading } from '@/components/page-heading';
import { PersonAvatar } from '@/components/person-avatar';
import { PersonLink } from '@/components/person-link';
import { StatCards } from '@/components/stat-cards';
import { TeamMetricsTable } from '@/components/team-metrics-table';
import { Badge } from '@/components/ui/badge';
import { Card } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { ValueBadge } from '@/components/value-badge';
import { days, percent } from '@/lib/format';
import { attentionSignal, positiveSignal } from '@/lib/signals';
import { index } from '@/routes/leadership';
import { team as teamFeed } from '@/routes/recognitions';
import type { Option, Person, SummaryMetrics, TeamMetrics } from '@/types';

type WatchRow = {
    person: Person;
    team: string | null;
    contribution: string | null;
    days_without_recognition: number | null;
};

type Props = {
    teamOptions: Option[];
    selectedTeam: string;
    summary: SummaryMetrics;
    teams: TeamMetrics[];
    watchlist: WatchRow[];
    period: string;
    attentionDays: number;
};

function SectionLabel({ children }: { children: React.ReactNode }) {
    return (
        <div className="text-[10px] font-bold tracking-[0.15em] text-muted-foreground uppercase">
            {children}
        </div>
    );
}

export default function Leadership({
    teamOptions,
    selectedTeam,
    summary,
    teams,
    watchlist,
    period,
    attentionDays,
}: Props) {
    const changeTeam = (value: string) =>
        router.get(
            index.url({ query: { team: value === 'all' ? undefined : value } }),
            {},
            { preserveScroll: true, preserveState: true, replace: true },
        );

    const reading = (row: WatchRow) => {
        if (!row.contribution) {
            return 'Sem contribuição registrada recente';
        }

        return row.days_without_recognition === null ||
            row.days_without_recognition > attentionDays
            ? 'Atenção: contribuição ainda pouco visível'
            : 'Oportunidade recente';
    };

    return (
        <>
            <Head title="Visão da liderança" />
            <PageContainer>
                <PageHeading
                    title="Uma visão além de cada equipe."
                    description="Acompanhe a cultura de reconhecimento e identifique onde apoiar seus gestores."
                />

                <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <Badge
                        variant="outline"
                        className="rounded-full px-3 py-1.5 font-normal capitalize"
                    >
                        Diretoria / RH · {period}
                    </Badge>
                    <div className="flex items-center gap-2">
                        <Label htmlFor="team-filter">Equipe</Label>
                        <Select value={selectedTeam} onValueChange={changeTeam}>
                            <SelectTrigger
                                id="team-filter"
                                className="w-48 bg-card"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">
                                    Todas as equipes
                                </SelectItem>
                                {teamOptions.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <StatCards
                    stats={[
                        {
                            label: 'Reconhecimentos no mês',
                            value: String(summary.messages),
                            hint: 'Volume de mensagens recebidas',
                        },
                        {
                            label: 'Pessoas reconhecidas',
                            value: `${summary.recognized} de ${summary.members}`,
                            hint: `${percent(summary.recognized, summary.members)} de cobertura`,
                        },
                        {
                            label: 'Sem reconhecimento no mês',
                            value: String(
                                Math.max(
                                    0,
                                    summary.members - summary.recognized,
                                ),
                            ),
                            hint: 'Pessoas que precisam de atenção',
                        },
                    ]}
                />

                <div className="mb-6 grid gap-4 md:grid-cols-2">
                    <Card className="gap-3 bg-positive p-6">
                        <SectionLabel>O que está funcionando</SectionLabel>
                        <h2 className="text-lg font-bold">Sinais positivos</h2>
                        {teams.map((team) => (
                            <p
                                key={team.id}
                                className="text-sm leading-relaxed"
                            >
                                <b>{team.name}</b>
                                <br />
                                {positiveSignal(team)}
                            </p>
                        ))}
                    </Card>
                    <Card className="gap-3 bg-attention p-6">
                        <SectionLabel>Onde apoiar</SectionLabel>
                        <h2 className="text-lg font-bold">Pontos de atenção</h2>
                        {teams.map((team) => (
                            <p
                                key={team.id}
                                className="text-sm leading-relaxed"
                            >
                                <b>{team.name}</b>
                                <br />
                                {attentionSignal(team)}
                            </p>
                        ))}
                    </Card>
                </div>

                <Card className="mb-6 gap-4 p-6">
                    <div>
                        <h2 className="text-lg font-bold">
                            Reconhecimento por equipe
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            Visão conjunta para orientar conversas e ações de
                            apoio.
                        </p>
                    </div>
                    <TeamMetricsTable teams={teams} detailed />
                </Card>

                <Card className="mb-6 gap-4 p-6">
                    <div>
                        <h2 className="text-lg font-bold">
                            Colaboradores para acompanhar
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            Sem reconhecimento neste mês · contribuições
                            registradas e tempo sem reconhecimento
                        </p>
                    </div>
                    {watchlist.length === 0 ? (
                        <p className="py-6 text-center text-muted-foreground">
                            Todas as pessoas foram reconhecidas neste mês.
                        </p>
                    ) : (
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Colaborador</TableHead>
                                    <TableHead>
                                        Contribuição registrada
                                    </TableHead>
                                    <TableHead>
                                        Tempo sem reconhecimento
                                    </TableHead>
                                    <TableHead>Leitura do cenário</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {watchlist.map((row) => (
                                    <TableRow key={row.person.id}>
                                        <TableCell className="py-3">
                                            <PersonLink
                                                personId={row.person.id}
                                                className="flex items-center gap-3"
                                            >
                                                <PersonAvatar
                                                    person={row.person}
                                                    className="size-9"
                                                />
                                                <span>
                                                    <b>{row.person.name}</b>
                                                    {row.team && (
                                                        <span className="block text-xs text-muted-foreground">
                                                            {row.team}
                                                        </span>
                                                    )}
                                                </span>
                                            </PersonLink>
                                        </TableCell>
                                        <TableCell className="whitespace-normal">
                                            {row.contribution ?? '—'}
                                        </TableCell>
                                        <TableCell>
                                            {row.days_without_recognition ===
                                            null
                                                ? 'Nunca reconhecido'
                                                : days(
                                                      row.days_without_recognition,
                                                  )}
                                        </TableCell>
                                        <TableCell>
                                            <ValueBadge>
                                                {reading(row)}
                                            </ValueBadge>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    )}
                    <p className="text-xs text-muted-foreground">
                        Ausência de reconhecimento indica uma oportunidade de
                        atenção. Ela não prova baixo desempenho, nem falta de
                        contribuição.
                    </p>
                </Card>

                <div className="mb-6 grid gap-4 md:grid-cols-2">
                    <Card className="gap-3 p-6">
                        <h2 className="text-lg font-bold">
                            Distribuição e valores
                        </h2>
                        {summary.concentration !== null && (
                            <p>
                                {summary.concentration}% das mensagens chegaram
                                às mesmas 10 pessoas.
                            </p>
                        )}
                        <p className="text-sm text-muted-foreground">
                            Observe se contribuições de outras pessoas estão
                            ficando invisíveis.
                        </p>
                        <div className="flex flex-wrap gap-1.5">
                            {summary.values_present.map((value) => (
                                <ValueBadge key={value}>{value}</ValueBadge>
                            ))}
                        </div>
                        {summary.values_missing.length > 0 && (
                            <p className="text-sm text-muted-foreground">
                                {summary.values_missing.join(', ')} ainda não{' '}
                                {summary.values_missing.length === 1
                                    ? 'foi marcado'
                                    : 'foram marcados'}{' '}
                                neste mês.
                            </p>
                        )}
                    </Card>
                    <Card className="gap-3 p-6">
                        <h2 className="text-lg font-bold">
                            Como agir com esses dados
                        </h2>
                        <ul className="divide-y text-sm">
                            {[
                                'Conversar com gestores sobre pessoas sem reconhecimento.',
                                'Verificar se revisão, teste e ajuda estão sendo registrados no Jira.',
                                'Incentivar reconhecimento entre colegas.',
                                'Acompanhar a evolução de cada equipe ao longo do tempo.',
                            ].map((item) => (
                                <li key={item} className="py-3">
                                    {item}
                                </li>
                            ))}
                        </ul>
                    </Card>
                </div>

                <p className="text-xs text-muted-foreground">
                    As observações se referem ao reconhecimento e à visibilidade
                    do trabalho; avaliações de qualidade ou problemas de
                    desempenho exigem evidências adicionais.
                </p>
            </PageContainer>
        </>
    );
}

Leadership.layout = {
    breadcrumbs: [
        { title: 'Reconhecimentos', href: teamFeed() },
        { title: 'Visão da liderança', href: index() },
    ],
};
