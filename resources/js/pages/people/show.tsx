import { Head, InfiniteScroll, Link, router } from '@inertiajs/react';
import { FolderKanban, Sparkles } from 'lucide-react';
import { ContributionEvidence } from '@/components/contribution-evidence';
import { PageContainer } from '@/components/page-container';
import { PersonAvatar } from '@/components/person-avatar';
import { RecognitionCard } from '@/components/recognition-card';
import { SegmentedTabs } from '@/components/segmented-tabs';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { firstName } from '@/lib/format';
import { show } from '@/routes/people';
import { create, team } from '@/routes/recognitions';
import type { Contribution, Person, Recognition, ScrollData } from '@/types';

type Props = {
    person: Person & { team: string | null; jira_project_key: string | null };
    isSelf: boolean;
    tab: 'public' | 'private';
    recognitions: ScrollData<Recognition>;
    contributions: Contribution[];
};

export default function ShowPerson({
    person,
    isSelf,
    tab,
    recognitions,
    contributions,
}: Props) {
    const changeTab = (next: 'public' | 'private') =>
        router.get(
            show.url(person.id, {
                query: { tab: next === 'private' ? 'private' : undefined },
            }),
            {},
            {
                only: ['recognitions', 'tab'],
                reset: ['recognitions'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );

    return (
        <>
            <Head title={person.name} />
            <PageContainer>
                <div
                    aria-hidden
                    className="relative h-24 overflow-hidden rounded-2xl bg-cream"
                >
                    <span className="absolute -top-8 right-8 text-[110px] leading-none text-brand/30 select-none">
                        ✦ ✧ ✦
                    </span>
                </div>
                <div className="relative -mt-8 flex flex-wrap items-center gap-5 px-2 pb-6 md:px-7">
                    <PersonAvatar
                        person={person}
                        className="size-24 border-6 border-background text-3xl"
                    />
                    <div className="min-w-0">
                        <h1 className="text-2xl font-bold tracking-tight">
                            {person.name}
                        </h1>
                        {person.job_title && (
                            <p className="text-muted-foreground">
                                {person.job_title}
                            </p>
                        )}
                        {person.team && (
                            <p className="mt-1 inline-flex items-center gap-1.5 text-sm text-muted-foreground">
                                <FolderKanban className="size-4" aria-hidden />
                                {person.team}
                                {person.jira_project_key &&
                                    ` · Projeto ${person.jira_project_key} no Jira`}
                            </p>
                        )}
                    </div>
                    {!isSelf && (
                        <Button
                            asChild
                            size="lg"
                            className="font-bold md:ml-auto"
                        >
                            <Link
                                href={create({
                                    query: { recipient: person.id },
                                })}
                            >
                                <Sparkles /> Reconhecer {firstName(person.name)}
                            </Link>
                        </Button>
                    )}
                </div>

                <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h2 className="text-lg font-bold">
                        Histórico de reconhecimento
                    </h2>
                    <SegmentedTabs
                        label="Tipo de reconhecimento"
                        value={tab}
                        options={[
                            { value: 'public', label: 'Públicos' },
                            {
                                value: 'private',
                                label: isSelf
                                    ? 'Privados recebidos'
                                    : 'Privados enviados por mim',
                            },
                        ]}
                        onChange={changeTab}
                    />
                </div>

                <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
                    <section>
                        {tab === 'private' && (
                            <p className="mb-3 text-sm text-muted-foreground">
                                {isSelf
                                    ? 'Mensagens privadas que você recebeu. Só você e quem enviou podem ver.'
                                    : 'Você está vendo apenas mensagens privadas que enviou a esta pessoa.'}
                            </p>
                        )}
                        {recognitions.data.length === 0 ? (
                            <Card className="items-center py-10 text-muted-foreground">
                                Nenhum reconhecimento por aqui ainda.
                            </Card>
                        ) : (
                            <InfiniteScroll
                                data="recognitions"
                                className="space-y-4"
                                loading={
                                    <div className="flex justify-center py-4">
                                        <Spinner />
                                    </div>
                                }
                            >
                                {recognitions.data.map((recognition) => (
                                    <RecognitionCard
                                        key={recognition.id}
                                        recognition={recognition}
                                    />
                                ))}
                            </InfiniteScroll>
                        )}
                    </section>

                    <aside>
                        <Card className="gap-4 p-5">
                            <div className="text-[10px] font-bold tracking-[0.15em] text-muted-foreground uppercase">
                                Contribuições registradas
                            </div>
                            {contributions.length > 0 ? (
                                <ContributionEvidence
                                    contributions={contributions}
                                />
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    Nenhuma contribuição registrada nos últimos
                                    90 dias.
                                </p>
                            )}
                            <p className="text-xs leading-relaxed text-muted-foreground">
                                Entregar, revisar, testar e ajudar são
                                contribuições distintas. Estes fatos apoiam a
                                escrita humana.
                            </p>
                        </Card>
                    </aside>
                </div>
            </PageContainer>
        </>
    );
}

ShowPerson.layout = {
    breadcrumbs: [
        { title: 'Reconhecimentos', href: team() },
        { title: 'Perfil do colaborador', href: team() },
    ],
};
