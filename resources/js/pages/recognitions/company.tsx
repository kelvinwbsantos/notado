import { Head } from '@inertiajs/react';
import { Hero } from '@/components/hero';
import { PageContainer } from '@/components/page-container';
import { PageHeading } from '@/components/page-heading';
import { RecognitionFeed } from '@/components/recognition-feed';
import { RecognizeButton } from '@/components/recognize-button';
import { company, team } from '@/routes/recognitions';
import type { FeedFilters, Recognition, ScrollData } from '@/types';

type Props = {
    recognitions: ScrollData<Recognition>;
    filters: FeedFilters;
    values: string[];
};

export default function Company({ recognitions, filters, values }: Props) {
    return (
        <>
            <Head title="Na empresa" />
            <PageContainer>
                <PageHeading
                    title="O talento de todos, à vista."
                    description="Celebre as pessoas e as histórias que movem a nossa empresa."
                >
                    <RecognizeButton />
                </PageHeading>
                <Hero
                    label="Acme · Nossa comunidade"
                    title="Uma cultura forte começa com um obrigado."
                >
                    Conheça as contribuições de outros times e celebre os
                    valores que nos conectam.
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

Company.layout = {
    breadcrumbs: [
        { title: 'Reconhecimentos', href: team() },
        { title: 'Na empresa', href: company() },
    ],
};
