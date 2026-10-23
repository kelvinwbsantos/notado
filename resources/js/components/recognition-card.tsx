import { CelebrateButton } from '@/components/celebrate-button';
import { PersonAvatar } from '@/components/person-avatar';
import { PersonLink } from '@/components/person-link';
import { Card } from '@/components/ui/card';
import { ValueBadge } from '@/components/value-badge';
import { VisibilityLabel } from '@/components/visibility-label';
import { timeAgo } from '@/lib/format';
import type { Recognition } from '@/types';

export function RecognitionCard({ recognition }: { recognition: Recognition }) {
    const { sender, recipient } = recognition;

    return (
        <Card className="gap-0 p-5 md:p-6">
            <div className="flex items-center gap-3">
                <PersonLink
                    personId={sender.id}
                    label={`Abrir perfil de ${sender.name}`}
                    className="rounded-full"
                >
                    <PersonAvatar person={sender} />
                </PersonLink>
                <div className="min-w-0">
                    <PersonLink
                        personId={sender.id}
                        className="text-sm font-bold"
                    >
                        {sender.name}
                    </PersonLink>
                    <div className="text-xs text-muted-foreground">
                        reconheceu{' '}
                        <PersonLink
                            personId={recipient.id}
                            className="font-bold text-foreground"
                        >
                            {recipient.name}
                        </PersonLink>
                    </div>
                </div>
                <time
                    dateTime={recognition.created_at}
                    className="ml-auto shrink-0 text-xs text-muted-foreground"
                >
                    {timeAgo(recognition.created_at)}
                </time>
            </div>

            <p className="my-5 text-base leading-relaxed">
                {recognition.title && (
                    <strong className="block">{recognition.title}</strong>
                )}
                {recognition.message}
            </p>

            <div className="flex flex-wrap gap-1.5">
                {recognition.values.map((value) => (
                    <ValueBadge key={value}>✦ {value}</ValueBadge>
                ))}
            </div>

            <div className="mt-5 flex flex-wrap items-center gap-x-4 gap-y-2 border-t pt-3 text-sm text-muted-foreground">
                <CelebrateButton recognition={recognition} />
                <VisibilityLabel
                    visibility={recognition.visibility}
                    label={recognition.visibility_label}
                />
            </div>
        </Card>
    );
}
