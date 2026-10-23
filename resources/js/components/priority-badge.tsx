import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

export function PriorityBadge({
    children,
    occasion = false,
}: {
    children: React.ReactNode;
    occasion?: boolean;
}) {
    return (
        <Badge
            className={cn(
                'rounded-full border-transparent px-2.5 py-1 font-normal',
                occasion
                    ? 'bg-primary font-bold text-primary-foreground'
                    : 'bg-priority text-priority-foreground',
            )}
        >
            {children}
        </Badge>
    );
}
