import { ArrowRight } from 'lucide-react';
import { PersonAvatar } from '@/components/person-avatar';
import { PersonLink } from '@/components/person-link';
import { PriorityBadge } from '@/components/priority-badge';
import { Card } from '@/components/ui/card';
import type { QueueEntry } from '@/types';

export function TriggerTile({
    entry,
    teamName,
    onOpen,
}: {
    entry: QueueEntry;
    teamName: string;
    onOpen: () => void;
}) {
    const [primary] = entry.triggers;
    const { person } = entry;

    return (
        <Card className="min-w-[245px] flex-1 snap-start gap-0 p-6 transition hover:-translate-y-0.5 hover:border-brand-ink md:max-w-[420px]">
            <PersonLink
                personId={person.id}
                label={`Abrir perfil de ${person.name}`}
                className="w-fit rounded-full"
            >
                <PersonAvatar person={person} className="size-16 text-xl" />
            </PersonLink>
            <h3 className="mt-4 text-xl font-bold">
                <PersonLink personId={person.id}>{person.name}</PersonLink>
            </h3>
            <div className="text-xs text-muted-foreground">
                {[person.job_title, teamName].filter(Boolean).join(' · ')}
            </div>
            <div className="mt-3">
                <PriorityBadge occasion={primary.date_sensitive}>
                    {primary.tag}
                </PriorityBadge>
            </div>
            <p className="my-4 min-h-14 text-sm leading-relaxed text-muted-foreground">
                {primary.title}
            </p>
            <div className="border-t pt-3">
                <button
                    type="button"
                    onClick={onOpen}
                    aria-label={`Ver contribuição de ${person.name}`}
                    className="flex w-full items-center justify-between rounded-sm text-sm font-bold focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    Ver contribuição <ArrowRight className="size-4" />
                </button>
            </div>
        </Card>
    );
}
