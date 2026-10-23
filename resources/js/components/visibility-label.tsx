import { Building2, Lock, UserRound, Users } from 'lucide-react';
import type { Visibility } from '@/types';

const icons = {
    team: Users,
    company: Building2,
    profile: UserRound,
    private: Lock,
} satisfies Record<Visibility, unknown>;

export function VisibilityLabel({
    visibility,
    label,
}: {
    visibility: Visibility;
    label: string;
}) {
    const Icon = icons[visibility];

    return (
        <span className="inline-flex items-center gap-1.5">
            <Icon className="size-4" aria-hidden />
            {label}
        </span>
    );
}
