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
