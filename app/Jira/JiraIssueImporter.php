<?php

namespace App\Jira;

use App\Enums\ContributionKind;
use App\Models\Contribution;
use App\Models\JiraIssue;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Turns a finished Jira issue into contributions: delivery for the assignee,
 * plus review and test for whoever moved the issue out of a status the team
 * mapped to those roles.
 */
class JiraIssueImporter
{
    public const FIELDS = ['summary', 'status', 'assignee', 'resolutiondate', 'project'];

    public function __construct(private readonly JiraClient $jira) {}

    /**
     * @param  array<string, mixed>  $issue  As returned by search or GET issue.
     * @return int Contributions created.
     */
    public function import(Team $team, array $issue): int
    {
        $fields = $issue['fields'] ?? [];
        $done = ($fields['status']['statusCategory']['key'] ?? null) === 'done';
        $resolvedAt = isset($fields['resolutiondate']) ? $this->date($fields['resolutiondate']) : null;

        $record = JiraIssue::updateOrCreate(['jira_id' => (string) $issue['id']], [
            'team_id' => $team->id,
            'key' => (string) $issue['key'],
            'summary' => mb_substr((string) ($fields['summary'] ?? $issue['key']), 0, 255),
            'status' => (string) ($fields['status']['name'] ?? ''),
            'resolved_at' => $done ? ($resolvedAt ?? now()) : null,
        ]);

        // Only finished work counts.
        if (! $done) {
            return 0;
        }

        $assigneeId = $fields['assignee']['accountId'] ?? null;
        $facts = collect();

        if ($assigneeId !== null) {
            $facts->push([ContributionKind::Delivery, $assigneeId, $record->resolved_at, 'Responsável pela entrega']);
        }

        foreach ($this->jira->changelog($record->key) as $entry) {
            $authorId = $entry['author']['accountId'] ?? null;

            foreach ($entry['items'] ?? [] as $item) {
                if (($item['field'] ?? null) !== 'status' || $authorId === null || $authorId === $assigneeId) {
                    continue;
                }

                $left = (string) ($item['fromString'] ?? '');
                $kind = StatusRoles::for($team, isset($item['from']) ? (string) $item['from'] : null, $left);

                if ($kind !== null) {
                    $verb = $kind === ContributionKind::Review ? 'Revisou' : 'Testou';
                    $facts->push([$kind, $authorId, $this->date($entry['created']), "{$verb} em “{$left}”"]);
                }
            }
        }

        return $this->store($record, $facts);
    }

    /**
     * Jira sends offsets like -0300; the database stores wall-clock time in
     * the app timezone, so convert before saving.
     */
    private function date(string $value): Carbon
    {
        return Carbon::parse($value)->setTimezone(config('app.timezone'));
    }

    /**
     * @param  Collection<int, array{0: ContributionKind, 1: string, 2: CarbonInterface|null, 3: string}>  $facts
     */
    private function store(JiraIssue $issue, Collection $facts): int
    {
        $people = User::whereIn('jira_account_id', $facts->pluck(1)->unique())->pluck('id', 'jira_account_id');
        $created = 0;

        // The last transition wins when someone reviewed or tested more than once.
        foreach ($facts->keyBy(fn (array $fact) => $fact[0]->value.':'.$fact[1]) as [$kind, $accountId, $occurredAt, $description]) {
            $userId = $people[$accountId] ?? null;

            if ($userId === null) {
                continue; // Not linked to anyone in Notado.
            }

            $contribution = Contribution::firstOrCreate(
                ['external_id' => "jira:{$issue->jira_id}:{$kind->value}:{$accountId}"],
                [
                    'user_id' => $userId,
                    'jira_issue_id' => $issue->id,
                    'kind' => $kind,
                    'description' => $description,
                    'occurred_at' => $occurredAt ?? now(),
                ],
            );

            $created += (int) $contribution->wasRecentlyCreated;
        }

        return $created;
    }
}
