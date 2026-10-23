import { Cake, PartyPopper } from 'lucide-react';
import { longDate } from '@/lib/format';
import type { Trigger } from '@/types';

export function OccasionCard({ trigger }: { trigger: Trigger }) {
    const Icon = trigger.rule === 'birthday' ? Cake : PartyPopper;

    return (
        <section className="flex gap-4 rounded-xl border bg-cream/60 p-5">
            <div className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary text-primary-foreground">
                <Icon className="size-5" aria-hidden />
            </div>
            <div>
                <div className="text-[10px] font-bold tracking-[0.15em] text-muted-foreground uppercase">
                    Data especial
                </div>
                <p className="mt-1 font-bold">
                    {trigger.title}
                    {trigger.due_on && (
                        <span className="font-normal">
                            {' · '}
                            {longDate(trigger.due_on)}
                        </span>
                    )}
                </p>
                <p className="mt-1 text-xs text-muted-foreground">
                    {trigger.reason}. Sensível à data: aparece no topo da fila
                    até dois dias depois.
                </p>
            </div>
        </section>
    );
}
