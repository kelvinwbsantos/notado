import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { Hero } from '@/components/hero';
import { PageContainer } from '@/components/page-container';
import { PageHeading } from '@/components/page-heading';
import { StatCards } from '@/components/stat-cards';
import { TeamMetricsTable } from '@/components/team-metrics-table';
import { QueueDialog } from '@/components/triggers/queue-dialog';
import { TriggerDialog } from '@/components/triggers/trigger-dialog';
import { TriggerTile } from '@/components/triggers/trigger-tile';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ValueBadge } from '@/components/value-badge';
import { days, percent } from '@/lib/format';
import { team as teamFeed } from '@/routes/recognitions';
import { index } from '@/routes/triggers';
import type { QueueEntry, SummaryMetrics, TeamMetrics } from '@/types';

type Props = {
    team: { name: string; jira_project_key: string | null };
    queue: QueueEntry[];
    company: SummaryMetrics;
    teams: TeamMetrics[];
    period: string;
};

const VISIBLE = 3;

export default function Triggers({
    team,
    queue,
    company,
    teams,
    period,
}: Props) {
    const [openPersonId, setOpenPersonId] = useState<number | null>(null);
    const [showAll, setShowAll] = useState(false);
    const visible = queue.slice(0, VISIBLE);
    const openEntry =
        queue.find((entry) => entry.person.id === openPersonId) ?? null;

    return (
        <>
            <Head title="Gatilhos do gestor" />
            <PageContainer>
                <PageHeading
                    title="Para reconhecer hoje."
                    description="Veja quem contribuiu, entenda o contexto e decida quem reconhecer."
                />
                <Hero
                    label={`${team.name}${team.jira_project_key ? ` · Projeto ${team.jira_project_key} no Jira` : ''}`}
                    title="Uma pessoa. Uma contribuição que merece ser vista."
                    symbol="ϟ"
                >
                    Escolha um colaborador na faixa abaixo para conhecer os
                    fatos. Você pode reconhecer agora ou deixar a oportunidade
                    para depois.
                </Hero>

                <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h2 className="flex items-center gap-2 text-lg font-bold">
                        Na sua fila
                        <Badge
                            variant="outline"
                            className="rounded-full font-normal"
                        >
                            {visible.length} de {queue.length}{' '}
                            {queue.length === 1 ? 'pessoa' : 'pessoas'}
                        </Badge>
                    </h2>
                    <div className="flex items-center gap-3">
                        <span className="text-xs text-muted-foreground">
                            Até {VISIBLE} por vez
                        </span>
                        <Button
                            variant="outline"
                            disabled={queue.length === 0}
                            onClick={() => setShowAll(true)}
                        >
                            Ver todos
                        </Button>
                    </div>
                </div>

                {queue.length === 0 ? (
                    <Card className="items-center py-10 text-muted-foreground">
                        Tudo em dia! Novas contribuições aparecerão aqui.
                    </Card>
                ) : (
                    <>
                        <div
                            className="flex snap-x gap-4 overflow-x-auto px-0.5 pt-1 pb-4"
                            aria-label="Colaboradores na fila de reconhecimento"
                        >
                            {visible.map((entry) => (
                                <TriggerTile
                                    key={entry.person.id}
                                    entry={entry}
                                    teamName={team.name}
                                    onOpen={() =>
                                        setOpenPersonId(entry.person.id)
                                    }
                                />
                            ))}
                        </div>
                        <p className="mt-2 rounded-xl border border-dashed border-brand-ink/40 bg-cream/50 px-5 py-4 text-sm leading-relaxed">
                            Aniversários e tempo de empresa aparecem primeiro
                            enquanto a data está próxima. Ao escolher{' '}
                            <b>“Agora não”</b>, a pessoa vai para o fim da fila.
                        </p>
                    </>
                )}

                <div className="mt-10 mb-5">
                    <h2 className="text-lg font-bold">
                        Acompanhe o reconhecimento
                    </h2>
                    <p className="text-muted-foreground">
                        Visão da empresa · {period}
                    </p>
                </div>
                <StatCards
                    stats={[
                        {
                            label: 'Pessoas reconhecidas no mês',
                            value: `${company.recognized} de ${company.members}`,
                            hint: `${percent(company.recognized, company.members)} das pessoas receberam reconhecimento`,
                        },
                        {
                            label: 'Tempo até receber reconhecimento',
                            value: days(company.median_latency_days),
                            hint: 'Mediana entre contribuição e reconhecimento',
                        },
                        {
                            label: 'Concentração das mensagens',
                            value:
                                company.concentration === null
                                    ? '—'
                                    : `${company.concentration}%`,
                            hint: 'Mensagens destinadas às mesmas 10 pessoas',
                        },
                    ]}
                />
                <Card className="gap-4 p-6">
                    <div>
                        <h2 className="text-lg font-bold">
                            Visão da organização
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            Indicadores para entender a distribuição do
                            reconhecimento.
                        </p>
                    </div>
                    <TeamMetricsTable teams={teams} />
                    {company.peer_share !== null && (
                        <div>
                            <ValueBadge>
                                Origem: líderes {100 - company.peer_share}% ·
                                colegas {company.peer_share}%
                            </ValueBadge>
                        </div>
                    )}
                    <p className="text-xs leading-relaxed text-muted-foreground">
                        {company.values_present.length > 0 &&
                            `Valores presentes: ${company.values_present.join(', ').toLowerCase()}. `}
                        {company.values_missing.length > 0 &&
                            `${company.values_missing.join(', ')} ainda não ${company.values_missing.length === 1 ? 'apareceu' : 'apareceram'} neste mês. `}
                        Concentração indica se as mensagens chegam sempre às
                        mesmas pessoas.
                    </p>
                </Card>
            </PageContainer>

            <TriggerDialog
                entry={openEntry}
                teamName={team.name}
                onClose={() => setOpenPersonId(null)}
            />
            <QueueDialog
                open={showAll}
                queue={queue}
                onOpenChange={setShowAll}
                onSelect={(entry) => {
                    setShowAll(false);
                    setOpenPersonId(entry.person.id);
                }}
            />
        </>
    );
}

Triggers.layout = {
    breadcrumbs: [
        { title: 'Reconhecimentos', href: teamFeed() },
        { title: 'Gatilhos do gestor', href: index() },
    ],
};
