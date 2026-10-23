import { Card } from '@/components/ui/card';

export type Stat = {
    label: string;
    value: string;
    hint: string;
};

export function StatCards({ stats }: { stats: Stat[] }) {
    return (
        <div className="mb-7 grid gap-3 sm:grid-cols-3 md:gap-4">
            {stats.map((stat) => (
                <Card key={stat.label} className="gap-1 p-5">
                    <span className="text-xs text-muted-foreground">
                        {stat.label}
                    </span>
                    <strong className="mt-2 text-3xl tracking-tight">
                        {stat.value}
                    </strong>
                    <span className="text-xs text-chart-2">{stat.hint}</span>
                </Card>
            ))}
        </div>
    );
}
