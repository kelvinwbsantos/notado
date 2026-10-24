<?php

namespace App\Jobs;

use App\Jira\JiraClient;
use App\Jira\JiraIssueImporter;
use App\Models\Team;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Re-reads one issue from the Jira API after a webhook. The webhook body is
 * never trusted as data, so a forged call can at most cause an extra read.
 */
class SyncJiraIssue implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(
        public readonly int $teamId,
        public readonly string $issueKey,
    ) {}

    public function uniqueId(): string
    {
        return $this->issueKey;
    }

    public function handle(JiraClient $jira, JiraIssueImporter $importer): void
    {
        $team = Team::find($this->teamId);

        if ($team === null) {
            return;
        }

        $issue = $jira->issue($this->issueKey, JiraIssueImporter::FIELDS);
        $importer->import($team, $issue);
    }
}
