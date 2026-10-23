import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { show } from '@/routes/people';

export function PersonLink({
    personId,
    children,
    className,
    label,
}: {
    personId: number;
    children: ReactNode;
    className?: string;
    label?: string;
}) {
    return (
        <Link
            href={show(personId)}
            aria-label={label}
            className={cn(
                'rounded-sm underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                className,
            )}
        >
            {children}
        </Link>
    );
}
