import { Head, Link, router } from '@inertiajs/react';
import { CircleAlert, CircleCheck, ExternalLink, Plug } from 'lucide-react';
import { PageContainer } from '@/components/page-container';
import { PageHeading } from '@/components/page-heading';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { timeAgo } from '@/lib/format';
import { show as teamJira } from '@/routes/admin/jira';
import {
    connect,
    disconnect,
    show,
    site as selectSite,
} from '@/routes/admin/jira-connection';
import { index as teamsIndex } from '@/routes/admin/teams';

type Props = {
    appConfigured: boolean;
    callbackUrl: string;
    connection: {
        site_name: string | null;
        site_url: string | null;
        account_name: string | null;
        connected_by: string | null;
        connected_at: string | null;
        error: string | null;
        sites: { id: string; name: string; url: string }[];
    } | null;
    teams: {
        id: number;
        name: string;
        jira_project_key: string | null;
        synced_at: string | null;
    }[];
};

function ConnectButton({ label }: { label: string }) {
    // A plain link: the consent screen lives on auth.atlassian.com.
    return (
        <Button asChild size="lg">
            <a href={connect.url()}>
                <Plug /> {label}
            </a>
        </Button>
    );
}

function Status({
    connection,
}: {
    connection: NonNullable<Props['connection']>;
}) {
    if (connection.error) {
        return (
            <Card className="gap-4 border-destructive/40 p-6">
                <div className="flex items-start gap-3">
                    <CircleAlert
                        className="mt-0.5 size-5 shrink-0 text-destructive"
                        aria-hidden
                    />
                    <div>
                        <p className="font-bold">A conexão com o Jira parou</p>
                        <p className="text-sm text-muted-foreground">
                            {connection.error}
                        </p>
                    </div>
                </div>
                <div>
                    <ConnectButton label="Reconectar com o Jira" />
                </div>
            </Card>
        );
    }

    if (connection.sites.length > 0) {
        return (
            <Card className="gap-4 p-6">
                <div>
                    <h2 className="text-lg font-bold">
                        Qual site do Jira o Notado deve usar?
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        A conta autorizada tem acesso a mais de um site.
                    </p>
                </div>
                <div className="grid gap-2">
                    {connection.sites.map((site) => (
                        <Button
                            key={site.id}
                            variant="outline"
                            className="h-auto justify-start py-3 text-left"
                            onClick={() =>
                                router.post(selectSite.url(), { site: site.id })
                            }
                        >
                            <span>
                                <b className="block">{site.name}</b>
                                <span className="text-xs text-muted-foreground">
                                    {site.url}
                                </span>
                            </span>
                        </Button>
                    ))}
                </div>
            </Card>
        );
    }

    return (
        <Card className="gap-4 p-6">
            <div className="flex items-start gap-3">
                <CircleCheck
                    className="mt-0.5 size-5 shrink-0 text-chart-2"
                    aria-hidden
                />
                <div>
                    <p className="font-bold">
                        Conectado a{' '}
                        <a
                            href={connection.site_url ?? undefined}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex items-center gap-1 underline underline-offset-4"
                        >
                            {connection.site_name}
                            <ExternalLink className="size-3.5" />
                        </a>
                    </p>
                    <p className="text-sm text-muted-foreground">
                        O Notado lê o Jira com as permissões de{' '}
                        <b>{connection.account_name}</b>: só vê os projetos que
                        essa conta vê, e nunca altera nada.
                        {connection.connected_by &&
                            connection.connected_at &&
                            ` Conectado por ${connection.connected_by} ${timeAgo(connection.connected_at).toLowerCase()}.`}
                    </p>
                </div>
            </div>
            <div className="flex flex-wrap gap-2">
                <ConnectButton label="Reconectar" />
                <Button
                    variant="outline"
                    size="lg"
                    onClick={() => {
                        if (
                            window.confirm(
                                'Desconectar o Jira? A importação de contribuições para até você conectar de novo.',
                            )
                        ) {
                            router.delete(disconnect.url());
                        }
                    }}
                >
                    Desconectar
                </Button>
            </div>
        </Card>
    );
}

export default function JiraConnectionPage({
    appConfigured,
    callbackUrl,
    connection,
    teams,
}: Props) {
    return (
        <>
            <Head title="Jira" />
            <PageContainer>
                <PageHeading
                    title="Jira"
                    description="Conecte o Notado ao Jira Cloud da empresa para registrar entregas, revisões e testes."
                />

                <div className="grid gap-6">
                    {!appConfigured ? (
                        <Card className="gap-4 p-6">
                            <div className="flex items-start gap-3">
                                <CircleAlert
                                    className="mt-0.5 size-5 shrink-0 text-brand-ink"
                                    aria-hidden
                                />
                                <div>
                                    <p className="font-bold">
                                        Falta configurar o app do Jira
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        Crie um app OAuth 2.0 no console da
                                        Atlassian, cadastre a URL de retorno
                                        abaixo e preencha JIRA_CLIENT_ID e
                                        JIRA_CLIENT_SECRET no .env. O passo a
                                        passo está em docs/jira-cloud.md.
                                    </p>
                                </div>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="callback-url">
                                    URL de retorno (callback)
                                </Label>
                                <Input
                                    id="callback-url"
                                    readOnly
                                    value={callbackUrl}
                                    onFocus={(event) => event.target.select()}
                                />
                            </div>
                        </Card>
                    ) : connection === null ? (
                        <Card className="gap-4 p-6">
                            <div>
                                <h2 className="text-lg font-bold">
                                    Conectar com o Jira
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    Você será levado à Atlassian para autorizar
                                    o Notado a ler projetos, issues e pessoas.
                                    Use uma conta com acesso aos projetos das
                                    equipes; o ideal é uma conta dedicada à
                                    integração, para não depender de uma pessoa.
                                </p>
                            </div>
                            <div>
                                <ConnectButton label="Conectar com o Jira" />
                            </div>
                        </Card>
                    ) : (
                        <Status connection={connection} />
                    )}

                    <Card className="gap-4 p-6">
                        <div>
                            <h2 className="text-lg font-bold">Equipes</h2>
                            <p className="text-sm text-muted-foreground">
                                Cada equipe lê o projeto do Jira ligado a ela.
                                Configure status e pessoas na página de cada
                                uma.
                            </p>
                        </div>
                        {teams.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Nenhuma equipe ainda.{' '}
                                <Link href={teamsIndex()} className="underline">
                                    Crie em Equipes
                                </Link>
                                .
                            </p>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Equipe</TableHead>
                                        <TableHead>Projeto</TableHead>
                                        <TableHead>Última leitura</TableHead>
                                        <TableHead>
                                            <span className="sr-only">
                                                Ações
                                            </span>
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {teams.map((team) => (
                                        <TableRow key={team.id}>
                                            <TableCell className="py-3 font-bold">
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
                                                {team.synced_at
                                                    ? timeAgo(team.synced_at)
                                                    : '—'}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                {team.jira_project_key && (
                                                    <Button
                                                        asChild
                                                        variant="outline"
                                                        size="sm"
                                                    >
                                                        <Link
                                                            href={teamJira(
                                                                team.id,
                                                            )}
                                                        >
                                                            Configurar
                                                        </Link>
                                                    </Button>
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </Card>
                </div>
            </PageContainer>
        </>
    );
}

JiraConnectionPage.layout = {
    breadcrumbs: [
        { title: 'Administração', href: show() },
        { title: 'Jira', href: show() },
    ],
};
