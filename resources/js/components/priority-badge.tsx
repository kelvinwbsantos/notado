import { Badge } from '@/components/ui/badge';

export function PriorityBadge({ children }: { children: React.ReactNode }) {
    return (
        <Badge className="rounded-full border-transparent bg-priority px-2.5 py-1 font-normal text-priority-foreground">
            {children}
        </Badge>
    );
}
