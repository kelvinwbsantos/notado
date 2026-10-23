import { ExternalLink } from 'lucide-react';
import { ValueBadge } from '@/components/value-badge';
import { timeAgo } from '@/lib/format';
import type { Contribution } from '@/types';

export function ContributionEvidence({
    contributions,
    reason,
}: {
    contributions: Contribution[];
    reason?: string;
}) {
    return (
        <section className="rounded-xl border bg-cream/60 p-5">
            <div className="text-[10px] font-bold tracking-[0.15em] text-muted-foreground uppercase">
                Fatos da contribuição · Jira
            </div>
            <ul className="mt-2 space-y-3">
                {contributions.map((contribution) => (
                    <li key={contribution.id} className="text-sm">
                        <div className="flex flex-wrap items-center gap-2">
                            <ValueBadge>{contribution.kind_label}</ValueBadge>
                            {contribution.issue &&
                                (contribution.issue.url ? (
                                    <a
                                        href={contribution.issue.url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex items-center gap-1 font-bold underline underline-offset-4"
                                        title={contribution.issue.summary}
                                    >
                                        {contribution.issue.key}
                                        <ExternalLink className="size-3.5" />
                                    </a>
                                ) : (
                                    <strong title={contribution.issue.summary}>
                                        {contribution.issue.key}
                                    </strong>
                                ))}
                        </div>
                        <p className="mt-1 text-xs text-muted-foreground">
                            {contribution.description}
                            {contribution.confirmed_by &&
                                ` · confirmado por ${contribution.confirmed_by}`}
                            {' · '}
                            {timeAgo(contribution.occurred_at).toLowerCase()}
                        </p>
                    </li>
                ))}
            </ul>
            {reason && (
                <p className="mt-3 text-xs text-muted-foreground">{reason}.</p>
            )}
        </section>
    );
}
