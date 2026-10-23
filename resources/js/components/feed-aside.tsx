import { Card } from '@/components/ui/card';

const contributions = [
    '◇ Entregar uma solução',
    '✓ Testar e encontrar um erro',
    '↗ Revisar e melhorar uma entrega',
    '♡ Ajudar um colega a avançar',
];

function SectionLabel({ children }: { children: React.ReactNode }) {
    return (
        <div className="text-[10px] font-bold tracking-[0.15em] text-muted-foreground uppercase">
            {children}
        </div>
    );
}

export function FeedAside({ values }: { values: string[] }) {
    return (
        <aside className="hidden space-y-4 xl:block">
            <Card className="gap-0 p-5">
                <SectionLabel>Trabalho que merece ser visto</SectionLabel>
                <h2 className="mt-3 text-lg font-bold">Cada papel importa</h2>
                <ul className="my-3 divide-y text-sm">
                    {contributions.map((item) => (
                        <li key={item} className="py-3">
                            {item}
                        </li>
                    ))}
                </ul>
                <p className="text-xs leading-relaxed text-muted-foreground">
                    O responsável do card é uma parte da história. Reconheça
                    também quem contribuiu nos bastidores.
                </p>
            </Card>
            <Card className="gap-0 p-5">
                <SectionLabel>Nossa cultura, na prática</SectionLabel>
                <ul className="mt-2 divide-y text-sm">
                    {values.map((value) => (
                        <li key={value} className="py-3">
                            ✦ {value}
                        </li>
                    ))}
                </ul>
            </Card>
        </aside>
    );
}
