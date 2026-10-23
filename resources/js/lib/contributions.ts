import { CircleCheck, Gem, HandHeart, PenLine } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ContributionKind } from '@/types';

export const contributionIcons: Record<ContributionKind, LucideIcon> = {
    delivery: Gem,
    review: PenLine,
    test: CircleCheck,
    help: HandHeart,
};
