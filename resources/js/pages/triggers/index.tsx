import { Head } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { PageHeading } from '@/components/page-heading';
import { team } from '@/routes/recognitions';
import { index } from '@/routes/triggers';

export default function Triggers() {
    return (
        <>
            <Head title="Gatilhos do gestor" />
            <PageContainer>
                <PageHeading
                    title="Para reconhecer hoje."
                    description="Veja quem contribuiu, entenda o contexto e decida quem reconhecer."
                />
            </PageContainer>
        </>
    );
}

Triggers.layout = {
    breadcrumbs: [
        { title: 'Reconhecimentos', href: team() },
        { title: 'Gatilhos do gestor', href: index() },
    ],
};
