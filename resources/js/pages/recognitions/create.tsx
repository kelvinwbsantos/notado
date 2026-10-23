import { Head } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { PageHeading } from '@/components/page-heading';
import { create, team } from '@/routes/recognitions';

export default function Create() {
    return (
        <>
            <Head title="Reconhecer alguém" />
            <PageContainer>
                <PageHeading
                    title="Faça alguém se sentir notado."
                    description="Conte o que aconteceu, por que fez a diferença e o que você valoriza."
                />
            </PageContainer>
        </>
    );
}

Create.layout = {
    breadcrumbs: [
        { title: 'Reconhecimentos', href: team() },
        { title: 'Novo reconhecimento', href: create() },
    ],
};
