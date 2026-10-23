import type { ReactNode } from 'react';

export function PageHeading({
    title,
    description,
    children,
}: {
    title: string;
    description: string;
    children?: ReactNode;
}) {
    return (
        <div className="mb-7 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 className="mb-2 text-3xl font-bold tracking-tight">
                    {title}
                </h1>
                <p className="text-muted-foreground">{description}</p>
            </div>
            {children}
        </div>
    );
}
