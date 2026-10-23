import { CelebrateButton } from '@/components/celebrate-button';
import { PersonAvatar } from '@/components/person-avatar';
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
                <PersonAvatar person={sender} />
                <div className="min-w-0">
                    <strong className="text-sm">{sender.name}</strong>
                    <div className="text-xs text-muted-foreground">
                        reconheceu{' '}
                        <strong className="text-foreground">
                            {recipient.name}
                        </strong>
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
