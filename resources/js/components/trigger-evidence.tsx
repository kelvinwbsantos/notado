import { ContributionEvidence } from '@/components/contribution-evidence';
import { OccasionCard } from '@/components/occasion-card';
import type { Trigger } from '@/types';

export function TriggerEvidence({ trigger }: { trigger: Trigger }) {
    return trigger.date_sensitive ? (
        <OccasionCard trigger={trigger} />
    ) : (
        <ContributionEvidence
            contributions={trigger.contributions}
            reason={trigger.reason}
        />
    );
}
