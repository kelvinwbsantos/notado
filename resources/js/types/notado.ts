export type Person = {
    id: number;
    name: string;
    job_title: string | null;
    avatar: string | null;
};

export type Visibility = 'team' | 'company' | 'profile' | 'private';

export type Recognition = {
    id: number;
    title: string | null;
    message: string;
    values: string[];
    visibility: Visibility;
    visibility_label: string;
    created_at: string;
    sender: Person;
    recipient: Person;
    celebrations_count: number;
    celebrated: boolean;
    can_celebrate: boolean;
};

export type ScrollData<T> = {
    data: T[];
};

export type FeedFilters = {
    filter: 'all' | 'sent';
    search: string;
};

export type ContributionKind = 'delivery' | 'review' | 'test' | 'help';

export type Contribution = {
    id: number;
    kind: ContributionKind;
    kind_label: string;
    description: string;
    occurred_at: string;
    confirmed_by: string | null;
    issue: { key: string; summary: string; url: string | null } | null;
};

export type Trigger = {
    id: number;
    kind: ContributionKind;
    title: string;
    summary: string;
    tag: string;
    reason: string;
    days_without_recognition: number | null;
    person: Person;
    contributions: Contribution[];
};

export type CultureValue = {
    id: number;
    name: string;
};

export type Option<T extends string = string> = {
    value: T;
    label: string;
};
