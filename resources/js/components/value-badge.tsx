import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

export function ValueBadge({
    children,
    className,
}: {
    children: React.ReactNode;
    className?: string;
}) {
    return (
        <Badge
            className={cn(
                'rounded-md border-transparent bg-value px-2.5 py-1.5 font-normal whitespace-normal text-value-foreground',
                className,
            )}
        >
            {children}
        </Badge>
    );
}
