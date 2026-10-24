import { Head } from '@inertiajs/react';
import { Hero } from '@/components/hero';
import { PageContainer } from '@/components/page-container';
import { PageHeading } from '@/components/page-heading';
import { RecognitionFeed } from '@/components/recognition-feed';
import { RecognizeButton } from '@/components/recognize-button';
import { team } from '@/routes/recognitions';
import type { FeedFilters, Recognition, ScrollData } from '@/types';

type Props = {
    recognitions: ScrollData<Recognition>;
    filters: FeedFilters;
    teamName: string | null;
    values: string[];
};

export default function Team({
    recognitions,
    filters,
    teamName,
    values,
}: Props) {
    return (
        <>
            <Head title="Minha equipe" />
            <PageContainer>
                <PageHeading
                    title="Pequenas atitudes. Grande impacto."
                    description="Um espaço para valorizar quem constrói com você, todos os dias."
                >
                    <RecognizeButton />
                </PageHeading>
                {!teamName && (
                    <p
                        role="status"
                        className="mb-6 rounded-xl border border-dashed border-brand-ink/40 bg-cream/50 px-5 py-4 text-sm leading-relaxed"
                    >
                        Você ainda não faz parte de uma equipe, por isso este
                        mural está vazio. Peça a um administrador do Notado para
                        incluir você. Enquanto isso, veja o que acontece em{' '}
                        <b>Na empresa</b>.
                    </p>
                )}
                <Hero
                    label={teamName ? `Equipe de ${teamName}` : 'Sua equipe'}
                    title="Seu reconhecimento pode mudar o dia de alguém."
                >
                    Não precisa esperar uma grande entrega. O cuidado, a
                    iniciativa e a parceria também merecem ser notados.
                </Hero>
                <RecognitionFeed
                    recognitions={recognitions}
                    filters={filters}
                    values={values}
                />
            </PageContainer>
        </>
    );
}

Team.layout = {
    breadcrumbs: [
        { title: 'Reconhecimentos', href: team() },
        { title: 'Minha equipe', href: team() },
    ],
};
