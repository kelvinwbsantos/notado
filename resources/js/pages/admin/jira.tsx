import { Head, router, useForm } from '@inertiajs/react';
import { CircleAlert, CircleCheck, RefreshCw } from 'lucide-react';
import { useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { PageHeading } from '@/components/page-heading';
import { PersonAvatar } from '@/components/person-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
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
import { timeAgo } from '@/lib/format';
import { link, person, statuses, sync } from '@/routes/admin/jira';
import { index as teamsIndex } from '@/routes/admin/teams';

type Role = 'review' | 'test';

type Props = {
    team: {
        id: number;
        name: string;
        jira_project_key: string | null;
        mapping_saved: boolean;
        synced_at: string | null;
        contributions: number;
    };
    webhookEnabled: boolean;
    connection: {
        site: string | null;
        account: string | null;
        error: string | null;
    };
    statuses: {
        id: string;
        name: string;
        category: string;
        role: Role | null;
    }[];
    members: {
        id: number;
        name: string;
        email: string;
        avatar: string | null;
        jira_account_id: string | null;
    }[];
    jiraUsers: {
        accountId: string;
        displayName: string;
        emailAddress: string | null;
    }[];
};

const NONE = 'none';

const categoryLabels: Record<string, string> = {
    new: 'A fazer',
    indeterminate: 'Em andamento',
    done: 'Concluído',
};

function StatusMapping({
    team,
    statuses: items,
}: Pick<Props, 'team' | 'statuses'>) {
    const form = useForm<{ roles: Record<string, string> }>({
        roles: Object.fromEntries(
            items.map((status) => [status.id, status.role ?? NONE]),
        ),
    });

    const save = () => {
        form.transform((data) => ({
            roles: Object.fromEntries(
                Object.entries(data.roles).map(([id, role]) => [
                    id,
                    role === NONE ? null : role,
                ]),
            ),
        }));
        form.put(statuses.url(team.id), { preserveScroll: true });
    };

    return (
        <Card className="gap-4 p-6">
            <div>
                <h2 className="text-lg font-bold">
                    O que cada status significa
                </h2>
                <p className="text-sm text-muted-foreground">
                    Quem tira uma issue de um status de <b>Revisão</b> é
                    registrado como revisor; de um status de <b>Teste</b>, como
                    testador. Quem conclui a issue é sempre o responsável pela
                    entrega.
                </p>
                {!team.mapping_saved && items.length > 0 && (
                    <p className="mt-2 text-sm font-medium text-brand-ink">
                        Sugestão automática pelos nomes dos status. Confira e
                        salve.
                    </p>
                )}
            </div>
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Status no Jira</TableHead>
                        <TableHead>Categoria</TableHead>
                        <TableHead>Conta como</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {items.map((status) => (
                        <TableRow key={status.id}>
                            <TableCell className="font-bold">
                                {status.name}
                            </TableCell>
                            <TableCell>
                                <Badge
                                    variant="outline"
                                    className="font-normal"
                                >
                                    {categoryLabels[status.category] ??
                                        status.category}
                                </Badge>
                            </TableCell>
                            <TableCell>
                                <Select
                                    value={form.data.roles[status.id]}
                                    onValueChange={(role) =>
                                        form.setData('roles', {
                                            ...form.data.roles,
                                            [status.id]: role,
                                        })
                                    }
                                    disabled={status.category === 'done'}
                                >
                                    <SelectTrigger
                                        className="w-40"
                                        aria-label={`Papel do status ${status.name}`}
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value={NONE}>
                                            Nada especial
                                        </SelectItem>
                                        <SelectItem value="review">
                                            Revisão
                                        </SelectItem>
                                        <SelectItem value="test">
                                            Teste
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            <div className="flex justify-end">
                <Button onClick={save} disabled={form.processing}>
                    Salvar mapeamento
                </Button>
            </div>
        </Card>
    );
}

function PeopleLinks({
    team,
    members,
    jiraUsers,
}: Pick<Props, 'team' | 'members' | 'jiraUsers'>) {
    const linked = members.filter((member) => member.jira_account_id).length;

    const linkPerson = (memberId: number, accountId: string) =>
        router.patch(
            person.url({ team: team.id, person: memberId }),
            { jira_account_id: accountId === NONE ? null : accountId },
            { preserveScroll: true },
        );

    return (
        <Card className="gap-4 p-6">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 className="text-lg font-bold">Pessoas no Jira</h2>
                    <p className="text-sm text-muted-foreground">
                        {linked} de {members.length} vinculadas. Contribuições
                        de quem não está vinculado são ignoradas.
                    </p>
                </div>
                <Button
                    variant="outline"
                    onClick={() =>
                        router.post(
                            link.url(team.id),
                            {},
                            { preserveScroll: true },
                        )
                    }
                >
                    Vincular pelo e-mail
                </Button>
            </div>
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Pessoa no Notado</TableHead>
                        <TableHead>Conta no Jira</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {members.map((member) => (
                        <TableRow key={member.id}>
                            <TableCell className="py-3">
                                <div className="flex items-center gap-3">
                                    <PersonAvatar
                                        person={member}
                                        className="size-9"
                                    />
                                    <div className="min-w-0">
                                        <div className="truncate font-bold">
                                            {member.name}
                                        </div>
                                        <div className="truncate text-xs text-muted-foreground">
                                            {member.email}
                                        </div>
                                    </div>
                                </div>
                            </TableCell>
                            <TableCell>
                                <Select
                                    value={member.jira_account_id ?? NONE}
                                    onValueChange={(accountId) =>
                                        linkPerson(member.id, accountId)
                                    }
                                >
                                    <SelectTrigger
                                        className="w-64"
                                        aria-label={`Conta do Jira de ${member.name}`}
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value={NONE}>
                                            Não vinculada
                                        </SelectItem>
                                        {jiraUsers.map((user) => (
                                            <SelectItem
                                                key={user.accountId}
                                                value={user.accountId}
                                            >
                                                {user.displayName}
                                                {user.emailAddress &&
                                                    ` · ${user.emailAddress}`}
                                            </SelectItem>
                                        ))}
                                        {member.jira_account_id &&
                                            !jiraUsers.some(
                                                (user) =>
                                                    user.accountId ===
                                                    member.jira_account_id,
                                            ) && (
                                                <SelectItem
                                                    value={
                                                        member.jira_account_id
                                                    }
                                                >
                                                    Conta fora do projeto
                                                </SelectItem>
                                            )}
                                    </SelectContent>
                                </Select>
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </Card>
    );
}

function SyncCard({
    team,
    webhookEnabled,
}: Pick<Props, 'team' | 'webhookEnabled'>) {
    const [syncing, setSyncing] = useState(false);

    const syncNow = () =>
        router.post(
            sync.url(team.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setSyncing(true),
                onFinish: () => setSyncing(false),
            },
        );

    return (
        <Card className="gap-4 p-6">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 className="text-lg font-bold">Importação</h2>
                    <p className="text-sm text-muted-foreground">
                        {team.synced_at
                            ? `Última leitura ${timeAgo(team.synced_at).toLowerCase()}. `
                            : 'Ainda não sincronizado: a primeira leitura busca os últimos 30 dias. '}
                        {team.contributions} contribuição(ões) importada(s).
                    </p>
                </div>
                <Button onClick={syncNow} disabled={syncing}>
                    <RefreshCw
                        className={syncing ? 'animate-spin' : undefined}
                    />
                    Sincronizar agora
                </Button>
            </div>
            <ul className="list-disc space-y-1 pl-5 text-sm text-muted-foreground">
                <li>
                    O Notado lê as issues concluídas a cada 10 minutos (requer o
                    agendador do Laravel rodando).
                </li>
                <li>
                    {webhookEnabled
                        ? 'Webhook ativo: issues atualizadas são lidas em segundos (requer o worker da fila).'
                        : 'Webhook desativado. Opcional: defina JIRA_WEBHOOK_SECRET para receber atualizações em segundos.'}
                </li>
            </ul>
        </Card>
    );
}

export default function AdminJira({
    team,
    webhookEnabled,
    connection,
    statuses: items,
    members,
    jiraUsers,
}: Props) {
    return (
        <>
            <Head title={`Jira · ${team.name}`} />
            <PageContainer>
                <PageHeading
                    title={`Jira · ${team.name}`}
                    description={
                        team.jira_project_key
                            ? `Projeto ${team.jira_project_key}. Configure como o Notado lê o trabalho desta equipe.`
                            : 'Esta equipe ainda não está ligada a um projeto do Jira.'
                    }
                />

                <div className="grid gap-6">
                    {connection.error ? (
                        <Card className="flex-row items-start gap-3 border-destructive/40 p-5">
                            <CircleAlert
                                className="mt-0.5 size-5 shrink-0 text-destructive"
                                aria-hidden
                            />
                            <div>
                                <p className="font-bold">
                                    Não foi possível falar com o Jira
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    {connection.error}
                                </p>
                            </div>
                        </Card>
                    ) : (
                        <Card className="flex-row items-start gap-3 p-5">
                            <CircleCheck
                                className="mt-0.5 size-5 shrink-0 text-chart-2"
                                aria-hidden
                            />
                            <div>
                                <p className="font-bold">Conectado ao Jira</p>
                                <p className="text-sm text-muted-foreground">
                                    {connection.site} · lendo como{' '}
                                    {connection.account}
                                </p>
                            </div>
                        </Card>
                    )}

                    {!connection.error && (
                        <SyncCard team={team} webhookEnabled={webhookEnabled} />
                    )}
                    {items.length > 0 && (
                        <StatusMapping team={team} statuses={items} />
                    )}
                    {!connection.error && (
                        <PeopleLinks
                            team={team}
                            members={members}
                            jiraUsers={jiraUsers}
                        />
                    )}
                </div>
            </PageContainer>
        </>
    );
}

AdminJira.layout = {
    breadcrumbs: [
        { title: 'Administração', href: teamsIndex() },
        { title: 'Equipes', href: teamsIndex() },
        { title: 'Jira', href: teamsIndex() },
    ],
};
