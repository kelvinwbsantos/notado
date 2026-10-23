import { router, useHttp } from '@inertiajs/react';
import { Command as CommandPrimitive } from 'cmdk';
import { Search } from 'lucide-react';
import { useRef, useState } from 'react';
import { PersonAvatar } from '@/components/person-avatar';
import {
    Command,
    CommandEmpty,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import {
    Popover,
    PopoverAnchor,
    PopoverContent,
} from '@/components/ui/popover';
import { search, show } from '@/routes/people';
import type { Person } from '@/types';

type SearchResult = Person & { team: string | null };

export function PeopleSearch() {
    const [open, setOpen] = useState(false);
    const [term, setTerm] = useState('');
    const [results, setResults] = useState<SearchResult[]>([]);
    const debounce = useRef<ReturnType<typeof setTimeout>>(undefined);
    const http = useHttp<Record<string, never>, SearchResult[]>(
        'get',
        search.url(),
        {},
    );

    const find = (value: string) => {
        http.cancel();
        http.get(search.url({ query: { q: value } }))
            .then(setResults)
            .catch(() => setResults([]));
    };

    const changeTerm = (value: string) => {
        setTerm(value);
        setOpen(true);
        clearTimeout(debounce.current);
        debounce.current = setTimeout(() => find(value), 200);
    };

    const openResults = () => {
        setOpen(true);

        if (results.length === 0) {
            find(term);
        }
    };

    const select = (person: SearchResult) => {
        setOpen(false);
        setTerm('');
        router.visit(show(person.id));
    };

    return (
        <Command
            shouldFilter={false}
            className="w-40 overflow-visible bg-transparent sm:w-60"
            label="Buscar colaborador"
        >
            <Popover open={open} onOpenChange={setOpen}>
                <PopoverAnchor asChild>
                    <div className="relative">
                        <Search
                            className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            aria-hidden
                        />
                        <CommandPrimitive.Input
                            value={term}
                            onValueChange={changeTerm}
                            onFocus={openResults}
                            onKeyDown={(event) => {
                                if (event.key === 'Escape') {
                                    setOpen(false);
                                }
                            }}
                            placeholder="Buscar colaborador…"
                            aria-label="Buscar colaborador"
                            className="h-9 w-full rounded-md border border-input bg-background pr-3 pl-9 text-sm outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        />
                    </div>
                </PopoverAnchor>
                <PopoverContent
                    align="end"
                    className="w-72 p-1"
                    onOpenAutoFocus={(event) => event.preventDefault()}
                    onInteractOutside={(event) => {
                        if (
                            event.target instanceof Element &&
                            event.target.closest('[cmdk-input]')
                        ) {
                            event.preventDefault();
                        }
                    }}
                >
                    <CommandList>
                        <CommandEmpty>
                            {http.processing
                                ? 'Buscando…'
                                : 'Nenhum colaborador encontrado.'}
                        </CommandEmpty>
                        {results.map((person) => (
                            <CommandItem
                                key={person.id}
                                value={String(person.id)}
                                onSelect={() => select(person)}
                                className="gap-3 py-2"
                            >
                                <PersonAvatar
                                    person={person}
                                    className="size-9"
                                />
                                <div className="min-w-0">
                                    <div className="truncate font-bold">
                                        {person.name}
                                    </div>
                                    <div className="truncate text-xs text-muted-foreground">
                                        {[person.job_title, person.team]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </div>
                                </div>
                            </CommandItem>
                        ))}
                    </CommandList>
                </PopoverContent>
            </Popover>
        </Command>
    );
}
