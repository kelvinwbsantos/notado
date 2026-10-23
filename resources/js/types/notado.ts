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

export type TriggerRule =
    | 'unrecognized_contribution'
    | 'first_delivery'
    | 'confirmed_help'
    | 'test_contribution'
    | 'review'
    | 'birthday'
    | 'work_anniversary';

export type Trigger = {
    id: number;
    kind: ContributionKind | null;
    rule: TriggerRule;
    title: string;
    summary: string;
    tag: string;
    reason: string;
    date_sensitive: boolean;
    due_on: string | null;
    days_until: number | null;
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

export type QueueEntry = {
    person: Person;
    days_without_recognition: number | null;
    occasion_on: string | null;
    deferred: boolean;
    deferred_at: string | null;
    triggers: Trigger[];
};

export type TeamMetrics = {
    id: number;
    name: string;
    jira_project_key: string | null;
    members: number;
    recognized: number;
    unrecognized: number;
    messages: number;
    median_latency_days: number | null;
    peer_share: number | null;
};

export type SummaryMetrics = {
    members: number;
    recognized: number;
    messages: number;
    median_latency_days: number | null;
    concentration: number | null;
    peer_share: number | null;
    values_present: string[];
    values_missing: string[];
};
