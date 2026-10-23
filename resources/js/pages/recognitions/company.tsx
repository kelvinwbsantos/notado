import { Head } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { PageHeading } from '@/components/page-heading';
import { company, team } from '@/routes/recognitions';

export default function Company() {
    return (
        <>
            <Head title="Na empresa" />
            <PageContainer>
                <PageHeading
                    title="O talento de todos, à vista."
                    description="Celebre as pessoas e as histórias que movem a nossa empresa."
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
