import { Head, Link, router, useForm } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { PageContainer } from '@/components/page-container';
import { PageHeading } from '@/components/page-heading';
import { PersonAvatar } from '@/components/person-avatar';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { cn } from '@/lib/utils';
import { index, update } from '@/routes/admin/people';

type AdminPerson = {
    id: number;
    name: string;
    email: string;
    avatar: string | null;
    team_id: number | null;
    job_title: string | null;
    hired_on: string | null;
    is_admin: boolean;
    jira_account_id: string | null;
};

type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    total: number;
};

type Props = {
    people: Paginated<AdminPerson>;
    teams: { id: number; name: string }[];
    filters: { search: string; team: string };
};

const NO_TEAM = 'none';

/** Laravel's links come as "&laquo; Previous", "1", "Next &raquo;". */
function pageLabel(label: string): string {
    if (label.includes('Previous')) {
        return '‹ Anterior';
    }

    if (label.includes('Next')) {
        return 'Próxima ›';
    }

    return label;
}

function PersonRow({
    person,
    teams,
}: {
    person: AdminPerson;
    teams: Props['teams'];
}) {
    const form = useForm({
        team_id: person.team_id ? String(person.team_id) : NO_TEAM,
        job_title: person.job_title ?? '',
        hired_on: person.hired_on ?? '',
        is_admin: person.is_admin,
    });

    const save = () => {
        form.transform((data) => ({
            ...data,
            team_id: data.team_id === NO_TEAM ? null : Number(data.team_id),
            hired_on: data.hired_on || null,
        }));
        form.patch(update.url(person.id), {
            preserveScroll: true,
            onSuccess: () => form.setDefaults(),
        });
    };

    const error = Object.values(form.errors)[0];

    return (
        <TableRow>
            <TableCell className="py-3">
                <div className="flex items-center gap-3">
                    <PersonAvatar person={person} className="size-9" />
                    <div className="min-w-0">
                        <div className="truncate font-bold">{person.name}</div>
                        <div className="truncate text-xs text-muted-foreground">
                            {person.email}
                        </div>
                    </div>
                </div>
            </TableCell>
            <TableCell>
                <Select
                    value={form.data.team_id}
                    onValueChange={(value) => form.setData('team_id', value)}
                >
                    <SelectTrigger
                        className="w-40"
                        aria-label={`Equipe de ${person.name}`}
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={NO_TEAM}>Sem equipe</SelectItem>
                        {teams.map((team) => (
                            <SelectItem key={team.id} value={String(team.id)}>
                                {team.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </TableCell>
            <TableCell>
                <Input
                    className="w-48"
                    aria-label={`Cargo de ${person.name}`}
                    value={form.data.job_title}
                    onChange={(event) =>
                        form.setData('job_title', event.target.value)
                    }
                />
            </TableCell>
            <TableCell>
                <Input
                    type="date"
                    className="w-40"
                    aria-label={`Data de admissão de ${person.name}`}
                    value={form.data.hired_on}
                    onChange={(event) =>
                        form.setData('hired_on', event.target.value)
                    }
                />
            </TableCell>
            <TableCell>
                <Checkbox
                    aria-label={`${person.name} administra o Notado`}
                    checked={form.data.is_admin}
                    onCheckedChange={(checked) =>
                        form.setData('is_admin', checked === true)
                    }
                />
            </TableCell>
            <TableCell className="text-right">
                <Button
                    size="sm"
                    variant={form.isDirty ? 'default' : 'outline'}
                    disabled={!form.isDirty || form.processing}
                    onClick={save}
                >
                    Salvar
                </Button>
                <InputError message={error} className="mt-1 text-xs" />
            </TableCell>
        </TableRow>
    );
}

export default function AdminPeople({ people, teams, filters }: Props) {
    const [search, setSearch] = useState(filters.search);
    const debounce = useRef<ReturnType<typeof setTimeout>>(undefined);

    const reload = (next: Partial<Props['filters']>) => {
        const query = { ...filters, search, ...next };

        router.get(
            index.url({
                query: {
                    search: query.search || undefined,
                    team: query.team === 'all' ? undefined : query.team,
                },
            }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const changeSearch = (value: string) => {
        setSearch(value);
        clearTimeout(debounce.current);
        debounce.current = setTimeout(() => reload({ search: value }), 350);
    };

    return (
        <>
            <Head title="Pessoas" />
            <PageContainer>
                <PageHeading
                    title="Pessoas"
                    description="Coloque cada pessoa em uma equipe e mantenha cargo e data de admissão em dia."
                />

                <div className="mb-4 flex flex-wrap items-center gap-3">
                    <div className="relative w-full sm:w-72">
                        <Search
                            className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            aria-hidden
                        />
                        <Input
                            type="search"
                            aria-label="Buscar pessoas"
                            placeholder="Nome ou e-mail…"
                            className="bg-card pl-9"
                            value={search}
                            onChange={(event) =>
                                changeSearch(event.target.value)
                            }
                        />
                    </div>
                    <Select
                        value={filters.team}
                        onValueChange={(team) => reload({ team })}
                    >
                        <SelectTrigger
                            className="w-48 bg-card"
                            aria-label="Filtrar por equipe"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">
                                Todas as equipes
                            </SelectItem>
                            <SelectItem value={NO_TEAM}>Sem equipe</SelectItem>
                            {teams.map((team) => (
                                <SelectItem
                                    key={team.id}
                                    value={String(team.id)}
                                >
                                    {team.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <span className="text-sm text-muted-foreground">
                        {people.total}{' '}
                        {people.total === 1 ? 'pessoa' : 'pessoas'}
                    </span>
                </div>

                <Card className="p-2 md:p-4">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Pessoa</TableHead>
                                <TableHead>Equipe</TableHead>
                                <TableHead>Cargo</TableHead>
                                <TableHead>Admissão</TableHead>
                                <TableHead>Admin</TableHead>
                                <TableHead>
                                    <span className="sr-only">Ações</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {people.data.map((person) => (
                                <PersonRow
                                    key={person.id}
                                    person={person}
                                    teams={teams}
                                />
                            ))}
                        </TableBody>
                    </Table>
                    {people.data.length === 0 && (
                        <p className="py-10 text-center text-muted-foreground">
                            Nenhuma pessoa encontrada.
                        </p>
                    )}
                </Card>

                {people.links.length > 3 && (
                    <nav
                        aria-label="Paginação"
                        className="mt-4 flex flex-wrap justify-center gap-1"
                    >
                        {people.links.map((link, position) => (
                            <Button
                                key={position}
                                asChild={link.url !== null}
                                size="sm"
                                variant={link.active ? 'default' : 'outline'}
                                disabled={link.url === null}
                                className={cn(
                                    link.url === null && 'opacity-50',
                                )}
                            >
                                {link.url ? (
                                    <Link href={link.url} preserveScroll>
                                        {pageLabel(link.label)}
                                    </Link>
                                ) : (
                                    <span>{pageLabel(link.label)}</span>
                                )}
                            </Button>
                        ))}
                    </nav>
                )}
            </PageContainer>
        </>
    );
}

AdminPeople.layout = {
    breadcrumbs: [
        { title: 'Administração', href: index() },
        { title: 'Pessoas', href: index() },
    ],
};
