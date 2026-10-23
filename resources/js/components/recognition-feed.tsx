import { InfiniteScroll, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useRef, useState } from 'react';
import { FeedAside } from '@/components/feed-aside';
import { RecognitionCard } from '@/components/recognition-card';
import { SegmentedTabs } from '@/components/segmented-tabs';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import type { FeedFilters, Recognition, ScrollData } from '@/types';

export function RecognitionFeed({
    recognitions,
    filters,
    values,
}: {
    recognitions: ScrollData<Recognition>;
    filters: FeedFilters;
    values: string[];
}) {
    const [search, setSearch] = useState(filters.search);
    const debounce = useRef<ReturnType<typeof setTimeout>>(undefined);

    const reload = (next: Partial<FeedFilters>) => {
        const query = { ...filters, search, ...next };

        router.get(
            window.location.pathname,
            {
                filter: query.filter === 'sent' ? 'sent' : undefined,
                search: query.search || undefined,
            },
            {
                only: ['recognitions', 'filters'],
                reset: ['recognitions'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const changeSearch = (value: string) => {
        setSearch(value);
        clearTimeout(debounce.current);
        debounce.current = setTimeout(() => reload({ search: value }), 350);
    };

    return (
        <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_280px]">
            <div>
                <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <SegmentedTabs
                        label="Filtrar reconhecimentos"
                        value={filters.filter}
                        options={[
                            { value: 'all', label: 'Todos' },
                            { value: 'sent', label: 'Enviados por mim' },
                        ]}
                        onChange={(filter) => reload({ filter })}
                    />
                    <div className="relative w-full sm:w-56">
                        <Search
                            className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            aria-hidden
                        />
                        <Input
                            type="search"
                            aria-label="Buscar reconhecimentos"
                            placeholder="Buscar no mural…"
                            value={search}
                            onChange={(event) =>
                                changeSearch(event.target.value)
                            }
                            className="bg-card pl-9"
                        />
                    </div>
                </div>

                {recognitions.data.length === 0 ? (
                    <Card className="items-center py-10 text-muted-foreground">
                        Nenhum reconhecimento encontrado.
                    </Card>
                ) : (
                    <InfiniteScroll
                        data="recognitions"
                        className="space-y-4"
                        loading={
                            <div className="flex justify-center py-4">
                                <Spinner />
                            </div>
                        }
                    >
                        {recognitions.data.map((recognition) => (
                            <RecognitionCard
                                key={recognition.id}
                                recognition={recognition}
                            />
                        ))}
                    </InfiniteScroll>
                )}
            </div>
            <FeedAside values={values} />
        </div>
    );
}
