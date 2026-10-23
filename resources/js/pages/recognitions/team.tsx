import { Head } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { PageHeading } from '@/components/page-heading';
import { team } from '@/routes/recognitions';

export default function Team() {
    return (
        <>
            <Head title="Minha equipe" />
            <PageContainer>
                <PageHeading
                    title="Pequenas atitudes. Grande impacto."
                    description="Um espaço para valorizar quem constrói com você, todos os dias."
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
