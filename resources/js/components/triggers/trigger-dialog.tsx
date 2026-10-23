import { Link, router } from '@inertiajs/react';
import { PersonAvatar } from '@/components/person-avatar';
import { PersonLink } from '@/components/person-link';
import { PriorityBadge } from '@/components/priority-badge';
import { TriggerEvidence } from '@/components/trigger-evidence';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { create } from '@/routes/recognitions';
import { defer } from '@/routes/triggers';
import type { QueueEntry } from '@/types';

export function TriggerDialog({
    entry,
    teamName,
    onClose,
}: {
    entry: QueueEntry | null;
    teamName: string;
    onClose: () => void;
}) {
    const primary = entry?.triggers[0];

    const deferPerson = () => {
        if (!entry) {
            return;
        }

        router.post(defer(entry.person.id), {}, { preserveScroll: true });
        onClose();
    };

    return (
        <Dialog
            open={entry !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                {entry && primary && (
                    <>
                        <div className="flex items-center gap-4 pr-6">
                            <PersonAvatar
                                person={entry.person}
                                className="size-16 text-xl"
                            />
                            <div>
                                <DialogTitle className="text-xl">
                                    <PersonLink personId={entry.person.id}>
                                        {entry.person.name}
                                    </PersonLink>
                                </DialogTitle>
                                <DialogDescription>
                                    {[entry.person.job_title, teamName]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </DialogDescription>
                            </div>
                        </div>

                        <div>
                            <PriorityBadge occasion={primary.date_sensitive}>
                                {primary.tag}
                            </PriorityBadge>
                            <h3 className="mt-4 text-lg font-bold">
                                Por que considerar este reconhecimento?
                            </h3>
                            <p className="mt-2 leading-relaxed">
                                {primary.summary}
                            </p>
                        </div>

                        {entry.triggers.map((trigger) => (
                            <TriggerEvidence
                                key={trigger.id}
                                trigger={trigger}
                            />
                        ))}

                        <p className="text-xs text-muted-foreground">
                            Você conhece o contexto. Os fatos apoiam sua
                            decisão; a mensagem será escrita por você.
                        </p>

                        <div className="flex flex-col-reverse justify-end gap-3 sm:flex-row">
                            <Button
                                variant="outline"
                                size="lg"
                                onClick={deferPerson}
                            >
                                Agora não · Fim da fila
                            </Button>
                            <Button asChild size="lg" className="font-bold">
                                <Link
                                    href={create({
                                        query: { trigger: primary.id },
                                    })}
                                >
                                    Sim, reconhecer →
                                </Link>
                            </Button>
                        </div>
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}
