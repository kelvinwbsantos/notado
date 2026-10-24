import { Head, Link, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { PageContainer } from '@/components/page-container';
import { PageHeading } from '@/components/page-heading';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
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
import { show as jira } from '@/routes/admin/jira';
import { index, store, update } from '@/routes/admin/teams';

type AdminTeam = {
    id: number;
    name: string;
    jira_project_key: string | null;
    manager_id: number | null;
    manager: string | null;
    members_count: number;
    members: { id: number; name: string }[];
};

type TeamForm = {
    name: string;
    jira_project_key: string;
    manager_id: string;
};

const NO_MANAGER = 'none';

function TeamDialog({
    team,
    open,
    onOpenChange,
}: {
    team: AdminTeam | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const form = useForm<TeamForm>({
        name: team?.name ?? '',
        jira_project_key: team?.jira_project_key ?? '',
        manager_id: team?.manager_id ? String(team.manager_id) : NO_MANAGER,
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({
            name: data.name,
            jira_project_key: data.jira_project_key,
            ...(team && {
                manager_id:
                    data.manager_id === NO_MANAGER
                        ? null
                        : Number(data.manager_id),
            }),
        }));

        const options = {
            preserveScroll: true,
            onSuccess: () => onOpenChange(false),
        };

        if (team) {
            form.patch(update.url(team.id), options);
        } else {
            form.post(store.url(), {
                ...options,
                onSuccess: () => {
                    form.reset();
                    onOpenChange(false);
                },
            });
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-5">
                    <DialogHeader>
                        <DialogTitle>
                            {team ? `Editar ${team.name}` : 'Nova equipe'}
                        </DialogTitle>
                        <DialogDescription>
                            A chave do projeto liga a equipe às issues do Jira.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-2">
                        <Label htmlFor="team-name">Nome</Label>
                        <Input
                            id="team-name"
                            required
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                        />
                        <InputError message={form.errors.name} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="team-jira">
                            Projeto no Jira{' '}
                            <span className="font-normal text-muted-foreground">
                                (chave, ex.: PROD)
                            </span>
                        </Label>
                        <Input
                            id="team-jira"
                            className="uppercase"
                            value={form.data.jira_project_key}
                            onChange={(event) =>
                                form.setData(
                                    'jira_project_key',
                                    event.target.value,
                                )
                            }
                        />
                        <InputError message={form.errors.jira_project_key} />
                    </div>

                    {team && (
                        <div className="grid gap-2">
                            <Label htmlFor="team-manager">Gestor</Label>
                            <Select
                                value={form.data.manager_id}
                                onValueChange={(value) =>
                                    form.setData('manager_id', value)
                                }
                            >
                                <SelectTrigger id="team-manager">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={NO_MANAGER}>
                                        Sem gestor
                                    </SelectItem>
                                    {team.members.map((member) => (
                                        <SelectItem
                                            key={member.id}
                                            value={String(member.id)}
                                        >
                                            {member.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <p className="text-xs text-muted-foreground">
                                O gestor precisa fazer parte da equipe. Adicione
                                pessoas em Administração › Pessoas.
                            </p>
                            <InputError message={form.errors.manager_id} />
                        </div>
                    )}

                    <DialogFooter>
                        <Button type="submit" disabled={form.processing}>
                            {team ? 'Salvar' : 'Criar equipe'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export default function AdminTeams({ teams }: { teams: AdminTeam[] }) {
    const [creating, setCreating] = useState(false);
    const [editingId, setEditingId] = useState<number | null>(null);
    const editing = teams.find((team) => team.id === editingId) ?? null;

    return (
        <>
            <Head title="Equipes" />
            <PageContainer>
                <PageHeading
                    title="Equipes"
                    description="Organize as pessoas em equipes, defina quem faz a gestão e ligue cada equipe a um projeto do Jira."
                >
                    <Button size="lg" onClick={() => setCreating(true)}>
                        <Plus /> Nova equipe
                    </Button>
                </PageHeading>

                <Card className="p-2 md:p-4">
                    {teams.length === 0 ? (
                        <p className="py-10 text-center text-muted-foreground">
                            Nenhuma equipe ainda. Comece criando a primeira.
                        </p>
                    ) : (
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Equipe</TableHead>
                                    <TableHead>Projeto no Jira</TableHead>
                                    <TableHead>Gestor</TableHead>
                                    <TableHead>Pessoas</TableHead>
                                    <TableHead>
                                        <span className="sr-only">Ações</span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {teams.map((team) => (
                                    <TableRow key={team.id}>
                                        <TableCell className="py-4 font-bold">
                                            {team.name}
                                        </TableCell>
                                        <TableCell>
                                            {team.jira_project_key ?? (
                                                <span className="text-muted-foreground">
                                                    Não ligado
                                                </span>
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            {team.manager ?? (
                                                <span className="text-muted-foreground">
                                                    Sem gestor
                                                </span>
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            {team.members_count}
                                        </TableCell>
                                        <TableCell className="space-x-2 text-right">
                                            {team.jira_project_key && (
                                                <Button
                                                    asChild
                                                    variant="outline"
                                                    size="sm"
                                                >
                                                    <Link href={jira(team.id)}>
                                                        Jira
                                                    </Link>
                                                </Button>
                                            )}
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                onClick={() =>
                                                    setEditingId(team.id)
                                                }
                                            >
                                                Editar
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    )}
                </Card>
            </PageContainer>

            <TeamDialog
                team={null}
                open={creating}
                onOpenChange={setCreating}
            />
            {editing && (
                <TeamDialog
                    key={editing.id}
                    team={editing}
                    open
                    onOpenChange={(open) => !open && setEditingId(null)}
                />
            )}
        </>
    );
}

AdminTeams.layout = {
    breadcrumbs: [
        { title: 'Administração', href: index() },
        { title: 'Equipes', href: index() },
    ],
};
