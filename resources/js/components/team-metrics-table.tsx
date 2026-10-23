import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { days, percent } from '@/lib/format';
import type { TeamMetrics } from '@/types';

export function TeamMetricsTable({
    teams,
    detailed = false,
}: {
    teams: TeamMetrics[];
    detailed?: boolean;
}) {
    return (
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>Equipe / projeto Jira</TableHead>
                    {detailed && <TableHead>Mensagens</TableHead>}
                    <TableHead>Cobertura no mês</TableHead>
                    {detailed && <TableHead>Sem reconhecimento</TableHead>}
                    <TableHead>Tempo mediano</TableHead>
                    {detailed && <TableHead>Origem: colegas</TableHead>}
                </TableRow>
            </TableHeader>
            <TableBody>
                {teams.map((team) => (
                    <TableRow key={team.id}>
                        <TableCell className="py-4 font-bold">
                            {team.name}
                            {team.jira_project_key && (
                                <span className="font-normal text-muted-foreground">
                                    {' '}
                                    / {team.jira_project_key}
                                </span>
                            )}
                        </TableCell>
                        {detailed && <TableCell>{team.messages}</TableCell>}
                        <TableCell>
                            {team.recognized} de {team.members} ·{' '}
                            {percent(team.recognized, team.members)}
                        </TableCell>
                        {detailed && <TableCell>{team.unrecognized}</TableCell>}
                        <TableCell>{days(team.median_latency_days)}</TableCell>
                        {detailed && (
                            <TableCell>
                                {team.peer_share === null
                                    ? '—'
                                    : `${team.peer_share}%`}
                            </TableCell>
                        )}
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}
