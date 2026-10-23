import { Head } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { PageHeading } from '@/components/page-heading';
import { index } from '@/routes/leadership';
import { team } from '@/routes/recognitions';

export default function Leadership() {
    return (
        <>
            <Head title="Visão da liderança" />
            <PageContainer>
                <PageHeading
                    title="Uma visão além de cada equipe."
                    description="Acompanhe a cultura de reconhecimento e identifique onde apoiar seus gestores."
                />
            </PageContainer>
        </>
    );
}

Leadership.layout = {
    breadcrumbs: [
        { title: 'Reconhecimentos', href: team() },
        { title: 'Visão da liderança', href: index() },
    ],
};
